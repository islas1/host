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
    $id_ninio = $data['id_ninio'] ?? null;
    $origen = trim($data['origen'] ?? '');
    $destino = trim($data['destino'] ?? '');
    $fecha_inicio = $data['fecha_inicio'] ?? null;

    $origen_coords = $data['origen_coords'] ?? null;
    $destino_coords = $data['destino_coords'] ?? null;

    if (!$id_usuario || !$id_ninio || !$origen || !$destino || !$fecha_inicio) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Faltan datos para crear el viaje"
        ]);
        exit;
    }

    // Buscar chofer asignado
    $stmtChofer = $pdo->prepare(
        "SELECT ID_chofer 
         FROM Chofer 
         WHERE ID_usuario_cliente = ?"
    );

    $stmtChofer->execute([$id_usuario]);
    $chofer = $stmtChofer->fetch(PDO::FETCH_ASSOC);

    if (!$chofer) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "No tienes un chofer asignado"
        ]);
        exit;
    }

    $id_chofer = $chofer['ID_chofer'];

    // Insertar viaje
    $sql = "INSERT INTO Viajes
            (ID_usuario, ID_ninio, ID_chofer, Origen, Origen_Coords,
             Destino, Destino_Coords, Fecha_solicitud, Fecha_inicio, Estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'Pendiente')";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $id_usuario,
        $id_ninio,
        $id_chofer,
        $origen,
        $origen_coords,
        $destino,
        $destino_coords,
        $fecha_inicio
    ]);

    $id_viaje = $pdo->lastInsertId();

    echo json_encode([
        "success" => true,
        "message" => "Viaje agendado correctamente",
        "data" => [
            "id_viaje" => $id_viaje,
            "id_chofer" => $id_chofer,
            "estado" => "Pendiente"
        ]
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al crear el viaje",
        "error" => $e->getMessage()
    ]);
}