<?php
header('Content-Type: application/json');
require 'conexion.php';

try {
    // JOIN directo a Chofer, Usuario, Datos y Vehiculos
    // Solo mostramos choferes que no han sido contratados (ID_usuario_cliente IS NULL)
    $sql = "
        SELECT 
            U.ID_usuario as ID_chofer,
            U.Nombre, 
            U.Apellido, 
            U.Telefono, 
            C.INE, 
            C.Curp, 
            C.RFC, 
            C.Domicilio, 
            C.Licencia, 
            V.Marca, 
            V.Modelo, 
            V.Anio, 
            V.Color, 
            V.Placas,
            COALESCE(ROUND(AVG(Cal.Puntuacion), 1), 0) as Promedio_Calificacion
        FROM Chofer C
        JOIN Usuario U ON C.ID_chofer = U.ID_usuario
        JOIN Datos D ON C.ID_datos = D.ID_datos
        JOIN Vehiculos V ON D.ID_vehiculo = V.ID_vehiculo
        LEFT JOIN calificacion Cal ON C.ID_chofer = Cal.ID_usuario
        WHERE C.ID_usuario_cliente IS NULL
        GROUP BY C.ID_chofer    ";
    
    $stmt = $pdo->query($sql);
    $choferes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'choferes' => $choferes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al obtener los choferes: ' . $e->getMessage()]);
}
?>
