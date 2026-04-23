<?php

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
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido"
    ]);
    exit;
}

require 'conexion.php';

try {

    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $correo   = trim($data['correo'] ?? '');
    $password = $data['password'] ?? '';

    if ($correo === '' || $password === '') {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Debes ingresar correo y contraseña"
        ]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM Usuario WHERE Correo = ?");
    $stmt->execute([$correo]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificamos de 3 formas distintas para asegurar que pase
    $hash_php = password_verify($password, $user['Contraseña']);
    $texto_plano = ($password === $user['Contraseña']);
    $hash_md5 = (md5($password) === $user['Contraseña']);

    if (!$user || (!$hash_php && !$texto_plano && !$hash_md5)) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Correo o contraseña incorrectos",
            // ESTO TE DIRÁ EXACTAMENTE QUÉ ESTÁ LEYENDO LA BD SI VUELVE A FALLAR
            "debug_enviado" => $password,
            "debug_bd" => $user['Contraseña'] ?? 'No existe usuario'
        ]);
        exit;
    }

    // actualizar estado
    $stmtUpdate = $pdo->prepare("
        UPDATE Usuario
        SET Estado_Actividad = 'activo',
            Ultima_conexion = CURRENT_TIMESTAMP
        WHERE ID_usuario = ?
    ");

    $stmtUpdate->execute([$user['ID_usuario']]);

    unset($user['Contraseña']);

    $user['Estado_Actividad'] = 'activo';

    /*
    Obtener datos extra si es chofer
    */
    if ($user['ID_rol'] == 2) {

    $stmtCh = $pdo->prepare("
        SELECT ID_chofer
        FROM Chofer
        WHERE ID_usuario_cliente = ?
    ");

    $stmtCh->execute([$user['ID_usuario']]);

    $chofer = $stmtCh->fetch(PDO::FETCH_ASSOC);

    if ($chofer) {
        $user['ID_chofer'] = $chofer['ID_chofer'];
    }
}

    echo json_encode([
        "success" => true,
        "message" => "Inicio de sesión exitoso",
        "user" => $user
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error en el servidor",
        "error" => $e->getMessage()
    ]);
}