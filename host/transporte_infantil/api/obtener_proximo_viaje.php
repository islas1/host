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
    // Buscamos el viaje más cercano que NO esté completado (o que sea futuro)
    // Usamos NOW() para asegurar que sean viajes actuales o futuros
    if ($id_chofer) {
        $stmt = $pdo->prepare("
            SELECT * FROM Viajes 
            WHERE ID_chofer = ? AND Fecha_inicio >= NOW() 
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC 
            LIMIT 1
        ");
        $stmt->execute([$id_chofer]);
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM Viajes 
            WHERE ID_usuario = ? AND Fecha_inicio >= NOW() 
            AND Estado != 'Completado'
            ORDER BY Fecha_inicio ASC 
            LIMIT 1
        ");
        $stmt->execute([$id_usuario]);
    }
    
    $viaje = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'viaje' => $viaje]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener el próximo viaje: ' . $e->getMessage()]);
}
?>
