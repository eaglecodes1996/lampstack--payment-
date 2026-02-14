<?php
/**
 * Create/Reset Admin User
 * 
 * This script creates or updates the default admin user
 * Run this once to set up your admin account
 * 
 * Usage: php admin/create_admin.php
 * Or access via browser: http://your-domain/market/admin/create_admin.php
 */

require_once __DIR__ . '/../database/db_connection.php';

// Configuration
$adminConfig = [
    'username' => 'admin',
    'email' => 'admin@marketresearch.com',
    'password' => 'admin123',  // Change this to your desired password
    'first_name' => 'Admin',
    'last_name' => 'User',
];

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Create Admin User</title>
    <script src='https://cdn.tailwindcss.com'></script>
</head>
<body class='bg-gray-100 p-8'>
    <div class='max-w-2xl mx-auto bg-white rounded-lg shadow-md p-8'>
        <h1 class='text-2xl font-bold mb-6'>Create Admin User</h1>";

try {
    $db = getDB();
    
    // Hash the password
    $passwordHash = password_hash($adminConfig['password'], PASSWORD_BCRYPT);
    
    // Check if admin user already exists
    $checkStmt = $db->prepare("SELECT id FROM admin_users WHERE username = ? OR email = ?");
    $checkStmt->execute([$adminConfig['username'], $adminConfig['email']]);
    $existing = $checkStmt->fetch();
    
    if ($existing) {
        // Update existing admin user
        $updateStmt = $db->prepare("
            UPDATE admin_users 
            SET password_hash = ?, 
                email = ?,
                first_name = ?,
                last_name = ?,
                is_active = 1,
                updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([
            $passwordHash,
            $adminConfig['email'],
            $adminConfig['first_name'],
            $adminConfig['last_name'],
            $existing['id']
        ]);
        
        echo "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4'>
            <strong>Success!</strong> Admin user updated successfully.
        </div>";
    } else {
        // Create new admin user
        $insertStmt = $db->prepare("
            INSERT INTO admin_users (username, email, password_hash, first_name, last_name, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        $insertStmt->execute([
            $adminConfig['username'],
            $adminConfig['email'],
            $passwordHash,
            $adminConfig['first_name'],
            $adminConfig['last_name']
        ]);
        
        echo "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4'>
            <strong>Success!</strong> Admin user created successfully.
        </div>";
    }
    
    echo "<div class='bg-blue-50 border border-blue-200 rounded p-4 mb-4'>
        <h3 class='font-semibold mb-2'>Admin Credentials:</h3>
        <p><strong>Username:</strong> <code class='bg-gray-100 px-2 py-1 rounded'>" . htmlspecialchars($adminConfig['username']) . "</code></p>
        <p class='mt-2'><strong>Password:</strong> <code class='bg-gray-100 px-2 py-1 rounded'>" . htmlspecialchars($adminConfig['password']) . "</code></p>
        <p class='mt-4 text-sm text-red-600'><strong>⚠️ Important:</strong> Change this password after first login!</p>
    </div>";
    
    echo "<div class='mt-6'>
        <a href='login.php' class='inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition'>
            Go to Login Page
        </a>
    </div>";
    
} catch (Exception $e) {
    echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>
        <strong>Error!</strong> " . htmlspecialchars($e->getMessage()) . "
    </div>";
    
    echo "<div class='mt-4 text-sm text-gray-600'>
        <p>If you see a database error, make sure:</p>
        <ul class='list-disc list-inside mt-2'>
            <li>Database is set up (run database/setup.php)</li>
            <li>Database credentials in database/config.php are correct</li>
            <li>admin_users table exists</li>
        </ul>
    </div>";
}

echo "    </div>
</body>
</html>";
?>
