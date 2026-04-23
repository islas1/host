<?php
header('Content-Type: application/json');
require 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos.']);
    exit;
}

$correo = $data['correo'] ?? '';
$password = $data['password'] ?? '';

if (empty($correo) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Por favor, ingresa tu correo y contraseña.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM Usuario WHERE Correo = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['Contraseña'])) {
        // Marcar como activo al loguear y refrescar timestamp
        $sql_update = "UPDATE Usuario SET Estado_Actividad = 'activo', Ultima_conexion = CURRENT_TIMESTAMP WHERE ID_usuario = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$user['ID_usuario']]);
        
        unset($user['Contraseña']);
        $user['Estado_Actividad'] = 'activo';

        // Si es chofer (ID_rol == 2), obtenemos su ID_chofer real de la tabla Chofer
        if ($user['ID_rol'] == 2) {
            $stmtCh = $pdo->prepare("SELECT ID_chofer FROM Chofer WHERE ID_chofer = ?");
            $stmtCh->execute([$user['ID_usuario']]);
            $choferRow = $stmtCh->fetch(PDO::FETCH_ASSOC);
            if ($choferRow) {
                $user['ID_chofer'] = $choferRow['ID_chofer'];
            }
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Inicio de sesión exitoso.',
            'user' => $user
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Correo o contraseña incorrectos.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión: ' . $e->getMessage()]);
}
?>
