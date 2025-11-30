<?php
/**
 * KwathuSpace Backend API - Main Entry Point
 * 
 * @package KwathuSpace
 * @version 1.0.0
 */

// Enable CORS and security headers
header('Access-Control-Allow-Origin: https://kwathuspace.com');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Security headers
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Set content type
header('Content-Type: application/json; charset=utf-8');

// Start output buffering
ob_start();

try {
    // Load Composer autoloader
    require_once __DIR__ . '/../vendor/autoload.php';

    // Load environment variables
    KwathuSpace\Config\Environment::load();

    // Set timezone
    date_default_timezone_set('Africa/Blantyre');

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Initialize logger
    KwathuSpace\Utils\Logger::initialize();

    // Get request information
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    
    // Remove base path if running in subdirectory
    $basePath = '/kwathuspace-backend/public';
    if (strpos($path, $basePath) === 0) {
        $path = substr($path, strlen($basePath));
    }

    // Get request body
    $input = [];
    if ($method !== 'GET') {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
        } elseif (strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
            $input = $_POST;
        } elseif (strpos($contentType, 'multipart/form-data') !== false) {
            $input = array_merge($_POST, $_FILES);
        }
    } else {
        $input = $_GET;
    }

    // Log the request (without sensitive data)
    $logData = [
        'method' => $method,
        'path' => $path,
        'query' => $queryString,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    KwathuSpace\Utils\Logger::info("API Request", $logData);

    // Route the request
    $response = routeRequest($method, $path, $input);

    // Send response
    echo $response;

} catch (Throwable $e) {
    // Handle any uncaught exceptions
    handleFatalError($e);
} finally {
    // Flush output buffer
    ob_end_flush();
}

/**
 * Route the incoming request to the appropriate handler
 */
function routeRequest($method, $path, $input) {
    
    // API Health Check
    if ($path === '/' || $path === '/health') {
        return json_encode([
            'status' => 'healthy',
            'service' => 'KwathuSpace API',
            'version' => '1.0.0',
            'timestamp' => time(),
            'environment' => $_ENV['APP_ENV'] ?? 'development'
        ], JSON_PRETTY_PRINT);
    }

    // API Documentation
    if ($path === '/docs' || $path === '/api-docs') {
        return json_encode([
            'message' => 'KwathuSpace Real Estate API',
            'version' => '1.0.0',
            'documentation' => 'https://docs.kwathuspace.com',
            'endpoints' => getApiEndpoints()
        ], JSON_PRETTY_PRINT);
    }

    // API Routes
    if (strpos($path, '/api/') === 0) {
        return handleApiRequest($method, $path, $input);
    }

    // Webhook endpoints (for payment callbacks, etc.)
    if (strpos($path, '/webhook/') === 0) {
        return handleWebhookRequest($method, $path, $input);
    }

    // 404 - Not Found
    http_response_code(404);
    return json_encode([
        'success' => false,
        'message' => 'Endpoint not found',
        'path' => $path,
        'method' => $method,
        'timestamp' => time()
    ], JSON_PRETTY_PRINT);
}

/**
 * Handle API requests
 */
