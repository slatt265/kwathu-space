<?php

namespace KwathuSpace\Controllers;

use KwathuSpace\Models\Property;
use KwathuSpace\Models\User;
use KwathuSpace\Services\FileUploadService;
use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;
use KwathuSpace\Middleware\AuthMiddleware;
use Exception;

class PropertyController {
    private $propertyModel;
    private $userModel;
    private $fileUploadService;

    public function __construct() {
        $this->propertyModel = new Property();
        $this->userModel = new User();
        $this->fileUploadService = new FileUploadService();
    }

    public function index($filters = []) {
        try {
            $page = isset($filters['page']) ? max(1, (int)$filters['page']) : 1;
            $limit = isset($filters['limit']) ? min(50, max(1, (int)$filters['limit'])) : 10;

            // Sanitize filters
            $sanitizedFilters = $this->sanitizeFilters($filters);

            $result = $this->propertyModel->search($sanitizedFilters, $page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'Properties retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Property index error: " . $e->getMessage());
            return Response::error('Failed to retrieve properties', 500);
        }
    }

    public function show($id) {
        try {
            $property = $this->propertyModel->findById($id);
            
            if (!$property) {
                return Response::error('Property not found', 404);
            }

            // Increment view count
            $this->propertyModel->updateViewCount($id);

            return Response::success([
                'property' => $property
            ], 200, 'Property retrieved successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Property show error: " . $e->getMessage());
            return Response::error('Failed to retrieve property', 500);
        }
    }

    public function create($data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Validate input
            $validation = Validator::validate($data, [
                'title' => 'required|string|min:5|max:200',
                'description' => 'required|string|min:10|max:2000',
                'price' => 'required|numeric|min:0',
                'location' => 'required|string|min:3|max:200',
                'property_type' => 'required|in:house,apartment,land,commercial',
                'bedrooms' => 'sometimes|integer|min:0',
                'bathrooms' => 'sometimes|integer|min:0',
                'area_sqft' => 'sometimes|integer|min:0',
                'features' => 'sometimes|array'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Add user ID to property data
            $data['user_id'] = $user['user_id'];

            // Handle image uploads
            if (!empty($data['images']) && is_array($data['images'])) {
                $uploadedImages = [];
                foreach ($data['images'] as $imageData) {
                    if (isset($imageData['base64'])) {
                        $imageUrl = $this->fileUploadService->uploadBase64Image(
                            $imageData['base64'], 
                            'properties'
                        );
                        $uploadedImages[] = $imageUrl;
                    }
                }
                $data['images'] = $uploadedImages;
            }

            // Create property
            $property = $this->propertyModel->create($data);

            \KwathuSpace\Utils\Logger::info("Property created: {$property['id']} by user: {$user['user_id']}");

            return Response::success([
                'property' => $property
            ], 201, 'Property created successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Property create error: " . $e->getMessage());
            return Response::error('Failed to create property', 500);
        }
    }

    public function update($id, $data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Check if property belongs to user
            $property = $this->propertyModel->findById($id);
            if (!$property) {
                return Response::error('Property not found', 404);
            }

            if ($property['user_id'] !== $user['user_id']) {
                return Response::error('Unauthorized to update this property', 403);
            }

            // Validate input
            $validation = Validator::validate($data, [
                'title' => 'sometimes|string|min:5|max:200',
                'description' => 'sometimes|string|min:10|max:2000',
                'price' => 'sometimes|numeric|min:0',
                'location' => 'sometimes|string|min:3|max:200',
                'bedrooms' => 'sometimes|integer|min:0',
                'bathrooms' => 'sometimes|integer|min:0',
                'area_sqft' => 'sometimes|integer|min:0',
                'features' => 'sometimes|array'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Handle image uploads
            if (!empty($data['images']) && is_array($data['images'])) {
                $uploadedImages = [];
                foreach ($data['images'] as $imageData) {
                    if (isset($imageData['base64'])) {
                        $imageUrl = $this->fileUploadService->uploadBase64Image(
                            $imageData['base64'], 
                            'properties'
                        );
                        $uploadedImages[] = $imageUrl;
                    } elseif (isset($imageData['url'])) {
                        $uploadedImages[] = $imageData['url'];
                    }
                }
                $data['images'] = $uploadedImages;
            }

            // Update property
            $updatedProperty = $this->propertyModel->update($id, $data);

            \KwathuSpace\Utils\Logger::info("Property updated: {$id} by user: {$user['user_id']}");

            return Response::success([
                'property' => $updatedProperty
            ], 200, 'Property updated successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Property update error: " . $e->getMessage());
            return Response::error('Failed to update property', 500);
        }
    }

    public function destroy($id) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Check if property belongs to user
            $property = $this->propertyModel->findById($id);
            if (!$property) {
                return Response::error('Property not found', 404);
            }

            if ($property['user_id'] !== $user['user_id']) {
                return Response::error('Unauthorized to delete this property', 403);
            }

            // Soft delete by updating status
            $this->propertyModel->updateStatus($id, 'inactive');

            \KwathuSpace\Utils\Logger::info("Property deleted: {$id} by user: {$user['user_id']}");

            return Response::success([
                'message' => 'Property deleted successfully'
            ]);

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Property delete error: " . $e->getMessage());
            return Response::error('Failed to delete property', 500);
        }
    }

    public function getUserProperties($userId = null) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // If no userId provided, use authenticated user's ID
            $targetUserId = $userId ?: $user['user_id'];

            // Users can only view their own properties unless they're admins
            if ($targetUserId !== $user['user_id'] && $user['user_type'] !== 'admin') {
                return Response::error('Unauthorized', 403);
            }

            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;

            $result = $this->propertyModel->getUserProperties($targetUserId, $page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'User properties retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get user properties error: " . $e->getMessage());
            return Response::error('Failed to retrieve user properties', 500);
        }
    }

    private function sanitizeFilters($filters) {
        $allowedFilters = [
            'location', 'property_type', 'min_price', 'max_price', 
            'bedrooms', 'bathrooms', 'verified_only'
        ];

        $sanitized = [];
        foreach ($filters as $key => $value) {
            if (in_array($key, $allowedFilters)) {
                $sanitized[$key] = \KwathuSpace\Utils\Security::sanitizeInput($value);
            }
        }

        // Convert price to numbers
        if (isset($sanitized['min_price'])) {
            $sanitized['min_price'] = (float) $sanitized['min_price'];
        }
        if (isset($sanitized['max_price'])) {
            $sanitized['max_price'] = (float) $sanitized['max_price'];
        }

        // Convert bedrooms/bathrooms to integers
        if (isset($sanitized['bedrooms'])) {
            $sanitized['bedrooms'] = (int) $sanitized['bedrooms'];
        }
        if (isset($sanitized['bathrooms'])) {
            $sanitized['bathrooms'] = (int) $sanitized['bathrooms'];
        }

        // Convert verified_only to boolean
        if (isset($sanitized['verified_only'])) {
            $sanitized['verified_only'] = filter_var($sanitized['verified_only'], FILTER_VALIDATE_BOOLEAN);
        }

        return $sanitized;
    }
}