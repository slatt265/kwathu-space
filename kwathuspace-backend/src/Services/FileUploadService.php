<?php

namespace KwathuSpace\Services;

use KwathuSpace\Config\Database;
use Exception;

class FileUploadService {
    private $storage;
    private $allowedTypes;
    private $maxFileSize;

    public function __construct() {
        $this->storage = Database::getInstance()->storage();
        $this->allowedTypes = explode(',', $_ENV['ALLOWED_FILE_TYPES'] ?? 'image/jpeg,image/png,image/webp,application/pdf');
        $this->maxFileSize = $_ENV['MAX_FILE_SIZE'] ?? 5 * 1024 * 1024; // 5MB default
    }

    public function uploadBase64Image($base64Data, $folder = 'general') {
        try {
            // Validate base64 data
            if (strpos($base64Data, ';base64,') === false) {
                throw new Exception('Invalid base64 data');
            }

            list($type, $data) = explode(';', $base64Data);
            list(, $data) = explode(',', $data);
            $extension = $this->getExtensionFromMimeType($type);

            // Decode base64 data
            $fileData = base64_decode($data);
            if ($fileData === false) {
                throw new Exception('Failed to decode base64 data');
            }

            // Check file size
            if (strlen($fileData) > $this->maxFileSize) {
                throw new Exception('File size exceeds limit');
            }

            // Generate unique filename
            $filename = $this->generateFilename($extension);
            $filePath = "$folder/$filename";

            // Upload to Supabase Storage
            $result = $this->storage->upload($filePath, $fileData, [
                'contentType' => $this->getMimeTypeFromExtension($extension)
            ]);

            // Get public URL
            $publicUrl = $this->storage->getPublicUrl($filePath);

            return $publicUrl;

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("File upload error: " . $e->getMessage());
            throw new Exception('Failed to upload file: ' . $e->getMessage());
        }
    }

    public function uploadFile($file, $folder = 'general') {
        try {
            // Validate file
            if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('File upload error');
            }

            // Check file type
            $mimeType = mime_content_type($file['tmp_name']);
            if (!in_array($mimeType, $this->allowedTypes)) {
                throw new Exception('File type not allowed');
            }

            // Check file size
            if ($file['size'] > $this->maxFileSize) {
                throw new Exception('File size exceeds limit');
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $this->generateFilename($extension);
            $filePath = "$folder/$filename";

            // Read file data
            $fileData = file_get_contents($file['tmp_name']);
            if ($fileData === false) {
                throw new Exception('Failed to read file');
            }

            // Upload to Supabase Storage
            $result = $this->storage->upload($filePath, $fileData, [
                'contentType' => $mimeType
            ]);

            // Get public URL
            $publicUrl = $this->storage->getPublicUrl($filePath);

            return $publicUrl;

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("File upload error: " . $e->getMessage());
            throw new Exception('Failed to upload file: ' . $e->getMessage());
        }
    }

    public function deleteFile($fileUrl) {
        try {
            // Extract file path from URL
            $path = parse_url($fileUrl, PHP_URL_PATH);
            $filePath = ltrim($path, '/storage/v1/object/public/');

            // Delete from Supabase Storage
            $result = $this->storage->remove([$filePath]);

            return true;

        } catch (Exception $e) {
            \KwathuSpace\Utils\Logger::error("File delete error: " . $e->getMessage());
            return false;
        }
    }

    private function getExtensionFromMimeType($mimeType) {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf'
        ];

        // Extract mime type from base64 header
        $mimeType = str_replace('data:', '', $mimeType);
        
        return $mimeMap[$mimeType] ?? 'bin';
    }

    private function getMimeTypeFromExtension($extension) {
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf'
        ];

        return $mimeMap[strtolower($extension)] ?? 'application/octet-stream';
    }

    private function generateFilename($extension) {
        $timestamp = time();
        $random = bin2hex(random_bytes(8));
        return "{$timestamp}_{$random}.{$extension}";
    }

    public function validateImage($base64Data) {
        try {
            list($type, $data) = explode(';', $base64Data);
            list(, $data) = explode(',', $data);
            
            $fileData = base64_decode($data);
            $image = imagecreatefromstring($fileData);
            
            if ($image === false) {
                return false;
            }
            
            imagedestroy($image);
            return true;

        } catch (Exception $e) {
            return false;
        }
    }
}