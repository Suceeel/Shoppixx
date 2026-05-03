<?php
require_once __DIR__ . '/../includes/config.php';

// Replace 'your_username' with the username you want to make admin
$username = 'admin';
$password = 'admin123';

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if admin user exists
$stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing admin
    $stmt = $db->prepare("UPDATE users SET password = ?, role = 'admin', is_admin = 1 WHERE username = ?");
    $stmt->bind_param('ss', $hashedPassword, $username);
    $stmt->execute();
    echo "Admin user updated successfully!\n";
} else {
    // Create new admin user
    $stmt = $db->prepare("INSERT INTO users (username, password, role, email, is_admin) VALUES (?, ?, 'admin', ?, 1)");
    $email = $username . '@example.com';
    $stmt->bind_param('sss', $username, $hashedPassword, $email);
    $stmt->execute();
    echo "Admin user created successfully!\n";
}

echo "\nYou can now login with:\nUsername: " . $username . "\nPassword: admin123\n";
?> 