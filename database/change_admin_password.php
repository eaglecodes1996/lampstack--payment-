<?php
/**
 * Quick Script to Change Admin Password
 * 
 * Run this script to change the admin password directly
 * Usage: php database/change_admin_password.php
 * Or access via browser
 */

require_once __DIR__ . '/db_connection.php';

// Configuration - CHANGE THESE VALUES
$adminUsername = 'admin';  // Admin username to change
$newPassword = 'admin123';  // Your new password

if (empty($newPassword) || $newPassword === 'admin123') {
    die("Please edit this file and set \$newPassword to your desired password!\n");
}

echo "Changing password for admin user: $adminUsername\n";
echo "==========================================\n\n";

try {
    $db = getDB();
    
    // Hash the new password
    $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT);
    
    // Update password
    $stmt = $db->prepare("UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE username = ?");
    $stmt->execute([$passwordHash, $adminUsername]);
    
    if ($stmt->rowCount() > 0) {
        echo "✓ Password changed successfully!\n\n";
        echo "New credentials:\n";
        echo "  Username: $adminUsername\n";
        echo "  Password: $newPassword\n\n";
        echo "⚠️  Remember to delete or secure this file after use!\n";
    } else {
        echo "✗ Admin user '$adminUsername' not found!\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
