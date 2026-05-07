<?php

/**
 * FileUploadHandler
 * 
 * Handles secure file uploads with MIME type and size validation.
 * Validates uploaded files for allowed formats (JPEG, PNG, GIF) and size limits (5MB).
 * 
 * Requirements: 9.5, 9.8, 15.3
 */
class FileUploadHandler {
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif'
    ];
    
    private const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB in bytes
    
    private string $uploadDirectory;
    
    /**
     * Constructor
     * 
     * @param string $uploadDirectory Directory where files will be stored
     */
    public function __construct(string $uploadDirectory = 'uploads/') {
        $this->uploadDirectory = rtrim($uploadDirectory, '/') . '/';
        
        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadDirectory)) {
            mkdir($this->uploadDirectory, 0755, true);
        }
    }
    
    /**
     * Validate uploaded file
     * 
     * Checks MIME type and file size against allowed values.
     * 
     * @param array $file The $_FILES array element for the uploaded file
     * @return bool True if file is valid, false otherwise
     */
    public function validateUpload(array $file): bool {
        // Check if file was uploaded without errors
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        // Check file size
        if (!isset($file['size']) || $file['size'] > self::MAX_FILE_SIZE) {
            return false;
        }
        
        // Check MIME type using finfo
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Store uploaded file with unique filename
     * 
     * Generates a unique filename to prevent collisions and stores the file securely.
     * 
     * @param array $file The $_FILES array element for the uploaded file
     * @return string|null The stored file path relative to upload directory, or null on failure
     */
    public function storeFile(array $file): ?string {
        if (!$this->validateUpload($file)) {
            return null;
        }
        
        // Generate unique filename
        $extension = $this->getFileExtension($file['name']);
        $uniqueFilename = $this->generateUniqueFilename($extension);
        $targetPath = $this->uploadDirectory . $uniqueFilename;
        
        // Move uploaded file to target location
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $uniqueFilename;
        }
        
        return null;
    }
    
    /**
     * Get file extension from filename
     * 
     * @param string $filename Original filename
     * @return string File extension (lowercase, without dot)
     */
    private function getFileExtension(string $filename): string {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        return strtolower($extension);
    }
    
    /**
     * Generate unique filename
     * 
     * Creates a unique filename using timestamp and random bytes.
     * 
     * @param string $extension File extension
     * @return string Unique filename
     */
    private function generateUniqueFilename(string $extension): string {
        $timestamp = time();
        $randomBytes = bin2hex(random_bytes(16));
        return "{$timestamp}_{$randomBytes}.{$extension}";
    }
    
    /**
     * Get allowed MIME types
     * 
     * @return array List of allowed MIME types
     */
    public static function getAllowedMimeTypes(): array {
        return self::ALLOWED_MIME_TYPES;
    }
    
    /**
     * Get maximum file size
     * 
     * @return int Maximum file size in bytes
     */
    public static function getMaxFileSize(): int {
        return self::MAX_FILE_SIZE;
    }
    
    /**
     * Delete file
     * 
     * Removes a file from the upload directory.
     * 
     * @param string $filename Filename to delete
     * @return bool True if file was deleted, false otherwise
     */
    public function deleteFile(string $filename): bool {
        $filePath = $this->uploadDirectory . $filename;
        
        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }
        
        return false;
    }
}
