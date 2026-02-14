<?php
/**
 * Simple Campaign Test - Minimal test to show campaigns
 */

require_once __DIR__ . '/database/db_connection.php';

echo "<h1>Simple Campaign Test</h1>";

try {
    $db = getDB();
    
    // Simple query
    $stmt = $db->prepare("SELECT * FROM campaigns WHERE status = 'active'");
    $stmt->execute();
    $campaigns = $stmt->fetchAll();
    
    echo "<p>Found " . count($campaigns) . " active campaigns:</p>";
    
    if (empty($campaigns)) {
        echo "<p style='color: red;'>No active campaigns found!</p>";
    } else {
        foreach ($campaigns as $campaign) {
            echo "<div style='border: 1px solid #ccc; padding: 15px; margin: 10px 0; background: #f9f9f9;'>";
            echo "<h3>" . htmlspecialchars($campaign['name']) . "</h3>";
            echo "<p><strong>Client:</strong> " . htmlspecialchars($campaign['client_name']) . "</p>";
            echo "<p><strong>Status:</strong> " . htmlspecialchars($campaign['status']) . "</p>";
            echo "<p><strong>Notes:</strong> " . htmlspecialchars($campaign['notes'] ?? 'No notes') . "</p>";
            echo "<a href='apply.php?id=" . $campaign['id'] . "' style='background: blue; color: white; padding: 10px; text-decoration: none; border-radius: 5px;'>Apply Now</a>";
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>