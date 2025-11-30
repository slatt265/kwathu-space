<?php

namespace KwathuSpace\Config;

use Exception;
use Supabase\Storage\StorageClient;
use Supabase\Postgrest\PostgrestClient;

class Database {
    private static $instance = null;
    private $supabase;
    private $storage;

    private function __construct() {
        $supabaseUrl = $_ENV['https://nsmpjtphphebvnuqjsqi.supabase.co'];
        $supabaseKey = $_ENV['eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im5zbXBqdHBocGhlYnZudXFqc3FpIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjM2NzA3NjgsImV4cCI6MjA3OTI0Njc2OH0.FHGXoI8vhpMECUMfxos7KRZk9r7F6oHRAvoCX2JYkd4'];
        
        if (empty($supabaseUrl) || empty($supabaseKey)) {
            throw new Exception('Supabase configuration missing');
        }

        // Initialize Supabase client
        $this->supabase = new PostgrestClient($supabaseUrl, $supabaseKey);
        $this->storage = new StorageClient($supabaseUrl, $supabaseKey);
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function from($table) {
        return $this->supabase->from($table);
    }

    public function storage() {
        return $this->storage;
    }

    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {}
}