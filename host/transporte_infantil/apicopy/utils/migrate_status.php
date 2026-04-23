<?php
require 'conexion.php';

try {
    $sql = "ALTER TABLE Usuario 
            ADD COLUMN Estado_Actividad VARCHAR(20) DEFAULT 'inactivo'";
    
    $pdo->exec($sql);
    echo "Migración exitosa: Columna Estado_Actividad añadida a la tabla Usuario.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "La columna ya existe.";
    } else {
        echo "Error en la migración: " . $e->getMessage();
    }
}
?>
