<?php

namespace StaySafeHub;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Database connection and query execution class
 * Provides PDO-based database access with prepared statements
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private int $port;

    /**
     * Private constructor for singleton pattern
     */
    private function __construct()
    {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->port = (int)(getenv('DB_PORT') ?: 3306);
        $this->dbName = getenv('DB_NAME') ?: 'staysafe_hub';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') ?: '';
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection, creating it if necessary
     * 
     * @throws PDOException if connection fails
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Establish database connection
     * 
     * @throws PDOException if connection fails
     */
    private function connect(): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->host,
            $this->port,
            $this->dbName
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => true, // Connection pooling
        ];

        try {
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            throw new PDOException('Database connection failed. Please check your configuration.');
        }
    }

    /**
     * Execute a SELECT query with prepared statement
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return array Query results
     * @throws PDOException if query fails
     */
    public function select(string $query, array $params = []): array
    {
        $stmt = $this->execute($query, $params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a SELECT query and return single row
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return array|null Single row or null if not found
     * @throws PDOException if query fails
     */
    public function selectOne(string $query, array $params = []): ?array
    {
        $stmt = $this->execute($query, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Execute an INSERT query
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return int Last inserted ID
     * @throws PDOException if query fails
     */
    public function insert(string $query, array $params = []): int
    {
        $this->execute($query, $params);
        return (int)$this->getConnection()->lastInsertId();
    }

    /**
     * Execute an UPDATE or DELETE query
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return int Number of affected rows
     * @throws PDOException if query fails
     */
    public function update(string $query, array $params = []): int
    {
        $stmt = $this->execute($query, $params);
        return $stmt->rowCount();
    }

    /**
     * Execute a query with prepared statement
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return PDOStatement Executed statement
     * @throws PDOException if query fails
     */
    public function execute(string $query, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->getConnection()->prepare($query);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log('Query execution failed: ' . $e->getMessage());
            error_log('Query: ' . $query);
            throw $e;
        }
    }

    /**
     * Begin a transaction
     * 
     * @return bool True on success
     */
    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }

    /**
     * Commit a transaction
     * 
     * @return bool True on success
     */
    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }

    /**
     * Rollback a transaction
     * 
     * @return bool True on success
     */
    public function rollback(): bool
    {
        return $this->getConnection()->rollBack();
    }

    /**
     * Check if currently in a transaction
     * 
     * @return bool True if in transaction
     */
    public function inTransaction(): bool
    {
        return $this->getConnection()->inTransaction();
    }

    /**
     * Close the database connection
     */
    public function close(): void
    {
        $this->connection = null;
    }

    /**
     * Prevent cloning of singleton
     */
    private function __clone()
    {
    }

    /**
     * Prevent unserialization of singleton
     */
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize singleton');
    }
}
