<?php

use KwathuSpace\Controllers\AuthController;
use KwathuSpace\Controllers\PropertyController;
use KwathuSpace\Controllers\UserController;
use KwathuSpace\Controllers\PaymentController;
use KwathuSpace\Middleware\AuthMiddleware;
use KwathuSpace\Middleware\CorsMiddleware;

// Enable CORS
CorsMiddleware::handle();

// Get request data
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// Auth routes
if ($path === '/api/auth/register' && $method === 'POST') {
    $controller = new AuthController();
    $controller->register($input);
}

if ($path === '/api/auth/login' && $method === 'POST') {
    $controller = new AuthController();
    $controller->login($input);
}

if ($path === '/api/auth/forgot-password' && $method === 'POST') {
    $controller = new AuthController();
    $controller->forgotPassword($input);
}

// Protected routes
if (strpos($path, '/api/properties') === 0) {
    $user = AuthMiddleware::handle();
    
    $controller = new PropertyController();
    
    if ($path === '/api/properties' && $method === 'GET') {
        $controller->index($_GET);
    }
    
    if ($path === '/api/properties' && $method === 'POST') {
        $controller->create($input);
    }
    
    if (preg_match('/\/api\/properties\/(\d+)/', $path, $matches) && $method === 'GET') {
        $controller->show($matches[1]);
    }
}

if (strpos($path, '/api/user') === 0) {
    $user = AuthMiddleware::handle();
    
    $controller = new UserController();
    
    if ($path === '/api/user/profile' && $method === 'GET') {
        $controller->getProfile($user['user_id']);
    }
    
    if ($path === '/api/user/profile' && $method === 'PUT') {
        $controller->updateProfile($user['user_id'], $input);
    }
}

// 404 handler
http_response_code(404);
header('Content-Type: application/json');
echo json_encode([
    'success' => false,
    'message' => 'Endpoint not found',
    'path' => $path
]);