<?php
/**
 * Detailed Database Connection Test
 * This will show the exact error message
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Detailed Database Connection Test</h2>";
echo "<hr>";

// Load config
$configFile = __DIR__ . '/database/config.php';
if (!file_exists($configFile)) {
    echo "❌ Config file not found!<br>";
    exit;
}

$config = require $configFile;

echo "<h3>Connection Details:</h3>";
echo "Host: " . htmlspecialchars($config['host']) . "<br>";
echo "Database: " . htmlspecialchars($config['database']) . "<br>";
echo "Username: " . htmlspecialchars($config['username']) . "<br>";
echo "Password: " . (empty($config['password']) ? 'EMPTY!' : str_repeat('*', strlen($config['password']))) . "<br>";

// Test 1: Try connecting without selecting database
echo "<h3>Test 1: Connect to MySQL Server (without database)</h3>";
try {
    $dsn = sprintf('mysql:host=%s;charset=%s', $config['host'], $config['charset']);
    echo "DSN: " . htmlspecialchars($dsn) . "<br>";
    
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    echo "✅ Connected to MySQL server successfully!<br>";
    
    // Check MySQL version
    $stmt = $pdo->query("SELECT VERSION() as version");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "MySQL Version: " . htmlspecialchars($result['version']) . "<br>";
    
    // List available databases
    echo "<h4>Available Databases:</h4>";
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($databases as $db) {
        echo "- " . htmlspecialchars($db);
        if ($db === $config['database']) {
            echo " ✅ (This is your target database)";
        }
        echo "<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Failed to connect to MySQL server<br>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<strong>Error Code:</strong> " . $e->getCode() . "<br>";
    
    echo "<h4>Common Solutions:</h4>";
    echo "<ul>";
    echo "<li>Check if your password is correct</li>";
    echo "<li>Verify the hostname (sql309.infinityfree.com)</li>";
    echo "<li>Make sure MySQL is enabled in your InfinityFree account</li>";
    echo "<li>Check if your account has database access permissions</li>";
    echo "</ul>";
    exit;
}

// Test 2: Try connecting to specific database
echo "<h3>Test 2: Connect to Specific Database</h3>";
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', 
        $config['host'], $config['database'], $config['charset']);
    echo "DSN: " . htmlspecialchars($dsn) . "<br>";
    
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    echo "✅ Connected to database successfully!<br>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT DATABASE() as current_db");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Current Database: " . htmlspecialchars($result['current_db']) . "<br>";
    
} catch (PDOException $e) {
    echo "❌ Failed to connect to database<br>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<strong>Error Code:</strong> " . $e->getCode() . "<br>";
    
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<h4>Database doesn't exist!</h4>";
        echo "<p>You need to create the database in InfinityFree:</p>";
        echo "<ol>";
        echo "<li>Go to InfinityFree control panel</li>";
        echo "<li>Go to 'MySQL Databases'</li>";
        echo "<li>Create a new database named 'market'</li>";
        echo "<li>It will become 'if0_40982846_market'</li>";
        echo "</ol>";
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        echo "<h4>Access denied - Wrong password or username!</h4>";
        echo "<p>Double-check your MySQL password in the config file.</p>";
    }
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>If Test 1 fails: Check your MySQL credentials</li>";
echo "<li>If Test 1 passes but Test 2 fails: Create the database in InfinityFree</li>";
echo "<li>If both pass: Your connection is working!</li>";
echo "</ul>";
?>