<?php
require 'conexion.php';
$stmt = $pdo->query('DESCRIBE Viajes');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
