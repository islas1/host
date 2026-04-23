<?php

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require 'conexion.php';

try {

    $stmt = $pdo->query("
        SELECT *
        FROM Viajes
        ORDER BY ID_viaje DESC
        LIMIT 5
    ");

    $viajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "count" => count($viajes),
        "data" => $viajes
    ], JSON_PRETTY_PRINT);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al obtener los viajes",
        "error" => $e->getMessage()
    ]);
}