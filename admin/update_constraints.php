<?php
require_once __DIR__ . '/../includes/config.php';

// Drop existing foreign keys
$db->query("ALTER TABLE cart DROP FOREIGN KEY cart_ibfk_2");
$db->query("ALTER TABLE order_items DROP FOREIGN KEY order_items_ibfk_2");

// Add new foreign keys with CASCADE delete
$db->query("ALTER TABLE cart
    ADD CONSTRAINT cart_product_fk
    FOREIGN KEY (product_id)
    REFERENCES products(id)
    ON DELETE CASCADE");

$db->query("ALTER TABLE order_items
    ADD CONSTRAINT order_items_product_fk
    FOREIGN KEY (product_id)
    REFERENCES products(id)
    ON DELETE CASCADE");

echo "Database constraints updated successfully!";
?> 