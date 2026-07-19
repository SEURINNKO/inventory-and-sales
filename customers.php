<?php
/**
 * Customers Management Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/CustomerController.php';

// Route action posts
$customerController = new CustomerController();
$customerController->handleRequest();

// Search filter
$search = trim($_GET['search'] ?? '');

// Pagination
$limit = 10;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

require_once __DIR__ . '/models/Customer.php';

$db = Database::getInstance()->getConnection();

if (!empty($search)) {
    $countQuery = "SELECT COUNT(*) FROM `customers` WHERE `name` LIKE :search";
} else {
    $countQuery = "SELECT COUNT(*) FROM `customers`";
}

$countStmt = $db->prepare($countQuery);
if (!empty($search)) {
    $countStmt->bindValue(':search', '%' . $search . '%');
}
$countStmt->execute();
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $limit);

$customersList = [];
if (!empty($search)) {
    $query = "SELECT `id` FROM `customers` WHERE `name` LIKE :search ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':search', '%' . $search . '%');
} else {
    $query = "SELECT `id` FROM `customers` ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $id) {
    $customer = Customer::find((int)$id);
    if ($customer) {
        $customersList[] = $customer;
    }
}
?>

<!-- Title -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-users text-primary me-2"></i>Customer Directory</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
        <i class="fas fa-plus me-2"></i>Add Customer
    </button>
</div>

<!-- Controls -->
<div class="card p-3 mb-4 bg-white">
    <form action="customers.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search by customer name..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">Search</button>
        </div>
        <?php if (!empty($search)): ?>
            <div class="col-md-2">
                <a href="customers.php" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Customer List Table -->
<div class="card p-3 mb-4 bg-white">
    <?php if (empty($customersList)): ?>
        <div class="text-center text-muted py-5">No customers registered.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Customer Name</th>
                        <th>Email Address</th>
                        <th>Phone Number</th>
                        <th>Address</th>
                        <th style="width: 180px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $counter = $offset + 1;
                        foreach ($customersList as $cust): ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><strong><?php echo htmlspecialchars($cust->getName(), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td>
                                <?php if ($cust->getEmail()): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($cust->getEmail(), ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($cust->getEmail(), ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($cust->getPhone()): ?>
                                    <span><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($cust->getPhone(), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small"><?php echo htmlspecialchars($cust->getAddress() ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editCustomer(<?php echo $cust->getId(); ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if (($_SESSION['role'] ?? '') === 'Administrator' && $cust->getId() !== 1): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteEntity('customers.php', <?php echo $cust->getId(); ?>, 'customers.php')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="customers.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="customers.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="customers.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="customers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addCustLabel">Create Customer Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label">Customer Full Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Jane Smith">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="e.g. jane@gmail.com">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" placeholder="e.g. +15559876">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Billing/Shipping Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Optional delivery details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="customers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="editCustLabel">Modify Customer Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Customer Full Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="edit_email" name="email">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_phone" class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Billing/Shipping Address</label>
                        <textarea class="form-control" id="edit_address" name="address" rows="3"></textarea>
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

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
