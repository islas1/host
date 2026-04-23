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

    $input = json_decode(file_get_contents('php://input'), true);

    $id_usuario = $input['id_usuario'] ?? null;
    $nombre     = trim($input['nombre'] ?? '');
    $apellido   = trim($input['apellido'] ?? '');
    $telefono   = trim($input['telefono'] ?? '');

    if (!$id_usuario || !$nombre || !$apellido) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Datos incompletos"
        ]);
        exit;
    }

    $sql = "UPDATE Usuario SET Nombre = ?, Apellido = ?, Telefono = ? WHERE ID_usuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nombre, $apellido, $telefono, $id_usuario]);

    $stmtGet = $pdo->prepare("
        SELECT ID_usuario, Nombre, Apellido, Telefono, Correo, ID_rol 
        FROM Usuario 
        WHERE ID_usuario = ?
    ");
    $stmtGet->execute([$id_usuario]);

    $usuario = $stmtGet->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "message" => "Perfil actualizado correctamente",
        "data" => $usuario
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al actualizar perfil",
        "error" => $e->getMessage()
    ]);
}