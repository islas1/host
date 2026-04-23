<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_direccion = $data['id_direccion'] ?? '';

if (empty($id_direccion)) {
    echo json_encode(['success' => false, 'message' => 'ID de dirección no detectado.']);
    exit;
}

try {
    $sql = "DELETE FROM Direcciones_Guardadas WHERE ID_direccion = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_direccion]);

    echo json_encode(['success' => true, 'message' => 'Dirección eliminada.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()]);
}
?>
