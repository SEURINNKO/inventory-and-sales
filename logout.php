<?php
/**
 * User Logout Page
 */

declare(strict_types=1);

require_once __DIR__ . '/classes/SessionManager.php';
require_once __DIR__ . '/classes/Authentication.php';
require_once __DIR__ . '/classes/Utility.php';

Authentication::logout();

Utility::redirect('login.php');
