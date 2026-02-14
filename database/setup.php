<?php
/**
 * Database Setup Script
 * 
 * This script will:
 * 1. Create the database if it doesn't exist
 * 2. Run the schema migration
 * 
 * Usage: php database/setup.php
 */

require_once __DIR__ . '/db_connection.php';

echo "Market Research Platform - Database Setup\n";
echo "=========================================\n\n";

// Check if config file exists
$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    echo "✗ Config file not found!\n";
    echo "Please copy config.example.php to config.php and update with your credentials.\n";
    exit(1);
}

// Load config to get database name
$config = require $configFile;

// Check if credentials are still default
if ($config['username'] === 'your_username' || $config['password'] === 'your_password') {
    echo "⚠️  WARNING: Please update database/config.php with your actual MySQL credentials!\n";
    echo "Current values are still the defaults.\n\n";
    echo "Do you want to continue anyway? (y/n): ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    if (trim($line) !== 'y' && trim($line) !== 'Y') {
        echo "Setup cancelled. Please update config.php and try again.\n";
        exit(1);
    }
    fclose($handle);
    echo "\n";
}

echo "Step 1: Creating database connection (without database)...\n";
try {
    // Connect to MySQL server (without database) to create the database
    $dsn = sprintf(
        'mysql:host=%s;charset=%s',
        $config['host'],
        $config['charset']
    );
    
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]
    );
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database if it doesn't exist
    echo "\nStep 2: Creating database '{$config['database']}'...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created (or already exists)\n";
    
    // Now connect to the actual database
    echo "\nStep 3: Connecting to database '{$config['database']}'...\n";
    $pdo->exec("USE `{$config['database']}`");
    echo "✓ Connected to database\n";
    
} catch (PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "  1. MySQL server is running\n";
    echo "  2. Credentials in database/config.php are correct\n";
    echo "  3. User has CREATE DATABASE privileges\n";
    exit(1);
}

echo "\nStep 4: Running schema migration...\n";
echo "-----------------------------------\n";

try {
    // Read schema file
    $schemaFile = __DIR__ . '/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found: $schemaFile");
    }
    
    $sql = file_get_contents($schemaFile);
    
    // Remove comments
    $sql = preg_replace('/--.*$/m', '', $sql);
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
    
    // Split into statements
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            $stmt = trim($stmt);
            return !empty($stmt) 
                && !preg_match('/^(SET|CREATE OR REPLACE)/i', $stmt)
                && !preg_match('/^\/\*/', $stmt);
        }
    );
    
    echo "Found " . count($statements) . " SQL statements to execute\n\n";
    
    $executed = 0;
    $skipped = 0;
    
    // Note: DDL statements (CREATE TABLE, CREATE VIEW) auto-commit in MySQL
    // So we don't use transactions for schema creation
    foreach ($statements as $index => $statement) {
        $statement = trim($statement);
        if (empty($statement)) continue;
        
        // Skip if it's a comment or empty
        if (preg_match('/^(#|\/\*|--)/', $statement)) continue;
        
        try {
            $pdo->exec($statement);
            $executed++;
            if (preg_match('/CREATE TABLE/i', $statement)) {
                preg_match('/CREATE TABLE[^`]*`?([^`\s]+)`?/i', $statement, $matches);
                $tableName = $matches[1] ?? 'table';
                echo "  ✓ Created table: $tableName\n";
            } elseif (preg_match('/CREATE.*VIEW/i', $statement)) {
                preg_match('/CREATE.*VIEW[^`]*`?([^`\s]+)`?/i', $statement, $matches);
                $viewName = $matches[1] ?? 'view';
                echo "  ✓ Created view: $viewName\n";
            } elseif (preg_match('/INSERT INTO/i', $statement)) {
                echo "  ✓ Inserted default admin user\n";
            }
        } catch (PDOException $e) {
            // If table/view already exists, that's okay
            if (strpos($e->getMessage(), 'already exists') !== false) {
                $skipped++;
                continue;
            }
            throw $e;
        }
    }
    
    echo "\n✓ Migration completed successfully!\n";
    echo "  - Executed: $executed statements\n";
    if ($skipped > 0) {
        echo "  - Skipped (already exists): $skipped statements\n";
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "✓ Database setup complete!\n\n";
    echo "Default admin credentials:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n";
    echo "\n⚠️  IMPORTANT: Change the default admin password immediately!\n";
    echo "   You can do this in the admin panel once it's built.\n";
    
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    if (isset($e->getTrace()[0])) {
        echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    }
    exit(1);
}
