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

    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $id_usuario = $data['id_usuario'] ?? null;
    $lat = $data['latitud'] ?? null;
    $lng = $data['longitud'] ?? null;
    $estado = $data['estado'] ?? 'activo';

    if (!$id_usuario) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "ID de usuario no detectado"
        ]);
        exit;
    }

    if ($lat !== null && $lng !== null) {

        $sql = "UPDATE Usuario
                SET Latitud = ?, Longitud = ?, 
                    Ultima_conexion = CURRENT_TIMESTAMP,
                    Estado_Actividad = 'activo'
                WHERE ID_usuario = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lat, $lng, $id_usuario]);

        echo json_encode([
            "success" => true,
            "message" => "Ubicación actualizada",
            "data" => [
                "latitud" => $lat,
                "longitud" => $lng
            ]
        ]);

    } else {

        $sql = "UPDATE Usuario
                SET Estado_Actividad = ?, 
                    Ultima_conexion = CURRENT_TIMESTAMP
                WHERE ID_usuario = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$estado, $id_usuario]);

        echo json_encode([
            "success" => true,
            "message" => "Estado actualizado",
            "data" => [
                "estado" => $estado
            ]
        ]);
    }

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error en base de datos",
        "error" => $e->getMessage()
    ]);
}