function handleApiRequest($method, $path, $input) {
    
    // Apply rate limiting to all API endpoints
    try {
        KwathuSpace\Middleware\RateLimitMiddleware::handle('api');
    } catch (Exception $e) {
        http_response_code(429);
        return json_encode([
            'success' => false,
            'message' => 'Rate limit exceeded',
            'retry_after' => 60,
            'timestamp' => time()
        ], JSON_PRETTY_PRINT);
    }

    // Enable CORS for API endpoints
    KwathuSpace\Middleware\CorsMiddleware::handle();

    // Route API requests
    switch (true) {
        // Authentication routes
        case $path === '/api/auth/register' && $method === 'POST':
            $controller = new KwathuSpace\Controllers\AuthController();
            return $controller->register($input);

        case $path === '/api/auth/login' && $method === 'POST':
            $controller = new KwathuSpace\Controllers\AuthController();
            return $controller->login($input);

        case $path === '/api/auth/forgot-password' && $method === 'POST':
            $controller = new KwathuSpace\Controllers\AuthController();
            return $controller->forgotPassword($input);

        // Public property routes
        case $path === '/api/properties' && $method === 'GET':
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->index($input);

        case preg_match('/\/api\/properties\/([a-f0-9-]+)/', $path, $matches) && $method === 'GET':
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->show($matches[1]);

        // Protected routes (require authentication)
        case $path === '/api/properties' && $method === 'POST':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->create($input);

        case preg_match('/\/api\/properties\/([a-f0-9-]+)/', $path, $matches) && $method === 'PUT':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->update($matches[1], $input);

        case preg_match('/\/api\/properties\/([a-f0-9-]+)/', $path, $matches) && $method === 'DELETE':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->destroy($matches[1]);

        case $path === '/api/user/properties' && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PropertyController();
            return $controller->getUserProperties();

        // User management routes
        case $path === '/api/user/profile' && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\AuthController();
            return $controller->getProfile($GLOBALS['user']['user_id'] ?? null);

        case $path === '/api/user/profile' && $method === 'PUT':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\AuthController();
            return $controller->updateProfile($GLOBALS['user']['user_id'] ?? null, $input);

        // Payment routes
        case $path === '/api/payments/initiate' && $method === 'POST':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PaymentController();
            return $controller->initiate($input);

        case preg_match('/\/api\/payments\/([a-f0-9-]+)\/verify/', $path, $matches) && $method === 'POST':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PaymentController();
            return $controller->verify($matches[1], $input);

        case $path === '/api/payments' && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PaymentController();
            return $controller->getUserPayments();

        case preg_match('/\/api\/payments\/([a-f0-9-]+)/', $path, $matches) && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\PaymentController();
            return $controller->getPayment($matches[1]);

        // Verification routes
        case $path === '/api/verification/documents' && $method === 'POST':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\VerificationController();
            return $controller->submitDocuments($input);

        case $path === '/api/verification/documents' && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::handle();
            $controller = new KwathuSpace\Controllers\VerificationController();
            return $controller->getUserVerifications();

        // Admin routes
        case $path === '/api/admin/verifications/pending' && $method === 'GET':
            KwathuSpace\Middleware\AuthMiddleware::requireRole(['admin']);
            $controller = new KwathuSpace\Controllers\VerificationController();
            return $controller->getPendingVerifications();

        case preg_match('/\/api\/admin\/verifications\/([a-f0-9-]+)\/status/', $path, $matches) && $method === 'PUT':
            KwathuSpace\Middleware\AuthMiddleware::requireRole(['admin']);
            $controller = new KwathuSpace\Controllers\VerificationController();
            return $controller->updateVerificationStatus($matches[1], $input);

        // API 404
        default:
            http_response_code(404);
            return json_encode([
                'success' => false,
                'message' => 'API endpoint not found',
                'path' => $path,
                'available_endpoints' => getApiEndpoints()
            ], JSON_PRETTY_PRINT);
    }
}

/**
 * Handle webhook requests (payment callbacks, etc.)
 */
function handleWebhookRequest($method, $path, $input) {
    
    // Payment webhooks don't require authentication but need signature verification
    switch (true) {
        case $path === '/webhook/paychangu' && $method === 'POST':
            return handlePaychanguWebhook($input);

        case $path === '/webhook/airtel-money' && $method === 'POST':
            return handleAirtelMoneyWebhook($input);

        case $path === '/webhook/tnm-mpamba' && $method === 'POST':
            return handleTnmMpambaWebhook($input);

        default:
            http_response_code(404);
            return json_encode([
                'success' => false,
                'message' => 'Webhook endpoint not found'
            ], JSON_PRETTY_PRINT);
    }
}

/**
 * Handle Paychangu payment webhook
 */
