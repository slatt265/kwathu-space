<?php

namespace KwathuSpace\Controllers;

use KwathuSpace\Models\Payment;
use KwathuSpace\Models\Property;
use KwathuSpace\Models\User;
use KwathuSpace\Services\PaymentService;
use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;
use KwathuSpace\Middleware\AuthMiddleware;
use Exception;

class PaymentController {
    private $paymentModel;
    private $propertyModel;
    private $userModel;
    private $paymentService;

    public function __construct() {
        $this->paymentModel = new Payment();
        $this->propertyModel = new Property();
        $this->userModel = new User();
        $this->paymentService = new PaymentService();
    }

    public function initiate($data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Validate input
            $validation = Validator::validate($data, [
                'payment_type' => 'required|in:verification,featured,subscription',
                'payment_method' => 'required|in:airtel_money,tnm_mpamba,bank_transfer,paychangu',
                'amount' => 'required|numeric|min:0',
                'property_id' => 'sometimes|required_if:payment_type,verification,featured',
                'phone_number' => 'required_if:payment_method,airtel_money,tnm_mpamba'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Verify property belongs to user if provided
            if (!empty($data['property_id'])) {
                $property = $this->propertyModel->findById($data['property_id']);
                if (!$property || $property['user_id'] !== $user['user_id']) {
                    return Response::error('Invalid property or unauthorized', 403);
                }
            }

            // Calculate amount based on payment type
            $calculatedAmount = $this->calculateAmount($data['payment_type'], $data);
            if ($calculatedAmount !== (float)$data['amount']) {
                return Response::error('Invalid amount for payment type', 400);
            }

            // Create payment record
            $paymentData = [
                'user_id' => $user['user_id'],
                'property_id' => $data['property_id'] ?? null,
                'amount' => $calculatedAmount,
                'payment_type' => $data['payment_type'],
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
                'metadata' => [
                    'phone_number' => $data['phone_number'] ?? null,
                    'initiated_at' => date('c')
                ]
            ];

            $payment = $this->paymentModel->create($paymentData);

            // Initiate payment with payment gateway
            $paymentResult = $this->paymentService->initiatePayment([
                'payment_id' => $payment['id'],
                'amount' => $calculatedAmount,
                'payment_method' => $data['payment_method'],
                'phone_number' => $data['phone_number'] ?? null,
                'description' => $this->getPaymentDescription($data['payment_type'], $data)
            ]);

            // Update payment with gateway response
            $this->paymentModel->update($payment['id'], [
                'transaction_id' => $paymentResult['transaction_id'] ?? null,
                'metadata' => array_merge($paymentData['metadata'], [
                    'gateway_response' => $paymentResult,
                    'gateway' => $data['payment_method']
                ])
            ]);

            \KwathuSpace\Utils\Logger::info("Payment initiated: {$payment['id']} by user: {$user['user_id']}");

            return Response::success([
                'payment' => $payment,
                'gateway_response' => $paymentResult,
                'next_action' => $this->getNextAction($data['payment_method'])
            ], 201, 'Payment initiated successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment initiation error: " . $e->getMessage());
            return Response::error('Failed to initiate payment', 500);
        }
    }

    public function verify($paymentId, $data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Get payment
            $payment = $this->paymentModel->findById($paymentId);
            if (!$payment || $payment['user_id'] !== $user['user_id']) {
                return Response::error('Payment not found or unauthorized', 404);
            }

            if ($payment['status'] !== 'pending') {
                return Response::error('Payment already processed', 400);
            }

            // Verify payment with gateway
            $verificationResult = $this->paymentService->verifyPayment([
                'payment_id' => $paymentId,
                'transaction_id' => $payment['transaction_id'],
                'payment_method' => $payment['payment_method']
            ]);

            if ($verificationResult['success']) {
                // Update payment status
                $this->paymentModel->update($paymentId, [
                    'status' => 'completed',
                    'metadata' => array_merge($payment['metadata'] ?? [], [
                        'verified_at' => date('c'),
                        'verification_response' => $verificationResult
                    ])
                ]);

                // Process the payment (update property status, etc.)
                $this->processCompletedPayment($payment);

                \KwathuSpace\Utils\Logger::info("Payment verified: {$paymentId}");

                return Response::success([
                    'payment' => $this->paymentModel->findById($paymentId),
                    'message' => 'Payment verified successfully'
                ]);
            } else {
                // Payment failed
                $this->paymentModel->update($paymentId, [
                    'status' => 'failed',
                    'metadata' => array_merge($payment['metadata'] ?? [], [
                        'verification_response' => $verificationResult,
                        'failed_at' => date('c')
                    ])
                ]);

                return Response::error('Payment verification failed', 400, $verificationResult);
            }

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment verification error: " . $e->getMessage());
            return Response::error('Failed to verify payment', 500);
        }
    }

    public function getUserPayments($userId = null) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // If no userId provided, use authenticated user's ID
            $targetUserId = $userId ?: $user['user_id'];

            // Users can only view their own payments unless they're admins
            if ($targetUserId !== $user['user_id'] && $user['user_type'] !== 'admin') {
                return Response::error('Unauthorized', 403);
            }

            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;

            $result = $this->paymentModel->getUserPayments($targetUserId, $page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'User payments retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get user payments error: " . $e->getMessage());
            return Response::error('Failed to retrieve user payments', 500);
        }
    }

