<?php
/**
 * Admin Authentication Check
 * Include this at the top of protected admin pages
 */

// Load security headers first
require_once __DIR__ . '/security_headers.php';

require_once __DIR__ . '/../../autoloader.php';

use App\Services\Auth;
use App\Services\Permission;
use App\Core\CSRF;

// Session timeout configuration
// Load both inactivity and absolute timeout from CMS settings
$sessionTimeoutMinutes = 30; // Default: 30 minutes
$absoluteTimeoutMinutes = 120; // Default: 2 hours

try {
    $db = \App\Core\Database::getInstance();
    
    // Load inactivity timeout
    $timeoutSetting = $db->fetchAll(
        "SELECT content_value FROM content_pages WHERE section_key = 'security_session_timeout' LIMIT 1"
    );
    if (!empty($timeoutSetting) && isset($timeoutSetting[0]['content_value'])) {
        $sessionTimeoutMinutes = (int)$timeoutSetting[0]['content_value'];
        if ($sessionTimeoutMinutes < 1) $sessionTimeoutMinutes = 1;
        if ($sessionTimeoutMinutes > 1440) $sessionTimeoutMinutes = 1440;
    }
    
    // Load absolute timeout
    $absoluteSetting = $db->fetchAll(
        "SELECT content_value FROM content_pages WHERE section_key = 'security_absolute_timeout' LIMIT 1"
    );
    if (!empty($absoluteSetting) && isset($absoluteSetting[0]['content_value'])) {
        $absoluteTimeoutMinutes = (int)$absoluteSetting[0]['content_value'];
        if ($absoluteTimeoutMinutes < 5) $absoluteTimeoutMinutes = 5;
        if ($absoluteTimeoutMinutes > 1440) $absoluteTimeoutMinutes = 1440;
    }
} catch (Exception $e) {
    error_log("Error loading session timeout settings: " . $e->getMessage());
}

define('SESSION_TIMEOUT', $sessionTimeoutMinutes * 60);
define('ABSOLUTE_TIMEOUT', $absoluteTimeoutMinutes * 60);

$auth = Auth::getInstance();
$permission = Permission::getInstance();
$csrf = new CSRF();

// Initialize login_time if not set (first login)
if (!isset($_SESSION['login_time'])) {
    $_SESSION['login_time'] = time();
}

// Initialize last_activity if not set
if (!isset($_SESSION['last_activity'])) {
    $_SESSION['last_activity'] = time();
}

// Check inactivity timeout
if (isset($_SESSION['last_activity'])) {
    $inactive_time = time() - $_SESSION['last_activity'];
    
    if ($inactive_time > SESSION_TIMEOUT) {
        $auth->logout();
        header('Location: index.php?expired=1&reason=inactivity');
        exit;
    }
}

// Check absolute timeout (session lifetime since login)
if (isset($_SESSION['login_time'])) {
    $session_lifetime = time() - $_SESSION['login_time'];
    
    if ($session_lifetime > ABSOLUTE_TIMEOUT) {
        $auth->logout();
        header('Location: index.php?expired=1&reason=absolute');
        exit;
    }
}

// NOTE: Do NOT update last_activity here!
// It should only be updated via session_activity.php API when user is actually active

// Check authentication
$auth->requireAuth('index.php');

// Verify session token (single session login)
if (!$auth->verifySessionToken()) {
    // Session token invalid - user logged in from another device
    $auth->logout();
    header('Location: index.php?kicked=1');
    exit;
}

// Get current user
$currentUser = $auth->user();
$csrfToken = $csrf->getToken();
$userRole = $currentUser['role'] ?? 'user';

// Permission helper variables for views
$canManageUsers = $permission->canManageUsers($userRole);
$canManageCMS = $permission->canManageCMS($userRole);
$canManageContentBlocks = $permission->canManageContentBlocks($userRole);
$canAccessSettings = $permission->canAccessSettings($userRole);
$canViewAllReports = $permission->canViewAllReports($userRole);
$canViewAllLogs = $permission->canViewAllLogs($userRole);
$canExportData = $permission->canExportData($userRole);
$isAdmin = $userRole === 'admin';
$isManager = $userRole === 'manager';

