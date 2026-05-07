<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../backend/AlertPublisher.php';
require_once __DIR__ . '/../../backend/Database.php';

/**
 * Unit tests for AlertPublisher
 * 
 * Tests alert creation, updates, retrieval, and broadcast logic.
 * Requirements: 13.6, 13.7, 14.1-14.5
 */
class AlertPublisherTest extends TestCase {
    private $db;
    private $alertPublisher;
    
    protected function setUp(): void {
        $this->db = $this->createMock(Database::class);
        $this->alertPublisher = new AlertPublisher($this->db);
    }
    
    /**
     * Test create alert successfully
     */
    public function testCreateAlert(): void {
        $title = 'New WhatsApp Scam Alert';
        $message = 'Beware of fake prize notifications on WhatsApp';
        $threatType = 'whatsapp_scam';
        $createdBy = 1;
        
        $mockPdo = $this->createMock(PDO::class);
        $mockPdo->expects($this->once())
            ->method('lastInsertId')
            ->willReturn('15');
        
        $this->db->expects($this->exactly(2))
            ->method('execute')
            ->willReturn(true);
        
        $this->db->expects($this->once())
            ->method('getConnection')
            ->willReturn($mockPdo);
        
        // Mock fetch for getAlertById call
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn([
                'alert_id' => 15,
                'title' => $title,
                'message' => $message,
                'threat_type' => $threatType,
                'created_by' => $createdBy,
                'created_at' => '2024-01-01 10:00:00',
                'updated_at' => '2024-01-01 10:00:00'
            ]);
        
        $alertId = $this->alertPublisher->createAlert($title, $message, $threatType, $createdBy);
        
        $this->assertEquals(15, $alertId);
    }
    
    /**
     * Test create alert with empty title fails
     */
    public function testCreateAlertWithEmptyTitleFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Alert title is required');
        
