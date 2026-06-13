<?php
// Simple migration checker for expiry_date column
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

try {
    // Check if expiry_date column exists
    $stmt = $pdo->query("DESCRIBE donations");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('expiry_date', $columns)) {
        echo "SUCCESS: expiry_date column already exists in donations table.\n";
    } else {
        // Run migration
        echo "Running migration to add expiry_date column...\n";
        
        $pdo->exec("ALTER TABLE `donations` ADD COLUMN `expiry_date` DATE NULL DEFAULT NULL AFTER `preferred_date`");
        echo "- Added expiry_date column\n";
        
        $pdo->exec("ALTER TABLE `donations` ADD INDEX `idx_expiry_date` (`expiry_date`)");
        echo "- Added index on expiry_date\n";
        
        echo "\nSUCCESS: Migration completed!\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
