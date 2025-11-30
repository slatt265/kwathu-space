<?php

namespace KwathuSpace\Services;

use GuzzleHttp\Client;
use Exception;

class PaymentService {
    private $client;
    private $config;

    public function __construct() {
        $this->client = new Client([
            'timeout' => 30,
            'verify' => $_ENV['APP_ENV'] === 'production'
        ]);

        $this->config = [
            'paychangu' => [
                'api_key' => $_ENV['PAYCHANGU_API_KEY'],
                'base_url' => 'https://api.paychangu.com/v1'
            ],
            'airtel_money' => [
                'api_key' => $_ENV['AIRTEL_MONEY_API_KEY'],
                'base_url' => 'https://openapi.airtel.mw'
            ],
            'tnm_mpamba' => [
                'api_key' => $_ENV['TNM_MPAMBA_API_KEY'],
                'base_url' => 'https://api.mpamba.tnm.mw'
            ]
        ];
    }

    public function initiatePayment($paymentData) {
        $method = $paymentData['payment_method'];
        
        switch ($method) {
            case 'paychangu':
                return $this->initiatePaychanguPayment($paymentData);
            case 'airtel_money':
                return $this->initiateAirtelMoneyPayment($paymentData);
            case 'tnm_mpamba':
                return $this->initiateTnmMpambaPayment($paymentData);
            case 'bank_transfer':
                return $this->generateBankTransferDetails($paymentData);
            default:
                throw new Exception('Unsupported payment method');
        }
    }

    public function verifyPayment($verificationData) {
        $method = $verificationData['payment_method'];
        
        switch ($method) {
            case 'paychangu':
                return $this->verifyPaychanguPayment($verificationData);
            case 'airtel_money':
                return $this->verifyAirtelMoneyPayment($verificationData);
            case 'tnm_mpamba':
                return $this->verifyTnmMpambaPayment($verificationData);
            case 'bank_transfer':
                return $this->verifyBankTransfer($verificationData);
            default:
                throw new Exception('Unsupported payment method');
        }
    }

    private function initiatePaychanguPayment($paymentData) {
        try {
            $config = $this->config['paychangu'];
            
            $response = $this->client->post($config['base_url'] . '/payments', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $config['api_key'],
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'amount' => $paymentData['amount'],
                    'currency' => 'MWK',
                    'reference' => $paymentData['payment_id'],
                    'description' => $paymentData['description'],
                    'callback_url' => $_ENV['APP_URL'] . '/api/payments/callback/paychangu',
                    'return_url' => $_ENV['APP_URL'] . '/payment/success'
                ]
            ]);

            $result = json_decode($response->getBody(), true);

            return [
                'success' => true,
                'transaction_id' => $result['data']['transaction_id'] ?? null,
                'checkout_url' => $result['data']['checkout_url'] ?? null,
                'message' => 'Payment initiated successfully'
            ];

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Paychangu payment initiation error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to initiate Paychangu payment'
            ];
        }
    }

    private function initiateAirtelMoneyPayment($paymentData) {
        try {
            $config = $this->config['airtel_money'];
            
            $response = $this->client->post($config['base_url'] . '/merchant/v1/payments/', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $config['api_key'],
                    'Content-Type' => 'application/json',
                    'X-Country' => 'MW',
                    'X-Currency' => 'MWK'
                ],
                'json' => [
                    'reference' => $paymentData['payment_id'],
                    'subscriber' => [
                        'country' => 'MW',
                        'currency' => 'MWK',
                        'msisdn' => $this->formatPhoneNumber($paymentData['phone_number'])
                    ],
                    'transaction' => [
                        'amount' => $paymentData['amount'],
                        'country' => 'MW',
                        'currency' => 'MWK'
                    ]
                ]
            ]);

            $result = json_decode($response->getBody(), true);

            return [
                'success' => true,
                'transaction_id' => $result['data']['transaction_id'] ?? null,
                'message' => 'Airtel Money payment initiated. Check your phone for prompt.'
            ];

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Airtel Money payment initiation error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to initiate Airtel Money payment'
            ];
        }
    }

    private function initiateTnmMpambaPayment($paymentData) {
        try {
            $config = $this->config['tnm_mpamba'];
            
            // TNM Mpamba API integration would go here
            // This is a mock implementation
            $transactionId = 'TNM_' . uniqid();

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'message' => 'TNM Mpamba payment initiated. Check your phone for prompt.'
            ];

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("TNM Mpamba payment initiation error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Failed to initiate TNM Mpamba payment'
            ];
        }
    }

    private function generateBankTransferDetails($paymentData) {
        // Generate bank transfer details
        return [
            'success' => true,
            'bank_name' => 'Standard Bank Malawi',
            'account_name' => 'KwathuSpace Limited',
            'account_number' => '0140000000000',
            'branch_code' => '01000',
            'reference' => $paymentData['payment_id'],
            'message' => 'Please transfer the amount to the bank account above and upload the receipt.'
        ];
    }

    private function verifyPaychanguPayment($verificationData) {
        try {
            $config = $this->config['paychangu'];
            
            $response = $this->client->get($config['base_url'] . '/payments/' . $verificationData['transaction_id'], [
                'headers' => [
                    'Authorization' => 'Bearer ' . $config['api_key']
                ]
            ]);

            $result = json_decode($response->getBody(), true);

            return [
                'success' => $result['data']['status'] === 'successful',
                'status' => $result['data']['status'],
                'message' => $result['data']['message'] ?? 'Payment verification completed'
            ];

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Paychangu payment verification error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Payment verification failed'
            ];
        }
    }

    private function verifyAirtelMoneyPayment($verificationData) {
        try {
            $config = $this->config['airtel_money'];
            
            $response = $this->client->get($config['base_url'] . '/standard/v1/payments/' . $verificationData['transaction_id'], [
                'headers' => [
                    'Authorization' => 'Bearer ' . $config['api_key']
                ]
            ]);

            $result = json_decode($response->getBody(), true);

            return [
                'success' => $result['data']['status'] === 'TS',
                'status' => $result['data']['status'],
                'message' => 'Airtel Money payment verified'
            ];

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("Airtel Money payment verification error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Airtel Money payment verification failed'
            ];
        }
    }

    private function verifyTnmMpambaPayment($verificationData) {
        // Mock implementation for TNM Mpamba verification
        // In production, this would call the actual TNM Mpamba API
        return [
            'success' => true,
            'status' => 'completed',
            'message' => 'TNM Mpamba payment verified successfully'
        ];
    }

    private function verifyBankTransfer($verificationData) {
        // Bank transfer verification would typically involve:
        // 1. Checking if receipt was uploaded
        // 2. Manual verification by admin
        // 3. Or integration with bank API if available
        
        return [
            'success' => false,
            'message' => 'Bank transfer requires manual verification. Please contact support.'
        ];
    }

    private function formatPhoneNumber($phone) {
        // Format phone number to international format
        $phone = preg_replace('/\D/', '', $phone);
        
        if (strpos($phone, '265') === 0) {
            return $phone;
        } elseif (strpos($phone, '0') === 0) {
            return '265' . substr($phone, 1);
        } else {
            return '265' . $phone;
        }
    }
}