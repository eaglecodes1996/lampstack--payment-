-- Reset/Create Admin User SQL
-- Run this in phpMyAdmin or MySQL command line

-- Delete existing admin user if exists
DELETE FROM admin_users WHERE username = 'admin';

-- Create new admin user with password: admin123
-- Password hash generated using: password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO admin_users (username, email, password_hash, first_name, last_name, is_active) 
VALUES (
    'admin',
    'admin@marketresearch.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Admin',
    'User',
    1
);

-- Verify the admin user was created
SELECT id, username, email, first_name, last_name, is_active, created_at 
FROM admin_users 
WHERE username = 'admin';
