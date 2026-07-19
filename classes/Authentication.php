<?php
/**
 * Authentication Service Class
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/SessionManager.php';
require_once __DIR__ . '/Encryption.php';
require_once dirname(__DIR__) . '/models/User.php';

class Authentication {
    
    /**
     * Authenticate user credentials.
     *
     * @param string $username
     * @param string $password
     * @param bool $rememberMe
     * @return bool True if successful, false otherwise
     */
    public static function login(string $username, string $password, bool $rememberMe = false): bool {
        SessionManager::start();
        $db = Database::getInstance()->getConnection();

        // 1. Fetch user by username
        $stmt = $db->prepare("SELECT * FROM `users` WHERE `username` = :username LIMIT 1");
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $userData = $stmt->fetch();

        if (!$userData) {
            return false;
        }

        // 2. Validate user status
        if ($userData['status'] !== 'Active') {
            return false;
        }

        // 3. Verify bcrypt password
        if (!password_verify($password, $userData['password'])) {
            return false;
        }

        // 4. Set Session variables
        SessionManager::regenerate();
        $_SESSION['user_id'] = (int)$userData['id'];
        $_SESSION['username'] = $userData['username'];
        $_SESSION['role'] = $userData['role'];
        $_SESSION['full_name'] = Encryption::decrypt($userData['full_name']);

        // 5. Handle "Remember Me"
        if ($rememberMe) {
            $token = bin2hex(openssl_random_pseudo_bytes(32));
            
            // Hash the token before storing it in DB (increases security if database is compromised)
            $tokenHash = hash('sha256', $token);
            
            $stmt = $db->prepare("UPDATE `users` SET `remember_token` = :token WHERE `id` = :id");
            $stmt->bindValue(':token', $tokenHash);
            $stmt->bindValue(':id', $userData['id'], PDO::PARAM_INT);
            $stmt->execute();

            // Set cookie: user_id | token
            $cookieValue = $userData['id'] . ':' . $token;
            setcookie(
                'remember_me',
                $cookieValue,
                time() + COOKIE_EXPIRE,
                '/',
                '',
                isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                true // HttpOnly
            );
        }

        return true;
    }

    /**
     * Terminate user session and remove remember cookies.
     */
    public static function logout(): void {
        SessionManager::start();
        $db = Database::getInstance()->getConnection();

        if (isset($_SESSION['user_id'])) {
            // Clear remember token from DB
            $stmt = $db->prepare("UPDATE `users` SET `remember_token` = NULL WHERE `id` = :id");
            $stmt->bindValue(':id', $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->execute();
        }

        // Remove remember cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, '/');
        }

        SessionManager::destroy();
    }

    /**
     * Check if a user is currently logged in.
     *
     * @return bool
     */
    public static function check(): bool {
        SessionManager::start();
        if (isset($_SESSION['user_id'])) {
            return true;
        }

        // Try remember me cookie if session doesn't exist
        return self::checkRememberMe();
    }

    /**
     * Check remember me cookie and restore session.
     *
     * @return bool
     */
    private static function checkRememberMe(): bool {
        if (empty($_COOKIE['remember_me'])) {
            return false;
        }

        $parts = explode(':', $_COOKIE['remember_me']);
        if (count($parts) !== 2) {
            return false;
        }

        $userId = (int)$parts[0];
        $token = $parts[1];

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `users` WHERE `id` = :id AND `status` = 'Active' LIMIT 1");
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $userData = $stmt->fetch();

        if ($userData && !empty($userData['remember_token'])) {
            $tokenHash = hash('sha256', $token);
            if (hash_equals($userData['remember_token'], $tokenHash)) {
                // Success! Re-establish session
                SessionManager::regenerate();
                $_SESSION['user_id'] = (int)$userData['id'];
                $_SESSION['username'] = $userData['username'];
                $_SESSION['role'] = $userData['role'];
                $_SESSION['full_name'] = Encryption::decrypt($userData['full_name']);
                return true;
            }
        }

        // Token invalid, delete cookie
        setcookie('remember_me', '', time() - 3600, '/');
        return false;
    }

    /**
     * Guard routes. Required logged in session and optional role validation.
     *
     * @param array $allowedRoles Array of roles permitted (e.g. ['Administrator'])
     */
    public static function guard(array $allowedRoles = []): void {
        if (!self::check()) {
            header("Location: login.php");
            exit;
        }

        if (!empty($allowedRoles)) {
            $userRole = $_SESSION['role'] ?? '';
            if (!in_array($userRole, $allowedRoles, true)) {
                // User is authenticated but unauthorized for this route
                header("Location: dashboard.php?error=unauthorized");
                exit;
            }
        }
    }
}
