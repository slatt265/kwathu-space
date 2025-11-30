<?php

namespace KwathuSpace\Controllers;

use KwathuSpace\Models\User;
use KwathuSpace\Services\AuthService;
use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;
use KwathuSpace\Middleware\RateLimitMiddleware;
use Exception;

class AuthController {
    private $userModel;
    private $authService;

    public function __construct() {
        $this->userModel = new User();
        $this->authService = new AuthService();
        
        // Apply rate limiting
        RateLimitMiddleware::handle('auth', 5); // 5 attempts per minute
    }

    public function register($data) {
        try {
            // Validate input
            $validation = Validator::validate($data, [
                'name' => 'required|string|min:2|max:100',
                'email' => 'required|email|max:255',
                'password' => 'required|min:6|max:255',
                'user_type' => 'required|in:agent,owner,buyer',
                'phone' => 'required|string|max:20'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Create user
            $user = $this->userModel->create($data);
            
            // Generate JWT token
            $token = $this->authService->generateToken($user);
            
            // Log registration
            \KwathuSpace\Utils\Logger::info("User registered: {$user['email']}");

            return Response::success([
                'user' => $this->authService->sanitizeUser($user),
                'token' => $token,
                'message' => 'Registration successful'
            ], 201);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Registration error: " . $e->getMessage());
            return Response::error($e->getMessage(), 400);
        }
    }

    public function login($data) {
        try {
            // Validate input
            $validation = Validator::validate($data, [
                'email' => 'required|email',
                'password' => 'required'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Find user
            $user = $this->userModel->findByEmail($data['email']);
            if (!$user) {
                return Response::error('Invalid credentials', 401);
            }

            // Verify password
            if (!$this->userModel->verifyPassword($data['password'], $user['password'])) {
                return Response::error('Invalid credentials', 401);
            }

            // Check if user is active
            if ($user['status'] !== 'active') {
                return Response::error('Account is disabled', 403);
            }

            // Update last login
            $this->userModel->updateLastLogin($user['id']);

            // Generate token
            $token = $this->authService->generateToken($user);

            \KwathuSpace\Utils\Logger::info("User logged in: {$user['email']}");

            return Response::success([
                'user' => $this->authService->sanitizeUser($user),
                'token' => $token,
                'message' => 'Login successful'
            ]);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Login error: " . $e->getMessage());
            return Response::error('Login failed', 500);
        }
    }

    public function forgotPassword($data) {
        try {
            $validation = Validator::validate($data, [
                'email' => 'required|email'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            $user = $this->userModel->findByEmail($data['email']);
            if ($user) {
                // Generate reset token and send email (implementation in EmailService)
                $resetToken = $this->authService->generateResetToken($user['id']);
                
                // Send email would be implemented here
                \KwathuSpace\Utils\Logger::info("Password reset requested for: {$data['email']}");
            }

            // Always return success to prevent email enumeration
            return Response::success([
                'message' => 'If the email exists, a reset link has been sent'
            ]);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Forgot password error: " . $e->getMessage());
            return Response::error('Password reset failed', 500);
        }
    }

    public function getProfile($userId) {
        try {
            $user = $this->userModel->findById($userId);
            if (!$user) {
                return Response::error('User not found', 404);
            }

            return Response::success([
                'user' => $this->authService->sanitizeUser($user)
            ]);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get profile error: " . $e->getMessage());
            return Response::error('Failed to fetch profile', 500);
        }
    }

    public function updateProfile($userId, $data) {
        try {
            $validation = Validator::validate($data, [
                'name' => 'sometimes|string|min:2|max:100',
                'phone' => 'sometimes|string|max:20',
                'profile_image' => 'sometimes|string'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Remove password from update data
            unset($data['password']);

            $user = $this->userModel->update($userId, $data);
            if (!$user) {
                return Response::error('User not found', 404);
            }

            \KwathuSpace\Utils\Logger::info("Profile updated for user: {$userId}");

            return Response::success([
                'user' => $this->authService->sanitizeUser($user),
                'message' => 'Profile updated successfully'
            ]);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Update profile error: " . $e->getMessage());
            return Response::error('Failed to update profile', 500);
        }
    }
}