<?php
/**
 * User Activity Status API
 * Returns online/offline status for all users based on session activity
 */

require_once __DIR__ . '/../autoloader.php';

use App\Services\Auth;
use App\Core\Response;
use App\Core\Database;

Response::setCorsHeaders();

// Check authentication
$auth = Auth::getInstance();
if (!$auth->check()) {
    Response::error('Unauthorized', 'AUTH_ERROR', 401);
}

// Only admins and managers can check user activity status
$currentUser = $auth->user();
if (!in_array($currentUser['role'], ['admin', 'manager'])) {
    Response::error('Insufficient permissions', 'PERMISSION_ERROR', 403);
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Get all active users with their online status and last seen time
    $stmt = $db->prepare("
        SELECT 
            id,
            is_online,
            last_seen,
            TIMESTAMPDIFF(SECOND, last_seen, NOW()) as seconds_since_seen
        FROM admin_users 
        WHERE is_active = 1
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $userStatuses = [];
    $onlineThreshold = 5 * 60; // 5 minutes in seconds
    
    // Check each user's status
    foreach ($users as $user) {
        $userId = $user['id'];
        $isOnline = (int)$user['is_online'];
        $secondsSinceSeen = (int)($user['seconds_since_seen'] ?? 99999);
        
        // User is online if:
        // 1. is_online = 1 AND last_seen within threshold
        // OR just trust is_online flag (set on login/logout)
        if ($isOnline === 1 && $secondsSinceSeen <= $onlineThreshold) {
            $userStatuses[$userId] = 'online';
        } else {
            $userStatuses[$userId] = 'offline';
        }
    }
    
    Response::json([
        'success' => true,
        'data' => [
            'user_statuses' => $userStatuses,
            'online_threshold' => $onlineThreshold,
            'checked_at' => date('Y-m-d H:i:s')
        ]
    ]);
    
} catch (Exception $e) {
    error_log('[User Activity Status API] Error: ' . $e->getMessage());
    Response::error('Failed to fetch user activity status', 'SERVER_ERROR', 500);
}
