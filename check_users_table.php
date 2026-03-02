<?php
// Check database structure for users table
try {
    $pdo = new PDO('mysql:host=localhost;dbname=nitram', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Current users table structure:\n";
    echo "=====================================\n";
    
    $stmt = $pdo->query('DESCRIBE users');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($columns as $column) {
        echo sprintf("%-15s %-20s %-10s %-10s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'], 
            $column['Default'] ?? 'NULL'
        );
    }
    
    echo "\n\nChecking if 'role' column exists...\n";
    $hasRoleColumn = false;
    foreach($columns as $column) {
        if($column['Field'] === 'role') {
            $hasRoleColumn = true;
            break;
        }
    }
    
    if($hasRoleColumn) {
        echo "✓ Role column already exists\n";
    } else {
        echo "✗ Role column does not exist - needs to be added\n";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
