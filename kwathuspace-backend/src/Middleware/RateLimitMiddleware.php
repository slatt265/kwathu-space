<?php

namespace KwathuSpace\Middleware;

use KwathuSpace\Utils\Response;

class RateLimitMiddleware {
    private static $limits = [
        'auth' => [
            'attempts' => 5,
            'window' => 60 // 1 minute
        ],
        'api' => [
            'attempts' => 100,
            'window' => 900 // 15 minutes
        ],
        'uploads' => [
            'attempts' => 10,
            'window' => 3600 // 1 hour
        ]
    ];
    
    public static function handle($type = 'api', $customLimit = null) {
        $limitConfig = $customLimit ?: (self::$limits[$type] ?? self::$limits['api']);
        $maxAttempts = $limitConfig['attempts'];
        $window = $limitConfig['window'];
        
        $identifier = self::getIdentifier();
        $key = "rate_limit:{$type}:{$identifier}";
        
        $current = self::getCurrentAttempts($key, $window);
        
        if ($current >= $maxAttempts) {
            Response::error('Rate limit exceeded. Please try again later.', 429);
        }
        
        self::incrementAttempts($key, $window);
    }
    
    private static function getIdentifier() {
        // Use IP address as identifier
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // For authenticated users, you might want to use user ID instead
        if (isset($GLOBALS['user'])) {
            return 'user_' . $GLOBALS['user']['user_id'];
        }
        
        return $ip;
    }
    
    private static function getCurrentAttempts($key, $window) {
        // In a real implementation, you'd use Redis or similar
        // For now, we'll use file-based storage (not recommended for production)
        
        $storageFile = self::getStorageFile($key);
        
        if (!file_exists($storageFile)) {
            return 0;
        }
        
        $data = json_decode(file_get_contents($storageFile), true);
        
        // Check if window has expired
        if (time() - $data['timestamp'] > $window) {
            unlink($storageFile);
            return 0;
        }
        
        return $data['attempts'];
    }
    
    private static function incrementAttempts($key, $window) {
        $storageFile = self::getStorageFile($key);
        $current = self::getCurrentAttempts($key, $window);
        
        $data = [
            'attempts' => $current + 1,
            'timestamp' => time(),
            'window' => $window
        ];
        
        file_put_contents($storageFile, json_encode($data), LOCK_EX);
    }
    
    private static function getStorageFile($key) {
        $storageDir = __DIR__ . '/../../storage/rate_limits';
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }
        
        $filename = md5($key) . '.json';
        return $storageDir . '/' . $filename;
    }
    
    public static function getRemainingAttempts($type = 'api') {
        $limitConfig = self::$limits[$type] ?? self::$limits['api'];
        $key = "rate_limit:{$type}:" . self::getIdentifier();
        
        $current = self::getCurrentAttempts($key, $limitConfig['window']);
        return max(0, $limitConfig['attempts'] - $current);
    }
}