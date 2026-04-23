<?php
header('Content-Type: application/json');
require 'conexion.php';

$input = json_decode(file_get_contents('php://input'), true);

$id_usuario = $input['id_usuario'] ?? null;
$nombre     = trim($input['nombre'] ?? '');
$apellido   = trim($input['apellido'] ?? '');
$telefono   = trim($input['telefono'] ?? '');

if (!$id_usuario || !$nombre || !$apellido) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit;
}

try {
    $sql = "UPDATE Usuario SET Nombre = ?, Apellido = ?, Telefono = ? WHERE ID_usuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nombre, $apellido, $telefono, $id_usuario]);

    // Devolver los datos actualizados
    $stmtGet = $pdo->prepare("SELECT ID_usuario, Nombre, Apellido, Telefono, Correo, ID_rol FROM Usuario WHERE ID_usuario = ?");
    $stmtGet->execute([$id_usuario]);
    $usuario = $stmtGet->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'message' => 'Perfil actualizado correctamente.', 'usuario' => $usuario]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()]);
}
?>
