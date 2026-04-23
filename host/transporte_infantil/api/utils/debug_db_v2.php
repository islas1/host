<?php
require 'conexion.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . count($tables) . "\n";
    foreach ($tables as $table) {
        echo "Table: $table\n";
        $stmtCol = $pdo->query("DESCRIBE `$table`");
        $cols = $stmtCol->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            echo "  - Field: " . $col['Field'] . " | Type: " . $col['Type'] . "\n";
        }
        echo "---------------------------\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
