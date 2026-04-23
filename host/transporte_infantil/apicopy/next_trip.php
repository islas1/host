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

$id_usuario = $_GET['id_usuario'] ?? null;
$id_chofer = $_GET['id_chofer'] ?? null;

if (!$id_usuario && !$id_chofer) {
    echo json_encode([
        "success" => false,
        "message" => "Debes enviar id_usuario o id_chofer"
    ]);
    exit;
}

try {

    if ($id_chofer) {

        $stmt = $pdo->prepare("
            SELECT * FROM Viajes
            WHERE ID_chofer = ?
            AND Fecha_inicio >= NOW()
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC
            LIMIT 1
        ");

        $stmt->execute([$id_chofer]);

    } else {

        $stmt = $pdo->prepare("
            SELECT * FROM Viajes
            WHERE ID_usuario = ?
            AND Fecha_inicio >= NOW()
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC
            LIMIT 1
        ");

        $stmt->execute([$id_usuario]);
    }

    $viaje = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$viaje) {
        $viaje = null;
    }

    echo json_encode([
        "success" => true,
        "viaje" => $viaje // puede ser null y está bien
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al obtener el próximo viaje",
        "error" => $e->getMessage()
    ]);
}