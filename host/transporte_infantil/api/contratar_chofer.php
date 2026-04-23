<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

// El cliente JS envía estas llaves (MAYÚSCULAS según el último cambio del usuario)
$id_usuario = $data['ID_usuario'] ?? $data['id_usuario'] ?? '';
$id_chofer = $data['ID_chofer'] ?? $data['id_chofer'] ?? '';

if (empty($id_usuario) || empty($id_chofer)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos para la contratación.']);
    exit;
}

try {
    // Usuario contrata chofer -> Actualizamos ID_usuario_cliente en la tabla Chofer
    $stmt = $pdo->prepare("UPDATE Chofer SET ID_usuario_cliente = ? WHERE ID_chofer = ?");
    $stmt->execute([$id_usuario, $id_chofer]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Chofer contratado exitosamente.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo realizar la contratación o el chofer ya tiene ese cliente.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al contratar al chofer: ' . $e->getMessage()]);
}
?>
