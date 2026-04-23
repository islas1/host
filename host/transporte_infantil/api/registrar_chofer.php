<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos.']);
    exit;
}

// Datos Usuario
$nombre = $data['nombre'] ?? '';
$apellido = $data['apellido'] ?? '';
$correo = $data['correo'] ?? '';
$password = $data['password'] ?? '';
$telefono = $data['telefono'] ?? '';
$id_rol = 2; // Supongamos que 2 es Chofer

// Datos Chofer
$ine = $data['ine'] ?? '';
$curp = $data['curp'] ?? '';
$rfc = $data['rfc'] ?? '';
$domicilio = $data['domicilio'] ?? '';
$licencia = $data['licencia'] ?? '';

// Datos Vehiculo
$marca = $data['marca'] ?? '';
$modelo = $data['modelo'] ?? '';
$anio = $data['anio'] ?? '';
$color = $data['color'] ?? '';
$placas = $data['placas'] ?? '';

if (empty($nombre) || empty($apellido) || empty($correo) || empty($password) || empty($ine) || empty($placas)) {
    echo json_encode(['success' => false, 'message' => 'Faltan campos obligatorios.']);
    exit;
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Usuario WHERE Correo = ?");
    $stmt->execute([$correo]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['success' => false, 'message' => 'El correo ya está registrado.']);
        exit;
    }

    $pdo->beginTransaction();

    // 1. Insertar Usuario
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO Usuario (ID_rol, Nombre, Apellido, Correo, Contraseña, Telefono) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_rol, $nombre, $apellido, $correo, $hashedPassword, $telefono]);
    $id_usuario_creado = $pdo->lastInsertId();

    // 2. Insertar Chofer
    $stmt = $pdo->prepare("INSERT INTO Chofer (ID_chofer, INE, Curp, RFC, Domicilio, Licencia) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_usuario_creado, $ine, $curp, $rfc, $domicilio, $licencia]);

    // 3. Insertar Vehiculo
    $stmt = $pdo->prepare("INSERT INTO Vehiculos (Marca, Modelo, Anio, Color, Placas) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$marca, $modelo, $anio, $color, $placas]);
    $id_vehiculo_creado = $pdo->lastInsertId();

    // 4. Relacionar Usuario con Vehiculo en Datos
    $stmt = $pdo->prepare("INSERT INTO Datos (ID_usuario, ID_vehiculo) VALUES (?, ?)");
    $stmt->execute([$id_usuario_creado, $id_vehiculo_creado]);
    $id_datos_creado = $pdo->lastInsertId();

    // 5. Actualizar Chofer con su ID_datos para acceso directo
    $stmt = $pdo->prepare("UPDATE Chofer SET ID_datos = ? WHERE ID_chofer = ?");
    $stmt->execute([$id_datos_creado, $id_usuario_creado]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Chofer registrado exitosamente.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error al registrar chofer: ' . $e->getMessage()]);
}
?>
