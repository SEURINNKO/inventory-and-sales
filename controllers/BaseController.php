<?php
/**
 * Abstract Base Controller Class
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/SessionManager.php';
require_once dirname(__DIR__) . '/classes/Validator.php';
require_once dirname(__DIR__) . '/classes/Utility.php';
require_once dirname(__DIR__) . '/classes/Authentication.php';

abstract class BaseController {
    
    public function __construct() {
        // Enforce secure session initialization
        SessionManager::start();
    }

    /**
     * Check CSRF Token from request, die/exit if invalid.
     */
    protected function validateCsrf(): void {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!SessionManager::verifyCsrfToken($token)) {
            $this->jsonResponse(['error' => 'Security check failed. Invalid CSRF token.'], 403);
            exit;
        }
    }

    /**
     * Helper to render clean JSON output.
     */
    protected function jsonResponse(array $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    /**
     * Validate that user matches specific role.
     */
    protected function checkRole(array $allowedRoles): void {
        if (!Authentication::check()) {
            $this->jsonResponse(['error' => 'Unauthenticated'], 401);
            exit;
        }
        
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            $this->jsonResponse(['error' => 'Unauthorized action.'], 403);
            exit;
        }
    }

    /**
     * Sanitize values from array or query arrays.
     */
    protected function sanitizeArray(array $data): array {
        $sanitized = [];
        foreach ($data as $key => $val) {
            if (is_array($val)) {
                $sanitized[$key] = $this->sanitizeArray($val);
            } else {
                $sanitized[$key] = Validator::sanitize((string)$val);
            }
        }
        return $sanitized;
    }

    /**
     * Fetch user ID currently logged in.
     */
    protected function getUserId(): int {
        return (int)($_SESSION['user_id'] ?? 0);
    }
}
