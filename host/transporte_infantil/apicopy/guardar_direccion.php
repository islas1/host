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

    $id_usuario       = $data['id_usuario'] ?? null;
    $nombre           = trim($data['nombre'] ?? '');
    $direccion_texto  = trim($data['direccion_texto'] ?? '');
    $lat              = $data['latitud'] ?? null;
    $lng              = $data['longitud'] ?? null;

    if (!$id_usuario || $nombre === '') {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Datos incompletos"
        ]);

        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO Direcciones_Guardadas
        (ID_usuario, Nombre, Direccion_Texto, Latitud, Longitud)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $id_usuario,
        $nombre,
        $direccion_texto,
        $lat,
        $lng
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Dirección guardada correctamente",
        "data" => [
            "id_direccion" => $pdo->lastInsertId(),
            "nombre" => $nombre,
            "direccion_texto" => $direccion_texto
        ]
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al guardar la dirección",
        "error" => $e->getMessage()
    ]);
}