        $this->alertPublisher->createAlert('', 'Message', 'threat_type', 1);
    }
    
    /**
     * Test create alert with empty message fails
     */
    public function testCreateAlertWithEmptyMessageFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Alert message is required');
        
        $this->alertPublisher->createAlert('Title', '', 'threat_type', 1);
    }
    
    /**
     * Test create alert with empty threat type fails
     */
    public function testCreateAlertWithEmptyThreatTypeFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Threat type is required');
        
        $this->alertPublisher->createAlert('Title', 'Message', '', 1);
    }
    
    /**
     * Test update alert successfully
     */
    public function testUpdateAlert(): void {
        $id = 10;
        $title = 'Updated Alert Title';
        $message = 'Updated alert message';
        
        $this->db->expects($this->exactly(2))
            ->method('execute')
            ->willReturn(true);
        
        // Mock fetch for getAlertById call
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn([
                'alert_id' => $id,
                'title' => $title,
                'message' => $message,
                'threat_type' => 'phishing',
                'created_by' => 1,
                'created_at' => '2024-01-01 10:00:00',
                'updated_at' => '2024-01-01 11:00:00'
            ]);
        
        $result = $this->alertPublisher->updateAlert($id, $title, $message);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test get recent alerts
     */
    public function testGetRecentAlerts(): void {
        $expectedAlerts = [
            [
                'alert_id' => 3,
                'title' => 'Alert 3',
                'message' => 'Most recent alert',
                'threat_type' => 'phishing',
                'created_at' => '2024-01-03 10:00:00'
            ],
            [
                'alert_id' => 2,
                'title' => 'Alert 2',
                'message' => 'Second alert',
                'threat_type' => 'fake_job',
                'created_at' => '2024-01-02 10:00:00'
            ],
            [
                'alert_id' => 1,
                'title' => 'Alert 1',
                'message' => 'First alert',
                'threat_type' => 'whatsapp_scam',
                'created_at' => '2024-01-01 10:00:00'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedAlerts);
        
        $alerts = $this->alertPublisher->getRecentAlerts(10);
        
        $this->assertCount(3, $alerts);
        // Verify newest first
        $this->assertEquals('Alert 3', $alerts[0]['title']);
        $this->assertEquals('Alert 1', $alerts[2]['title']);
    }
    
    /**
     * Test get recent alerts with custom limit
     */
    public function testGetRecentAlertsWithCustomLimit(): void {
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->with(
                $this->anything(),
                $this->equalTo([':limit' => 5])
            )
            ->willReturn([]);
        
        $this->alertPublisher->getRecentAlerts(5);
    }
    
    /**
     * Test get alerts by threat type
     */
    public function testGetAlertsByThreatType(): void {
        $threatType = 'phishing';
        $expectedAlerts = [
            [
                'alert_id' => 1,
                'title' => 'Phishing Alert 1',
                'threat_type' => 'phishing'
            ],
            [
                'alert_id' => 2,
                'title' => 'Phishing Alert 2',
                'threat_type' => 'phishing'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->with(
                $this->anything(),
                $this->equalTo([':threat_type' => $threatType, ':limit' => 10])
            )
            ->willReturn($expectedAlerts);
        
        $alerts = $this->alertPublisher->getAlertsByThreatType($threatType);
        
        $this->assertCount(2, $alerts);
        $this->assertEquals('phishing', $alerts[0]['threat_type']);
        $this->assertEquals('phishing', $alerts[1]['threat_type']);
    }
    
    /**
     * Test get alert by ID
     */
    public function testGetAlertById(): void {
        $alertId = 5;
        $expectedAlert = [
            'alert_id' => 5,
            'title' => 'Test Alert',
            'message' => 'Test message',
            'threat_type' => 'phishing',
            'created_by' => 1,
            'created_at' => '2024-01-01 10:00:00',
            'updated_at' => '2024-01-01 10:00:00'
        ];
        
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn($expectedAlert);
        
        $alert = $this->alertPublisher->getAlertById($alertId);
        
        $this->assertNotNull($alert);
        $this->assertEquals(5, $alert['alert_id']);
        $this->assertEquals('Test Alert', $alert['title']);
    }
    
    /**
     * Test get alert by ID returns null when not found
     */
    public function testGetAlertByIdReturnsNullWhenNotFound(): void {
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn(false);
        
        $alert = $this->alertPublisher->getAlertById(999);
        
        $this->assertNull($alert);
    }
    
    /**
     * Test delete alert
     */
    public function testDeleteAlert(): void {
        $id = 10;
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $result = $this->alertPublisher->deleteAlert($id);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test get total alert count
     */
    public function testGetTotalAlertCount(): void {
        $this->db->expects($this->once())
            ->method('fetch')
            ->willReturn(['count' => 25]);
        
        $count = $this->alertPublisher->getTotalAlertCount();
        
        $this->assertEquals(25, $count);
    }
    
    /**
     * Test broadcast to active sessions creates broadcast file
     */
    public function testBroadcastToActiveSessions(): void {
        $alert = [
            'alert_id' => 1,
            'title' => 'Test Alert',
            'message' => 'Test broadcast',
            'threat_type' => 'phishing'
        ];
        
        // Clean up any existing broadcast file
        $broadcastFile = __DIR__ . '/../../uploads/alerts_broadcast.json';
        if (file_exists($broadcastFile)) {
            unlink($broadcastFile);
        }
        
        $this->alertPublisher->broadcastToActiveSessions($alert);
        
        // Verify broadcast file was created
        $this->assertFileExists($broadcastFile);
        
        // Verify content
        $content = file_get_contents($broadcastFile);
        $broadcasts = json_decode($content, true);
        
        $this->assertIsArray($broadcasts);
        $this->assertCount(1, $broadcasts);
        $this->assertEquals('Test Alert', $broadcasts[0]['alert']['title']);
        
        // Clean up
        unlink($broadcastFile);
    }
}
