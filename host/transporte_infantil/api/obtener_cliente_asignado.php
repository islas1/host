<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_chofer = $_GET['id_chofer'] ?? '';

if (empty($id_chofer)) {
    echo json_encode(['success' => false, 'message' => 'ID de chofer no proporcionado.']);
    exit;
}

try {
    // El cliente es aquel cuyo ID está en ID_usuario_cliente de la tabla Chofer
    $sql = "
        SELECT 
            U.ID_usuario,
            U.Nombre, 
            U.Apellido, 
            U.Telefono, 
            U.Correo
        FROM Chofer C
        JOIN Usuario U ON C.ID_usuario_cliente = U.ID_usuario
        WHERE C.ID_chofer = ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_chofer]);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'clientes' => $clientes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener el cliente asignado: ' . $e->getMessage()]);
}
?>
