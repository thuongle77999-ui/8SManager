<?php
/**
 * Session Check API
 * Returns session status and time remaining
 */

require_once __DIR__ . '/../autoloader.php';

use App\Services\Auth;
use App\Core\Response;
use App\Core\Session;

Response::setCorsHeaders();

$auth = Auth::getInstance();
$session = Session::getInstance();

// Check if authenticated
if (!$auth->check()) {
    Response::json([
        'authenticated' => false,
        'message' => 'Session đã hết hạn'
    ]);
    exit;
}

// Load inactivity session timeout from CMS settings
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

$inactivityLifetime = $sessionTimeoutMinutes * 60; // Convert to seconds
$absoluteLifetime = $absoluteTimeoutMinutes * 60; // Convert to seconds

// Get or initialize last_activity
$lastActivity = $_SESSION['last_activity'] ?? null;
if ($lastActivity === null) {
    $lastActivity = time();
    $_SESSION['last_activity'] = $lastActivity;
}

// Get or initialize login_time (set when user first logs in)
$loginTime = $_SESSION['login_time'] ?? null;
if ($loginTime === null) {
    $loginTime = time();
    $_SESSION['login_time'] = $loginTime;
}

// Calculate time remaining for both timeout types
$inactivityTimeRemaining = $inactivityLifetime - (time() - $lastActivity);
$absoluteTimeRemaining = $absoluteLifetime - (time() - $loginTime);

// Check if either timeout has expired
$expiredType = null;
if ($inactivityTimeRemaining <= 0) {
    $expiredType = 'inactivity';
} elseif ($absoluteTimeRemaining <= 0) {
    $expiredType = 'absolute';
}

if ($expiredType !== null) {
    error_log("[Session Check] Session expired ({$expiredType}). Inactivity: {$inactivityTimeRemaining}s, Absolute: {$absoluteTimeRemaining}s");
    
    // Destroy session
    $auth->logout();
    session_unset();
    session_destroy();
    
    // Return unauthenticated status
    Response::json([
        'authenticated' => false,
        'message' => $expiredType === 'inactivity' 
            ? 'Session đã hết hạn do không hoạt động' 
            : 'Session đã hết hạn theo giới hạn thời gian',
        'expiredType' => $expiredType,
        'timeRemaining' => 0,
        'absoluteTimeRemaining' => 0
    ]);
    exit;
}

// Session is still valid - return both time remaining values
Response::json([
    'authenticated' => true,
    'timeRemaining' => $inactivityTimeRemaining,
    'absoluteTimeRemaining' => $absoluteTimeRemaining,
    'warningThreshold' => 5 * 60, // 5 minutes warning
    'lastActivity' => $lastActivity,
    'loginTime' => $loginTime,
    'currentTime' => time(),
    'sessionTimeout' => $inactivityLifetime,
    'absoluteTimeout' => $absoluteLifetime
]);

