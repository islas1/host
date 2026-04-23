<?php
header('Content-Type: application/json');
require 'conexion.php';

// Capturar posibles errores del sistema
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('No se recibieron datos o el JSON es inválido.');
    }

    $id_usuario = $data['id_usuario'] ?? null;
    $num_tarjeta = $data['num_tarjeta'] ?? null;
    $tipo = $data['tipo'] ?? 'Tarjeta';
    $fecha_vencimiento = $data['fecha_vencimiento'] ?? null;
    $cvv = $data['cvv'] ?? null;
    $estado = $data['estado'] ?? 'Activo';

    // Validación según tipo
    if (!$id_usuario) {
        throw new Exception('Falta el ID del usuario.');
    }

    if ($tipo === 'tarjeta' && (!$num_tarjeta || !$fecha_vencimiento || !$cvv)) {
        throw new Exception('Faltan datos de la tarjeta (Número, vencimiento o CVV).');
    }

    $stmt = $pdo->prepare("INSERT INTO metodo_de_pago (ID_usuario, Tipo, Num_tarjeta, Fecha_vencimiento, CVV, Estado) VALUES (?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$id_usuario, $tipo, $num_tarjeta, $fecha_vencimiento, $cvv, $estado]);

    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Método de pago registrado correctamente.',
            'id' => $pdo->lastInsertId()
        ]);
    } else {
        throw new Exception('No se pudo insertar el registro en la base de datos.');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'debug_input' => $input ?? 'no input'
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
}
?>
