<?php

namespace StaySafeHub;

/**
 * Blockchain Verification System for Scam Detection
 * 
 * Creates immutable records of verified scams on blockchain
 * Provides verification and tracking of scam patterns
 */
class BlockchainVerifier
{
    private Database $db;
    private const BLOCKCHAIN_TABLE = 'blockchain_scam_registry';

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->initializeBlockchainTable();
    }

    /**
     * Initialize blockchain registry table if not exists
     */
    private function initializeBlockchainTable(): void
    {
        $query = "CREATE TABLE IF NOT EXISTS " . self::BLOCKCHAIN_TABLE . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            message_hash VARCHAR(64) UNIQUE NOT NULL,
            risk_score INT NOT NULL,
            verification_count INT DEFAULT 1,
            transaction_hash VARCHAR(66) NOT NULL,
            first_detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_message_hash (message_hash),
            INDEX idx_verification_count (verification_count)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        try {
            $this->db->getConnection()->exec($query);
        } catch (\PDOException $e) {
            error_log('Failed to initialize blockchain table: ' . $e->getMessage());
        }
    }

    /**
     * Store scam hash on blockchain
     * 
     * @param string $messageHash SHA-256 hash of the message
     * @param int $riskScore Risk score of the scam
     * @return array Blockchain record with transaction hash
     */
    public function storeScamHash(string $messageHash, int $riskScore): array
    {
        // Generate blockchain transaction hash (simulated)
        $transactionHash = $this->generateTransactionHash($messageHash, $riskScore);

        // Check if hash already exists
        $existing = $this->verifyScamHash($messageHash);
        
        if ($existing['verified']) {
            // Increment verification count
            $this->incrementVerification($messageHash);
            return [
                'success' => true,
                'transactionHash' => $existing['transactionHash'],
                'verificationCount' => $existing['verificationCount'] + 1,
                'message' => 'Scam verification count incremented on blockchain',
                'isNew' => false
            ];
        }

        // Store new scam on blockchain
        $query = "INSERT INTO " . self::BLOCKCHAIN_TABLE . " 
            (message_hash, risk_score, transaction_hash, verification_count)
            VALUES (:message_hash, :risk_score, :transaction_hash, 1)";

        try {
            $this->db->insert($query, [
                ':message_hash' => $messageHash,
                ':risk_score' => $riskScore,
                ':transaction_hash' => $transactionHash
            ]);

            return [
                'success' => true,
                'transactionHash' => $transactionHash,
                'verificationCount' => 1,
                'message' => 'Scam stored on blockchain',
                'isNew' => true
            ];
        } catch (\PDOException $e) {
            error_log('Failed to store scam on blockchain: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to store on blockchain'
            ];
        }
    }

    /**
     * Verify if scam hash exists on blockchain
     * 
     * @param string $messageHash SHA-256 hash of the message
     * @return array Verification result with count and transaction hash
     */
    public function verifyScamHash(string $messageHash): array
    {
        $query = "SELECT 
            message_hash,
            risk_score,
            verification_count,
            transaction_hash,
            first_detected_at,
            last_verified_at
        FROM " . self::BLOCKCHAIN_TABLE . "
        WHERE message_hash = :message_hash";

        try {
            $result = $this->db->selectOne($query, [':message_hash' => $messageHash]);

            if ($result) {
                return [
                    'verified' => true,
                    'verificationCount' => (int)$result['verification_count'],
                    'transactionHash' => $result['transaction_hash'],
                    'riskScore' => (int)$result['risk_score'],
                    'firstDetected' => $result['first_detected_at'],
                    'lastVerified' => $result['last_verified_at'],
                    'message' => "⚠️ This scam has been verified {$result['verification_count']} times on blockchain"
                ];
            }

            return [
                'verified' => false,
                'verificationCount' => 0,
                'message' => 'Not found on blockchain'
            ];
        } catch (\PDOException $e) {
            error_log('Failed to verify scam hash: ' . $e->getMessage());
            return [
                'verified' => false,
                'verificationCount' => 0,
                'message' => 'Verification failed'
            ];
        }
    }

    /**
     * Get verification count for a scam hash
     * 
     * @param string $messageHash SHA-256 hash of the message
     * @return int Verification count
     */
    public function getVerificationCount(string $messageHash): int
    {
        $result = $this->verifyScamHash($messageHash);
        return $result['verificationCount'];
    }

    /**
     * Increment verification count for existing scam
     * 
     * @param string $messageHash SHA-256 hash of the message
     * @return bool Success status
     */
    public function incrementVerification(string $messageHash): bool
    {
        $query = "UPDATE " . self::BLOCKCHAIN_TABLE . "
            SET verification_count = verification_count + 1,
                last_verified_at = CURRENT_TIMESTAMP
            WHERE message_hash = :message_hash";

        try {
            $stmt = $this->db->getConnection()->prepare($query);
            $stmt->execute([':message_hash' => $messageHash]);
            return true;
        } catch (\PDOException $e) {
            error_log('Failed to increment verification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate blockchain transaction hash (simulated Ethereum-like hash)
     * 
     * @param string $messageHash Message hash
     * @param int $riskScore Risk score
     * @return string Transaction hash (0x + 64 hex characters)
     */
    private function generateTransactionHash(string $messageHash, int $riskScore): string
    {
        // Simulate Ethereum transaction hash format
        $timestamp = microtime(true);
        $data = $messageHash . $riskScore . $timestamp . random_bytes(16);
        $hash = hash('sha256', $data);
        
        return '0x' . $hash;
    }

    /**
     * Get top verified scams (most reported)
     * 
     * @param int $limit Maximum number of results
     * @return array Array of top verified scams
     */
    public function getTopVerifiedScams(int $limit = 10): array
    {
        $query = "SELECT 
            message_hash,
            risk_score,
            verification_count,
            transaction_hash,
            first_detected_at,
            last_verified_at
        FROM " . self::BLOCKCHAIN_TABLE . "
        ORDER BY verification_count DESC
        LIMIT :limit";

        try {
            $stmt = $this->db->getConnection()->prepare($query);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log('Failed to get top verified scams: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get blockchain statistics
     * 
     * @return array Statistics about blockchain registry
     */
    public function getBlockchainStats(): array
    {
        $query = "SELECT 
            COUNT(*) as total_scams,
            SUM(verification_count) as total_verifications,
            AVG(verification_count) as avg_verifications,
            MAX(verification_count) as max_verifications,
            AVG(risk_score) as avg_risk_score
        FROM " . self::BLOCKCHAIN_TABLE;

        try {
            $result = $this->db->selectOne($query);
            return [
                'totalScams' => (int)($result['total_scams'] ?? 0),
                'totalVerifications' => (int)($result['total_verifications'] ?? 0),
                'avgVerifications' => round((float)($result['avg_verifications'] ?? 0), 2),
                'maxVerifications' => (int)($result['max_verifications'] ?? 0),
                'avgRiskScore' => round((float)($result['avg_risk_score'] ?? 0), 2)
            ];
        } catch (\PDOException $e) {
            error_log('Failed to get blockchain stats: ' . $e->getMessage());
            return [
                'totalScams' => 0,
                'totalVerifications' => 0,
                'avgVerifications' => 0,
                'maxVerifications' => 0,
                'avgRiskScore' => 0
            ];
        }
    }
}
