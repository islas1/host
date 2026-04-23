<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_emisor = $_GET['id_emisor'] ?? '';
$id_receptor = $_GET['id_receptor'] ?? '';

if (empty($id_emisor) || empty($id_receptor)) {
    echo json_encode(['success' => false, 'message' => 'IDs de emisor/receptor no proporcionados.']);
    exit;
}

try {
    // Obtenemos los mensajes entre estas dos partes
    $sql = "
        SELECT 
            M.ID_emisor, 
            M.ID_receptor, 
            M.Mensaje, 
            DATE_FORMAT(M.Fecha, '%H:%i') as Hora,
            U.Nombre as Nombre_emisor
        FROM Mensajes M
        JOIN Usuario U ON M.ID_emisor = U.ID_usuario
        WHERE (M.ID_emisor = ? AND M.ID_receptor = ?) 
           OR (M.ID_emisor = ? AND M.ID_receptor = ?)
        ORDER BY M.Fecha ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_emisor, $id_receptor, $id_receptor, $id_emisor]);
    $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'mensajes' => $mensajes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener mensajes: ' . $e->getMessage()]);
}
?>
