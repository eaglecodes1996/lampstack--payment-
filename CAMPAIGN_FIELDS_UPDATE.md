# Campaign Fields Update

This update adds new fields to campaigns: Group Type, Location, Date, Duration, and Payment Amount.

## What's Changed

### Database Changes
- Added 5 new columns to the `campaigns` table:
  - `campaign_type` - Type of group (Online Groups, Focus Groups, etc.)
  - `location` - Location of the campaign
  - `campaign_date` - Date of the campaign
  - `duration_minutes` - Duration in minutes
  - `payment_amount` - Payment amount in GBP

### UI Changes
- **Campaign Creation**: New fields added to admin campaign creation form
- **Campaign Editing**: New fields added to admin campaign edit form
- **Campaign Display**: 
  - Main page (index.php) now shows Date, Duration, and Payment like in the provided image
  - Apply page shows all campaign details in a clean format
  - Admin campaign view shows all fields in a grid layout

### Files Modified
- `database/schema.sql` - Updated for new installations
- `database/add_campaign_fields.sql` - SQL to add fields to existing databases
- `database/migrate_campaign_fields.php` - PHP migration script
- `admin/campaign_create.php` - Added new form fields
- `admin/campaign_edit.php` - Added new form fields
- `admin/campaign_view.php` - Display new fields
- `index.php` - Updated campaign cards to show new fields
- `apply.php` - Display campaign details with new fields

## Installation Instructions

### For New Installations
No action needed - the updated `schema.sql` includes all new fields.

### For Existing Installations
Choose one of these methods:

#### Method 1: Run SQL directly
```sql
-- Run this SQL in your database
ALTER TABLE campaigns 
ADD COLUMN campaign_type VARCHAR(100) DEFAULT NULL COMMENT 'Type of group (Online Groups, Focus Groups, etc.)',
ADD COLUMN location VARCHAR(255) DEFAULT NULL COMMENT 'Location of the campaign',
ADD COLUMN campaign_date DATE DEFAULT NULL COMMENT 'Date of the campaign',
ADD COLUMN duration_minutes INT DEFAULT NULL COMMENT 'Duration in minutes',
ADD COLUMN payment_amount DECIMAL(10,2) DEFAULT NULL COMMENT 'Payment amount in GBP';

ALTER TABLE campaigns 
ADD INDEX idx_campaign_type (campaign_type),
ADD INDEX idx_location (location),
ADD INDEX idx_campaign_date (campaign_date),
ADD INDEX idx_payment_amount (payment_amount);
```

#### Method 2: Run PHP migration script
```bash
php database/migrate_campaign_fields.php
```

#### Method 3: Import SQL file
```bash
mysql -u username -p database_name < database/add_campaign_fields.sql
```

## Testing

Run the test script to verify everything works:
```bash
php test_campaign_fields.php
```

## Features

### Campaign Creation
- Admins can now set:
  - Group Type (dropdown with common options)
  - Location (text field)
  - Date (date picker)
  - Duration in minutes (number field)
  - Payment amount in GBP (decimal field)

### Campaign Display
- **Main page**: Shows Date, Duration, and Payment prominently like in the provided image
- **Apply page**: Shows all campaign details in a clean, organized format
- **Admin view**: Grid layout showing all campaign information

### Backward Compatibility
- All new fields are optional (NULL allowed)
- Existing campaigns will continue to work without the new fields
- Display logic handles missing fields gracefully

## Field Options

### Campaign Type Options
- Online Groups
- Focus Groups  
- In-Person Interview
- Phone Interview
- Product Testing
- Survey

These can be easily modified in the form dropdowns if needed.

## Notes
- Payment amounts are stored as DECIMAL(10,2) for precise currency handling
- Dates are stored as DATE type for proper date operations
- Duration is stored as integer minutes for easy calculations
- All fields have appropriate indexes for performance