<?php
/**
 * Session and Security Manager
 */

declare(strict_types=1);

class SessionManager {

    /**
     * Start a secure session.
     */
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            require_once dirname(__DIR__) . '/config/config.php';

            // Set secure session cookie parameters
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => 0, // Session cookie, dies when browser closes
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'httponly' => true,
                'samesite' => 'Strict'
            ]);

            session_start();
        }

        // Detect session hijacking
        self::validateSessionFingerprint();
    }

    /**
     * Terminate the session completely.
     */
    public static function destroy(): void {
        self::start();
        
        // Clear all session variables
        $_SESSION = [];

        // Delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destroy session data
        session_destroy();
    }

    /**
     * Regenerate session ID to prevent Session Fixation.
     */
    public static function regenerate(): void {
        self::start();
        session_regenerate_id(true);
        self::setFingerprint();
    }

    /**
     * Set session fingerprint for hijacking prevention.
     */
    private static function setFingerprint(): void {
        $_SESSION['fingerprint'] = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') . 
            self::getClientIp()
        );
    }

    /**
     * Validate current session fingerprint.
     */
    private static function validateSessionFingerprint(): void {
        if (!isset($_SESSION['fingerprint'])) {
            self::setFingerprint();
            return;
        }

        $currentFingerprint = md5(
            ($_SERVER['HTTP_USER_AGENT'] ?? '') . 
            self::getClientIp()
        );

        if ($_SESSION['fingerprint'] !== $currentFingerprint) {
            // Fingerprint mismatch! Destroy immediately for security.
            self::destroy();
            header("Location: login.php?error=session_expired");
            exit;
        }
    }

    /**
     * Get client IP address, handling proxy headers securely.
     */
    private static function getClientIp(): string {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Extract the first IP in the list
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Generate a CSRF token and store it in session.
     *
     * @return string
     */
    public static function generateCsrfToken(): string {
        self::start();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify a submitted CSRF token.
     *
     * @param string|null $token
     * @return bool
     */
    public static function verifyCsrfToken(?string $token): bool {
        self::start();
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Set a flash message in session.
     */
    public static function setFlash(string $key, string $message): void {
        self::start();
        $_SESSION['flash'][$key] = $message;
    }

    /**
     * Get and clear flash message.
     */
    public static function getFlash(string $key): ?string {
        self::start();
        if (isset($_SESSION['flash'][$key])) {
            $message = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $message;
        }
        return null;
    }
}
