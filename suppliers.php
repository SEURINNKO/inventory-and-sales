<?php
/**
 * Suppliers Management Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/SupplierController.php';

// Route action posts
$supplierController = new SupplierController();
$supplierController->handleRequest();

// Search filter
$search = trim($_GET['search'] ?? '');

// Pagination
$limit = 10;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Fetch suppliers. Since contact details are encrypted in the DB, 
// a SQL search on email/phone/address isn't direct. We filter by supplier name, 
// which is plaintext in the DB.
require_once __DIR__ . '/models/Supplier.php';

$db = Database::getInstance()->getConnection();

if (!empty($search)) {
    $countQuery = "SELECT COUNT(*) FROM `suppliers` WHERE `name` LIKE :search";
} else {
    $countQuery = "SELECT COUNT(*) FROM `suppliers`";
}

$countStmt = $db->prepare($countQuery);
if (!empty($search)) {
    $countStmt->bindValue(':search', '%' . $search . '%');
}
$countStmt->execute();
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $limit);

// Instead of raw query, we use static model calls to load data with decryption
$suppliersList = [];
if (!empty($search)) {
    // Basic search on name
    $query = "SELECT `id` FROM `suppliers` WHERE `name` LIKE :search ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':search', '%' . $search . '%');
} else {
    $query = "SELECT `id` FROM `suppliers` ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $id) {
    $supplier = Supplier::find((int)$id);
    if ($supplier) {
        $suppliersList[] = $supplier;
    }
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-truck-field text-primary me-2"></i>Suppliers Directory</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
        <i class="fas fa-plus me-2"></i>Add Supplier
    </button>
</div>

<!-- Search Controls -->
<div class="card p-3 mb-4 bg-white">
    <form action="suppliers.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search by supplier name..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">Search</button>
        </div>
        <?php if (!empty($search)): ?>
            <div class="col-md-2">
                <a href="suppliers.php" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Supplier List -->
<div class="card p-3 mb-4 bg-white">
    <?php if (empty($suppliersList)): ?>
        <div class="text-center text-muted py-5">No suppliers registered in the database.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Supplier Info</th>
                        <th>Contact Agent</th>
                        <th>Email / Tel</th>
                        <th>Address Details</th>
                        <th style="width: 180px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    /** @var Supplier $sup */
                    foreach ($suppliersList as $sup): 
                    ?>
                        <tr>
                            <td><?php echo $sup->getId(); ?></td>
                            <td><strong><?php echo htmlspecialchars($sup->getName(), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?php echo htmlspecialchars($sup->getContactName(), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <a href="mailto:<?php echo htmlspecialchars($sup->getEmail(), ENT_QUOTES, 'UTF-8'); ?>" class="d-block small"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($sup->getEmail(), ENT_QUOTES, 'UTF-8'); ?></a>
                                <span class="small"><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($sup->getPhone(), ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td class="text-muted small"><?php echo htmlspecialchars($sup->getAddress() ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editSupplier(<?php echo $sup->getId(); ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteEntity('suppliers.php', <?php echo $sup->getId(); ?>, 'suppliers.php')">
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
                        <a class="page-link" href="suppliers.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="suppliers.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="suppliers.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Add Supplier Modal -->
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="suppliers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addSupLabel">Create Supplier Profile</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label">Supplier/Company Name *</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Acme Tech Solutions">
                    </div>
                    <div class="mb-3">
                        <label for="contact_name" class="form-label">Contact Person Name *</label>
                        <input type="text" class="form-control" id="contact_name" name="contact_name" required placeholder="e.g. John Doe">
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="e.g. orders@acme.com">
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="text" class="form-control" id="phone" name="phone" required placeholder="e.g. +15551234">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Billing/Shipping Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Street name, City, Zip..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Supplier Modal -->
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-labelledby="editSupLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content border-0 shadow">
            <form action="suppliers.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="editSupLabel">Modify Supplier Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Supplier/Company Name *</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_contact_name" class="form-label">Contact Person Name *</label>
                        <input type="text" class="form-control" id="edit_contact_name" name="contact_name" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_phone" class="form-label">Phone Number *</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone" required>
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
