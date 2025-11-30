<?php

namespace KwathuSpace\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class AuthService {
    private $jwtSecret;
    private $jwtAlgorithm = 'HS256';

    public function __construct() {
        $this->jwtSecret = $_ENV['JWT_SECRET'] ?? 'fallback-secret-change-in-production';
        
        if (strlen($this->jwtSecret) < 32) {
            throw new Exception('JWT secret must be at least 32 characters long');
        }
    }

    public function generateToken($user) {
        $issuedAt = time();
        $expire = $issuedAt + (60 * 60 * 24 * 7); // 1 week

        $payload = [
            'iss' => $_ENV['APP_URL'] ?? 'https://kwathuspace.com',
            'aud' => $_ENV['APP_URL'] ?? 'https://kwathuspace.com',
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'user_type' => $user['user_type']
            ]
        ];

        return JWT::encode($payload, $this->jwtSecret, $this->jwtAlgorithm);
    }

    public function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, $this->jwtAlgorithm));
            return (array) $decoded->data;
        } catch (Exception $e) {
            throw new Exception('Invalid token: ' . $e->getMessage());
        }
    }

    public function generateResetToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (60 * 60); // 1 hour

        // Store token in database (implementation depends on your storage)
        // $this->storeResetToken($userId, $token, $expires);

        return $token;
    }

    public function sanitizeUser($user) {
        unset($user['password']);
        unset($user['reset_token']);
        unset($user['reset_token_expires']);
        
        return $user;
    }

    public function verifyCsrfToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
}