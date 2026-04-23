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

// 4. Captura y validación del parámetro
$id_usuario = $_GET['id_usuario'] ?? null;

if (empty($id_usuario)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "message" => "ID de usuario no detectado."
    ]);
    exit;
}

try {
    // Consulta de direcciones ordenadas alfabéticamente por nombre (Ej: Casa, Escuela)
    $sql = "SELECT * FROM Direcciones_Guardadas WHERE ID_usuario = ? ORDER BY Nombre ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario]);
    $direcciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $direcciones // Usamos 'data' para consistencia con los otros endpoints
    ]);

} catch (PDOException $e) {
    // 6. Error de servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener las direcciones guardadas",
        "error" => $e->getMessage()
    ]);
}
?>