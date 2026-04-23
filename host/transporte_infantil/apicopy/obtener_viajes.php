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
$id_usuario = $_GET['id_usuario'] ?? null;
$id_chofer = $_GET['id_chofer'] ?? null;

if (empty($id_usuario) && empty($id_chofer)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "message" => "Debe proporcionar un ID de usuario o de chofer."
    ]);
    exit;
}

try {
    // 5. Lógica de consulta
    if ($id_chofer) {
        $stmt = $pdo->prepare("SELECT * FROM Viajes WHERE ID_chofer = ? ORDER BY Fecha_inicio ASC");
        $stmt->execute([$id_chofer]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM Viajes WHERE ID_usuario = ? ORDER BY Fecha_inicio ASC");
        $stmt->execute([$id_usuario]);
    }
    
    $viajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 6. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $viajes // Estandarizado a 'data'
    ]);

} catch (PDOException $e) {
    // 7. Error de servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener la lista de viajes",
        "error" => $e->getMessage()
    ]);
}
?>