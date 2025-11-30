<?php

namespace KwathuSpace\Utils;

class Security {
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
    }

    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length));
    }

    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validatePhone($phone) {
        // Malawian phone number validation
        $pattern = '/^(\+265|265|0)(\d{9})$/';
        return preg_match($pattern, preg_replace('/\s+/', '', $phone)) === 1;
    }

    public static function encrypt($data, $key) {
        $cipher = 'aes-256-gcm';
        $iv = random_bytes(openssl_cipher_iv_length($cipher));
        
        $encrypted = openssl_encrypt($data, $cipher, $key, 0, $iv, $tag);
        
        if ($encrypted === false) {
            throw new \Exception('Encryption failed');
        }
        
        return base64_encode($iv . $tag . $encrypted);
    }

    public static function decrypt($data, $key) {
        $data = base64_decode($data);
        $cipher = 'aes-256-gcm';
        
        $ivLength = openssl_cipher_iv_length($cipher);
        $iv = substr($data, 0, $ivLength);
        $tag = substr($data, $ivLength, 16);
        $encrypted = substr($data, $ivLength + 16);
        
        return openssl_decrypt($encrypted, $cipher, $key, 0, $iv, $tag);
    }

    public static function generateApiKey() {
        return 'ks_' . bin2hex(random_bytes(32));
    }
}