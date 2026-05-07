<?php

require_once 'Database.php';
require_once 'FileUploadHandler.php';

/**
 * ReportManager
 * 
 * Handles fraud report submissions and retrieval.
 * Manages user-submitted scam reports with optional screenshot uploads.
 * 
 * Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6, 9.7
 */
class ReportManager {
    private Database $db;
    private FileUploadHandler $fileHandler;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection instance
     * @param FileUploadHandler|null $fileHandler File upload handler (optional, creates default if not provided)
     */
    public function __construct(Database $db, ?FileUploadHandler $fileHandler = null) {
        $this->db = $db;
        $this->fileHandler = $fileHandler ?? new FileUploadHandler('uploads/');
    }
    
    /**
     * Submit fraud report
     * 
     * Creates a new fraud report with optional screenshot upload.
     * 
     * @param string|null $name Reporter name (optional)
     * @param string $messageContent Message content (required)
     * @param string $scamType Type of scam (required)
     * @param array|null $screenshot Uploaded file from $_FILES (optional)
     * @param int $userId User ID of reporter
     * @return int Report ID of created report
     * @throws Exception If validation fails or database operation fails
     */
    public function submitReport(
        ?string $name,
        string $messageContent,
        string $scamType,
        ?array $screenshot,
        int $userId
    ): int {
        // Validate required fields
        if (empty($messageContent)) {
            throw new Exception('Message content is required');
        }
        
        if (empty($scamType)) {
            throw new Exception('Scam type is required');
        }
        
        // Handle screenshot upload if provided
        $screenshotPath = null;
        if ($screenshot !== null && isset($screenshot['tmp_name']) && !empty($screenshot['tmp_name'])) {
            if (!$this->fileHandler->validateUpload($screenshot)) {
                throw new Exception('Invalid file upload. Please upload JPEG, PNG, or GIF under 5MB');
            }
            
            $screenshotPath = $this->fileHandler->storeFile($screenshot);
            if ($screenshotPath === null) {
                throw new Exception('Failed to store uploaded file');
            }
        }
        
        // Insert report into database
        try {
            $sql = "INSERT INTO fraud_reports (user_id, name, message_content, scam_type, screenshot_path, created_at) 
                    VALUES (:user_id, :name, :message_content, :scam_type, :screenshot_path, NOW())";
            
            $params = [
                ':user_id' => $userId,
                ':name' => $name,
                ':message_content' => $messageContent,
                ':scam_type' => $scamType,
                ':screenshot_path' => $screenshotPath
            ];
            
            $this->db->execute($sql, $params);
            
            // Get the inserted report ID
            $reportId = (int) $this->db->getConnection()->lastInsertId();
            
            return $reportId;
        } catch (Exception $e) {
            // If database insert fails and we uploaded a file, clean it up
            if ($screenshotPath !== null) {
                $this->fileHandler->deleteFile($screenshotPath);
            }
            throw new Exception('Failed to submit report: ' . $e->getMessage());
        }
    }
    
    /**
     * Get reports by user
     * 
     * Retrieves all fraud reports submitted by a specific user.
     * 
     * @param int $userId User ID
     * @return array Array of report objects
     */
    public function getReportsByUser(int $userId): array {
        $sql = "SELECT report_id, user_id, name, message_content, scam_type, screenshot_path, created_at 
                FROM fraud_reports 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC";
        
        $params = [':user_id' => $userId];
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get all reports
     * 
     * Retrieves all fraud reports (admin only).
     * 
     * @return array Array of report objects
     */
    public function getAllReports(): array {
        $sql = "SELECT r.report_id, r.user_id, r.name, r.message_content, r.scam_type, 
                       r.screenshot_path, r.created_at, u.username, u.email
                FROM fraud_reports r
                LEFT JOIN users u ON r.user_id = u.user_id
                ORDER BY r.created_at DESC";
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Get report by ID
     * 
     * Retrieves a specific fraud report by its ID.
     * 
     * @param int $reportId Report ID
     * @return array|null Report object or null if not found
     */
    public function getReportById(int $reportId): ?array {
        $sql = "SELECT r.report_id, r.user_id, r.name, r.message_content, r.scam_type, 
                       r.screenshot_path, r.created_at, u.username, u.email
                FROM fraud_reports r
                LEFT JOIN users u ON r.user_id = u.user_id
                WHERE r.report_id = :report_id";
        
        $params = [':report_id' => $reportId];
        
        $result = $this->db->fetch($sql, $params);
        return $result ?: null;
    }
    
    /**
     * Get reports by scam type
     * 
     * Retrieves fraud reports filtered by scam type.
     * 
     * @param string $scamType Scam type to filter by
     * @return array Array of report objects
     */
    public function getReportsByScamType(string $scamType): array {
        $sql = "SELECT report_id, user_id, name, message_content, scam_type, screenshot_path, created_at 
                FROM fraud_reports 
                WHERE scam_type = :scam_type 
                ORDER BY created_at DESC";
        
        $params = [':scam_type' => $scamType];
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get report count by user
     * 
     * Returns the total number of reports submitted by a user.
     * 
     * @param int $userId User ID
     * @return int Number of reports
     */
    public function getReportCountByUser(int $userId): int {
        $sql = "SELECT COUNT(*) as count FROM fraud_reports WHERE user_id = :user_id";
        $params = [':user_id' => $userId];
        
        $result = $this->db->fetch($sql, $params);
        return (int) ($result['count'] ?? 0);
    }
    
    /**
     * Get total report count
     * 
     * Returns the total number of reports in the system.
     * 
     * @return int Total number of reports
     */
    public function getTotalReportCount(): int {
        $sql = "SELECT COUNT(*) as count FROM fraud_reports";
        
        $result = $this->db->fetch($sql);
        return (int) ($result['count'] ?? 0);
    }
    
    /**
     * Delete report
     * 
     * Deletes a fraud report and its associated screenshot.
     * 
     * @param int $reportId Report ID to delete
     * @return bool True if deleted successfully
     */
    public function deleteReport(int $reportId): bool {
        // Get report to find screenshot path
        $report = $this->getReportById($reportId);
        
        if ($report === null) {
            return false;
        }
        
        // Delete from database
        $sql = "DELETE FROM fraud_reports WHERE report_id = :report_id";
        $params = [':report_id' => $reportId];
        
        $this->db->execute($sql, $params);
        
        // Delete screenshot file if exists
        if (!empty($report['screenshot_path'])) {
            $this->fileHandler->deleteFile($report['screenshot_path']);
        }
        
        return true;
    }
}
