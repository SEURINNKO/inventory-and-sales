<?php
/**
 * Supplier Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Supplier.php';

class SupplierController extends BaseController {

    public function __construct() {
        parent::__construct();
        Authentication::guard();
    }

    /**
     * Dispatch actions.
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
                $this->getSupplierJson();
                break;
            default:
                break;
        }
    }

    /**
     * Create Supplier.
     */
    private function create(): void {
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $contactName = trim($_POST['contact_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Supplier name is required.')
                  ->unique('name', 'suppliers', 'name', null, 'Supplier name already exists.')
                  ->required('contact_name', 'Contact name is required.')
                  ->required('email', 'Email is required.')
                  ->email('email', 'Invalid email address format.')
                  ->required('phone', 'Phone is required.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('suppliers.php');
        }

        $supplier = new Supplier();
        $supplier->setName($name);
        $supplier->setContactName($contactName);
        $supplier->setEmail($email);
        $supplier->setPhone($phone);
        $supplier->setAddress($address);

        if ($supplier->save()) {
            SessionManager::setFlash('success', 'Supplier created successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to create supplier.');
        }

        Utility::redirect('suppliers.php');
    }

    /**
     * Update Supplier.
     */
    private function update(): void {
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $supplier = Supplier::find($id);

        if (!$supplier) {
            SessionManager::setFlash('error', 'Supplier not found.');
            Utility::redirect('suppliers.php');
        }

        $name = trim($_POST['name'] ?? '');
        $contactName = trim($_POST['contact_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Supplier name is required.')
                  ->unique('name', 'suppliers', 'name', $id, 'Supplier name already exists.')
                  ->required('contact_name', 'Contact name is required.')
                  ->required('email', 'Email is required.')
                  ->email('email', 'Invalid email address format.')
                  ->required('phone', 'Phone is required.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('suppliers.php');
        }

        $supplier->setName($name);
        $supplier->setContactName($contactName);
        $supplier->setEmail($email);
        $supplier->setPhone($phone);
        $supplier->setAddress($address);

        if ($supplier->save()) {
            SessionManager::setFlash('success', 'Supplier updated successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to update supplier.');
        }

        Utility::redirect('suppliers.php');
    }

    /**
     * Delete Supplier (Admin only).
     */
    private function delete(): void {
        $this->checkRole(['Administrator']);
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $supplier = Supplier::find($id);

        if (!$supplier) {
            $this->jsonResponse(['error' => 'Supplier not found.'], 404);
        }

        // Check if supplier is linked to purchases or products
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM `purchases` WHERE `supplier_id` = :supplier_id");
        $stmt->bindValue(':supplier_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $this->jsonResponse(['error' => 'Supplier has associated purchase transactions. Deletion not allowed.'], 400);
        }

        if ($supplier->delete()) {
            $this->jsonResponse(['success' => true, 'message' => 'Supplier deleted successfully.']);
        } else {
            $this->jsonResponse(['error' => 'Could not delete supplier.'], 500);
        }
    }

    /**
     * Get supplier details JSON.
     */
    private function getSupplierJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $supplier = Supplier::find($id);

        if (!$supplier) {
            $this->jsonResponse(['error' => 'Supplier not found.'], 404);
        }

        $this->jsonResponse([
            'id' => $supplier->getId(),
            'name' => $supplier->getName(),
            'contact_name' => $supplier->getContactName(),
            'email' => $supplier->getEmail(),
            'phone' => $supplier->getPhone(),
            'address' => $supplier->getAddress()
        ]);
    }
}
