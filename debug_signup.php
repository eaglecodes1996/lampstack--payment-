<?php
/**
 * Debug Signup - Temporary file to diagnose registration issues
 * Delete this file after fixing the problem!
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug Signup Process</h2>";
echo "<hr>";

// Test 1: Check if config file exists and loads
echo "<h3>1. Testing Config File</h3>";
$configFile = __DIR__ . '/database/config.php';
if (!file_exists($configFile)) {
    echo "❌ Config file not found!<br>";
    exit;
}
echo "✅ Config file exists<br>";

try {
    $config = require $configFile;
    echo "✅ Config loaded successfully<br>";
    echo "Host: " . htmlspecialchars($config['host']) . "<br>";
    echo "Database: " . htmlspecialchars($config['database']) . "<br>";
    echo "Username: " . htmlspecialchars($config['username']) . "<br>";
} catch (Exception $e) {
    echo "❌ Config error: " . htmlspecialchars($e->getMessage()) . "<br>";
    exit;
}

// Test 2: Check database connection
echo "<h3>2. Testing Database Connection</h3>";
try {
    require_once __DIR__ . '/database/db_connection.php';
    $db = getDB();
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    exit;
}

// Test 3: Check if respondents table exists
echo "<h3>3. Testing Respondents Table</h3>";
try {
    $stmt = $db->query("DESCRIBE respondents");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ Respondents table exists with columns:<br>";
    foreach ($columns as $col) {
        echo "- " . htmlspecialchars($col) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Respondents table error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<strong>Solution:</strong> You need to import the database schema!<br>";
    exit;
}

// Test 4: Test session functionality
echo "<h3>4. Testing Session</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session started<br>";

// Test 5: Test auth functions
echo "<h3>5. Testing Auth Functions</h3>";
try {
    require_once __DIR__ . '/includes/respondent_auth.php';
    echo "✅ Auth functions loaded<br>";
    
    // Test CSRF token generation
    $token = csrfToken('test');
    echo "✅ CSRF token generated: " . substr($token, 0, 10) . "...<br>";
    
    // Test rate limiting
    $ip = getClientIp();
    echo "✅ Client IP: " . htmlspecialchars($ip) . "<br>";
    
} catch (Exception $e) {
    echo "❌ Auth functions error: " . htmlspecialchars($e->getMessage()) . "<br>";
    exit;
}

// Test 6: Simulate registration process
echo "<h3>6. Testing Registration Process</h3>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<strong>Processing registration...</strong><br>";
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    echo "Name: " . htmlspecialchars($name) . "<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password length: " . strlen($password) . "<br>";
    
    if (empty($name) || empty($email) || empty($password)) {
        echo "❌ Missing required fields<br>";
    } else {
        try {
            // Split name
            $nameParts = explode(' ', $name, 2);
            $first_name = trim($nameParts[0]);
            $last_name = isset($nameParts[1]) ? trim($nameParts[1]) : $first_name;
            
            echo "First name: " . htmlspecialchars($first_name) . "<br>";
            echo "Last name: " . htmlspecialchars($last_name) . "<br>";
            
            // Check if email exists
            $emailNorm = strtolower($email);
            $checkStmt = $db->prepare("SELECT id, email FROM respondents WHERE email = ? LIMIT 1");
            $checkStmt->execute([$emailNorm]);
            $existing = $checkStmt->fetch();
            
            if ($existing) {
                echo "❌ Email already exists<br>";
            } else {
                // Try to insert
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                echo "✅ Password hashed<br>";
                
                $insertStmt = $db->prepare("
                    INSERT INTO respondents (first_name, last_name, email, password_hash)
                    VALUES (?, ?, ?, ?)
                ");
                
                $result = $insertStmt->execute([
                    $first_name,
                    $last_name,
                    $emailNorm,
                    $password_hash
                ]);
                
                if ($result) {
                    $newId = $db->lastInsertId();
                    echo "✅ Registration successful! New ID: " . $newId . "<br>";
                } else {
                    echo "❌ Insert failed<br>";
                }
            }
            
        } catch (PDOException $e) {
            echo "❌ Database error: " . htmlspecialchars($e->getMessage()) . "<br>";
            echo "Error code: " . $e->getCode() . "<br>";
        } catch (Exception $e) {
            echo "❌ General error: " . htmlspecialchars($e->getMessage()) . "<br>";
        }
    }
} else {
    // Show test form
    echo '<form method="POST" style="margin-top: 20px; padding: 20px; border: 1px solid #ccc;">
        <h4>Test Registration Form</h4>
        <p><label>Name: <input type="text" name="name" value="Test User" required></label></p>
        <p><label>Email: <input type="email" name="email" value="test@example.com" required></label></p>
        <p><label>Password: <input type="password" name="password" value="test123" required></label></p>
        <p><button type="submit">Test Registration</button></p>
    </form>';
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>If all tests pass, the issue might be in the original signup.php form validation</li>";
echo "<li>If database connection fails, check your config.php credentials</li>";
echo "<li>If table doesn't exist, import schema_simple.sql via phpMyAdmin</li>";
echo "<li>Delete this debug file after fixing the issue!</li>";
echo "</ul>";
?>