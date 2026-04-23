<?php
require 'conexion.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS Direcciones_Guardadas (
        ID_direccion INT AUTO_INCREMENT PRIMARY KEY,
        ID_usuario INT NOT NULL,
        Nombre VARCHAR(100) NOT NULL,
        Direccion_Texto VARCHAR(255),
        Latitud DECIMAL(10,8),
        Longitud DECIMAL(11,8),
        FOREIGN KEY (ID_usuario) REFERENCES Usuario(ID_usuario) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql);
    echo "Migración exitosa: Tabla Direcciones_Guardadas creada.";
} catch (PDOException $e) {
    echo "Error en la migración: " . $e->getMessage();
}
?>
