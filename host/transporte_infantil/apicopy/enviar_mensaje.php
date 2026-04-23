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

    $id_emisor   = $data['id_emisor'] ?? null;
    $id_receptor = $data['id_receptor'] ?? null;
    $mensaje     = trim($data['mensaje'] ?? '');

    if (!$id_emisor || !$id_receptor || $mensaje === '') {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Datos incompletos para enviar el mensaje"
        ]);

        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO Mensajes (ID_emisor, ID_receptor, Mensaje, Fecha)
        VALUES (?, ?, ?, NOW())
    ");

    $stmt->execute([$id_emisor, $id_receptor, $mensaje]);

    echo json_encode([
        "success" => true,
        "message" => "Mensaje enviado correctamente",
        "data" => [
            "id_emisor" => $id_emisor,
            "id_receptor" => $id_receptor,
            "mensaje" => $mensaje
        ]
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al enviar el mensaje",
        "error" => $e->getMessage()
    ]);
}