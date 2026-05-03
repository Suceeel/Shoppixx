<?php
require_once 'includes/config.php';

echo "Setting up new features...\n";

// Read and execute SQL file
$sqlFile = 'database/setup_new_features.sql';
if (file_exists($sqlFile)) {
    $sql = file_get_contents($sqlFile);
    
    // Split by semicolon to execute multiple statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $result = $db->query($statement);
                if ($result) {
                    echo "✓ Executed: " . substr($statement, 0, 50) . "...\n";
                } else {
                    echo "✗ Failed: " . substr($statement, 0, 50) . "...\n";
                    echo "Error: " . $db->error . "\n";
                }
            } catch (Exception $e) {
                echo "✗ Error: " . $e->getMessage() . "\n";
            }
        }
    }
} else {
    echo "SQL file not found: $sqlFile\n";
}

echo "\nSetup completed!\n";
echo "New features available:\n";
echo "- Wishlist functionality\n";
echo "- Product reviews and ratings\n";
echo "- Price and brand filters\n";
echo "- Chatbot with FAQ system\n";
echo "- Enhanced admin dashboard\n";
?> 