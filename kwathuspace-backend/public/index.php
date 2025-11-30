<?php

require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables
KwathuSpace\Config\Environment::load();

// Set timezone
date_default_timezone_set('Africa/Blantyre');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Route the request
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (strpos($requestPath, '/api/') === 0) {
    require __DIR__ . '/routes/api.php';
} else {
    // Serve frontend or show API info
    header('Content-Type: application/json');
    echo json_encode([
        'message' => 'KwathuSpace API',
        'version' => '1.0.0',
        'endpoints' => [
            '/api/auth/register' => 'POST - User registration',
            '/api/auth/login' => 'POST - User login',
            '/api/properties' => 'GET,POST - Property management',
            '/api/user/profile' => 'GET,PUT - User profile'
        ]
    ]);
}