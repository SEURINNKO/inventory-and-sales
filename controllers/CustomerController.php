<?php
/**
 * Customer Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Customer.php';

class CustomerController extends BaseController {

    public function __construct() {
        parent::__construct();
        Authentication::guard();
    }

    /**
     * Route dispatcher.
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
                $this->getCustomerJson();
                break;
            default:
                break;
        }
    }

    /**
     * Create Customer.
     */
    private function create(): void {
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Customer name is required.');
        if (!empty($email)) {
            $validator->email('email', 'Invalid email address format.');
        }

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('customers.php');
        }

        $customer = new Customer();
        $customer->setName($name);
        $customer->setEmail($email);
        $customer->setPhone($phone);
        $customer->setAddress($address);

        if ($customer->save()) {
            SessionManager::setFlash('success', 'Customer created successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to create customer.');
        }

        Utility::redirect('customers.php');
    }

    /**
     * Update Customer.
     */
    private function update(): void {
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $customer = Customer::find($id);

        if (!$customer) {
            SessionManager::setFlash('error', 'Customer not found.');
            Utility::redirect('customers.php');
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Customer name is required.');
        if (!empty($email)) {
            $validator->email('email', 'Invalid email address format.');
        }

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('customers.php');
        }

        $customer->setName($name);
        $customer->setEmail($email);
        $customer->setPhone($phone);
        $customer->setAddress($address);

        if ($customer->save()) {
            SessionManager::setFlash('success', 'Customer updated successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to update customer.');
        }

        Utility::redirect('customers.php');
    }

    /**
     * Delete Customer (Admin only).
     */
    private function delete(): void {
        $this->checkRole(['Administrator']);
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $customer = Customer::find($id);

        if (!$customer) {
            $this->jsonResponse(['error' => 'Customer not found.'], 404);
        }

        // Avoid deleting Walk-in customer (ID 1)
        if ($id === 1) {
            $this->jsonResponse(['error' => 'Cannot delete default Walk-in Customer.'], 400);
        }

        // Check if customer is linked to sales
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM `sales` WHERE `customer_id` = :customer_id");
        $stmt->bindValue(':customer_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $this->jsonResponse(['error' => 'Customer has sales history records. Deletion not allowed.'], 400);
        }

        if ($customer->delete()) {
            $this->jsonResponse(['success' => true, 'message' => 'Customer deleted successfully.']);
        } else {
            $this->jsonResponse(['error' => 'Could not delete customer.'], 500);
        }
    }

    /**
     * Get Customer JSON.
     */
    private function getCustomerJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $customer = Customer::find($id);

        if (!$customer) {
            $this->jsonResponse(['error' => 'Customer not found.'], 404);
        }

        $this->jsonResponse([
            'id' => $customer->getId(),
            'name' => $customer->getName(),
            'email' => $customer->getEmail(),
            'phone' => $customer->getPhone(),
            'address' => $customer->getAddress()
        ]);
    }
}
