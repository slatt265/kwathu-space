<?php

namespace KwathuSpace\Utils;

class Logger {
    private static $logFile;
    
    public static function initialize() {
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        self::$logFile = $logDir . '/app-' . date('Y-m-d') . '.log';
    }
    
    public static function info($message, $context = []) {
        self::log('INFO', $message, $context);
    }
    
    public static function error($message, $context = []) {
        self::log('ERROR', $message, $context);
    }
    
    public static function warning($message, $context = []) {
        self::log('WARNING', $message, $context);
    }
    
    public static function debug($message, $context = []) {
        if ($_ENV['APP_DEBUG'] === 'true') {
            self::log('DEBUG', $message, $context);
        }
    }
    
    private static function log($level, $message, $context = []) {
        if (!self::$logFile) {
            self::initialize();
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $logEntry = "[{$timestamp}] {$level}: {$message}";
        $logEntry .= " | IP: {$ip}";
        $logEntry .= " | User-Agent: {$userAgent}";
        
        if (!empty($context)) {
            $logEntry .= " | Context: " . json_encode($context);
        }
        
        $logEntry .= PHP_EOL;
        
        file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also output to console in development
        if ($_ENV['APP_ENV'] !== 'production') {
            error_log($logEntry);
        }
    }
    
    public static function getLogs($days = 7) {
        $logs = [];
        $logDir = __DIR__ . '/../../logs';
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $logFile = $logDir . '/app-' . $date . '.log';
            
            if (file_exists($logFile)) {
                $logs[$date] = file_get_contents($logFile);
            }
        }
        
        return $logs;
    }
}