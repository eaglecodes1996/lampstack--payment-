<?php
/**
 * Debug Campaigns - Check campaign data
 * Access via: yourdomain.com/debug_campaigns.php?debug=1
 */

// Prevent direct access in production
if (!isset($_GET['debug'])) {
    die('Access denied. Add ?debug=1 to the URL to run this test.');
}

echo "<h2>Campaign Debug</h2>";
echo "<hr>";

require_once __DIR__ . '/database/db_connection.php';

try {
    $db = getDB();
    echo "<p>✅ Database connection successful</p>";
    
    // Check if campaigns table exists
    $stmt = $db->query("SHOW TABLES LIKE 'campaigns'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ campaigns table does not exist!</p>";
        exit;
    }
    echo "<p>✅ campaigns table exists</p>";
    
    // Check all campaigns
    echo "<h3>All Campaigns in Database:</h3>";
    $stmt = $db->query("SELECT * FROM campaigns ORDER BY created_at DESC");
    $allCampaigns = $stmt->fetchAll();
    
    if (empty($allCampaigns)) {
        echo "<p style='color: red;'>❌ No campaigns found in database!</p>";
    } else {
        echo "<p>✅ Found " . count($allCampaigns) . " campaigns:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Client</th><th>Status</th><th>Notes</th><th>Created</th></tr>";
        foreach ($allCampaigns as $campaign) {
            $statusColor = $campaign['status'] === 'active' ? 'green' : 'orange';
            echo "<tr>";
            echo "<td>" . htmlspecialchars($campaign['id']) . "</td>";
            echo "<td>" . htmlspecialchars($campaign['name']) . "</td>";
            echo "<td>" . htmlspecialchars($campaign['client_name']) . "</td>";
            echo "<td style='color: $statusColor; font-weight: bold;'>" . htmlspecialchars($campaign['status']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($campaign['notes'] ?? '', 0, 50)) . "...</td>";
            echo "<td>" . htmlspecialchars($campaign['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check active campaigns specifically
    echo "<h3>Active Campaigns Only:</h3>";
    $stmt = $db->prepare("SELECT * FROM campaigns WHERE status = 'active' ORDER BY created_at DESC");
    $stmt->execute();
    $activeCampaigns = $stmt->fetchAll();
    
    if (empty($activeCampaigns)) {
        echo "<p style='color: orange;'>⚠️ No ACTIVE campaigns found!</p>";
        echo "<p>Make sure your campaign status is set to 'active' (not 'draft', 'sent', or 'closed')</p>";
    } else {
        echo "<p>✅ Found " . count($activeCampaigns) . " active campaigns</p>";
    }
    
    // Test the exact query from index.php
    echo "<h3>Testing Index.php Query:</h3>";
    $stmt = $db->prepare("
        SELECT c.*, COUNT(cq.id) as question_count,
               (SELECT COUNT(*) FROM campaign_recipients cr WHERE cr.campaign_id = c.id) as applicant_count
        FROM campaigns c 
        LEFT JOIN campaign_questions cq ON c.id = cq.campaign_id 
        WHERE c.status = 'active'
        GROUP BY c.id, c.name, c.client_name, c.notes, c.status, c.recipient_count, c.created_by, c.created_at, c.updated_at, c.sent_at
        ORDER BY c.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $indexCampaigns = $stmt->fetchAll();
    
    if (empty($indexCampaigns)) {
        echo "<p style='color: red;'>❌ Index.php query returns no results!</p>";
        
        // Try simpler query
        echo "<h4>Trying simpler query:</h4>";
        $stmt = $db->prepare("SELECT * FROM campaigns WHERE status = 'active'");
        $stmt->execute();
        $simpleCampaigns = $stmt->fetchAll();
        
        if (empty($simpleCampaigns)) {
            echo "<p style='color: red;'>❌ Even simple query returns no active campaigns</p>";
        } else {
            echo "<p style='color: green;'>✅ Simple query works - issue is with the complex query</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Index.php query works! Found " . count($indexCampaigns) . " campaigns</p>";
        
        foreach ($indexCampaigns as $campaign) {
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
            echo "<h4>" . htmlspecialchars($campaign['name']) . "</h4>";
            echo "<p><strong>Client:</strong> " . htmlspecialchars($campaign['client_name']) . "</p>";
            echo "<p><strong>Status:</strong> " . htmlspecialchars($campaign['status']) . "</p>";
            echo "<p><strong>Questions:</strong> " . $campaign['question_count'] . "</p>";
            echo "<p><strong>Applicants:</strong> " . $campaign['applicant_count'] . "</p>";
            echo "</div>";
        }
    }
    
    // Check campaign_questions table
    echo "<h3>Campaign Questions Check:</h3>";
    $stmt = $db->query("SHOW TABLES LIKE 'campaign_questions'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: orange;'>⚠️ campaign_questions table does not exist - this might cause issues with the GROUP BY</p>";
    } else {
        echo "<p>✅ campaign_questions table exists</p>";
        
        $stmt = $db->query("SELECT COUNT(*) as count FROM campaign_questions");
        $result = $stmt->fetch();
        echo "<p>Questions in database: " . $result['count'] . "</p>";
    }
    
    // Check campaign_recipients table
    echo "<h3>Campaign Recipients Check:</h3>";
    $stmt = $db->query("SHOW TABLES LIKE 'campaign_recipients'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: orange;'>⚠️ campaign_recipients table does not exist - this might cause issues</p>";
    } else {
        echo "<p>✅ campaign_recipients table exists</p>";
        
        $stmt = $db->query("SELECT COUNT(*) as count FROM campaign_recipients");
        $result = $stmt->fetch();
        echo "<p>Recipients in database: " . $result['count'] . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Full error details:</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>If no campaigns found: Add a campaign via admin panel</li>";
echo "<li>If campaigns exist but not active: Change status to 'active'</li>";
echo "<li>If query fails: Check database structure</li>";
echo "</ul>";
?>