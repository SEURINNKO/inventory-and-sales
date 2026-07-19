<?php
/**
 * Category Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/models/Category.php';

class CategoryController extends BaseController {

    public function __construct() {
        parent::__construct();
        // Guard access (Sales Staff can read categories, Admin has full rights)
        Authentication::guard();
    }

    /**
     * Handle CRUD routing.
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
                $this->getCategoryJson();
                break;
            default:
                // Normal routing handled in category page
                break;
        }
    }

    /**
     * Create Category.
     */
    private function create(): void {
        $this->validateCsrf();
        
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Category name is required.')
                  ->unique('name', 'categories', 'name', null, 'Category name already exists.');

        if (!$validator->isValid()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['errors' => $validator->getErrors()], 422);
            } else {
                $_SESSION['errors'] = $validator->getErrors();
                Utility::redirect('categories.php');
            }
        }

        $category = new Category();
        $category->setName($name);
        $category->setDescription($description);

        if ($category->save()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => true, 'message' => 'Category created successfully.', 'category' => [
                    'id' => $category->getId(),
                    'name' => $category->getName()
                ]]);
            } else {
                SessionManager::setFlash('success', 'Category created successfully.');
                Utility::redirect('categories.php');
            }
        } else {
            if ($this->isAjax()) {
                $this->jsonResponse(['error' => 'Could not save category.'], 500);
            } else {
                SessionManager::setFlash('error', 'Unable to create category.');
                Utility::redirect('categories.php');
            }
        }
    }

    /**
     * Update Category.
     */
    private function update(): void {
        $this->validateCsrf();
        
        $id = (int)($_POST['id'] ?? 0);
        $category = Category::find($id);

        if (!$category) {
            $this->jsonResponse(['error' => 'Category not found.'], 404);
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('name', 'Category name is required.')
                  ->unique('name', 'categories', 'name', $id, 'Category name already exists.');

        if (!$validator->isValid()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['errors' => $validator->getErrors()], 422);
            } else {
                $_SESSION['errors'] = $validator->getErrors();
                Utility::redirect('categories.php');
            }
        }

        $category->setName($name);
        $category->setDescription($description);

        if ($category->save()) {
            if ($this->isAjax()) {
                $this->jsonResponse(['success' => true, 'message' => 'Category updated successfully.']);
            } else {
                SessionManager::setFlash('success', 'Category updated successfully.');
                Utility::redirect('categories.php');
            }
        } else {
            if ($this->isAjax()) {
                $this->jsonResponse(['error' => 'Could not update category.'], 500);
            } else {
                SessionManager::setFlash('error', 'Unable to update category.');
                Utility::redirect('categories.php');
            }
        }
    }

    /**
     * Delete Category (Only Administrator can delete).
     */
    private function delete(): void {
        $this->checkRole(['Administrator']);
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $category = Category::find($id);

        if (!$category) {
            $this->jsonResponse(['error' => 'Category not found.'], 404);
        }

        // Check if products exist in category to prevent foreign key exception
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM `products` WHERE `category_id` = :category_id");
        $stmt->bindValue(':category_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            $this->jsonResponse(['error' => 'Category contains active products. Delete or move products first.'], 400);
        }

        if ($category->delete()) {
            $this->jsonResponse(['success' => true, 'message' => 'Category deleted successfully.']);
        } else {
            $this->jsonResponse(['error' => 'Could not delete category.'], 500);
        }
    }

    /**
     * Get Category Details as JSON.
     */
    private function getCategoryJson(): void {
        $id = (int)($_GET['id'] ?? 0);
        $category = Category::find($id);

        if (!$category) {
            $this->jsonResponse(['error' => 'Category not found.'], 404);
        }

        $this->jsonResponse([
            'id' => $category->getId(),
            'name' => $category->getName(),
            'description' => $category->getDescription()
        ]);
    }

    /**
     * Helper to detect AJAX request.
     */
    private function isAjax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
    }
}
