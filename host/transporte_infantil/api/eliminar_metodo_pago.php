<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);
$id_mpago = $data['id_mpago'] ?? null;

if (!$id_mpago) {
    echo json_encode(['success' => false, 'message' => 'ID de método de pago no proporcionado.']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM metodo_de_pago WHERE ID_Mpago = ?");
    $result = $stmt->execute([$id_mpago]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Método de pago eliminado.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se pudo eliminar el método de pago.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>
