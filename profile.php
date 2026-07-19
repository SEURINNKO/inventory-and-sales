<?php
/**
 * User Profile & Credentials View
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/AuthController.php';

// Route action posts
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController = new AuthController();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $authController->handleProfileUpdate();
    } elseif ($action === 'change_password') {
        $authController->handlePasswordChange();
    }
}

// Fetch current user details
require_once __DIR__ . '/models/User.php';
$userId = (int)($_SESSION['user_id'] ?? 0);
$user = User::find($userId);

if (!$user) {
    SessionManager::setFlash('error', 'Critical Error: User profile session was not found.');
    Utility::redirect('logout.php');
}

$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>

<!-- Title -->
<h2 class="h3 mb-4 text-dark fw-bold"><i class="fas fa-user-circle text-primary me-2"></i>My Profile</h2>

<div class="row g-4">
    <!-- Profile details form -->
    <div class="col-lg-6">
        <div class="card p-4 bg-white shadow-sm h-100">
            <h5 class="fw-bold border-bottom pb-2 mb-4"><i class="fas fa-id-card text-muted me-2"></i>Edit Profile Details</h5>
            
            <form action="profile.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="mb-3">
                    <label class="form-label text-muted small">Account Username (Immutable)</label>
                    <input type="text" class="form-control bg-light text-muted" value="<?php echo htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8'); ?>" readonly>
                </div>
                
                <div class="mb-3">
                    <label for="full_name" class="form-label">Full Name *</label>
                    <input type="text" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['full_name'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address *</label>
                    <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8'); ?>" required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user->getPhone() ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="+15551234">
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Details</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password change form -->
    <div class="col-lg-6" id="password-section">
        <div class="card p-4 bg-white shadow-sm h-100">
            <h5 class="fw-bold border-bottom pb-2 mb-4"><i class="fas fa-key text-muted me-2"></i>Change Security Password</h5>
            
            <form action="profile.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password *</label>
                    <input type="password" class="form-control <?php echo isset($errors['current_password']) ? 'is-invalid' : ''; ?>" id="current_password" name="current_password" required>
                    <?php if (isset($errors['current_password'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['current_password']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password *</label>
                    <input type="password" class="form-control <?php echo isset($errors['new_password']) ? 'is-invalid' : ''; ?>" id="new_password" name="new_password" required>
                    <?php if (isset($errors['new_password'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['new_password']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm New Password *</label>
                    <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" id="confirm_password" name="confirm_password" required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-dark"><i class="fas fa-lock me-2"></i>Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
