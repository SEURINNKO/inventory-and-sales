<?php
/**
 * Categories Management Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/CategoryController.php';

// Instantiate and process controller actions
$categoryController = new CategoryController();
$categoryController->handleRequest();

// Search filter
$search = trim($_GET['search'] ?? '');

// Pagination logic
$limit = 10;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$db = Database::getInstance()->getConnection();

// Compile list query based on search
if (!empty($search)) {
    $countQuery = "SELECT COUNT(*) FROM `categories` WHERE `name` LIKE :search";
    $listQuery = "SELECT * FROM `categories` WHERE `name` LIKE :search ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
} else {
    $countQuery = "SELECT COUNT(*) FROM `categories`";
    $listQuery = "SELECT * FROM `categories` ORDER BY `name` ASC LIMIT :limit OFFSET :offset";
}

$countStmt = $db->prepare($countQuery);
$listStmt = $db->prepare($listQuery);

if (!empty($search)) {
    $countStmt->bindValue(':search', '%' . $search . '%');
    $listStmt->bindValue(':search', '%' . $search . '%');
}
$listStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$countStmt->execute();
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $limit);

$listStmt->execute();
$categories = $listStmt->fetchAll();
?>

<!-- Module Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h3 mb-0 text-dark fw-bold"><i class="fas fa-tags text-primary me-2"></i>Product Categories</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="fas fa-plus me-2"></i>Add Category
    </button>
</div>

<!-- Controls / Search -->
<div class="card p-3 mb-4 bg-white">
    <form action="categories.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search categories..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">Search</button>
        </div>
        <?php if (!empty($search)): ?>
            <div class="col-md-2">
                <a href="categories.php" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Category List Table -->
<div class="card p-3 mb-4 bg-white">
    <?php if (empty($categories)): ?>
        <div class="text-center text-muted py-5">No categories found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th style="width: 150px;" class="text-center">Products Count</th>
                        <th style="width: 180px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    foreach ($categories as $cat): 
                        // Fetch active products count for this category
                        $pCountStmt = $db->prepare("SELECT COUNT(*) FROM `products` WHERE `category_id` = :category_id");
                        $pCountStmt->bindValue(':category_id', $cat['id'], PDO::PARAM_INT);
                        $pCountStmt->execute();
                        $pCount = (int)$pCountStmt->fetchColumn();
                    ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td class="text-muted"><?php echo htmlspecialchars($cat['description'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="text-center">
                                <span class="badge bg-secondary rounded-pill"><?php echo $pCount; ?></span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" onclick="editCategory(<?php echo $cat['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <?php if (($_SESSION['role'] ?? '') === 'Administrator'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteEntity('categories.php', <?php echo $cat['id']; ?>, 'categories.php')">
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
                        <a class="page-link" href="categories.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                            <a class="page-link" href="categories.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="categories.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==========================================
     MODALS SECTION
     ========================================== -->

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="categories.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="create">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="addModalLabel">Create Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Household Products">
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Optional category description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="categories.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_id" name="id">
                
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold" id="editModalLabel">Modify Category</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Update Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
