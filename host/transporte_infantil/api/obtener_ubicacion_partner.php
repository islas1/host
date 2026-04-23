<?php
header('Content-Type: application/json');
require 'conexion.php';

$id_usuario = $_GET['id_usuario'] ?? '';
$id_rol = $_GET['id_rol'] ?? '';

if (empty($id_usuario) || empty($id_rol)) {
    echo json_encode(['success' => false, 'message' => 'ID o Rol no detectado.']);
    exit;
}

try {
    $partner_id = null;

    if ($id_rol == 1) { // Soy Cliente, busco Chofer
        $sql = "SELECT ID_chofer FROM Chofer WHERE ID_usuario_cliente = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_usuario]);
        $res = $stmt->fetch();
        if ($res) $partner_id = $res['ID_chofer'];
    } else { // Soy Chofer, busco Cliente
        $sql = "SELECT ID_usuario_cliente FROM Chofer WHERE ID_chofer = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_usuario]);
        $res = $stmt->fetch();
        if ($res) $partner_id = $res['ID_usuario_cliente'];
    }

    if (!$partner_id) {
        echo json_encode(['success' => false, 'message' => 'No tienes un compañero asignado.']);
        exit;
    }

    // Obtener datos del compañero
    // Calculamos la diferencia de tiempo directamente en SQL para evitar desajustes de zona horaria
    $sql = "SELECT 
                Nombre, 
                Latitud, 
                Longitud, 
                Estado_Actividad,
                TIMESTAMPDIFF(SECOND, Ultima_conexion, NOW()) as segundos_desde_conexion
            FROM Usuario 
            WHERE ID_usuario = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$partner_id]);
    $partner = $stmt->fetch();

    if ($partner) {
        $segundos = (int)$partner['segundos_desde_conexion'];
        
        // Consideramos "conectado" si su estado es activo y se conectó hace menos de 2 horas (7200 seg)
        // Esto cubre a usuarios que están logueados pero no necesariamente en la pantalla del mapa
        $esta_activo = ($partner['Estado_Actividad'] === 'activo' && $segundos < 7200);
        
        // Consideramos "con GPS" si envió coordenadas en los últimos 90 segundos
        $tiene_gps = ($esta_activo && $partner['Latitud'] !== null && $segundos < 90);

        echo json_encode([
            'success' => true, 
            'nombre' => $partner['Nombre'],
            'conectado' => $esta_activo,
            'tiene_gps' => $tiene_gps,
            'latitud' => $tiene_gps ? (float)$partner['Latitud'] : null, 
            'longitud' => $tiene_gps ? (float)$partner['Longitud'] : null,
            'debug_segundos' => $segundos // Para depuración
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Compañero no encontrado.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
