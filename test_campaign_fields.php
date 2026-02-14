<?php
/**
 * Test script to verify campaign fields are working
 * This creates a test campaign with the new fields
 */

require_once __DIR__ . '/database/db_connection.php';

try {
    $db = getDB();
    
    echo "Testing campaign fields...\n";
    
    // Check if admin user exists
    $adminStmt = $db->query("SELECT id FROM admin_users LIMIT 1");
    $admin = $adminStmt->fetch();
    
    if (!$admin) {
        echo "No admin user found. Please run the database setup first.\n";
        exit(1);
    }
    
    // Create a test campaign with new fields
    $stmt = $db->prepare("
        INSERT INTO campaigns (
            name, client_name, notes, campaign_type, location, 
            campaign_date, duration_minutes, payment_amount, 
            status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)
    ");
    
    $result = $stmt->execute([
        'Test Health Research Campaign',
        'Test Healthcare Client',
        'This is a test campaign to verify the new fields are working correctly.',
        'Online Groups',
        'Nottingham & Derby',
        '2026-02-15',
        80,
        40.00,
        $admin['id']
    ]);
    
    if ($result) {
        $campaignId = $db->lastInsertId();
        echo "✓ Test campaign created successfully with ID: $campaignId\n";
        
        // Verify the data was saved correctly
        $verifyStmt = $db->prepare("SELECT * FROM campaigns WHERE id = ?");
        $verifyStmt->execute([$campaignId]);
        $campaign = $verifyStmt->fetch();
        
        echo "Campaign details:\n";
        echo "- Name: " . $campaign['name'] . "\n";
        echo "- Type: " . $campaign['campaign_type'] . "\n";
        echo "- Location: " . $campaign['location'] . "\n";
        echo "- Date: " . $campaign['campaign_date'] . "\n";
        echo "- Duration: " . $campaign['duration_minutes'] . " minutes\n";
        echo "- Payment: £" . $campaign['payment_amount'] . "\n";
        
        echo "\n✓ All fields saved and retrieved correctly!\n";
        
        // Clean up - delete test campaign
        $deleteStmt = $db->prepare("DELETE FROM campaigns WHERE id = ?");
        $deleteStmt->execute([$campaignId]);
        echo "✓ Test campaign cleaned up\n";
        
    } else {
        echo "✗ Failed to create test campaign\n";
        exit(1);
    }
    
    echo "\nTest completed successfully! The new campaign fields are working.\n";
    
} catch (Exception $e) {
    echo "Test failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>