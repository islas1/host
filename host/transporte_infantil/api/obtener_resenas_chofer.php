<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_chofer = $_GET['id_chofer'] ?? '';

if (empty($id_chofer)) {
    echo json_encode(['success' => false, 'message' => 'ID de chofer no especificado.']);
    exit;
}

try {
    // Obtenemos las calificaciones donde ID_usuario sea igual al ID del chofer
    // y excluiremos las que no tienen comentario para que la UI se vea más limpia
    // De haber un JOIN con ID_cliente (si se añadiera la columna), cruzaríamos con Usuario para traer su Nombre.
    // Por el esquema actual, listaremos "Usuario Anónimo" o similares temporalmente.
    
    $stmt = $pdo->prepare("SELECT Puntuacion, Comentario FROM calificacion WHERE ID_usuario = ? ORDER BY ID_calificacion DESC");
    $stmt->execute([$id_chofer]);
    $resenas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'resenas' => $resenas]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>
