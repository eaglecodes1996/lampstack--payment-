<?php
/**
 * Database Connection Class
 * 
 * Singleton pattern for database connections
 * Handles PDO connection with error handling
 */

class Database {
    private static $instance = null;
    private $connection = null;
    
    private function __construct() {
        // Load configuration
        $configFile = __DIR__ . '/config.php';
        if (!file_exists($configFile)) {
            throw new Exception('Database config file not found. Please copy config.example.php to config.php');
        }
        
        $config = require $configFile;
        
        // Build DSN
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['database'],
            $config['charset']
        );
        
        try {
            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            throw new Exception('Database connection failed. Please check your configuration.');
        }
    }
    
    /**
     * Get database instance (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Helper function to get database connection
 */
function getDB() {
    return Database::getInstance()->getConnection();
}
