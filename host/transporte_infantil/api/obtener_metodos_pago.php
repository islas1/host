<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_usuario = $_GET['id_usuario'] ?? null;

if (!$id_usuario) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM metodo_de_pago WHERE ID_usuario = ?");
    $stmt->execute([$id_usuario]);
    $metodos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'metodos' => $metodos]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener métodos de pago: ' . $e->getMessage()]);
}
?>
