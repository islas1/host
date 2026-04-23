<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_usuario = $_GET['id_usuario'] ?? null;
$id_chofer = $_GET['id_chofer'] ?? null;

if (!$id_usuario && !$id_chofer) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario o chofer no proporcionado.']);
    exit;
}

try {
    if ($id_chofer) {
        // Si se proporciona id_chofer, buscamos los viajes asignados a ese chofer
        $stmt = $pdo->prepare("SELECT * FROM Viajes WHERE ID_chofer = ? ORDER BY Fecha_inicio ASC");
        $stmt->execute([$id_chofer]);
    } else {
        // Por defecto buscamos los viajes del usuario (cliente)
        $stmt = $pdo->prepare("SELECT * FROM Viajes WHERE ID_usuario = ? ORDER BY Fecha_inicio ASC");
        $stmt->execute([$id_usuario]);
    }
    $viajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'viajes' => $viajes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener viajes: ' . $e->getMessage()]);
}
?>
