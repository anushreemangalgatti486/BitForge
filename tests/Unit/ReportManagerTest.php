<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../backend/ReportManager.php';
require_once __DIR__ . '/../../backend/Database.php';
require_once __DIR__ . '/../../backend/FileUploadHandler.php';

/**
 * Unit tests for ReportManager
 * 
 * Tests report submission, retrieval, and file upload validation.
 * Requirements: 9.1-9.8
 */
class ReportManagerTest extends TestCase {
    private $db;
    private $fileHandler;
    private $reportManager;
    
    protected function setUp(): void {
        // Create mock database
        $this->db = $this->createMock(Database::class);
        
        // Create mock file handler
        $this->fileHandler = $this->createMock(FileUploadHandler::class);
        
        // Create ReportManager with mocks
        $this->reportManager = new ReportManager($this->db, $this->fileHandler);
    }
    
    /**
     * Test valid report submission without screenshot
     */
    public function testSubmitReportWithoutScreenshot(): void {
        $userId = 1;
        $name = 'John Doe';
        $messageContent = 'I received a suspicious message asking for my bank details.';
        $scamType = 'phishing';
        
        // Mock database execute to succeed
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        // Mock getConnection and lastInsertId
        $mockPdo = $this->createMock(PDO::class);
        $mockPdo->expects($this->once())
            ->method('lastInsertId')
            ->willReturn('123');
        
        $this->db->expects($this->once())
            ->method('getConnection')
            ->willReturn($mockPdo);
        
        $reportId = $this->reportManager->submitReport(
            $name,
            $messageContent,
            $scamType,
            null,
            $userId
        );
        
        $this->assertEquals(123, $reportId);
    }
    
    /**
     * Test valid report submission with screenshot
     */
    public function testSubmitReportWithScreenshot(): void {
        $userId = 1;
        $name = 'Jane Smith';
        $messageContent = 'Fake job offer scam';
        $scamType = 'fake_job';
        $screenshot = [
            'tmp_name' => '/tmp/phpXXXXXX',
            'name' => 'scam_screenshot.jpg',
            'size' => 1024000,
            'error' => UPLOAD_ERR_OK
        ];
        
        // Mock file handler validation and storage
        $this->fileHandler->expects($this->once())
            ->method('validateUpload')
            ->with($screenshot)
            ->willReturn(true);
        
        $this->fileHandler->expects($this->once())
            ->method('storeFile')
            ->with($screenshot)
            ->willReturn('1234567890_abcdef.jpg');
        
        // Mock database execute
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $mockPdo = $this->createMock(PDO::class);
        $mockPdo->expects($this->once())
            ->method('lastInsertId')
            ->willReturn('456');
        
        $this->db->expects($this->once())
            ->method('getConnection')
            ->willReturn($mockPdo);
        
        $reportId = $this->reportManager->submitReport(
            $name,
            $messageContent,
            $scamType,
            $screenshot,
            $userId
        );
        
        $this->assertEquals(456, $reportId);
    }
    
    /**
     * Test report submission with empty message content fails
     */
    public function testSubmitReportWithEmptyMessageFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Message content is required');
        
        $this->reportManager->submitReport(
            'Test User',
            '',  // Empty message
            'phishing',
            null,
            1
        );
    }
    
    /**
     * Test report submission with empty scam type fails
     */
    public function testSubmitReportWithEmptyScamTypeFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Scam type is required');
        
        $this->reportManager->submitReport(
            'Test User',
            'Valid message content',
            '',  // Empty scam type
            null,
            1
        );
    }
    
    /**
     * Test report submission with invalid file upload fails
     */
    public function testSubmitReportWithInvalidFileFails(): void {
        $screenshot = [
            'tmp_name' => '/tmp/phpXXXXXX',
            'name' => 'invalid.exe',
            'size' => 1024000,
            'error' => UPLOAD_ERR_OK
        ];
        
        // Mock file handler to reject invalid file
        $this->fileHandler->expects($this->once())
            ->method('validateUpload')
            ->with($screenshot)
            ->willReturn(false);
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid file upload');
        
        $this->reportManager->submitReport(
            'Test User',
            'Valid message',
            'phishing',
            $screenshot,
            1
        );
    }
    
    /**
     * Test get reports by user
     */
    public function testGetReportsByUser(): void {
        $userId = 1;
        $expectedReports = [
            [
                'report_id' => 1,
                'user_id' => 1,
                'name' => 'John Doe',
                'message_content' => 'Scam message',
                'scam_type' => 'phishing',
                'screenshot_path' => null,
                'created_at' => '2024-01-01 10:00:00'
            ],
            [
                'report_id' => 2,
                'user_id' => 1,
                'name' => 'John Doe',
                'message_content' => 'Another scam',
                'scam_type' => 'fake_job',
                'screenshot_path' => 'screenshot.jpg',
                'created_at' => '2024-01-02 11:00:00'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedReports);
        
        $reports = $this->reportManager->getReportsByUser($userId);
        
        $this->assertCount(2, $reports);
        $this->assertEquals($expectedReports, $reports);
    }
    
    /**
     * Test get all reports
     */
    public function testGetAllReports(): void {
        $expectedReports = [
            [
                'report_id' => 1,
                'user_id' => 1,
                'username' => 'user1',
                'email' => 'user1@example.com',
                'message_content' => 'Scam 1',
                'scam_type' => 'phishing'
            ],
            [
                'report_id' => 2,
                'user_id' => 2,
                'username' => 'user2',
                'email' => 'user2@example.com',
                'message_content' => 'Scam 2',
                'scam_type' => 'otp_scam'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedReports);
        
        $reports = $this->reportManager->getAllReports();
        
        $this->assertCount(2, $reports);
        $this->assertEquals($expectedReports, $reports);
    }
    
    /**
     * Test get report count by user
     */
    public function testGetReportCountByUser(): void {
        $userId = 1;
        
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn(['count' => 5]);
        
        $count = $this->reportManager->getReportCountByUser($userId);
        
        $this->assertEquals(5, $count);
    }
    
    /**
     * Test get total report count
     */
    public function testGetTotalReportCount(): void {
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn(['count' => 42]);
        
        $count = $this->reportManager->getTotalReportCount();
        
        $this->assertEquals(42, $count);
    }
}
