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

// 4. Recepción de datos desde Flutter (JSON Body)
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'No se recibieron datos JSON válidos.'
    ]);
    exit;
}

$nombre = $data['nombre'] ?? '';
$apellido = $data['apellido'] ?? '';
$correo = $data['correo'] ?? '';
$telefono = $data['telefono'] ?? '';
$password = $data['password'] ?? '';

// 5. Validación de campos obligatorios
if (empty($nombre) || empty($apellido) || empty($correo) || empty($password)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Por favor, llena todos los campos obligatorios.'
    ]);
    exit;
}

try {

    // Verificar si el correo ya existe
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE Correo = ?");
    $stmt->execute([$correo]);
    
    if ($stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'El correo ya está registrado.'
        ]);
        exit;
    }

    // Hashear contraseña
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 👇 ROL FIJO (SEGURIDAD)
    $idRol = 1;

    // Inserción con ID_rol
    $stmt = $pdo->prepare("
        INSERT INTO Usuario 
        (Nombre, Apellido, Correo, Contraseña, Telefono, ID_rol) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $nombre,
        $apellido,
        $correo,
        $hashedPassword,
        $telefono,
        $idRol
    ]);

    // 6. Respuesta exitosa
    http_response_code(201);
    echo json_encode([
        "success" => true, 
        "message" => "Usuario registrado exitosamente."
    ]);

} catch (PDOException $e) {

    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al registrar en la base de datos.",
        "error" => $e->getMessage()
    ]);
}
?>