<?php
/**
 * System Settings Administration View
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/controllers/SettingsController.php';

// Check role inside controller construct, but safeguard here as well
Authentication::guard(['Administrator']);

// Route actions
$settingsController = new SettingsController();
$settingsController->handleRequest();

$db = Database::getInstance()->getConnection();

// Fetch settings from Database
$storeName = DEFAULT_STORE_NAME;
$storeAddress = '';
$storePhone = '';
$currency = DEFAULT_CURRENCY;
$taxRate = DEFAULT_TAX_RATE;

$stmt = $db->query("SELECT `setting_key`, `setting_value` FROM `settings`");
$settingsRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

if (!empty($settingsRows)) {
    $storeName = $settingsRows['store_name'] ?? DEFAULT_STORE_NAME;
    $storeAddress = $settingsRows['store_address'] ?? '';
    $storePhone = $settingsRows['store_phone'] ?? '';
    $currency = $settingsRows['currency'] ?? DEFAULT_CURRENCY;
    $taxRate = (float)($settingsRows['tax_rate'] ?? DEFAULT_TAX_RATE);
}

$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>

<!-- Title -->
<h2 class="h3 mb-4 text-dark fw-bold"><i class="fas fa-sliders text-primary me-2"></i>System Settings</h2>

<div class="row g-4">
    <!-- Left Pane: Settings form -->
    <div class="col-lg-8">
        <div class="card p-4 bg-white shadow-sm">
            <h5 class="fw-bold border-bottom pb-2 mb-4"><i class="fas fa-cog text-muted me-2"></i>General Configurations</h5>
            
            <form action="settings.php" method="POST">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="update">

                <div class="row g-3 mb-4">
                    <!-- Store name -->
                    <div class="col-md-12">
                        <label for="store_name" class="form-label font-weight-bold">Store / Business Name *</label>
                        <input type="text" class="form-control <?php echo isset($errors['store_name']) ? 'is-invalid' : ''; ?>" id="store_name" name="store_name" value="<?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?>" required>
                        <?php if (isset($errors['store_name'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['store_name']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Store Phone -->
                    <div class="col-md-6">
                        <label for="store_phone" class="form-label">Contact Phone Number</label>
                        <input type="text" class="form-control" id="store_phone" name="store_phone" value="<?php echo htmlspecialchars($storePhone, ENT_QUOTES, 'UTF-8'); ?>" placeholder="+1 (555) 123-4567">
                    </div>

                    <!-- Currency Symbol -->
                    <div class="col-md-3">
                        <label for="currency" class="form-label">Currency Symbol *</label>
                        <input type="text" class="form-control" id="currency" name="currency" value="<?php echo htmlspecialchars($currency, ENT_QUOTES, 'UTF-8'); ?>" required placeholder="e.g. $">
                    </div>

                    <!-- Default Tax Rate -->
                    <div class="col-md-3">
                        <label for="tax_rate" class="form-label">VAT / Tax Rate (%) *</label>
                        <input type="number" class="form-control <?php echo isset($errors['tax_rate']) ? 'is-invalid' : ''; ?>" id="tax_rate" name="tax_rate" step="0.01" min="0" value="<?php echo $taxRate; ?>" required>
                        <?php if (isset($errors['tax_rate'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['tax_rate']; ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Business Address -->
                    <div class="col-md-12">
                        <label for="store_address" class="form-label">Business Address</label>
                        <textarea class="form-control" id="store_address" name="store_address" rows="3" placeholder="100 Technology Lane, Silicon Valley..."><?php echo htmlspecialchars($storeAddress, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Configuration</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Pane: Admin Utilities -->
    <div class="col-lg-4">
        <div class="card p-4 bg-white shadow-sm mb-4">
            <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="fas fa-database text-muted me-2"></i>Database Utilities</h5>
            <p class="small text-muted mb-4">Export table schemas and data values to a single downloadable `.sql` database backup file for disaster recovery actions.</p>
            
            <form action="settings.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="backup">
                
                <div class="d-grid">
                    <button type="submit" class="btn btn-dark">
                        <i class="fas fa-download me-2"></i>Download SQL Backup
                    </button>
                </div>
            </form>
        </div>

        <div class="card p-4 bg-white shadow-sm">
            <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="fas fa-circle-info text-muted me-2"></i>System Version</h5>
            <table class="table table-sm align-middle small mb-0 mt-2">
                <tbody>
                    <tr>
                        <td class="text-muted">Environment:</td>
                        <td class="fw-bold text-end">PHP 8.x + MySQL</td>
                    </tr>
                    <tr>
                        <td class="text-muted">App Version:</td>
                        <td class="fw-bold text-end">v1.0.0 (Production)</td>
                    </tr>
                    <tr>
                        <td class="text-muted">License type:</td>
                        <td class="fw-bold text-end text-success">Commercial Proprietary</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php';
?>
