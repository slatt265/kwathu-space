<?php

namespace KwathuSpace\Middleware;

use KwathuSpace\Services\AuthService;
use KwathuSpace\Utils\Response;

class AuthMiddleware {
    public static function handle() {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        if (empty($authHeader)) {
            Response::error('Authorization header missing', 401);
        }

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
        } else {
            Response::error('Invalid authorization format', 401);
        }

        try {
            $authService = new AuthService();
            $userData = $authService->validateToken($token);
            
            // Store user data in request for later use
            $GLOBALS['user'] = $userData;
            
            return $userData;
        } catch (\Exception $e) {
            Response::error('Invalid or expired token', 401);
        }
    }

    public static function requireRole($allowedRoles) {
        $user = $GLOBALS['user'] ?? null;
        
        if (!$user) {
            Response::error('Authentication required', 401);
        }

        if (!in_array($user['user_type'], (array)$allowedRoles)) {
            Response::error('Insufficient permissions', 403);
        }

        return $user;
    }
}