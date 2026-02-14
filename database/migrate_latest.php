<?php
/**
 * migrate_latest.php
 *
 * Brings an existing database up to the current schema required by the app:
 * - Ensures respondents.password_hash exists
 * - Allows minimal signup by making profile fields nullable
 * - Adds respondents.ethnic_background
 * - Adds respondents.country
 * - Adds respondents.disability_conditions (JSON)
 *
 * Safe to run multiple times (checks INFORMATION_SCHEMA before applying).
 */

require_once __DIR__ . '/db_connection.php';

function columnExists(PDO $db, string $table, string $column): bool {
    $stmt = $db->prepare("
        SELECT COUNT(*) AS c
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return ((int)$stmt->fetchColumn()) > 0;
}

function tableExists(PDO $db, string $table): bool {
    $stmt = $db->prepare("
        SELECT COUNT(*) AS c
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ");
    $stmt->execute([$table]);
    return ((int)$stmt->fetchColumn()) > 0;
}

try {
    $db = getDB();
    echo "Running migrate_latest...\n\n";

    // 1) Ensure password_hash exists
    if (!columnExists($db, 'respondents', 'password_hash')) {
        $db->exec("ALTER TABLE `respondents` ADD COLUMN `password_hash` VARCHAR(255) DEFAULT NULL AFTER `email`");
        $db->exec("ALTER TABLE `respondents` ADD INDEX `idx_password_hash` (`password_hash`)");
        echo "✓ Added respondents.password_hash\n";
    } else {
        echo "✓ respondents.password_hash already exists\n";
    }

    // 2) Ensure ethnic_background exists
    if (!columnExists($db, 'respondents', 'ethnic_background')) {
        $db->exec("ALTER TABLE `respondents` ADD COLUMN `ethnic_background` VARCHAR(150) NULL AFTER `disability_status`");
        echo "✓ Added respondents.ethnic_background\n";
    } else {
        echo "✓ respondents.ethnic_background already exists\n";
    }

    // 2b) Ensure country exists
    if (!columnExists($db, 'respondents', 'country')) {
        $db->exec("ALTER TABLE `respondents` ADD COLUMN `country` VARCHAR(60) NULL AFTER `ethnic_background`");
        echo "✓ Added respondents.country\n";
    } else {
        echo "✓ respondents.country already exists\n";
    }

    // 2c) Ensure disability_conditions exists
    if (!columnExists($db, 'respondents', 'disability_conditions')) {
        $db->exec("ALTER TABLE `respondents` ADD COLUMN `disability_conditions` JSON NULL AFTER `country`");
        echo "✓ Added respondents.disability_conditions\n";
    } else {
        echo "✓ respondents.disability_conditions already exists\n";
    }

    // 3) Allow minimal signup by making profile fields nullable
    $nullableAlters = [
        "ALTER TABLE `respondents` MODIFY `phone` VARCHAR(20) NULL",
        "ALTER TABLE `respondents` MODIFY `region` VARCHAR(50) NULL COMMENT 'UK regions: East Midlands, East of England, London, etc.'",
        "ALTER TABLE `respondents` MODIFY `postcode` VARCHAR(10) NULL",
        "ALTER TABLE `respondents` MODIFY `year_of_birth` INT UNSIGNED NULL COMMENT 'Year only, not full DOB for GDPR'",
        "ALTER TABLE `respondents` MODIFY `gender` ENUM('male','female','other','prefer_not_to_say') NULL",
        "ALTER TABLE `respondents` MODIFY `disability_status` ENUM('yes','no','prefer_not_to_say') NULL",
        "ALTER TABLE `respondents` MODIFY `occupation` VARCHAR(100) NULL",
        "ALTER TABLE `respondents` MODIFY `chief_income_earner_occupation` VARCHAR(100) NULL",
    ];

    foreach ($nullableAlters as $sql) {
        $db->exec($sql);
        echo "✓ " . $sql . "\n";
    }

    // 4) Add remember-me + password reset tables (Step 3)
    if (!tableExists($db, 'respondent_remember_tokens')) {
        $db->exec("
            CREATE TABLE `respondent_remember_tokens` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `respondent_id` INT UNSIGNED NOT NULL,
                `selector` VARCHAR(64) NOT NULL,
                `validator_hash` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `ip` VARCHAR(45) DEFAULT NULL,
                `user_agent` VARCHAR(255) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`respondent_id`) REFERENCES `respondents`(`id`) ON DELETE CASCADE,
                UNIQUE KEY `uniq_selector` (`selector`),
                INDEX `idx_respondent_id` (`respondent_id`),
                INDEX `idx_expires_at` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created respondent_remember_tokens\n";
    } else {
        echo "✓ respondent_remember_tokens already exists\n";
    }

    if (!tableExists($db, 'respondent_password_resets')) {
        $db->exec("
            CREATE TABLE `respondent_password_resets` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `respondent_id` INT UNSIGNED NOT NULL,
                `email` VARCHAR(255) NOT NULL,
                `token_hash` VARCHAR(64) NOT NULL,
                `expires_at` DATETIME NOT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`respondent_id`) REFERENCES `respondents`(`id`) ON DELETE CASCADE,
                UNIQUE KEY `uniq_token_hash` (`token_hash`),
                INDEX `idx_email` (`email`),
                INDEX `idx_respondent_id` (`respondent_id`),
                INDEX `idx_expires_at` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created respondent_password_resets\n";
    } else {
        echo "✓ respondent_password_resets already exists\n";
    }

    echo "\nDone.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

