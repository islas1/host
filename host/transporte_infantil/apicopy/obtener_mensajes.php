<?php

// 1. Configuración de Headers y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

// 2. Manejo de Pre-flight (Petición OPTIONS)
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

// 4. Captura y validación de parámetros
$id_emisor = $_GET['id_emisor'] ?? null;
$id_receptor = $_GET['id_receptor'] ?? null;

if (empty($id_emisor) || empty($id_receptor)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "message" => "IDs de emisor y receptor son requeridos."
    ]);
    exit;
}

try {
    // Consulta para obtener el historial de chat
    $sql = "
        SELECT 
            M.ID_emisor, 
            M.ID_receptor, 
            M.Mensaje, 
            DATE_FORMAT(M.Fecha, '%H:%i') as Hora,
            U.Nombre as Nombre_emisor
        FROM Mensajes M
        JOIN Usuario U ON M.ID_emisor = U.ID_usuario
        WHERE (M.ID_emisor = ? AND M.ID_receptor = ?) 
           OR (M.ID_emisor = ? AND M.ID_receptor = ?)
        ORDER BY M.Fecha ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_emisor, $id_receptor, $id_receptor, $id_emisor]);
    $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $mensajes // Estandarizado a 'data'
    ]);

} catch (PDOException $e) {
    // 6. Error de servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener historial de mensajes",
        "error" => $e->getMessage()
    ]);
}
?>