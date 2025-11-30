<?php

namespace KwathuSpace\Config;

use Dotenv\Dotenv;

class Environment {
    public static function load() {
        $dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
        $dotenv->load();
        $dotenv->required([
            'https://nsmpjtphphebvnuqjsqi.supabase.co',
            'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im5zbXBqdHBocGhlYnZudXFqc3FpIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjM2NzA3NjgsImV4cCI6MjA3OTI0Njc2OH0.FHGXoI8vhpMECUMfxos7KRZk9r7F6oHRAvoCX2JYkd4',
            'APP_ENV'
        ]);
        
        // Set error reporting based on environment
        if ($_ENV['APP_ENV'] === 'production') {
            error_reporting(0);
            ini_set('display_errors', '0');
        } else {
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
        }
    }
}