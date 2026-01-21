<?php
/**
 * Rate Limiter
 * Simple file-based rate limiting to prevent brute force attacks
 */

namespace App\Core;

class RateLimiter {
    private $storageDir;
    private $maxAttempts;
    private $windowSeconds;
    
    public function __construct($maxAttempts = 5, $windowSeconds = 300) {
        $this->storageDir = __DIR__ . '/../../storage/rate_limits';
        $this->maxAttempts = $maxAttempts;
        $this->windowSeconds = $windowSeconds;
        
        // Create storage directory if it doesn't exist
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }
    
    /**
     * Check if request is allowed
     * 
     * @param string $identifier Unique identifier (IP, username, etc.)
     * @return array ['allowed' => bool, 'remaining' => int, 'reset_at' => int]
     */
    public function check($identifier) {
        $file = $this->getFile($identifier);
        $now = time();
        
        // Read existing data
        $data = $this->readData($file);
        
        // Clean old attempts
        $data['attempts'] = array_filter($data['attempts'], function($timestamp) use ($now) {
            return $timestamp > ($now - $this->windowSeconds);
        });
        
        // Check if limit exceeded
        $attemptCount = count($data['attempts']);
        $allowed = $attemptCount < $this->maxAttempts;
        
        $resetAt = $attemptCount > 0 
            ? min($data['attempts']) + $this->windowSeconds 
            : $now + $this->windowSeconds;
        
        return [
            'allowed' => $allowed,
            'remaining' => max(0, $this->maxAttempts - $attemptCount),
            'reset_at' => $resetAt,
            'retry_after' => $allowed ? 0 : ($resetAt - $now)
        ];
    }
    
    /**
     * Record an attempt
     */
    public function hit($identifier) {
        $file = $this->getFile($identifier);
        $data = $this->readData($file);
        
        $data['attempts'][] = time();
        
        // Keep only recent attempts
        $now = time();
        $data['attempts'] = array_filter($data['attempts'], function($timestamp) use ($now) {
            return $timestamp > ($now - $this->windowSeconds);
        });
        
        $this->writeData($file, $data);
    }
    
    /**
     * Clear attempts for identifier
     */
    public function clear($identifier) {
        $file = $this->getFile($identifier);
        if (file_exists($file)) {
            unlink($file);
        }
    }
    
    /**
     * Get storage file for identifier
     */
    private function getFile($identifier) {
        $hash = md5($identifier);
        return $this->storageDir . '/' . $hash . '.json';
    }
    
    /**
     * Read data from file
     */
    private function readData($file) {
        if (!file_exists($file)) {
            return ['attempts' => []];
        }
        
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        
        return $data ?: ['attempts' => []];
    }
    
    /**
     * Write data to file
     */
    private function writeData($file, $data) {
        file_put_contents($file, json_encode($data));
    }
    
    /**
     * Clean up old files (run periodically)
     */
    public function cleanup() {
        $now = time();
        $files = glob($this->storageDir . '/*.json');
        
        foreach ($files as $file) {
            if (filemtime($file) < ($now - $this->windowSeconds)) {
                unlink($file);
            }
        }
    }
}
?>
