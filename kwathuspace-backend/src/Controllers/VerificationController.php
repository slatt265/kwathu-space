<?php

namespace KwathuSpace\Controllers;

use KwathuSpace\Models\Verification;
use KwathuSpace\Models\User;
use KwathuSpace\Models\Property;
use KwathuSpace\Services\FileUploadService;
use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;
use KwathuSpace\Middleware\AuthMiddleware;
use Exception;

class VerificationController {
    private $verificationModel;
    private $userModel;
    private $propertyModel;
    private $fileUploadService;

    public function __construct() {
        $this->verificationModel = new Verification();
        $this->userModel = new User();
        $this->propertyModel = new Property();
        $this->fileUploadService = new FileUploadService();
    }

    public function submitDocuments($data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Validate input
            $validation = Validator::validate($data, [
                'document_type' => 'required|in:national_id,passport,business_license,title_deed,proof_of_address',
                'document_base64' => 'required|string',
                'property_id' => 'sometimes|required_if:document_type,title_deed'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Upload document
            $documentUrl = $this->fileUploadService->uploadBase64Image(
                $data['document_base64'],
                'documents'
            );

            // Create verification record
            $verificationData = [
                'user_id' => $user['user_id'],
                'document_type' => $data['document_type'],
                'document_url' => $documentUrl,
                'status' => 'pending'
            ];

            if (!empty($data['property_id'])) {
                $verificationData['property_id'] = $data['property_id'];
            }

            $verification = $this->verificationModel->create($verificationData);

            \KwathuSpace\Utils\Logger::info("Verification document submitted: {$verification['id']} by user: {$user['user_id']}");

            return Response::success([
                'verification' => $verification
            ], 201, 'Document submitted for verification');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Document submission error: " . $e->getMessage());
            return Response::error('Failed to submit document', 500);
        }
    }

    public function getUserVerifications($userId = null) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // If no userId provided, use authenticated user's ID
            $targetUserId = $userId ?: $user['user_id'];

            // Users can only view their own verifications unless they're admins
            if ($targetUserId !== $user['user_id'] && $user['user_type'] !== 'admin') {
                return Response::error('Unauthorized', 403);
            }

            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;

            $result = $this->verificationModel->getUserVerifications($targetUserId, $page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'User verifications retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get user verifications error: " . $e->getMessage());
            return Response::error('Failed to retrieve verifications', 500);
        }
    }

    // Admin only methods
    public function getPendingVerifications() {
        try {
            $user = AuthMiddleware::requireRole(['admin']);

            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;

            $result = $this->verificationModel->getPendingVerifications($page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'Pending verifications retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get pending verifications error: " . $e->getMessage());
            return Response::error('Failed to retrieve pending verifications', 500);
        }
    }

    public function updateVerificationStatus($verificationId, $data) {
        try {
            $user = AuthMiddleware::requireRole(['admin']);

            // Validate input
            $validation = Validator::validate($data, [
                'status' => 'required|in:approved,rejected',
                'notes' => 'sometimes|string|max:500'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Get verification
            $verification = $this->verificationModel->findById($verificationId);
            if (!$verification) {
                return Response::error('Verification not found', 404);
            }

            // Update verification status
            $updatedVerification = $this->verificationModel->update($verificationId, [
                'status' => $data['status'],
                'reviewed_by' => $user['user_id'],
                'reviewed_at' => date('Y-m-d H:i:s'),
                'notes' => $data['notes'] ?? null
            ]);

            // Update user or property verification status based on document type
            $this->updateEntityVerificationStatus($verification, $data['status']);

            \KwathuSpace\Utils\Logger::info("Verification status updated: {$verificationId} to {$data['status']} by admin: {$user['user_id']}");

            return Response::success([
                'verification' => $updatedVerification
            ], 200, 'Verification status updated successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Update verification status error: " . $e->getMessage());
            return Response::error('Failed to update verification status', 500);
        }
    }

    private function updateEntityVerificationStatus($verification, $status) {
        try {
            if ($verification['document_type'] === 'title_deed' && $verification['property_id']) {
                // Update property verification status
                $this->propertyModel->update($verification['property_id'], [
                    'verification_status' => $status
                ]);
            } else {
                // Update user verification status for identity documents
                $requiredDocuments = ['national_id', 'passport', 'business_license'];
                if (in_array($verification['document_type'], $requiredDocuments)) {
                    // Check if user has all required documents approved
                    $allApproved = $this->verificationModel->checkUserDocumentsApproved($verification['user_id']);
                    
                    if ($allApproved) {
                        $this->userModel->update($verification['user_id'], [
                            'verification_status' => 'verified'
                        ]);
                    }
                }
            }
        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Update entity verification status error: " . $e->getMessage());
        }
    }
}