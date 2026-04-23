<?php
require 'conexion.php';

try {
    $pdo->exec("ALTER TABLE Viajes ADD COLUMN Origen_Coords VARCHAR(255) AFTER Origen");
    $pdo->exec("ALTER TABLE Viajes ADD COLUMN Destino_Coords VARCHAR(255) AFTER Destino");
    echo "Migración de Viajes exitosa: Columnas de coordenadas añadidas.\n";
} catch (PDOException $e) {
    echo "Error en la migración: " . $e->getMessage() . "\n";
}
?>
