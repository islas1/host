<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_usuario = $data['id_usuario'] ?? '';
$nombre = $data['nombre'] ?? '';
$direccion_texto = $data['direccion_texto'] ?? '';
$lat = $data['latitud'] ?? null;
$lng = $data['longitud'] ?? null;

if (empty($id_usuario) || empty($nombre)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit;
}

try {
    $sql = "INSERT INTO Direcciones_Guardadas (ID_usuario, Nombre, Direccion_Texto, Latitud, Longitud) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario, $nombre, $direccion_texto, $lat, $lng]);

    echo json_encode(['success' => true, 'message' => 'Lugar guardado exitosamente.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
}
?>
