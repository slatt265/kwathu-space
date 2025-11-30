<?php

namespace KwathuSpace\Models;

use KwathuSpace\Config\Database;
use KwathuSpace\Utils\Logger;
use Exception;

abstract class BaseModel {
    protected $table;
    protected $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    protected function validateRequired($data, $requiredFields) {
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        return true;
    }

    protected function sanitizeData($data) {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
            }
        }
        return $data;
    }

    protected function handleException($e, $context = '') {
        Logger::error("Database error in {$context}: " . $e->getMessage());
        throw new Exception('Database operation failed');
    }

    public function beginTransaction() {
        // Supabase handles transactions differently
        return true;
    }

    public function commit() {
        return true;
    }

    public function rollback() {
        return true;
    }
}