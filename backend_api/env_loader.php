<?php
/**
 * Environment Configuration Loader
 * Loads .env file and makes variables available
 */

class EnvLoader {
    private static $loaded = false;
    
    public static function load($path) {
        if (self::$loaded) {
            return;
        }
        
        $envFile = $path . '/.env';
        
        if (!file_exists($envFile)) {
            // Try .env.example as fallback for development
            $envFile = $path . '/.env.example';
            if (!file_exists($envFile)) {
                return; // No env file, use defaults
            }
        }
        
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            
            // Parse KEY=VALUE
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remove quotes if present
                if (preg_match('/^(["\'])(.*)\\1$/', $value, $matches)) {
                    $value = $matches[2];
                }
                
                // Set in environment
                if (!isset($_ENV[$key])) {
                    $_ENV[$key] = $value;
                    putenv("$key=$value");
                }
            }
        }
        
        self::$loaded = true;
    }
    
    public static function get($key, $default = null) {
        return $_ENV[$key] ?? getenv($key) ?: $default;
    }
}

// Auto-load when included
EnvLoader::load(__DIR__ . '/..');
?>
