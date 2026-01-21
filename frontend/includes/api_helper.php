<?php
/**
 * API Helper with Caching Support
 * Provides caching mechanism for API calls to improve performance
 */

// Cache directory setup
define('API_CACHE_DIR', __DIR__ . '/../cache/api/');
define('API_CACHE_TTL', 300); // 5 minutes cache

// Create cache directory if not exists
if (!is_dir(API_CACHE_DIR)) {
    mkdir(API_CACHE_DIR, 0755, true);
}

/**
 * Fetch data from API with caching
 * @param string $url API endpoint URL
 * @param int $cacheTTL Cache time-to-live in seconds (default: 300)
 * @param int $timeout Request timeout in seconds (default: 3)
 * @return string|false Returns API response or false on failure
 */
function fetchAPI($url, $cacheTTL = API_CACHE_TTL, $timeout = 3) {
    // Generate cache file path
    $cacheKey = md5($url);
    $cacheFile = API_CACHE_DIR . $cacheKey . '.json';
    
    // Check if valid cache exists
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTTL)) {
        return file_get_contents($cacheFile);
    }
    
    // Fetch fresh data using cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // If successful, cache the result
    if ($result && $httpCode == 200) {
        file_put_contents($cacheFile, $result, LOCK_EX);
        return $result;
    }
    
    // If failed but cache exists (even expired), use it as fallback
    if (file_exists($cacheFile)) {
        return file_get_contents($cacheFile);
    }
    
    return false;
}

/**
 * Clear all API cache
 */
function clearAPICache() {
    $files = glob(API_CACHE_DIR . '*.json');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}

/**
 * Clear specific API cache by URL
 * @param string $url The API URL to clear cache for
 */
function clearAPICacheByURL($url) {
    $cacheKey = md5($url);
    $cacheFile = API_CACHE_DIR . $cacheKey . '.json';
    if (file_exists($cacheFile)) {
        unlink($cacheFile);
    }
}
