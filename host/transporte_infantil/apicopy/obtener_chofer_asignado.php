<?php

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);
    exit;
}

require 'conexion.php';

try {

    $id_usuario = $_GET['id_usuario'] ?? null;

    if (!$id_usuario) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "ID de usuario no proporcionado"
        ]);
        exit;
    }

    $sql = "
        SELECT 
            U.ID_usuario AS ID_chofer,
            U.Nombre,
            U.Apellido,
            U.Telefono,
            V.Marca,
            V.Modelo,
            V.Anio,
            V.Color,
            V.Placas
        FROM Chofer C
        JOIN Usuario U ON C.ID_chofer = U.ID_usuario
        LEFT JOIN Datos D ON C.ID_datos = D.ID_datos
        LEFT JOIN Vehiculos V ON D.ID_vehiculo = V.ID_vehiculo
        WHERE C.ID_usuario_cliente = ?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario]);

    $choferes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $choferes
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al obtener los choferes asignados",
        "error" => $e->getMessage()
    ]);
}