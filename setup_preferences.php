<?php
require_once 'includes/config.php';

try {
    // Create user_preferences table if it doesn't exist
    $db->query("
        CREATE TABLE IF NOT EXISTS user_preferences (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            email_notifications TINYINT(1) DEFAULT 1,
            order_updates TINYINT(1) DEFAULT 1,
            promotions TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Check if preferences exist for all users
    $users = $db->query("SELECT id FROM users")->fetch_all(MYSQLI_ASSOC);
    
    foreach ($users as $user) {
        // Check if preferences exist for this user
        $stmt = $db->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            // Insert default preferences
            $stmt = $db->prepare("
                INSERT INTO user_preferences (user_id, email_notifications, order_updates, promotions) 
                VALUES (?, 1, 1, 0)
            ");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();
        }
    }

    echo "Setup completed successfully!";
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
} 