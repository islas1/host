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
        "message" => "ID de usuario no proporcionado."
    ]);
    exit;
}

try {
    // Consulta de métodos de pago asociados al usuario
    $stmt = $pdo->prepare("SELECT * FROM metodo_de_pago WHERE ID_usuario = ?");
    $stmt->execute([$id_usuario]);
    $metodos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $metodos // Estandarizado a 'data'
    ]);

} catch (PDOException $e) {
    // 6. Error de servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener métodos de pago",
        "error" => $e->getMessage()
    ]);
}
?>