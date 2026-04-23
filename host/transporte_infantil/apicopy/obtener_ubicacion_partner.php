<?php

// 1. Configuración de Headers y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

// 2. Manejo de Pre-flight (Petición OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 3. Validación de Método GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido. Se esperaba GET."
    ]);
    exit;
}

require 'conexion.php';

// 4. Captura y validación de parámetros
$id_usuario = $_GET['id_usuario'] ?? null;
$id_rol = $_GET['id_rol'] ?? null;

if (empty($id_usuario) || empty($id_rol)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "ID de usuario o Rol no proporcionado."
    ]);
    exit;
}

try {
    $partner_id = null;

    // Lógica para identificar al compañero
    if ($id_rol == 1) { // Soy Cliente, busco Chofer
        $stmt = $pdo->prepare("SELECT ID_chofer FROM Chofer WHERE ID_usuario_cliente = ? LIMIT 1");
        $stmt->execute([$id_usuario]);
        $res = $stmt->fetch();
        if ($res) $partner_id = $res['ID_chofer'];
    } else { // Soy Chofer, busco Cliente
        $stmt = $pdo->prepare("SELECT ID_usuario_cliente FROM Chofer WHERE ID_chofer = ? LIMIT 1");
        $stmt->execute([$id_usuario]);
        $res = $stmt->fetch();
        if ($res) $partner_id = $res['ID_usuario_cliente'];
    }

    if (!$partner_id) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No tienes un compañero asignado.']);
        exit;
    }

    // Obtener datos del compañero
    $stmt = $pdo->prepare("
        SELECT 
            Nombre, 
            Latitud, 
            Longitud, 
            Estado_Actividad,
            TIMESTAMPDIFF(SECOND, Ultima_conexion, NOW()) as segundos_desde_conexion
        FROM Usuario 
        WHERE ID_usuario = ?
    ");
    $stmt->execute([$partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($partner) {
        $segundos = (int)$partner['segundos_desde_conexion'];
        
        // Reglas de negocio para el estado
        $esta_activo = ($partner['Estado_Actividad'] === 'activo' && $segundos < 7200);
        $tiene_gps = ($esta_activo && $partner['Latitud'] !== null && $segundos < 90);

        // 5. Respuesta exitosa estandarizada
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "data" => [
                "nombre" => $partner['Nombre'],
                "conectado" => $esta_activo,
                "tiene_gps" => $tiene_gps,
                "latitud" => $tiene_gps ? (float)$partner['Latitud'] : null, 
                "longitud" => $tiene_gps ? (float)$partner['Longitud'] : null
            ]
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Compañero no encontrado.']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error de servidor", 
        "error" => $e->getMessage()
    ]);
}
?>