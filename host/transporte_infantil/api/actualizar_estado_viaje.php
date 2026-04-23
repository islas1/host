<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_viaje = $data['id_viaje'] ?? null;
$nuevo_estado = $data['estado'] ?? null;

if (!$id_viaje || !$nuevo_estado) {
    echo json_encode(['success' => false, 'message' => 'ID de viaje o estado no proporcionado.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE Viajes SET Estado = ? WHERE ID_viaje = ?");
    $result = $stmt->execute([$nuevo_estado, $id_viaje]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Estado del viaje actualizado correctamente.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el estado del viaje.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>
