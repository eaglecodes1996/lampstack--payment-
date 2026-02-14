<?php
/**
 * Debug Admin User - Check if admin user exists
 * Access via: yourdomain.com/debug_admin_user.php
 */

// Prevent direct access in production
if (!isset($_GET['debug'])) {
    die('Access denied. Add ?debug=1 to the URL to run this test.');
}

echo "<h2>Admin User Debug</h2>";
echo "<hr>";

require_once __DIR__ . '/database/db_connection.php';

try {
    $db = getDB();
    echo "<p>✅ Database connection successful</p>";
    
    // Check if admin_users table exists
    $stmt = $db->query("SHOW TABLES LIKE 'admin_users'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ admin_users table does not exist!</p>";
        echo "<p>You need to run your schema.sql first.</p>";
        exit;
    }
    echo "<p>✅ admin_users table exists</p>";
    
    // Check all admin users
    echo "<h3>All Admin Users:</h3>";
    $stmt = $db->query("SELECT id, username, email, password_hash, first_name, last_name, is_active, created_at FROM admin_users");
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "<p style='color: red;'>❌ No admin users found in database!</p>";
        echo "<p>The reset_admin.sql didn't work or wasn't executed properly.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Password Hash</th><th>Active</th><th>Created</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . substr(htmlspecialchars($user['password_hash']), 0, 20) . "...</td>";
            echo "<td>" . ($user['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "<td>" . htmlspecialchars($user['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test password verification
    echo "<h3>Password Verification Test:</h3>";
    $stmt = $db->prepare("SELECT password_hash FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        $testPassword = 'admin123';
        $isValid = password_verify($testPassword, $admin['password_hash']);
        echo "<p>Testing password 'admin123': " . ($isValid ? "✅ VALID" : "❌ INVALID") . "</p>";
        
        // Show the hash for comparison
        echo "<p>Stored hash: " . htmlspecialchars($admin['password_hash']) . "</p>";
        echo "<p>Expected hash: \$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi</p>";
        echo "<p>Hashes match: " . ($admin['password_hash'] === '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' ? "✅ YES" : "❌ NO") . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Admin user 'admin' not found!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>If no admin users found: Re-run reset_admin.sql</li>";
echo "<li>If password verification fails: The hash is wrong</li>";
echo "<li>If everything looks good: Check your login form</li>";
echo "</ul>";
?>