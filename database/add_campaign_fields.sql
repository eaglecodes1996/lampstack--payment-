-- Add new fields to campaigns table
-- Group, Location, Date, Duration, Payment

ALTER TABLE campaigns 
ADD COLUMN campaign_type VARCHAR(100) DEFAULT NULL COMMENT 'Type of group (Online Groups, Focus Groups, etc.)',
ADD COLUMN location VARCHAR(255) DEFAULT NULL COMMENT 'Location of the campaign',
ADD COLUMN campaign_date DATE DEFAULT NULL COMMENT 'Date of the campaign',
ADD COLUMN duration_minutes INT DEFAULT NULL COMMENT 'Duration in minutes',
ADD COLUMN payment_amount DECIMAL(10,2) DEFAULT NULL COMMENT 'Payment amount in GBP';

-- Add indexes for the new fields
ALTER TABLE campaigns 
ADD INDEX idx_campaign_type (campaign_type),
ADD INDEX idx_location (location),
ADD INDEX idx_campaign_date (campaign_date),
ADD INDEX idx_payment_amount (payment_amount);