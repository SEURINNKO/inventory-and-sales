<?php
/**
 * Root Router Page
 */

declare(strict_types=1);

require_once __DIR__ . '/classes/SessionManager.php';
require_once __DIR__ . '/classes/Authentication.php';
require_once __DIR__ . '/classes/Utility.php';

SessionManager::start();

if (Authentication::check()) {
    Utility::redirect('dashboard.php');
} else {
    Utility::redirect('login.php');
}
