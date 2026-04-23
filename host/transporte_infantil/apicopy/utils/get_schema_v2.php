<?php
require 'conexion.php';
$schema = [];
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $stmtCol = $pdo->query("DESCRIBE `$table`");
        $schema[$table] = $stmtCol->fetchAll(PDO::FETCH_ASSOC);
    }
    file_put_contents('schema.json', json_encode($schema, JSON_PRETTY_PRINT));
    echo "Schema written to schema.json\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
