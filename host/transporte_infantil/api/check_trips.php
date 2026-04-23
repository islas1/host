<?php
require 'conexion.php';
$stmt = $pdo->query('SELECT * FROM Viajes ORDER BY ID_viaje DESC LIMIT 5');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
