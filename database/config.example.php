<?php
/**
 * Database Configuration Example
 * 
 * Copy this file to config.php and update with your actual database credentials
 * DO NOT commit config.php to version control!
 */

return [
    'host' => 'localhost',
    'database' => 'market_research',
    'username' => 'your_username',
    'password' => 'your_password',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];
