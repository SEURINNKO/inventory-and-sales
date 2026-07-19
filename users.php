<?php
/**
 * User Accounts Administration Panel (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';

// Safety Guard check
Authentication::guard(['Administrator']);

$db = Database::getInstance()->getConnection();

// ---------------------------------
// INLINE ACTION HANDLER
// ---------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Validate CSRF
    $token = $_POST['csrf_token'] ?? '';
    if (!SessionManager::verifyCsrfToken($token)) {
        SessionManager::setFlash('error', 'Security check failed. Invalid CSRF token.');
        Utility::redirect('users.php');
    }

    $action = $_POST['action'];

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? 'Sales Staff';
        $status = $_POST['status'] ?? 'Active';
        $password = $_POST['password'] ?? '';

        $validator = new Validator($_POST);
        $validator->required('username', 'Username is required.')
                  ->unique('username', 'users', 'username', null, 'Username already exists.')
                  ->required('full_name', 'Full name is required.')
                  ->required('email', 'Email is required.')
                  ->email('email', 'Invalid email address.')
                  ->required('password', 'Password is required.')
                  ->minLength('password', 6, 'Password must be at least 6 characters.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('users.php');
        }

        $user = new User();
        $user->setUsername($username);
        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setRole($role);
        $user->setStatus($status);
        $user->setPassword(password_hash($password, PASSWORD_BCRYPT));

        if ($user->save()) {
            SessionManager::setFlash('success', 'User account created successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to create user account.');
        }

    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $user = User::find($id);

        if (!$user) {
            SessionManager::setFlash('error', 'User account not found.');
            Utility::redirect('users.php');
        }

        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? 'Sales Staff';
        $status = $_POST['status'] ?? 'Active';
        $password = $_POST['password'] ?? '';

        $validator = new Validator($_POST);
        $validator->required('username', 'Username is required.')
                  ->unique('username', 'users', 'username', $id, 'Username already exists.')
                  ->required('full_name', 'Full name is required.')
                  ->required('email', 'Email is required.')
                  ->email('email', 'Invalid email address.');

        if (!empty($password)) {
            $validator->minLength('password', 6, 'Password must be at least 6 characters.');
        }

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('users.php');
        }

        $user->setUsername($username);
        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setPhone($phone);
        
        // Prevent default administrator (ID 1) from having their role changed
        if ($id !== 1) {
            $user->setRole($role);
            $user->setStatus($status);
        }

        if (!empty($password)) {
            $user->setPassword(password_hash($password, PASSWORD_BCRYPT));
        }

        if ($user->save()) {
            SessionManager::setFlash('success', 'User account updated successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to update user account.');
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id === 1) {
            $this->jsonResponse(['error' => 'Cannot delete default Administrator account.'], 400);
        }
        if ($id === (int)($_SESSION['user_id'] ?? 0)) {
            $this->jsonResponse(['error' => 'Cannot delete your own active account.'], 400);
        }

        $user = User::find($id);
        if (!$user) {
            echo json_encode(['error' => 'User not found.']);
            exit;
        }

        if ($user->delete()) {
            echo json_encode(['success' => true, 'message' => 'User account deleted successfully.']);
        } else {
            echo json_encode(['error' => 'Unable to delete user.']);
        }
        exit;
    }

    Utility::redirect('users.php');
}

// ---------------------------------
// GET PROFILE JSON REQUEST
// ---------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    $user = User::find($id);
    if ($user) {
        echo json_encode([
            'id' => $user->getId(),
            'username' => $user->getUsername(),
            'full_name' => $user->getFullName(),
            'email' => $user->getEmail(),
            'phone' => $user->getPhone() ?? '',
            'role' => $user->getRole(),
            'status' => $user->getStatus()
        ]);
    } else {
        echo json_encode(['error' => 'User not found.']);
    }
    exit;
}

// Fetch all users list using Entity model decryption
$users = User::findAll();
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-user-shield text-primary me-2"></i>User Accounts</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-plus me-2"></i>Create Account
    </button>
</div>

<!-- Users List -->
<div class="card p-3 mb-4 bg-white shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>User Profile</th>
                    <th>Role</th>
                    <th>Email Address</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th style="width: 180px;" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                /** @var User $u */
                foreach ($users as $u): 
                ?>
                    <tr>
                        <td><?php echo $u->getId(); ?></td>
                        <td>
                            <strong class="text-dark d-block"><?php echo htmlspecialchars($u->getFullName(), ENT_QUOTES, 'UTF-8'); ?></strong>
                            <small class="text-muted">Username: <?php echo htmlspecialchars($u->getUsername(), ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td>
                            <span class="badge <?php echo $u->getRole() === 'Administrator' ? 'bg-primary' : 'bg-secondary'; ?>">
                                <?php echo $u->getRole(); ?>
                            </span>
                        </td>
                        <td><a href="mailto:<?php echo htmlspecialchars($u->getEmail(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($u->getEmail(), ENT_QUOTES, 'UTF-8'); ?></a></td>
                        <td class="text-muted small"><?php echo htmlspecialchars($u->getPhone() ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="badge <?php echo $u->getStatus() === 'Active' ? 'bg-light text-success border border-success' : 'bg-light text-danger border border-danger'; ?>">
                                <?php echo $u->getStatus(); ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editUserAccount(<?php echo $u->getId(); ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <?php if ($u->getId() !== 1 && $u->getId() !== (int)($_SESSION['user_id'] ?? 0)): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteUserAccount(<?php echo $u->getId(); ?>)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="users.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addUserLabel">Create User Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" required placeholder="e.g. janesmith">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password * (Min 6 chars)</label>
                            <input type="password" class="form-control" name="password" required minlength="6">
                        </div>
                        <div class="col-md-12">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="full_name" required placeholder="e.g. Jane Smith">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" name="email" required placeholder="e.g. jane@alpha.com">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" name="phone" placeholder="e.g. +15550001">
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label">User Role</label>
                            <select class="form-select" name="role">
                                <option value="Sales Staff">Sales Staff</option>
                                <option value="Administrator">Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label">Account Status</label>
                            <select class="form-select" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="users.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="editUserLabel">Modify User Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_username" class="form-label">Username *</label>
                            <input type="text" class="form-control" id="edit_username" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_password" class="form-label">Change Password (Leave blank to keep current)</label>
                            <input type="password" class="form-control" id="edit_password" name="password" placeholder="New password">
                        </div>
                        <div class="col-md-12">
                            <label for="edit_full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone">
                        </div>
                        <div class="col-md-6" id="role-field-wrapper">
                            <label for="edit_role" class="form-label">User Role</label>
                            <select class="form-select" id="edit_role" name="role">
                                <option value="Sales Staff">Sales Staff</option>
                                <option value="Administrator">Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="status-field-wrapper">
                            <label for="edit_status" class="form-label">Account Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function editUserAccount(id) {
        fetch(`users.php?action=get&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }
                
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_username').value = data.username;
                document.getElementById('edit_full_name').value = data.full_name;
                document.getElementById('edit_email').value = data.email;
                document.getElementById('edit_phone').value = data.phone;
                document.getElementById('edit_role').value = data.role;
                document.getElementById('edit_status').value = data.status;
                document.getElementById('edit_password').value = ''; // Clean field
                
                // Hide fields if editing default admin (ID 1)
                const roleWrap = document.getElementById('role-field-wrapper');
                const statusWrap = document.getElementById('status-field-wrapper');
                
                if (data.id === 1) {
                    roleWrap.classList.add('d-none');
                    statusWrap.classList.add('d-none');
                } else {
                    roleWrap.classList.remove('d-none');
                    statusWrap.classList.remove('d-none');
                }

                const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
                editModal.show();
            })
            .catch(err => console.error("Error retrieving user: ", err));
    }

    function deleteUserAccount(id) {
        if (!confirm("Are you sure you want to delete this user account permanently?")) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const formData = new FormData();
        formData.append('id', id);
        formData.append('action', 'delete');
        formData.append('csrf_token', csrfToken);

        fetch('users.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.error || "Failed to delete user account.");
            }
        })
        .catch(err => console.error("Error deleting user: ", err));
    }
</script>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
