<?php

// 1. Configuración de Headers y CORS
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Método no permitido."]);
    exit;
}

require 'conexion.php';

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('No se recibieron datos o el JSON es inválido.');
    }

    $id_usuario = $data['id_usuario'] ?? null;
    $tipo = $data['tipo'] ?? 'Tarjeta';
    $num_tarjeta = $data['num_tarjeta'] ?? null;
    $fecha_vencimiento = $data['fecha_vencimiento'] ?? null;
    $cvv = $data['cvv'] ?? null;
    $estado = $data['estado'] ?? 'Activo';

    // 2. Validación de campos obligatorios
    if (empty($id_usuario)) {
        throw new Exception('Falta el ID del usuario.');
    }

    if (strtolower($tipo) === 'tarjeta' && (empty($num_tarjeta) || empty($fecha_vencimiento) || empty($cvv))) {
        throw new Exception('Faltan datos de la tarjeta (Número, vencimiento o CVV).');
    }

    // 3. Inserción segura
    $stmt = $pdo->prepare("
        INSERT INTO metodo_de_pago (ID_usuario, Tipo, Num_tarjeta, Fecha_vencimiento, CVV, Estado) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([$id_usuario, $tipo, $num_tarjeta, $fecha_vencimiento, $cvv, $estado]);

    if ($result) {
        http_response_code(201);
        echo json_encode([
            'success' => true, 
            'message' => 'Método de pago registrado correctamente.',
            'data' => ['id' => $pdo->lastInsertId()]
        ]);
    } else {
        throw new Exception('No se pudo insertar el registro.');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error en la base de datos.',
        'error' => $e->getMessage()
    ]);
}
?>