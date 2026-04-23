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

    // Acepta mayúsculas/minúsculas por compatibilidad
    $id_usuario = $data['ID_usuario'] ?? $data['id_usuario'] ?? null;
    $id_chofer  = $data['ID_chofer']  ?? $data['id_chofer']  ?? null;

    if (!$id_usuario || !$id_chofer) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Datos incompletos para la contratación"
        ]);
        exit;
    }

    // (Opcional pero recomendado) verificar si el chofer ya tiene cliente
    $check = $pdo->prepare("SELECT ID_usuario_cliente FROM Chofer WHERE ID_chofer = ?");
    $check->execute([$id_chofer]);
    $row = $check->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Chofer no encontrado"
        ]);
        exit;
    }

    if (!empty($row['ID_usuario_cliente']) && $row['ID_usuario_cliente'] != $id_usuario) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "Este chofer ya está asignado a otro cliente"
        ]);
        exit;
    }

    // Asignar cliente al chofer
    $stmt = $pdo->prepare("UPDATE Chofer SET ID_usuario_cliente = ? WHERE ID_chofer = ?");
    $stmt->execute([$id_usuario, $id_chofer]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Chofer contratado exitosamente",
            "data" => [
                "id_usuario" => $id_usuario,
                "id_chofer" => $id_chofer
            ]
        ]);
    } else {
        echo json_encode([
            "success" => true,
            "message" => "El chofer ya estaba asignado a este cliente",
            "data" => [
                "id_usuario" => $id_usuario,
                "id_chofer" => $id_chofer
            ]
        ]);
    }

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al contratar al chofer",
        "error" => $e->getMessage()
    ]);
}