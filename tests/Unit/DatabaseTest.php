<?php

namespace StaySafeHub\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StaySafeHub\Database;
use PDO;
use PDOException;

class DatabaseTest extends TestCase
{
    private Database $db;

    protected function setUp(): void
    {
        $this->db = Database::getInstance();
    }

    public function testGetInstanceReturnsSingleton(): void
    {
        $instance1 = Database::getInstance();
        $instance2 = Database::getInstance();
        
        $this->assertSame($instance1, $instance2);
    }

    public function testGetConnectionReturnsValidPDO(): void
    {
        try {
            $connection = $this->db->getConnection();
            $this->assertInstanceOf(PDO::class, $connection);
        } catch (PDOException $e) {
            $this->markTestSkipped('Database connection not available: ' . $e->getMessage());
        }
    }

    public function testSelectOneReturnsNullWhenNoResults(): void
    {
        try {
            $result = $this->db->selectOne(
                'SELECT * FROM users WHERE user_id = ?',
                [999999]
            );
            $this->assertNull($result);
        } catch (PDOException $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }

    public function testTransactionMethods(): void
    {
        try {
            $this->assertFalse($this->db->inTransaction());
            
            $this->db->beginTransaction();
            $this->assertTrue($this->db->inTransaction());
            
            $this->db->rollback();
            $this->assertFalse($this->db->inTransaction());
        } catch (PDOException $e) {
            $this->markTestSkipped('Database not available: ' . $e->getMessage());
        }
    }
}
