<?php
require 'conexion.php';
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables:\n";
    foreach ($tables as $table) {
        echo "- $table\n";
        $stmtCol = $pdo->query("DESCRIBE `$table`");
        $cols = $stmtCol->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            echo "  * {$col['Field']} ({$col['Type']})\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
