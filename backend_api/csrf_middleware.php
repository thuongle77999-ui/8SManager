<?php
/**
 * CSRF Protection Middleware
 * Include this file in API endpoints that modify data
 * 
 * Usage:
 * require_once __DIR__ . '/csrf_middleware.php';
 */

// Only check for state-changing methods
if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE', 'PATCH'])) {
    
    // Get CSRF token from various sources
    $token = null;
    
    // 1. Check HTTP header (for AJAX requests)
    if (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
    }
    // 2. Check POST data
    elseif (isset($_POST['csrf_token'])) {
        $token = $_POST['csrf_token'];
    }
    // 3. Check GET parameter (least preferred)
    elseif (isset($_GET['csrf_token'])) {
        $token = $_GET['csrf_token'];
    }
    
    // Validate token
    if (!$token) {
        http_response_code(403);
        header('Content-Type: application/json');
        die(json_encode([
            'success' => false,
            'message' => 'CSRF token missing'
        ]));
    }
    
    // Load CSRF validator
    require_once __DIR__ . '/../autoloader.php';
    
    try {
        $csrf = new \App\Core\CSRF();
        
        if (!$csrf->validateToken($token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            die(json_encode([
                'success' => false,
                'message' => 'Invalid CSRF token'
            ]));
        }
    } catch (Exception $e) {
        // Log error but don't expose details
        error_log("CSRF validation error: " . $e->getMessage());
        
        http_response_code(500);
        header('Content-Type: application/json');
        die(json_encode([
            'success' => false,
            'message' => 'Security validation failed'
        ]));
    }
}
?>
