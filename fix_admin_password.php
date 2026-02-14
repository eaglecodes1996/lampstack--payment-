<?php
/**
 * Fix Admin Password - Generate and Set Correct Hash
 * Access via: yourdomain.com/fix_admin_password.php?fix=1
 */

// Prevent direct access
if (!isset($_GET['fix'])) {
    die('Access denied. Add ?fix=1 to the URL to run this fix.');
}

echo "<h2>Fix Admin Password</h2>";
echo "<hr>";

require_once __DIR__ . '/database/db_connection.php';

try {
    $db = getDB();
    echo "<p>✅ Database connection successful</p>";
    
    // Generate a fresh password hash for 'admin123'
    $password = 'admin123';
    $newHash = password_hash($password, PASSWORD_BCRYPT);
    
    echo "<h3>Generating New Password Hash:</h3>";
    echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
    echo "<p><strong>New Hash:</strong> " . htmlspecialchars($newHash) . "</p>";
    
    // Test the new hash immediately
    $testVerify = password_verify($password, $newHash);
    echo "<p><strong>Hash Test:</strong> " . ($testVerify ? "✅ VALID" : "❌ INVALID") . "</p>";
    
    if (!$testVerify) {
        echo "<p style='color: red;'>❌ Hash generation failed! Something is wrong with PHP password functions.</p>";
        exit;
    }
    
    // Update the database
    echo "<h3>Updating Database:</h3>";
    
    // First, delete any existing admin user
    $deleteStmt = $db->prepare("DELETE FROM admin_users WHERE username = 'admin'");
    $deleteStmt->execute();
    echo "<p>✅ Deleted existing admin user (if any)</p>";
    
    // Insert new admin user with fresh hash
    $insertStmt = $db->prepare("
        INSERT INTO admin_users (username, email, password_hash, first_name, last_name, is_active) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $result = $insertStmt->execute([
        'admin',
        'admin@marketresearch.com',
        $newHash,
        'Admin',
        'User',
        1
    ]);
    
    if ($result) {
        echo "<p>✅ New admin user created successfully!</p>";
        
        // Verify it worked
        echo "<h3>Verification:</h3>";
        $verifyStmt = $db->prepare("SELECT username, password_hash FROM admin_users WHERE username = 'admin'");
        $verifyStmt->execute();
        $admin = $verifyStmt->fetch();
        
        if ($admin) {
            $finalTest = password_verify($password, $admin['password_hash']);
            echo "<p><strong>Final Password Test:</strong> " . ($finalTest ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
            
            if ($finalTest) {
                echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                echo "<h4>✅ SUCCESS! Admin login is now fixed.</h4>";
                echo "<p><strong>Login Credentials:</strong></p>";
                echo "<p>Username: <code>admin</code></p>";
                echo "<p>Password: <code>admin123</code></p>";
                echo "<p>You can now log into the admin panel!</p>";
                echo "</div>";
            }
        }
    } else {
        echo "<p style='color: red;'>❌ Failed to create admin user</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>⚠️ IMPORTANT:</strong> Delete this file after use for security!</p>";
?>