<?php
/**
 * Session Activity Update API
 * Updates last activity timestamp to extend session
 */

require_once __DIR__ . '/../autoloader.php';

use App\Services\Auth;
use App\Core\Response;
use App\Core\Session;

Response::setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 'METHOD_ERROR', 405);
}

$auth = Auth::getInstance();
$session = Session::getInstance();

// Check if authenticated
if (!$auth->check()) {
    Response::error('Not authenticated', 'AUTH_ERROR', 401);
}

// Update last activity timestamp - use SAME key as auth_check.php
$_SESSION['last_activity'] = time();

// Also update database for online status tracking
try {
    $userId = $session->getUserId();
    if ($userId) {
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE admin_users SET last_seen = NOW(), is_online = 1, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }
} catch (Exception $e) {
    // Log but don't fail - session update is more critical
    error_log('[Session Activity] Failed to update DB: ' . $e->getMessage());
}

Response::json([
    'success' => true,
    'message' => 'Activity updated',
    'data' => ['lastActivity' => time()]
]);

