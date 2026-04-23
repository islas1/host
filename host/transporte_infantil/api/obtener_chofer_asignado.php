<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_usuario = $_GET['id_usuario'] ?? '';

if (empty($id_usuario)) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado.']);
    exit;
}

try {
    // Obtenemos los choferes contratados por este usuario (buscando en Chofer.ID_usuario_cliente)
    $sql = "
        SELECT 
            U.ID_usuario as ID_chofer,
            U.Nombre, 
            U.Apellido, 
            U.Telefono, 
            V.Marca, 
            V.Modelo, 
            V.Anio, 
            V.Color, 
            V.Placas 
        FROM Chofer C
        JOIN Usuario U ON C.ID_chofer = U.ID_usuario
        LEFT JOIN Datos D ON C.ID_datos = D.ID_datos
        LEFT JOIN Vehiculos V ON D.ID_vehiculo = V.ID_vehiculo
        WHERE C.ID_usuario_cliente = ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_usuario]);
    $choferes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'asignados' => $choferes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener el chofer asignado: ' . $e->getMessage()]);
}
?>
