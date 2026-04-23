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

    $id_mpago = $data['id_mpago'] ?? null;

    if (!$id_mpago) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "ID de método de pago no proporcionado"
        ]);

        exit;
    }

    // Verificar si el método de pago existe
    $check = $pdo->prepare("SELECT ID_Mpago FROM metodo_de_pago WHERE ID_Mpago = ?");
    $check->execute([$id_mpago]);

    if (!$check->fetch()) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "El método de pago no existe"
        ]);

        exit;
    }

    // Eliminar método de pago
    $stmt = $pdo->prepare("DELETE FROM metodo_de_pago WHERE ID_Mpago = ?");
    $stmt->execute([$id_mpago]);

    echo json_encode([
        "success" => true,
        "message" => "Método de pago eliminado correctamente"
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error en la base de datos",
        "error" => $e->getMessage()
    ]);
}