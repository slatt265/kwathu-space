<?php

namespace KwathuSpace\Middleware;

use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;

class ValidationMiddleware {
    public static function handle($rules) {
        $method = $_SERVER['REQUEST_METHOD'];
        
        // Get input data based on request method
        if ($method === 'GET') {
            $data = $_GET;
        } else {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            
            if (strpos($contentType, 'application/json') !== false) {
                $input = file_get_contents('php://input');
                $data = json_decode($input, true) ?? [];
            } elseif (strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
                $data = $_POST;
            } elseif (strpos($contentType, 'multipart/form-data') !== false) {
                $data = array_merge($_POST, $_FILES);
            } else {
                $data = [];
            }
        }
        
        // Validate data
        $validation = Validator::validate($data, $rules);
        
        if (!$validation['success']) {
            Response::error('Validation failed', 422, $validation['errors']);
        }
        
        // Sanitize data
        $sanitizedData = Validator::sanitize($data, [
            // Define sanitization rules here
            'email' => 'trim|lowercase',
            'name' => 'trim|escape',
            'phone' => 'trim',
            'title' => 'trim|escape',
            'description' => 'trim|escape'
        ]);
        
        return array_merge($data, $sanitizedData);
    }
}