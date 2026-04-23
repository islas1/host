<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_usuario = $data['id_usuario'] ?? '';
$lat = $data['latitud'] ?? '';
$lng = $data['longitud'] ?? '';

if (empty($id_usuario)) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no detectado.']);
    exit;
}

try {
    if (!empty($lat) && !empty($lng)) {
        // Actualizar ubicación y marcar como activo
        $sql = "UPDATE Usuario SET Latitud = ?, Longitud = ?, Ultima_conexion = CURRENT_TIMESTAMP, Estado_Actividad = 'activo' WHERE ID_usuario = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lat, $lng, $id_usuario]);
    } else {
        // Solo actualizar estado si se indica (por ejemplo, al cerrar el mapa)
        $estado = $data['estado'] ?? 'activo';
        $sql = "UPDATE Usuario SET Estado_Actividad = ?, Ultima_conexion = CURRENT_TIMESTAMP WHERE ID_usuario = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$estado, $id_usuario]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