    public function getPayment($paymentId) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            $payment = $this->paymentModel->findById($paymentId);
            if (!$payment || $payment['user_id'] !== $user['user_id']) {
                return Response::error('Payment not found or unauthorized', 404);
            }

            return Response::success([
                'payment' => $payment
            ], 200, 'Payment retrieved successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get payment error: " . $e->getMessage());
            return Response::error('Failed to retrieve payment', 500);
        }
    }

    private function calculateAmount($paymentType, $data) {
        $amounts = [
            'verification' => 7500, // MK7,500 for property verification
            'featured' => [
                '1_week' => 15000,
                '2_weeks' => 25000,
                '1_month' => 40000
            ],
            'subscription' => 25000 // MK25,000 for agent verification/year
        ];

        switch ($paymentType) {
            case 'verification':
                return $amounts['verification'];
            case 'featured':
                $duration = $data['duration'] ?? '1_week';
                return $amounts['featured'][$duration] ?? $amounts['featured']['1_week'];
            case 'subscription':
                return $amounts['subscription'];
            default:
                throw new Exception('Invalid payment type');
        }
    }

    private function getPaymentDescription($paymentType, $data) {
        $descriptions = [
            'verification' => 'Property Verification Fee',
            'featured' => 'Featured Listing Boost',
            'subscription' => 'Agent Verification Subscription'
        ];

        $description = $descriptions[$paymentType] ?? 'Payment';

        if (!empty($data['property_id'])) {
            $property = $this->propertyModel->findById($data['property_id']);
            if ($property) {
                $description .= " - {$property['title']}";
            }
        }

        return $description;
    }

    private function getNextAction($paymentMethod) {
        $actions = [
            'airtel_money' => 'Check your phone for Airtel Money prompt',
            'tnm_mpamba' => 'Check your phone for Mpamba prompt',
            'bank_transfer' => 'Complete bank transfer and upload receipt',
            'paychangu' => 'Complete payment on PayChangu gateway'
        ];

        return $actions[$paymentMethod] ?? 'Complete payment as instructed';
    }

    private function processCompletedPayment($payment) {
        try {
            switch ($payment['payment_type']) {
                case 'verification':
                    // Update property verification status
                    if ($payment['property_id']) {
                        $this->propertyModel->update($payment['property_id'], [
                            'verification_status' => 'pending' // Will be verified by admin
                        ]);
                    }
                    break;

                case 'featured':
                    // Make property featured
                    if ($payment['property_id']) {
                        $this->propertyModel->update($payment['property_id'], [
                            'featured' => true,
                            'featured_until' => date('Y-m-d H:i:s', strtotime('+1 week'))
                        ]);
                    }
                    break;

                case 'subscription':
                    // Verify agent account
                    $this->userModel->update($payment['user_id'], [
                        'verification_status' => 'verified'
                    ]);
                    break;
            }

            // Send confirmation email
            $user = $this->userModel->findById($payment['user_id']);
            if ($user) {
                // EmailService::sendPaymentConfirmation($user, $payment);
            }

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment processing error: " . $e->getMessage());
        }
    }
}<?php

namespace KwathuSpace\Controllers;

use KwathuSpace\Models\Payment;
use KwathuSpace\Models\Property;
use KwathuSpace\Models\User;
use KwathuSpace\Services\PaymentService;
use KwathuSpace\Utils\Response;
use KwathuSpace\Utils\Validator;
use KwathuSpace\Middleware\AuthMiddleware;
use Exception;

