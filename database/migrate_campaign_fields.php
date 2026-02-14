<?php
/**
 * Migration script to add new campaign fields
 * Run this script to update existing databases with the new campaign fields
 */

require_once __DIR__ . '/db_connection.php';

try {
    $db = getDB();
    
    echo "Starting migration to add campaign fields...\n";
    
    // Check if columns already exist
    $stmt = $db->query("SHOW COLUMNS FROM campaigns LIKE 'campaign_type'");
    if ($stmt->rowCount() > 0) {
        echo "Campaign fields already exist. Migration not needed.\n";
        exit;
    }
    
    // Add new columns
    $sql = "
        ALTER TABLE campaigns 
        ADD COLUMN campaign_type VARCHAR(100) DEFAULT NULL COMMENT 'Type of group (Online Groups, Focus Groups, etc.)',
        ADD COLUMN location VARCHAR(255) DEFAULT NULL COMMENT 'Location of the campaign',
        ADD COLUMN campaign_date DATE DEFAULT NULL COMMENT 'Date of the campaign',
        ADD COLUMN duration_minutes INT DEFAULT NULL COMMENT 'Duration in minutes',
        ADD COLUMN payment_amount DECIMAL(10,2) DEFAULT NULL COMMENT 'Payment amount in GBP'
    ";
    
    $db->exec($sql);
    echo "✓ Added new campaign fields\n";
    
    // Add indexes
    $index_sql = "
        ALTER TABLE campaigns 
        ADD INDEX idx_campaign_type (campaign_type),
        ADD INDEX idx_location (location),
        ADD INDEX idx_campaign_date (campaign_date),
        ADD INDEX idx_payment_amount (payment_amount)
    ";
    
    $db->exec($index_sql);
    echo "✓ Added indexes for new fields\n";
    
    echo "Migration completed successfully!\n";
    
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>