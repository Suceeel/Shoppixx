<?php
require_once '../includes/config.php';

try {
    // Drop existing tables in correct order (order_items first due to foreign key)
    $db->query("DROP TABLE IF EXISTS order_items");
    $db->query("DROP TABLE IF EXISTS orders");

    // Create orders table
    $db->query("
        CREATE TABLE orders (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            shipping_address VARCHAR(255) NOT NULL,
            phone_number VARCHAR(20) NOT NULL,
            delivery_date DATE NOT NULL,
            delivery_instructions TEXT,
            payment_method VARCHAR(20) NOT NULL,
            order_status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Create order_items table
    $db->query("
        CREATE TABLE order_items (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    echo "Tables created successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} 