class PaymentController {
    private $paymentModel;
    private $propertyModel;
    private $userModel;
    private $paymentService;

    public function __construct() {
        $this->paymentModel = new Payment();
        $this->propertyModel = new Property();
        $this->userModel = new User();
        $this->paymentService = new PaymentService();
    }

    public function initiate($data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Validate input
            $validation = Validator::validate($data, [
                'payment_type' => 'required|in:verification,featured,subscription',
                'payment_method' => 'required|in:airtel_money,tnm_mpamba,bank_transfer,paychangu',
                'amount' => 'required|numeric|min:0',
                'property_id' => 'sometimes|required_if:payment_type,verification,featured',
                'phone_number' => 'required_if:payment_method,airtel_money,tnm_mpamba'
            ]);

            if (!$validation['success']) {
                return Response::error('Validation failed', 400, $validation['errors']);
            }

            // Verify property belongs to user if provided
            if (!empty($data['property_id'])) {
                $property = $this->propertyModel->findById($data['property_id']);
                if (!$property || $property['user_id'] !== $user['user_id']) {
                    return Response::error('Invalid property or unauthorized', 403);
                }
            }

            // Calculate amount based on payment type
            $calculatedAmount = $this->calculateAmount($data['payment_type'], $data);
            if ($calculatedAmount !== (float)$data['amount']) {
                return Response::error('Invalid amount for payment type', 400);
            }

            // Create payment record
            $paymentData = [
                'user_id' => $user['user_id'],
                'property_id' => $data['property_id'] ?? null,
                'amount' => $calculatedAmount,
                'payment_type' => $data['payment_type'],
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
                'metadata' => [
                    'phone_number' => $data['phone_number'] ?? null,
                    'initiated_at' => date('c')
                ]
            ];

            $payment = $this->paymentModel->create($paymentData);

            // Initiate payment with payment gateway
            $paymentResult = $this->paymentService->initiatePayment([
                'payment_id' => $payment['id'],
                'amount' => $calculatedAmount,
                'payment_method' => $data['payment_method'],
                'phone_number' => $data['phone_number'] ?? null,
                'description' => $this->getPaymentDescription($data['payment_type'], $data)
            ]);

            // Update payment with gateway response
            $this->paymentModel->update($payment['id'], [
                'transaction_id' => $paymentResult['transaction_id'] ?? null,
                'metadata' => array_merge($paymentData['metadata'], [
                    'gateway_response' => $paymentResult,
                    'gateway' => $data['payment_method']
                ])
            ]);

            \KwathuSpace\Utils\Logger::info("Payment initiated: {$payment['id']} by user: {$user['user_id']}");

            return Response::success([
                'payment' => $payment,
                'gateway_response' => $paymentResult,
                'next_action' => $this->getNextAction($data['payment_method'])
            ], 201, 'Payment initiated successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment initiation error: " . $e->getMessage());
            return Response::error('Failed to initiate payment', 500);
        }
    }

    public function verify($paymentId, $data) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // Get payment
            $payment = $this->paymentModel->findById($paymentId);
            if (!$payment || $payment['user_id'] !== $user['user_id']) {
                return Response::error('Payment not found or unauthorized', 404);
            }

            if ($payment['status'] !== 'pending') {
                return Response::error('Payment already processed', 400);
            }

            // Verify payment with gateway
            $verificationResult = $this->paymentService->verifyPayment([
                'payment_id' => $paymentId,
                'transaction_id' => $payment['transaction_id'],
                'payment_method' => $payment['payment_method']
            ]);

