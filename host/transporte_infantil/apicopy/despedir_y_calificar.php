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

    $id_cliente  = $data['id_cliente'] ?? null;
    $id_chofer   = $data['id_chofer'] ?? null;
    $puntuacion  = $data['puntuacion'] ?? 5;
    $comentario  = trim($data['comentario'] ?? '');

    if (!$id_cliente || !$id_chofer) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Faltan datos obligatorios"
        ]);
        exit;
    }

    $pdo->beginTransaction();

    // 1️⃣ Desasignar chofer
    $stmt = $pdo->prepare("
        UPDATE Chofer 
        SET ID_usuario_cliente = NULL 
        WHERE ID_chofer = ? 
        AND ID_usuario_cliente = ?
    ");

    $stmt->execute([$id_chofer, $id_cliente]);

    if ($stmt->rowCount() == 0) {

        $pdo->rollBack();

        echo json_encode([
            "success" => false,
            "message" => "El chofer no estaba asignado a este cliente"
        ]);
        exit;
    }

    // 2️⃣ Guardar calificación
    $stmt2 = $pdo->prepare("
        INSERT INTO calificacion (ID_usuario, Puntuacion, Comentario)
        VALUES (?, ?, ?)
    ");

    $stmt2->execute([
        $id_chofer,
        $puntuacion,
        $comentario
    ]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Chofer despedido y calificación guardada",
        "data" => [
            "id_chofer" => $id_chofer,
            "puntuacion" => $puntuacion
        ]
    ]);

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al procesar la operación",
        "error" => $e->getMessage()
    ]);
}