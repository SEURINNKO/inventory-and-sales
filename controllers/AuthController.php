<?php
/**
 * Authentication and Profile Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';

class AuthController extends BaseController {

    public function __construct() {
        parent::__construct();
    }

    /**
     * Process Login Form submission.
     */
    public function handleLogin(): void {
        $this->validateCsrf();

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember_me']);

        $validator = new Validator($_POST);
        $validator->required('username', 'Username is required.')
                  ->required('password', 'Password is required.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('login.php');
        }

        if (Authentication::login($username, $password, $remember)) {
            Utility::redirect('dashboard.php');
        } else {
            SessionManager::setFlash('error', 'Invalid username or password.');
            Utility::redirect('login.php');
        }
    }

    /**
     * Process Profile Update.
     */
    public function handleProfileUpdate(): void {
        Authentication::guard();
        $this->validateCsrf();

        $userId = $this->getUserId();
        $user = User::find($userId);

        if (!$user) {
            SessionManager::setFlash('error', 'User account not found.');
            Utility::redirect('profile.php');
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        $validator = new Validator($_POST);
        $validator->required('full_name', 'Full name is required.')
                  ->required('email', 'Email is required.')
                  ->email('email', 'Invalid email address format.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('profile.php');
        }

        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setPhone($phone);

        if ($user->save()) {
            // Update session display name
            $_SESSION['full_name'] = $fullName;
            SessionManager::setFlash('success', 'Profile updated successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to update profile.');
        }

        Utility::redirect('profile.php');
    }

    /**
     * Process Password Change.
     */
    public function handlePasswordChange(): void {
        Authentication::guard();
        $this->validateCsrf();

        $userId = $this->getUserId();
        $user = User::find($userId);

        if (!$user) {
            SessionManager::setFlash('error', 'User account not found.');
            Utility::redirect('profile.php');
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $validator = new Validator($_POST);
        $validator->required('current_password', 'Current password is required.')
                  ->required('new_password', 'New password is required.')
                  ->minLength('new_password', 6, 'New password must be at least 6 characters.')
                  ->matches('new_password', 'confirm_password', 'New passwords do not match.');

        if (!$validator->isValid()) {
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('profile.php');
        }

        // Verify current password
        if (!password_verify($currentPassword, $user->getPassword())) {
            $validator->addError('current_password', 'Incorrect current password.');
            $_SESSION['errors'] = $validator->getErrors();
            Utility::redirect('profile.php');
        }

        // Hash new password and save
        $user->setPassword(password_hash($newPassword, PASSWORD_BCRYPT));
        
        if ($user->save()) {
            SessionManager::setFlash('success', 'Password changed successfully.');
        } else {
            SessionManager::setFlash('error', 'Unable to change password.');
        }

        Utility::redirect('profile.php');
    }
}
