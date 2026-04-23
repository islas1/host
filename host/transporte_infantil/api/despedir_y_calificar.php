<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

$id_cliente = $data['id_cliente'] ?? '';
$id_chofer = $data['id_chofer'] ?? '';
$puntuacion = $data['puntuacion'] ?? 5;
$comentario = $data['comentario'] ?? '';

if (empty($id_cliente) || empty($id_chofer)) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios para despedir al chofer.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Quitar al cliente del chofer (despedir)
    // Nota: El chofer tiene el campo ID_usuario_cliente
    $stmt = $pdo->prepare("UPDATE Chofer SET ID_usuario_cliente = NULL WHERE ID_chofer = ? AND ID_usuario_cliente = ?");
    $stmt->execute([$id_chofer, $id_cliente]);

    if ($stmt->rowCount() == 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'No se pudo despedir al chofer o no estaba asignado a ti.']);
        exit;
    }

    // 2. Insertar la calificación si se proporcionó o usar 5 por defecto si no
    // La puntuación en la DB está relacionada al ID_usuario (el chofer al que se le da la calificación)
    // Para guardar quién hizo la calificación podríamos agregar la columna o dejarla anónima (usaremos el ID_usuario para el chofer por ahora según schema.json)
    
    // Asumimos que ID_usuario en calificacion se refiere al ID del chofer evaluado.
    // Lo ideal será agregar ID_evaluador en el futuro, pero por el esquema actual:
    $stmt2 = $pdo->prepare("INSERT INTO calificacion (ID_usuario, Puntuacion, Comentario) VALUES (?, ?, ?)");
    $stmt2->execute([$id_chofer, $puntuacion, $comentario]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Chofer despedido y calificación guardada correctamente.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error al procesar: ' . $e->getMessage()]);
}
?>
