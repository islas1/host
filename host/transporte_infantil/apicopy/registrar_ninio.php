<?php

// 1. Configuración de Headers y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

// 2. Manejo de Pre-flight (Petición OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 3. Validación de Método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido. Se esperaba POST."
    ]);
    exit;
}

require 'conexion.php';

// 4. Recepción y validación de datos
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos JSON válidos.']);
    exit;
}

$id_usuario = $data['id_usuario'] ?? null;
$nombre = $data['nombre'] ?? '';
$apellido = $data['apellido'] ?? '';

if (empty($id_usuario) || empty($nombre) || empty($apellido)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Por favor, llena todos los campos obligatorios.']);
    exit;
}

try {
    // 5. Inserción en la base de datos
    $stmt = $pdo->prepare("INSERT INTO Ninios (ID_usuario, Nombre, Apellido) VALUES (?, ?, ?)");
    $stmt->execute([$id_usuario, $nombre, $apellido]);
    
    // 6. Respuesta exitosa estandarizada
    http_response_code(201); // Created
    echo json_encode([
        "success" => true,
        "message" => "Hijo registrado exitosamente."
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al registrar el hijo en la base de datos.",
        "error" => $e->getMessage()
    ]);
}
?>