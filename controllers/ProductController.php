<?php
/**
 * Product Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/classes/Validator.php';

class ProductController extends BaseController {

    public function __construct() {
        parent::__construct();
        Authentication::guard();
    }

    /**
     * Handle actions dispatcher.
     */
    public function handleRequest(): void {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $this->create();
                break;
            case 'update':
                $this->update();
                break;
            case 'delete':
                $this->delete();
                break;
            case 'get':
                $this->getProductJson();
                break;
            case 'search':
                $this->search();
                break;
            default:
                break;
        }
    }

    /**
     * Create Product.
     */
    private function create(): void {
        $this->validateCsrf();

        $categoryId = (int)($_POST['category_id'] ?? 0);
        $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $barcode = !empty($_POST['barcode']) ? trim($_POST['barcode']) : null;
        $description = trim($_POST['description'] ?? '');
        $purchasePrice = (float)($_POST['purchase_price'] ?? 0.00);
        $salePrice = (float)($_POST['sale_price'] ?? 0.00);
        $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
        $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 5);
        $status = $_POST['status'] ?? 'Active';

        // Validation rules
        $validator = new Validator($_POST);
        $validator->required('category_id', 'Category is required.')
                  ->required('name', 'Product name is required.')
                  ->required('sku', 'SKU is required.')
                  ->unique('sku', 'products', 'sku', null, 'SKU already exists.')
                  ->numeric('purchase_price', 'Purchase price must be a number.')
                  ->numeric('sale_price', 'Sale price must be a number.')
                  ->positive('purchase_price')
                  ->positive('sale_price')
                  ->integer('stock_quantity', 'Stock quantity must be an integer.')
                  ->positive('stock_quantity')
                  ->integer('low_stock_threshold', 'Low stock threshold must be an integer.');

        if (!empty($barcode)) {
            $validator->unique('barcode', 'products', 'barcode', null, 'Barcode already exists.');
        }

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('products.php');
        }

        // Secure file upload
        $imagePath = $this->handleImageUpload();

        $product = new Product();
        $product->setCategoryId($categoryId);
        $product->setSupplierId($supplierId);
        $product->setName($name);
        $product->setSku($sku);
        $product->setBarcode($barcode);
        $product->setDescription($description);
        $product->setPurchasePrice($purchasePrice);
        $product->setSalePrice($salePrice);
        $product->setStockQuantity($stockQuantity);
        $product->setLowStockThreshold($lowStockThreshold);
        $product->setImagePath($imagePath);
        $product->setStatus($status);

        if ($product->save()) {
            SessionManager::setFlash('success', 'Product created successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to create product.');
        }

        Utility::redirect('products.php');
    }

    /**
     * Update Product.
     */
    private function update(): void {
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $product = Product::find($id);

        if (!$product) {
            SessionManager::setFlash('error', 'Product not found.');
            Utility::redirect('products.php');
        }

        $categoryId = (int)($_POST['category_id'] ?? 0);
        $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $barcode = !empty($_POST['barcode']) ? trim($_POST['barcode']) : null;
        $description = trim($_POST['description'] ?? '');
        $purchasePrice = (float)($_POST['purchase_price'] ?? 0.00);
        $salePrice = (float)($_POST['sale_price'] ?? 0.00);
        $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
        $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 5);
        $status = $_POST['status'] ?? 'Active';

        $validator = new Validator($_POST);
        $validator->required('category_id', 'Category is required.')
                  ->required('name', 'Product name is required.')
                  ->required('sku', 'SKU is required.')
                  ->unique('sku', 'products', 'sku', $id, 'SKU already exists.')
                  ->numeric('purchase_price', 'Purchase price must be a number.')
                  ->numeric('sale_price', 'Sale price must be a number.')
                  ->positive('purchase_price')
                  ->positive('sale_price')
                  ->integer('stock_quantity', 'Stock quantity must be an integer.')
                  ->positive('stock_quantity')
                  ->integer('low_stock_threshold', 'Low stock threshold must be an integer.');

        if (!empty($barcode)) {
            $validator->unique('barcode', 'products', 'barcode', $id, 'Barcode already exists.');
        }

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('products.php');
        }

        // Secure file upload
        $newImagePath = $this->handleImageUpload();
        
        $product->setCategoryId($categoryId);
        $product->setSupplierId($supplierId);
        $product->setName($name);
        $product->setSku($sku);
        $product->setBarcode($barcode);
        $product->setDescription($description);
        $product->setPurchasePrice($purchasePrice);
        $product->setSalePrice($salePrice);
        $product->setStockQuantity($stockQuantity);
        $product->setLowStockThreshold($lowStockThreshold);
        $product->setStatus($status);

        if ($newImagePath !== null) {
            // Remove old image if exists
            $oldImg = $product->getImagePath();
            if ($oldImg && file_exists(BASE_DIR . DIRECTORY_SEPARATOR . $oldImg)) {
                @unlink(BASE_DIR . DIRECTORY_SEPARATOR . $oldImg);
            }
            $product->setImagePath($newImagePath);
        }

        if ($product->save()) {
            SessionManager::setFlash('success', 'Product updated successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to update product.');
        }

        Utility::redirect('products.php');
    }

    /**
     * Delete Product (Only Admin can delete).
     */
    private function delete(): void {
        $this->checkRole(['Administrator']);
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $product = Product::find($id);

        if (!$product) {
            $this->jsonResponse(['error' => 'Product not found.'], 404);
        }

        // Check if product is in sale or purchase items to prevent Integrity Constraints violations
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM `sale_items` WHERE `product_id` = :product_id");
        $stmt->bindValue(':product_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $this->jsonResponse(['error' => 'Product is linked to sales transactions. Deactivate product instead.'], 400);
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM `purchase_items` WHERE `product_id` = :product_id");
        $stmt->bindValue(':product_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $this->jsonResponse(['error' => 'Product is linked to supplier purchase orders. Deactivate product instead.'], 400);
        }

        // Delete image first
        $img = $product->getImagePath();
        if ($img && file_exists(BASE_DIR . DIRECTORY_SEPARATOR . $img)) {
            @unlink(BASE_DIR . DIRECTORY_SEPARATOR . $img);
        }

        if ($product->delete()) {
            $this->jsonResponse(['success' => true, 'message' => 'Product deleted successfully.']);
        } else {
            $this->jsonResponse(['error' => 'Could not delete product.'], 500);
        }
    }

    /**
     * Get product info in JSON format.
     */
    private function getProductJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $product = Product::find($id);

        if (!$product) {
            $this->jsonResponse(['error' => 'Product not found.'], 404);
        }

        $this->jsonResponse([
            'id' => $product->getId(),
            'category_id' => $product->getCategoryId(),
            'supplier_id' => $product->getSupplierId(),
            'name' => $product->getName(),
            'sku' => $product->getSku(),
            'barcode' => $product->getBarcode(),
            'description' => $product->getDescription(),
            'purchase_price' => $product->getPurchasePrice(),
            'sale_price' => $product->getSalePrice(),
            'stock_quantity' => $product->getStockQuantity(),
            'low_stock_threshold' => $product->getLowStockThreshold(),
            'image_path' => $product->getImagePath(),
            'status' => $product->getStatus()
        ]);
    }

    /**
     * Search products for POS.
     */
    private function search(): void {
        $term = trim($_GET['query'] ?? '');
        if (strlen($term) < 1) {
            $this->jsonResponse([]);
        }

        // If scanning barcode exactly
        $product = Product::findByBarcode($term);
        if ($product) {
            $this->jsonResponse([[
                'id' => $product->getId(),
                'name' => $product->getName(),
                'sku' => $product->getSku(),
                'barcode' => $product->getBarcode(),
                'sale_price' => $product->getSalePrice(),
                'stock_quantity' => $product->getStockQuantity()
            ]]);
        }

        $products = Product::search($term);
        $results = [];
        foreach ($products as $p) {
            $results[] = [
                'id' => $p->getId(),
                'name' => $p->getName(),
                'sku' => $p->getSku(),
                'barcode' => $p->getBarcode(),
                'sale_price' => $p->getSalePrice(),
                'stock_quantity' => $p->getStockQuantity()
            ];
        }
        $this->jsonResponse($results);
    }

    /**
     * Secure Image Uploading
     */
    private function handleImageUpload(): ?string {
        if (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file = $_FILES['product_image'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

        // 1. Verify File Size
        if ($file['size'] > $maxSize) {
            SessionManager::setFlash('error', 'Image size exceeds maximum limit of 2MB.');
            Utility::redirect('products.php');
        }

        // 2. Verify MIME Type securely
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            SessionManager::setFlash('error', 'Only JPEG, PNG and WEBP image uploads are accepted.');
            Utility::redirect('products.php');
        }

        // 3. Generate unique clean filename
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newFilename = 'prod_' . bin2hex(openssl_random_pseudo_bytes(8)) . '.' . $ext;
        
        $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $newFilename;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            return 'uploads/' . $newFilename;
        }

        return null;
    }
}
