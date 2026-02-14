<?php
/**
 * Debug Campaign Creation
 * Use this to test campaign creation without the full admin interface
 */

require_once __DIR__ . '/database/db_connection.php';

// Simple test to check if campaign creation works
try {
    $db = getDB();
    
    echo "<h2>Campaign Creation Debug</h2>";
    
    // Check if admin user exists
    $adminStmt = $db->query("SELECT id, username FROM admin_users LIMIT 1");
    $admin = $adminStmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: red;'>❌ No admin user found. Please create an admin user first.</p>";
        exit;
    }
    
    echo "<p>✅ Admin user found: " . htmlspecialchars($admin['username']) . " (ID: " . $admin['id'] . ")</p>";
    
    // Check if campaigns table exists
    $tablesStmt = $db->query("SHOW TABLES LIKE 'campaigns'");
    if ($tablesStmt->rowCount() === 0) {
        echo "<p style='color: red;'>❌ Campaigns table not found. Please run database setup.</p>";
        exit;
    }
    
    echo "<p>✅ Campaigns table exists</p>";
    
    // Check if new fields exist
    $columnsStmt = $db->query("SHOW COLUMNS FROM campaigns");
    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $newFields = ['campaign_type', 'location', 'campaign_date', 'duration_minutes', 'payment_amount'];
    $missingFields = [];
    
    foreach ($newFields as $field) {
        if (!in_array($field, $columns)) {
            $missingFields[] = $field;
        }
    }
    
    if (!empty($missingFields)) {
        echo "<p style='color: orange;'>⚠️ Missing new fields: " . implode(', ', $missingFields) . "</p>";
        echo "<p>You need to run the database migration first.</p>";
    } else {
        echo "<p>✅ All new campaign fields exist</p>";
    }
    
    // Test campaign creation
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<h3>Creating Test Campaign...</h3>";
        
        $name = $_POST['name'] ?? 'Test Campaign';
        $client_name = $_POST['client_name'] ?? 'Test Client';
        
        try {
            if (empty($missingFields)) {
                // Use new query with all fields
                $stmt = $db->prepare("
                    INSERT INTO campaigns (name, client_name, notes, campaign_type, location, campaign_date, duration_minutes, payment_amount, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)
                ");
                $stmt->execute([
                    $name,
                    $client_name,
                    'Test campaign notes',
                    'Online Groups',
                    'Nottingham & Derby',
                    '2026-02-15',
                    80,
                    40.00,
                    $admin['id']
                ]);
            } else {
                // Use old query without new fields
                $stmt = $db->prepare("
                    INSERT INTO campaigns (name, client_name, notes, status, created_by)
                    VALUES (?, ?, ?, 'draft', ?)
                ");
                $stmt->execute([$name, $client_name, 'Test campaign notes', $admin['id']]);
            }
            
            $campaignId = $db->lastInsertId();
            echo "<p style='color: green;'>✅ Campaign created successfully with ID: $campaignId</p>";
            
            // Test redirect URL
            $redirectUrl = "admin/campaign_create.php?step=2&campaign_id=$campaignId";
            echo "<p>✅ Redirect URL would be: <a href='$redirectUrl'>$redirectUrl</a></p>";
            
            // Clean up
            $deleteStmt = $db->prepare("DELETE FROM campaigns WHERE id = ?");
            $deleteStmt->execute([$campaignId]);
            echo "<p>✅ Test campaign cleaned up</p>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Campaign creation failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Campaign Creation Debug</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { margin-top: 20px; padding: 20px; border: 1px solid #ccc; }
        input, button { margin: 5px; padding: 8px; }
    </style>
</head>
<body>
    <form method="POST">
        <h3>Test Campaign Creation</h3>
        <label>Campaign Name: <input type="text" name="name" value="Test Health Research" required></label><br>
        <label>Client Name: <input type="text" name="client_name" value="Test Healthcare Client" required></label><br>
        <button type="submit">Create Test Campaign</button>
    </form>
</body>
</html>