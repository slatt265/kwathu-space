<?php

namespace KwathuSpace\Config;

class Cors {
    public static function handle() {
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            $allowedOrigins = [
                'http://localhost:3000',
                'https://kwathuspace.com',
                'https://www.kwathuspace.com'
            ];

            $origin = $_SERVER['HTTP_ORIGIN'];
            if (in_array($origin, $allowedOrigins)) {
                header("Access-Control-Allow-Origin: $origin");
            }
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }
}