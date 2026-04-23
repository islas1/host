<?php

// 1. Configuración de Headers y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

// 2. Manejo de Pre-flight (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 3. Validación de Método GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido. Se esperaba GET."
    ]);
    exit;
}

require 'conexion.php';

// 4. Captura y validación del parámetro
$id_chofer = $_GET['id_chofer'] ?? null;

if (empty($id_chofer)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "message" => "ID de chofer no proporcionado."
    ]);
    exit;
}

try {
    // Consulta para obtener el cliente asignado al chofer
    $sql = "
        SELECT 
            U.ID_usuario,
            U.Nombre, 
            U.Apellido, 
            U.Telefono, 
            U.Correo
        FROM Chofer C
        JOIN Usuario U ON C.ID_usuario_cliente = U.ID_usuario
        WHERE C.ID_chofer = ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_chofer]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $clientes // Cambiado a 'data' para consistencia en Flutter
    ]);

} catch (PDOException $e) {
    // 6. Error de servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener el cliente asignado",
        "error" => $e->getMessage()
    ]);
}
?>