function handlePaychanguWebhook($data) {
    try {
        // Verify webhook signature
        $signature = $_SERVER['HTTP_X_PAYCHANGU_SIGNATURE'] ?? '';
        if (!verifyPaychanguSignature($signature, $data)) {
            KwathuSpace\Utils\Logger::warning('Invalid Paychangu webhook signature', ['data' => $data]);
            http_response_code(401);
            return json_encode(['success' => false, 'message' => 'Invalid signature']);
        }

        // Process webhook data
        $paymentId = $data['reference'] ?? null;
        $status = $data['status'] ?? null;

        if ($paymentId && $status === 'successful') {
            // Update payment status in database
            $paymentModel = new KwathuSpace\Models\Payment();
            $paymentModel->updateStatus($paymentId, 'completed');
            
            KwathuSpace\Utils\Logger::info("Paychangu webhook processed", ['payment_id' => $paymentId]);
        }

        return json_encode(['success' => true, 'message' => 'Webhook processed']);

    } catch (Exception $e) {
        KwathuSpace\Utils\Logger::error("Paychangu webhook error", ['error' => $e->getMessage(), 'data' => $data]);
        http_response_code(500);
        return json_encode(['success' => false, 'message' => 'Webhook processing failed']);
    }
}

/**
 * Verify Paychangu webhook signature
 */
function verifyPaychanguSignature($signature, $data) {
    $secret = $_ENV['PAYCHANGU_WEBHOOK_SECRET'] ?? '';
    $payload = json_encode($data);
    $computedSignature = hash_hmac('sha256', $payload, $secret);
    
    return hash_equals($signature, $computedSignature);
}

/**
 * Handle Airtel Money webhook
 */
function handleAirtelMoneyWebhook($data) {
    // Implementation for Airtel Money webhook
    KwathuSpace\Utils\Logger::info("Airtel Money webhook received", ['data' => $data]);
    return json_encode(['success' => true, 'message' => 'Webhook received']);
}

/**
 * Handle TNM Mpamba webhook
 */
function handleTnmMpambaWebhook($data) {
    // Implementation for TNM Mpamba webhook
    KwathuSpace\Utils\Logger::info("TNM Mpamba webhook received", ['data' => $data]);
    return json_encode(['success' => true, 'message' => 'Webhook received']);
}

/**
 * Handle fatal errors and exceptions
 */
function handleFatalError(Throwable $e) {
    // Log the error
    KwathuSpace\Utils\Logger::error("Fatal error: " . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);

    // Send error response
    http_response_code(500);
    
    $errorResponse = [
        'success' => false,
        'message' => 'Internal server error',
        'timestamp' => time()
    ];

    // Include debug information in development
    if ($_ENV['APP_ENV'] !== 'production') {
        $errorResponse['debug'] = [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTrace()
        ];
    }

    echo json_encode($errorResponse, JSON_PRETTY_PRINT);
}

/**
 * Get available API endpoints for documentation
 */
function getApiEndpoints() {
    return [
        'authentication' => [
            'POST /api/auth/register' => 'Register new user',
            'POST /api/auth/login' => 'User login',
            'POST /api/auth/forgot-password' => 'Request password reset'
        ],
        'properties' => [
            'GET /api/properties' => 'List properties (public)',
            'GET /api/properties/{id}' => 'Get property details (public)',
            'POST /api/properties' => 'Create property (protected)',
            'PUT /api/properties/{id}' => 'Update property (protected)',
            'DELETE /api/properties/{id}' => 'Delete property (protected)',
            'GET /api/user/properties' => 'Get user properties (protected)'
        ],
        'user_management' => [
            'GET /api/user/profile' => 'Get user profile (protected)',
            'PUT /api/user/profile' => 'Update user profile (protected)'
        ],
        'payments' => [
            'POST /api/payments/initiate' => 'Initiate payment (protected)',
            'POST /api/payments/{id}/verify' => 'Verify payment (protected)',
            'GET /api/payments' => 'Get user payments (protected)',
            'GET /api/payments/{id}' => 'Get payment details (protected)'
        ],
        'verification' => [
            'POST /api/verification/documents' => 'Submit verification documents (protected)',
            'GET /api/verification/documents' => 'Get user verifications (protected)'
        ],
        'admin' => [
            'GET /api/admin/verifications/pending' => 'Get pending verifications (admin only)',
            'PUT /api/admin/verifications/{id}/status' => 'Update verification status (admin only)'
        ]
    ];
}

// Add shutdown function to handle any final errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Internal server error',
            'timestamp' => time()
        ], JSON_PRETTY_PRINT);
    }
});