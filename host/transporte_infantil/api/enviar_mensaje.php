<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_emisor = $data['id_emisor'] ?? '';
$id_receptor = $data['id_receptor'] ?? '';
$mensaje = $data['mensaje'] ?? '';

if (empty($id_emisor) || empty($id_receptor) || empty($mensaje)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos para enviar mensaje.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO Mensajes (ID_emisor, ID_receptor, Mensaje, Fecha) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$id_emisor, $id_receptor, $mensaje]);

    echo json_encode(['success' => true, 'message' => 'Mensaje enviado.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al enviar mensaje: ' . $e->getMessage()]);
}
?>
