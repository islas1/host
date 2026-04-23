<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_usuario = $_GET['id_usuario'] ?? '';

if (empty($id_usuario)) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no detectado.']);
    exit;
}

try {
    $sql = "SELECT * FROM Direcciones_Guardadas WHERE ID_usuario = ? ORDER BY Nombre ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario]);
    $direcciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'direcciones' => $direcciones]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener direcciones: ' . $e->getMessage()]);
}
?>
