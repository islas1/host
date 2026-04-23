<?php
require 'conexion.php';

try {
    $sql = "ALTER TABLE Usuario 
            ADD COLUMN Latitud DECIMAL(10,8) NULL,
            ADD COLUMN Longitud DECIMAL(11,8) NULL,
            ADD COLUMN Ultima_conexion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    
    $pdo->exec($sql);
    echo "Migración exitosa: Columnas de ubicación añadidas a la tabla Usuario.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Las columnas ya existen.";
    } else {
        echo "Error en la migración: " . $e->getMessage();
    }
}
?>
