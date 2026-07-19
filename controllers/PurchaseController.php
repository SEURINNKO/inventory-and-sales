<?php
/**
 * Purchase Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Purchase.php';
require_once dirname(__DIR__) . '/models/PurchaseItem.php';
require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Inventory.php';

class PurchaseController extends BaseController {

    public function __construct() {
        parent::__construct();
        Authentication::guard();
    }

    /**
     * Dispatch action.
     */
    public function handleRequest(): void {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $this->create();
                break;
            case 'update_status':
                $this->updateStatus();
                break;
            case 'get':
                $this->getDetailsJson();
                break;
            default:
                break;
        }
    }

    /**
     * Create a Purchase order.
     */
    private function create(): void {
        $this->validateCsrf();

        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $purchaseDate = $_POST['purchase_date'] ?? date('Y-m-d');
        $status = $_POST['status'] ?? 'Pending';
        $itemsData = $_POST['items'] ?? []; // Array of [product_id, quantity, unit_price]

        if ($supplierId <= 0 || empty($itemsData)) {
            $this->jsonResponse(['error' => 'Supplier and at least one item are required.'], 400);
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            // 1. Create Purchase Header
            $purchase = new Purchase();
            $purchase->setSupplierId($supplierId);
            $purchase->setUserId($this->getUserId());
            $purchase->setPurchaseNo(Utility::generateTransactionNumber('PO'));
            $purchase->setPurchaseDate($purchaseDate);
            $purchase->setStatus($status);
            $purchase->setTotalAmount(0.00); // Temporary

            if (!$purchase->save()) {
                throw new Exception("Unable to save purchase header.");
            }

            $purchaseId = $purchase->getId();
            $totalAmount = 0.00;

            // 2. Add Line Items
            foreach ($itemsData as $item) {
                $productId = (int)($item['product_id'] ?? 0);
                $qty = (int)($item['quantity'] ?? 0);
                $price = (float)($item['unit_price'] ?? 0.00);

                if ($productId <= 0 || $qty <= 0 || $price < 0) {
                    throw new Exception("Invalid line item parameters.");
                }

                $subtotal = $qty * $price;
                $totalAmount += $subtotal;

                $purchaseItem = new PurchaseItem();
                $purchaseItem->setPurchaseId($purchaseId);
                $purchaseItem->setProductId($productId);
                $purchaseItem->setQuantity($qty);
                $purchaseItem->setUnitPrice($price);
                
                if (!$purchaseItem->save()) {
                    throw new Exception("Unable to save purchase item.");
                }

                // 3. Auto stock update if status is 'Received'
                if ($status === 'Received') {
                    $reason = "Supplier purchase order: " . $purchase->getPurchaseNo();
                    $success = Inventory::logAdjustment($productId, $this->getUserId(), 'Addition', $qty, $reason);
                    if (!$success) {
                        throw new Exception("Failed to increment inventory stock level.");
                    }
                }
            }

            // 4. Update Header Total Amount
            $purchase->setTotalAmount($totalAmount);
            $purchase->save();

            $db->commit();
            $this->jsonResponse(['success' => true, 'message' => 'Purchase order recorded successfully.']);

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Purchase order creation failed: " . $e->getMessage());
            $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update Status of Purchase (e.g. Receive Pending items).
     */
    private function updateStatus(): void {
        $this->validateCsrf();

        $purchaseId = (int)($_POST['id'] ?? 0);
        $newStatus = $_POST['status'] ?? ''; // 'Received', 'Cancelled'

        $purchase = Purchase::find($purchaseId);
        if (!$purchase) {
            $this->jsonResponse(['error' => 'Purchase order not found.'], 404);
        }

        // Verify state transition is legal (cannot change Cancelled or Received orders)
        if ($purchase->getStatus() !== 'Pending') {
            $this->jsonResponse(['error' => 'Only Pending purchase orders status can be updated.'], 400);
        }

        if (!in_array($newStatus, ['Received', 'Cancelled'], true)) {
            $this->jsonResponse(['error' => 'Invalid status transition target.'], 400);
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $purchase->setStatus($newStatus);
            if (!$purchase->save()) {
                throw new Exception("Failed to update status.");
            }

            // If receiving items, update inventory stock
            if ($newStatus === 'Received') {
                $items = $purchase->getItems();
                foreach ($items as $item) {
                    $reason = "Supplier purchase order received: " . $purchase->getPurchaseNo();
                    $success = Inventory::logAdjustment(
                        $item->getProductId(), 
                        $this->getUserId(), 
                        'Addition', 
                        $item->getQuantity(), 
                        $reason
                    );
                    if (!$success) {
                        throw new Exception("Failed to update stock quantity for product ID: " . $item->getProductId());
                    }
                }
            }

            $db->commit();
            $this->jsonResponse(['success' => true, 'message' => "Purchase order marked as {$newStatus} successfully."]);

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Purchase status update failed: " . $e->getMessage());
            $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Retrieve details of a purchase order.
     */
    private function getDetailsJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $purchase = Purchase::find($id);

        if (!$purchase) {
            $this->jsonResponse(['error' => 'Purchase order not found.'], 404);
        }

        $items = $purchase->getItems();
        $itemsArray = [];
        
        foreach ($items as $item) {
            $product = Product::find($item->getProductId());
            $itemsArray[] = [
                'id' => $item->getId(),
                'product_name' => $product ? $product->getName() : 'Unknown Product',
                'sku' => $product ? $product->getSku() : 'N/A',
                'quantity' => $item->getQuantity(),
                'unit_price' => $item->getUnitPrice(),
                'subtotal' => $item->getSubtotal()
            ];
        }

        // Fetch supplier name
        $supplier = Supplier::find($purchase->getSupplierId());

        $this->jsonResponse([
            'id' => $purchase->getId(),
            'purchase_no' => $purchase->getPurchaseNo(),
            'supplier_name' => $supplier ? $supplier->getName() : 'Unknown Supplier',
            'purchase_date' => $purchase->getPurchaseDate(),
            'status' => $purchase->getStatus(),
            'total_amount' => $purchase->getTotalAmount(),
            'items' => $itemsArray
        ]);
    }
}
