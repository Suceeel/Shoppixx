<?php
require_once __DIR__ . '/../includes/config.php';

// Add role column to users table
$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') DEFAULT 'user'");

// Update existing admin users
$db->query("UPDATE users SET role = 'admin' WHERE is_admin = 1");

echo "Database updated successfully!";
?> 