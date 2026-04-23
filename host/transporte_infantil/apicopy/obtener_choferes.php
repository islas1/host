<?php

// 1. Headers para API y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

// 2. Manejo de Pre-flight (Petición de prueba que hace Flutter/Web)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 3. Validar que solo sea GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido. Usa GET."
    ]);
    exit;
}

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
        GROUP BY C.ID_chofer
    ";
    
    $stmt = $pdo->query($sql);
    $choferes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Respuesta exitosa estandarizada
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "data" => $choferes // Usamos 'data' para mantener la consistencia
    ]);

} catch (PDOException $e) {
    // 5. Manejo de error en el servidor
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error al obtener los choferes disponibles",
        "error" => $e->getMessage()
    ]);
}
?>