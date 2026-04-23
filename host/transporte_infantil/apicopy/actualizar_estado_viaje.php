<?php

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);
    exit;
}

require 'conexion.php';

try {

    $data = json_decode(file_get_contents('php://input'), true);

    $id_viaje = $data['id_viaje'] ?? null;
    $nuevo_estado = $data['estado'] ?? null;

    if (!$id_viaje || !$nuevo_estado) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "ID de viaje o estado no proporcionado"
        ]);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE Viajes SET Estado = ? WHERE ID_viaje = ?");
    $stmt->execute([$nuevo_estado, $id_viaje]);

    if ($stmt->rowCount() > 0) {

        echo json_encode([
            "success" => true,
            "message" => "Estado del viaje actualizado",
            "data" => [
                "id_viaje" => $id_viaje,
                "estado" => $nuevo_estado
            ]
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "No se encontró el viaje o el estado ya estaba actualizado"
        ]);
    }

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error en la base de datos",
        "error" => $e->getMessage()
    ]);
}