<?php
/**
 * Database Connection Test
 * 
 * Use this to test if your InfinityFree database connection works
 * Access via: yourdomain.com/database/test_connection.php
 */

// Prevent direct access in production
if (!isset($_GET['test'])) {
    die('Access denied. Add ?test=1 to the URL to run this test.');
}

echo "<h2>Database Connection Test</h2>";
echo "<hr>";

// Check if config file exists
$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    echo "<p style='color: red;'>❌ Config file not found! Please ensure config.php exists.</p>";
    exit;
}

echo "<p>✅ Config file found</p>";

// Load configuration
try {
    $config = require $configFile;
    echo "<p>✅ Config loaded successfully</p>";
    
    // Check if credentials are still placeholders
    if (strpos($config['host'], 'XXX') !== false || 
        strpos($config['database'], 'XXXXXXX') !== false || 
        strpos($config['username'], 'XXXXXXX') !== false ||
        $config['password'] === 'your_database_password') {
        echo "<p style='color: orange;'>⚠️ WARNING: Database credentials appear to be placeholders. Please update config.php with your actual InfinityFree database details.</p>";
    }
    
    echo "<p><strong>Connection Details:</strong></p>";
    echo "<ul>";
    echo "<li>Host: " . htmlspecialchars($config['host']) . "</li>";
    echo "<li>Database: " . htmlspecialchars($config['database']) . "</li>";
    echo "<li>Username: " . htmlspecialchars($config['username']) . "</li>";
    echo "<li>Password: " . (empty($config['password']) ? 'Empty' : str_repeat('*', strlen($config['password']))) . "</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error loading config: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

// Test database connection
echo "<h3>Testing Database Connection...</h3>";

try {
    // Build DSN
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['database'],
        $config['charset']
    );
    
    echo "<p>DSN: " . htmlspecialchars($dsn) . "</p>";
    
    // Attempt connection
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        $config['options']
    );
    
    echo "<p style='color: green;'>✅ <strong>Database connection successful!</strong></p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT VERSION() as version, DATABASE() as current_db");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Database Info:</strong></p>";
    echo "<ul>";
    echo "<li>MySQL Version: " . htmlspecialchars($result['version']) . "</li>";
    echo "<li>Current Database: " . htmlspecialchars($result['current_db']) . "</li>";
    echo "</ul>";
    
    // Check if tables exist
    echo "<h3>Checking Tables...</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<p style='color: orange;'>⚠️ No tables found. You need to import the schema.sql file.</p>";
        echo "<p><strong>Next steps:</strong></p>";
        echo "<ol>";
        echo "<li>Go to phpMyAdmin in your InfinityFree control panel</li>";
        echo "<li>Select your database</li>";
        echo "<li>Go to 'Import' tab</li>";
        echo "<li>Upload your schema.sql file</li>";
        echo "</ol>";
    } else {
        echo "<p style='color: green;'>✅ Found " . count($tables) . " tables:</p>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>" . htmlspecialchars($table) . "</li>";
        }
        echo "</ul>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ <strong>Database connection failed!</strong></p>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    
    echo "<p><strong>Common issues:</strong></p>";
    echo "<ul>";
    echo "<li>Check your database credentials in config.php</li>";
    echo "<li>Ensure your database exists in InfinityFree control panel</li>";
    echo "<li>Verify the hostname (should be like sql123.infinityfree.com)</li>";
    echo "<li>Make sure your database name includes your account prefix</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<p><em>Remember to remove this test file after setup is complete!</em></p>";
?>