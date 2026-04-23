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

    $id_direccion = $data['id_direccion'] ?? null;

    if (!$id_direccion) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "ID de dirección no detectado"
        ]);

        exit;
    }

    // Verificar si la dirección existe
    $check = $pdo->prepare("SELECT ID_direccion FROM Direcciones_Guardadas WHERE ID_direccion = ?");
    $check->execute([$id_direccion]);

    if (!$check->fetch()) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "La dirección no existe"
        ]);

        exit;
    }

    // Eliminar dirección
    $stmt = $pdo->prepare("DELETE FROM Direcciones_Guardadas WHERE ID_direccion = ?");
    $stmt->execute([$id_direccion]);

    echo json_encode([
        "success" => true,
        "message" => "Dirección eliminada correctamente"
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al eliminar la dirección",
        "error" => $e->getMessage()
    ]);
}