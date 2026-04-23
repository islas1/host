<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_usuario = $data['id_usuario'] ?? '';
$id_ninio = $data['id_ninio'] ?? '';
$origen = $data['origen'] ?? '';
$destino = $data['destino'] ?? '';
$fecha_inicio = $data['fecha_inicio'] ?? '';

if (empty($id_usuario) || empty($id_ninio) || empty($origen) || empty($destino) || empty($fecha_inicio)) {
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos del viaje.']);
    exit;
}

try {
    // Buscamos si el usuario tiene un chofer asignado para asignarlo automáticamente al viaje
    $stmtChofer = $pdo->prepare("SELECT ID_chofer FROM Chofer WHERE ID_usuario_cliente = ?");
    $stmtChofer->execute([$id_usuario]);
    $chofer = $stmtChofer->fetch(PDO::FETCH_ASSOC);

    if (!$chofer) {
        echo json_encode(['success' => false, 'message' => 'No tienes un chofer asignado para realizar el viaje.']);
        exit;
    }

    $id_chofer = $chofer['ID_chofer'];
    $origen_coords = $data['origen_coords'] ?? '';
    $destino_coords = $data['destino_coords'] ?? '';

    $sql = "INSERT INTO Viajes (ID_usuario, ID_ninio, ID_chofer, Origen, Origen_Coords, Destino, Destino_Coords, Fecha_solicitud, Fecha_inicio, Estado) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, 'Pendiente')";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario, $id_ninio, $id_chofer, $origen, $origen_coords, $destino, $destino_coords, $fecha_inicio]);

    echo json_encode(['success' => true, 'message' => 'Viaje agendado correctamente.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al agendar el viaje: ' . $e->getMessage()]);
}
?>
