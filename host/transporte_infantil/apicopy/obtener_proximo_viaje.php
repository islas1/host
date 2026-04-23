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

// 4. Captura de parámetros
$id_usuario = $_GET['id_usuario'] ?? null;
$id_chofer = $_GET['id_chofer'] ?? null;

if (empty($id_usuario) && empty($id_chofer)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Debe proporcionar un ID de usuario o de chofer."
    ]);
    exit;
}

try {
    // 5. Lógica de consulta
    if ($id_chofer) {
        $stmt = $pdo->prepare("
            SELECT * FROM Viajes 
            WHERE ID_chofer = ? AND Fecha_inicio >= NOW() 
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC 
            LIMIT 1
        ");
        $stmt->execute([$id_chofer]);
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM Viajes 
            WHERE ID_usuario = ? AND Fecha_inicio >= NOW() 
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC 
            LIMIT 1
        ");
        $stmt->execute([$id_usuario]);
    }
    
    $viaje = $stmt->fetch(PDO::FETCH_ASSOC);

    // 6. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $viaje ?: null // Si no hay viaje, devolvemos null explícitamente
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener el próximo viaje",
        "error" => $e->getMessage()
    ]);
}
?>