<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos.']);
    exit;
}

$id_usuario = $data['id_usuario'] ?? '';
$nombre = $data['nombre'] ?? '';
$apellido = $data['apellido'] ?? '';

if (empty($id_usuario) || empty($nombre) || empty($apellido)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, llena todos los campos obligatorios.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO Ninios (ID_usuario, Nombre, Apellido) VALUES (?, ?, ?)");
    $stmt->execute([$id_usuario, $nombre, $apellido]);
    
    echo json_encode(['success' => true, 'message' => 'Hijo registrado exitosamente.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al registrar: ' . $e->getMessage()]);
}
?>
