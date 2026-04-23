<?php

// 1. Configuración de Headers y CORS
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
    echo json_encode(["success" => false, "message" => "Método no permitido."]);
    exit;
}

require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos.']);
    exit;
}

// Validación de campos obligatorios
$nombre = $data['nombre'] ?? '';
$apellido = $data['apellido'] ?? '';
$correo = $data['correo'] ?? '';
$password = $data['password'] ?? '';
$ine = $data['ine'] ?? '';
$placas = $data['placas'] ?? '';

if (empty($nombre) || empty($apellido) || empty($correo) || empty($password) || empty($ine) || empty($placas)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Faltan campos obligatorios.']);
    exit;
}

try {
    // Verificar duplicado
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE Correo = ?");
    $stmt->execute([$correo]);
    if ($stmt->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'El correo ya está registrado.']);
        exit;
    }

    $pdo->beginTransaction();

    // 1. Insertar Usuario
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO Usuario (ID_rol, Nombre, Apellido, Correo, Contraseña, Telefono) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([2, $nombre, $apellido, $correo, $hashedPassword, $data['telefono'] ?? '']);
    $id_usuario = $pdo->lastInsertId();

    // 2. Insertar Chofer
    $stmt = $pdo->prepare("INSERT INTO Chofer (ID_chofer, INE, Curp, RFC, Domicilio, Licencia) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_usuario, $ine, $data['curp'] ?? '', $data['rfc'] ?? '', $data['domicilio'] ?? '', $data['licencia'] ?? '']);

    // 3. Insertar Vehiculo
    $stmt = $pdo->prepare("INSERT INTO Vehiculos (Marca, Modelo, Anio, Color, Placas) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$data['marca'] ?? '', $data['modelo'] ?? '', $data['anio'] ?? '', $data['color'] ?? '', $placas]);
    $id_vehiculo = $pdo->lastInsertId();

    // 4. Relacionar en Datos
    $stmt = $pdo->prepare("INSERT INTO Datos (ID_usuario, ID_vehiculo) VALUES (?, ?)");
    $stmt->execute([$id_usuario, $id_vehiculo]);
    $id_datos = $pdo->lastInsertId();

    // 5. Actualizar Chofer
    $stmt = $pdo->prepare("UPDATE Chofer SET ID_datos = ? WHERE ID_chofer = ?");
    $stmt->execute([$id_datos, $id_usuario]);

    $pdo->commit();

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Chofer registrado exitosamente.']);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error en el servidor.', 'error' => $e->getMessage()]);
}
?>