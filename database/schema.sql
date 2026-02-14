-- Market Research Platform Database Schema
-- MySQL 8.0+
-- Created: Day 2 of 15-Day Implementation Plan

-- Drop existing tables if they exist (for fresh installs)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `campaign_responses`;
DROP TABLE IF EXISTS `campaign_recipients`;
DROP TABLE IF EXISTS `campaign_questions`;
DROP TABLE IF EXISTS `campaigns`;
DROP TABLE IF EXISTS `respondent_password_resets`;
DROP TABLE IF EXISTS `respondent_remember_tokens`;
DROP TABLE IF EXISTS `respondents`;
DROP TABLE IF EXISTS `admin_users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- Table: respondents
-- Purpose: Store all registered respondents
-- ============================================
CREATE TABLE `respondents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) DEFAULT NULL COMMENT 'Hashed password for respondent login',
    `phone` VARCHAR(20) DEFAULT NULL,
    `region` VARCHAR(50) DEFAULT NULL COMMENT 'UK regions: East Midlands, East of England, London, etc.',
    `postcode` VARCHAR(10) DEFAULT NULL,
    `county` VARCHAR(100) DEFAULT NULL,
    `year_of_birth` INT UNSIGNED DEFAULT NULL COMMENT 'Year only, not full DOB for GDPR',
    `gender` ENUM('male', 'female', 'other', 'prefer_not_to_say') DEFAULT NULL,
    `disability_status` ENUM('yes', 'no', 'prefer_not_to_say') DEFAULT NULL,
    `ethnic_background` VARCHAR(150) DEFAULT NULL,
    `country` VARCHAR(60) DEFAULT NULL,
    `disability_conditions` JSON DEFAULT NULL COMMENT 'Array of disability/condition categories selected by respondent',
    `has_children` BOOLEAN NOT NULL DEFAULT FALSE,
    `children_birth_years` JSON DEFAULT NULL COMMENT 'Array of birth years, e.g. [2010, 2012, 2015]',
    `occupation` VARCHAR(100) DEFAULT NULL,
    `chief_income_earner_occupation` VARCHAR(100) DEFAULT NULL,
    `lgbtq_status` ENUM('yes', 'no', 'prefer_not_to_say') DEFAULT NULL COMMENT 'Optional field',
    `unsubscribed` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for common queries
    INDEX `idx_email` (`email`),
    INDEX `idx_password_hash` (`password_hash`),
    INDEX `idx_region` (`region`),
    INDEX `idx_year_of_birth` (`year_of_birth`),
    INDEX `idx_gender` (`gender`),
    INDEX `idx_has_children` (`has_children`),
    INDEX `idx_occupation` (`occupation`),
    INDEX `idx_unsubscribed` (`unsubscribed`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: respondent_remember_tokens
-- Purpose: Secure "remember me" cookie tokens
-- ============================================
CREATE TABLE `respondent_remember_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `respondent_id` INT UNSIGNED NOT NULL,
    `selector` VARCHAR(64) NOT NULL,
    `validator_hash` VARCHAR(64) NOT NULL COMMENT 'sha256 hash of validator',
    `expires_at` DATETIME NOT NULL,
    `ip` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (`respondent_id`) REFERENCES `respondents`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uniq_selector` (`selector`),
    INDEX `idx_respondent_id` (`respondent_id`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: respondent_password_resets
-- Purpose: Password reset tokens (store only a hash)
-- ============================================
CREATE TABLE `respondent_password_resets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `respondent_id` INT UNSIGNED NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL COMMENT 'sha256 hash of reset token',
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (`respondent_id`) REFERENCES `respondents`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uniq_token_hash` (`token_hash`),
    INDEX `idx_email` (`email`),
    INDEX `idx_respondent_id` (`respondent_id`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: admin_users
-- Purpose: Store admin user accounts
-- ============================================
CREATE TABLE `admin_users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL COMMENT 'bcrypt hashed password',
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_username` (`username`),
    INDEX `idx_email` (`email`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: campaigns
-- Purpose: Store research campaigns/projects
-- ============================================
CREATE TABLE `campaigns` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `client_name` VARCHAR(255) NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `status` ENUM('draft', 'active', 'sent', 'closed') NOT NULL DEFAULT 'draft',
    `recipient_count` INT UNSIGNED DEFAULT 0 COMMENT 'Number of recipients when locked',
    `campaign_type` VARCHAR(100) DEFAULT NULL COMMENT 'Type of group (Online Groups, Focus Groups, etc.)',
    `location` VARCHAR(255) DEFAULT NULL COMMENT 'Location of the campaign',
    `campaign_date` DATE DEFAULT NULL COMMENT 'Date of the campaign',
    `duration_minutes` INT DEFAULT NULL COMMENT 'Duration in minutes',
    `payment_amount` DECIMAL(10,2) DEFAULT NULL COMMENT 'Payment amount in GBP',
    `created_by` INT UNSIGNED NOT NULL COMMENT 'Admin user ID',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `sent_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When campaign emails were sent',
    
    FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE RESTRICT,
    INDEX `idx_status` (`status`),
    INDEX `idx_created_by` (`created_by`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_campaign_type` (`campaign_type`),
    INDEX `idx_location` (`location`),
    INDEX `idx_campaign_date` (`campaign_date`),
    INDEX `idx_payment_amount` (`payment_amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: campaign_questions
-- Purpose: Store questions for each campaign (1-5 questions)
-- ============================================
CREATE TABLE `campaign_questions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `question_text` TEXT NOT NULL,
    `question_type` ENUM('yes_no', 'single_choice', 'short_text') NOT NULL,
    `options` JSON DEFAULT NULL COMMENT 'For single_choice: array of options, e.g. ["Option 1", "Option 2"]',
    `display_order` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Order of question (1-5)',
    `is_required` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    INDEX `idx_campaign_id` (`campaign_id`),
    INDEX `idx_display_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: campaign_recipients
-- Purpose: Link campaigns to respondents (locked recipient list)
-- ============================================
CREATE TABLE `campaign_recipients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `respondent_id` INT UNSIGNED NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE COMMENT 'Unique token for campaign link',
    `email_sent` BOOLEAN NOT NULL DEFAULT FALSE,
    `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
    `email_bounced` BOOLEAN NOT NULL DEFAULT FALSE,
    `responded` BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Whether respondent clicked link and responded',
    `responded_at` TIMESTAMP NULL DEFAULT NULL,
    `opted_in` BOOLEAN DEFAULT NULL COMMENT 'NULL = not responded, TRUE = opted in, FALSE = declined',
    `is_shortlisted` BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Admin shortlist flag',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`respondent_id`) REFERENCES `respondents`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_campaign_respondent` (`campaign_id`, `respondent_id`),
    INDEX `idx_campaign_id` (`campaign_id`),
    INDEX `idx_respondent_id` (`respondent_id`),
    INDEX `idx_token` (`token`),
    INDEX `idx_responded` (`responded`),
    INDEX `idx_opted_in` (`opted_in`),
    INDEX `idx_is_shortlisted` (`is_shortlisted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: campaign_responses
-- Purpose: Store individual question responses
-- ============================================
CREATE TABLE `campaign_responses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_recipient_id` INT UNSIGNED NOT NULL,
    `question_id` INT UNSIGNED NOT NULL,
    `response_value` TEXT NOT NULL COMMENT 'Stored as JSON for flexibility',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`campaign_recipient_id`) REFERENCES `campaign_recipients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_id`) REFERENCES `campaign_questions`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_recipient_question` (`campaign_recipient_id`, `question_id`),
    INDEX `idx_campaign_recipient_id` (`campaign_recipient_id`),
    INDEX `idx_question_id` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Initial Admin User (Default password: admin123 - CHANGE THIS!)
-- ============================================
-- Password hash for 'admin123' using bcrypt
-- In production, use: password_hash('your_secure_password', PASSWORD_BCRYPT)
INSERT INTO `admin_users` (`username`, `email`, `password_hash`, `first_name`, `last_name`) 
VALUES ('admin', 'admin@marketresearch.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User');

-- ============================================
-- Views for common queries
-- ============================================

-- View: Respondent summary with calculated age
CREATE OR REPLACE VIEW `v_respondent_summary` AS
SELECT 
    r.id,
    CONCAT(r.first_name, ' ', r.last_name) AS full_name,
    r.email,
    r.phone,
    r.region,
    r.postcode,
    r.county,
    r.year_of_birth,
    YEAR(CURDATE()) - r.year_of_birth AS age,
    r.gender,
    r.disability_status,
    r.has_children,
    r.children_birth_years,
    r.occupation,
    r.chief_income_earner_occupation,
    r.lgbtq_status,
    r.unsubscribed,
    r.created_at,
    r.updated_at
FROM `respondents` r;

-- View: Campaign statistics
CREATE OR REPLACE VIEW `v_campaign_stats` AS
SELECT 
    c.id,
    c.name,
    c.client_name,
    c.status,
    c.recipient_count,
    COUNT(DISTINCT cr.id) AS total_recipients,
    COUNT(DISTINCT CASE WHEN cr.responded = TRUE THEN cr.id END) AS responded_count,
    COUNT(DISTINCT CASE WHEN cr.opted_in = TRUE THEN cr.id END) AS opted_in_count,
    COUNT(DISTINCT CASE WHEN cr.is_shortlisted = TRUE THEN cr.id END) AS shortlisted_count,
    c.created_at,
    c.sent_at
FROM `campaigns` c
LEFT JOIN `campaign_recipients` cr ON c.id = cr.campaign_id
GROUP BY c.id, c.name, c.client_name, c.status, c.recipient_count, c.created_at, c.sent_at;
