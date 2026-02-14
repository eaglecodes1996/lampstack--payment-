-- Market Research Platform Database Schema - InfinityFree Compatible
-- Simplified version for shared hosting environments

-- Create respondents table
CREATE TABLE IF NOT EXISTS `respondents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `region` VARCHAR(50) DEFAULT NULL,
    `postcode` VARCHAR(10) DEFAULT NULL,
    `county` VARCHAR(100) DEFAULT NULL,
    `year_of_birth` INT UNSIGNED DEFAULT NULL,
    `gender` ENUM('male', 'female', 'other', 'prefer_not_to_say') DEFAULT NULL,
    `disability_status` ENUM('yes', 'no', 'prefer_not_to_say') DEFAULT NULL,
    `ethnic_background` VARCHAR(150) DEFAULT NULL,
    `country` VARCHAR(60) DEFAULT NULL,
    `disability_conditions` TEXT DEFAULT NULL,
    `has_children` BOOLEAN NOT NULL DEFAULT FALSE,
    `children_birth_years` TEXT DEFAULT NULL,
    `occupation` VARCHAR(100) DEFAULT NULL,
    `chief_income_earner_occupation` VARCHAR(100) DEFAULT NULL,
    `lgbtq_status` ENUM('yes', 'no', 'prefer_not_to_say') DEFAULT NULL,
    `unsubscribed` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_email` (`email`),
    INDEX `idx_region` (`region`),
    INDEX `idx_year_of_birth` (`year_of_birth`),
    INDEX `idx_gender` (`gender`),
    INDEX `idx_has_children` (`has_children`),
    INDEX `idx_unsubscribed` (`unsubscribed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create admin_users table
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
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

-- Create campaigns table
CREATE TABLE IF NOT EXISTS `campaigns` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `client_name` VARCHAR(255) NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `status` ENUM('draft', 'active', 'sent', 'closed') NOT NULL DEFAULT 'draft',
    `recipient_count` INT UNSIGNED DEFAULT 0,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `sent_at` TIMESTAMP NULL DEFAULT NULL,
    
    INDEX `idx_status` (`status`),
    INDEX `idx_created_by` (`created_by`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create campaign_questions table
CREATE TABLE IF NOT EXISTS `campaign_questions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `question_text` TEXT NOT NULL,
    `question_type` ENUM('yes_no', 'single_choice', 'short_text') NOT NULL,
    `options` TEXT DEFAULT NULL,
    `display_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `is_required` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_campaign_id` (`campaign_id`),
    INDEX `idx_display_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create campaign_recipients table
CREATE TABLE IF NOT EXISTS `campaign_recipients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `respondent_id` INT UNSIGNED NOT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `email_sent` BOOLEAN NOT NULL DEFAULT FALSE,
    `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
    `email_bounced` BOOLEAN NOT NULL DEFAULT FALSE,
    `responded` BOOLEAN NOT NULL DEFAULT FALSE,
    `responded_at` TIMESTAMP NULL DEFAULT NULL,
    `opted_in` BOOLEAN DEFAULT NULL,
    `is_shortlisted` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY `unique_campaign_respondent` (`campaign_id`, `respondent_id`),
    INDEX `idx_campaign_id` (`campaign_id`),
    INDEX `idx_respondent_id` (`respondent_id`),
    INDEX `idx_token` (`token`),
    INDEX `idx_responded` (`responded`),
    INDEX `idx_opted_in` (`opted_in`),
    INDEX `idx_is_shortlisted` (`is_shortlisted`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create campaign_responses table
CREATE TABLE IF NOT EXISTS `campaign_responses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `campaign_recipient_id` INT UNSIGNED NOT NULL,
    `question_id` INT UNSIGNED NOT NULL,
    `response_value` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY `unique_recipient_question` (`campaign_recipient_id`, `question_id`),
    INDEX `idx_campaign_recipient_id` (`campaign_recipient_id`),
    INDEX `idx_question_id` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user
-- Password hash for 'admin123' using bcrypt
INSERT IGNORE INTO `admin_users` (`username`, `email`, `password_hash`, `first_name`, `last_name`) 
VALUES ('admin', 'admin@marketresearch.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User');

-- Create respondent_remember_tokens table (required for "remember me" functionality)
CREATE TABLE IF NOT EXISTS `respondent_remember_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `respondent_id` INT UNSIGNED NOT NULL,
    `selector` VARCHAR(24) NOT NULL UNIQUE,
    `validator_hash` VARCHAR(64) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `ip` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_respondent_id` (`respondent_id`),
    INDEX `idx_selector` (`selector`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create respondent_password_resets table (required for password reset functionality)
CREATE TABLE IF NOT EXISTS `respondent_password_resets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `ip` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_email` (`email`),
    INDEX `idx_token_hash` (`token_hash`),
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;