            if ($verificationResult['success']) {
                // Update payment status
                $this->paymentModel->update($paymentId, [
                    'status' => 'completed',
                    'metadata' => array_merge($payment['metadata'] ?? [], [
                        'verified_at' => date('c'),
                        'verification_response' => $verificationResult
                    ])
                ]);

                // Process the payment (update property status, etc.)
                $this->processCompletedPayment($payment);

                \KwathuSpace\Utils\Logger::info("Payment verified: {$paymentId}");

                return Response::success([
                    'payment' => $this->paymentModel->findById($paymentId),
                    'message' => 'Payment verified successfully'
                ]);
            } else {
                // Payment failed
                $this->paymentModel->update($paymentId, [
                    'status' => 'failed',
                    'metadata' => array_merge($payment['metadata'] ?? [], [
                        'verification_response' => $verificationResult,
                        'failed_at' => date('c')
                    ])
                ]);

                return Response::error('Payment verification failed', 400, $verificationResult);
            }

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment verification error: " . $e->getMessage());
            return Response::error('Failed to verify payment', 500);
        }
    }

    public function getUserPayments($userId = null) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            // If no userId provided, use authenticated user's ID
            $targetUserId = $userId ?: $user['user_id'];

            // Users can only view their own payments unless they're admins
            if ($targetUserId !== $user['user_id'] && $user['user_type'] !== 'admin') {
                return Response::error('Unauthorized', 403);
            }

            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 10;

            $result = $this->paymentModel->getUserPayments($targetUserId, $page, $limit);

            return Response::paginated(
                $result['data'],
                $result['total'],
                $page,
                $limit,
                'User payments retrieved successfully'
            );

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get user payments error: " . $e->getMessage());
            return Response::error('Failed to retrieve user payments', 500);
        }
    }

    public function getPayment($paymentId) {
        try {
            $user = $GLOBALS['user'] ?? null;
            if (!$user) {
                return Response::error('Authentication required', 401);
            }

            $payment = $this->paymentModel->findById($paymentId);
            if (!$payment || $payment['user_id'] !== $user['user_id']) {
                return Response::error('Payment not found or unauthorized', 404);
            }

            return Response::success([
                'payment' => $payment
            ], 200, 'Payment retrieved successfully');

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Get payment error: " . $e->getMessage());
            return Response::error('Failed to retrieve payment', 500);
        }
    }

    private function calculateAmount($paymentType, $data) {
        $amounts = [
            'verification' => 7500, // MK7,500 for property verification
            'featured' => [
                '1_week' => 15000,
                '2_weeks' => 25000,
                '1_month' => 40000
            ],
            'subscription' => 25000 // MK25,000 for agent verification/year
        ];

        switch ($paymentType) {
            case 'verification':
                return $amounts['verification'];
            case 'featured':
                $duration = $data['duration'] ?? '1_week';
                return $amounts['featured'][$duration] ?? $amounts['featured']['1_week'];
            case 'subscription':
                return $amounts['subscription'];
            default:
                throw new Exception('Invalid payment type');
        }
    }

    private function getPaymentDescription($paymentType, $data) {
        $descriptions = [
            'verification' => 'Property Verification Fee',
            'featured' => 'Featured Listing Boost',
            'subscription' => 'Agent Verification Subscription'
        ];

        $description = $descriptions[$paymentType] ?? 'Payment';

        if (!empty($data['property_id'])) {
            $property = $this->propertyModel->findById($data['property_id']);
            if ($property) {
                $description .= " - {$property['title']}";
            }
        }

        return $description;
    }

    private function getNextAction($paymentMethod) {
        $actions = [
            'airtel_money' => 'Check your phone for Airtel Money prompt',
            'tnm_mpamba' => 'Check your phone for Mpamba prompt',
            'bank_transfer' => 'Complete bank transfer and upload receipt',
            'paychangu' => 'Complete payment on PayChangu gateway'
        ];

        return $actions[$paymentMethod] ?? 'Complete payment as instructed';
    }

    private function processCompletedPayment($payment) {
        try {
            switch ($payment['payment_type']) {
                case 'verification':
                    // Update property verification status
                    if ($payment['property_id']) {
                        $this->propertyModel->update($payment['property_id'], [
                            'verification_status' => 'pending' // Will be verified by admin
                        ]);
                    }
                    break;

                case 'featured':
                    // Make property featured
                    if ($payment['property_id']) {
                        $this->propertyModel->update($payment['property_id'], [
                            'featured' => true,
                            'featured_until' => date('Y-m-d H:i:s', strtotime('+1 week'))
                        ]);
                    }
                    break;

                case 'subscription':
                    // Verify agent account
                    $this->userModel->update($payment['user_id'], [
                        'verification_status' => 'verified'
                    ]);
                    break;
            }

            // Send confirmation email
            $user = $this->userModel->findById($payment['user_id']);
            if ($user) {
                // EmailService::sendPaymentConfirmation($user, $payment);
            }

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Payment processing error: " . $e->getMessage());
        }
    }
}