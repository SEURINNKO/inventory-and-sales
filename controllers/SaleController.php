<?php
/**
 * Sales Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Sale.php';
require_once dirname(__DIR__) . '/models/SaleItem.php';
require_once dirname(__DIR__) . '/models/Product.php';
require_once dirname(__DIR__) . '/models/Inventory.php';
require_once dirname(__DIR__) . '/models/Customer.php';

class SaleController extends BaseController {

    public function __construct() {
        parent::__construct();
        Authentication::guard();
    }

    /**
     * Dispatch routing.
     */
    public function handleRequest(): void {
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create':
                $this->create();
                break;
            case 'get':
                $this->getDetailsJson();
                break;
            case 'cancel':
                $this->cancelSale();
                break;
            default:
                break;
        }
    }

    /**
     * Complete POS checkout transaction.
     */
    private function create(): void {
        $this->validateCsrf();

        $customerId = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : 1; // Default to 1 (Walk-in Customer)
        $discountAmount = (float)($_POST['discount_amount'] ?? 0.00);
        $paymentMethod = $_POST['payment_method'] ?? 'Cash';
        $itemsData = $_POST['items'] ?? []; // Array of [product_id, quantity]

        if (empty($itemsData)) {
            $this->jsonResponse(['error' => 'Invoice must contain at least one product.'], 400);
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            // Fetch current tax rate from DB
            $taxRate = (float)DEFAULT_TAX_RATE;
            $stmt = $db->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = 'tax_rate' LIMIT 1");
            $stmt->execute();
            $fetchedTax = $stmt->fetchColumn();
            if ($fetchedTax !== false) {
                $taxRate = (float)$fetchedTax;
            }

            $totalAmount = 0.00;
            $validatedItems = [];

            // 1. Validate Stock Levels and compute items
            foreach ($itemsData as $item) {
                $productId = (int)($item['product_id'] ?? 0);
                $qty = (int)($item['quantity'] ?? 0);

                if ($productId <= 0 || $qty <= 0) {
                    throw new Exception("Invalid quantity for line item.");
                }

                $product = Product::find($productId);
                if (!$product) {
                    throw new Exception("Product ID: {$productId} not found.");
                }

                if ($product->getStatus() !== 'Active') {
                    throw new Exception("Product '{$product->getName()}' is not active and cannot be sold.");
                }

                // Verify stock availability
                if ($product->getStockQuantity() < $qty) {
                    throw new Exception("Insufficient stock for product: '{$product->getName()}'. In stock: {$product->getStockQuantity()}, requested: {$qty}");
                }

                $subtotal = $qty * $product->getSalePrice();
                $totalAmount += $subtotal;

                $validatedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $product->getSalePrice(),
                    'subtotal' => $subtotal
                ];
            }

            // Calculate taxes and discounts
            if ($discountAmount < 0 || $discountAmount > $totalAmount) {
                throw new Exception("Invalid discount amount specified.");
            }

            $taxableAmount = $totalAmount - $discountAmount;
            $taxAmount = ($taxableAmount * $taxRate) / 100;
            $netAmount = $taxableAmount + $taxAmount;

            // 2. Create Sale Header record
            $sale = new Sale();
            $sale->setCustomerId($customerId);
            $sale->setUserId($this->getUserId());
            $sale->setInvoiceNo(Utility::generateTransactionNumber('INV'));
            $sale->setTotalAmount($totalAmount);
            $sale->setDiscountAmount($discountAmount);
            $sale->setTaxAmount($taxAmount);
            $sale->setNetAmount($netAmount);
            $sale->setPaymentMethod($paymentMethod);
            $sale->setStatus('Paid');
            $sale->setSaleDate(date('Y-m-d'));

            if (!$sale->save()) {
                throw new Exception("Failed to write invoice header to DB.");
            }

            $saleId = $sale->getId();

            // 3. Create Sale Items & Decrement Stock
            foreach ($validatedItems as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $qty = $item['quantity'];

                $saleItem = new SaleItem();
                $saleItem->setSaleId($saleId);
                $saleItem->setProductId($product->getId());
                $saleItem->setQuantity($qty);
                $saleItem->setUnitPrice($item['unit_price']);

                if (!$saleItem->save()) {
                    throw new Exception("Failed to save line item.");
                }

                // Decrement inventory stock levels & log adjustment audit
                $reason = "POS sale invoice: " . $sale->getInvoiceNo();
                $success = Inventory::logAdjustment($product->getId(), $this->getUserId(), 'Subtraction', $qty, $reason);
                if (!$success) {
                    throw new Exception("Unable to deduct stock levels for: " . $product->getName());
                }
            }

            $db->commit();
            
            // Return receipt info for printing
            $this->jsonResponse([
                'success' => true,
                'message' => 'Sale transaction processed successfully.',
                'sale_id' => $saleId,
                'invoice_no' => $sale->getInvoiceNo()
            ]);

        } catch (Exception $e) {
            $db->rollBack();
            error_log("POS Checkout transaction failed: " . $e->getMessage());
            $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Refund / Cancel Sale transaction.
     */
    private function cancelSale(): void {
        $this->checkRole(['Administrator']);
        $this->validateCsrf();

        $saleId = (int)($_POST['id'] ?? 0);
        $sale = Sale::find($saleId);

        if (!$sale) {
            $this->jsonResponse(['error' => 'Invoice not found.'], 404);
        }

        if ($sale->getStatus() !== 'Paid') {
            $this->jsonResponse(['error' => 'Only Paid invoices can be cancelled.'], 400);
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            $sale->setStatus('Cancelled');
            if (!$sale->save()) {
                throw new Exception("Failed to cancel sale header.");
            }

            // Restore the inventory stock levels
            $items = $sale->getItems();
            foreach ($items as $item) {
                $reason = "Restored inventory stock from cancelled invoice: " . $sale->getInvoiceNo();
                $success = Inventory::logAdjustment(
                    $item->getProductId(),
                    $this->getUserId(),
                    'Addition',
                    $item->getQuantity(),
                    $reason
                );
                if (!$success) {
                    throw new Exception("Failed to restore stock for product ID: " . $item->getProductId());
                }
            }

            $db->commit();
            $this->jsonResponse(['success' => true, 'message' => 'Sale transaction cancelled. Inventory quantities restored.']);

        } catch (Exception $e) {
            $db->rollBack();
            error_log("POS sale cancellation failed: " . $e->getMessage());
            $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Retrieve transaction details for invoices or printing.
     */
    private function getDetailsJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $sale = Sale::find($id);

        if (!$sale) {
            $this->jsonResponse(['error' => 'Invoice not found.'], 404);
        }

        $items = $sale->getItems();
        $itemsArray = [];

        foreach ($items as $item) {
            $product = Product::find($item->getProductId());
            $itemsArray[] = [
                'id' => $item->getId(),
                'product_name' => $product ? $product->getName() : 'Unknown Product',
                'sku' => $product ? $product->getSku() : 'N/A',
                'barcode' => $product ? $product->getBarcode() : 'N/A',
                'quantity' => $item->getQuantity(),
                'unit_price' => $item->getUnitPrice(),
                'subtotal' => $item->getSubtotal()
            ];
        }

        $customer = Customer::find($sale->getCustomerId() ?? 0);

        $this->jsonResponse([
            'id' => $sale->getId(),
            'invoice_no' => $sale->getInvoiceNo(),
            'customer_name' => $customer ? $customer->getName() : 'Walk-in Customer',
            'sale_date' => $sale->getSaleDate(),
            'payment_method' => $sale->getPaymentMethod(),
            'status' => $sale->getStatus(),
            'total_amount' => $sale->getTotalAmount(),
            'discount_amount' => $sale->getDiscountAmount(),
            'tax_amount' => $sale->getTaxAmount(),
            'net_amount' => $sale->getNetAmount(),
            'items' => $itemsArray
        ]);
    }
}
