<?php
// php/cerrar_caja.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] != 'vendedor' && $_SESSION['usuario_rol'] != 'admin')) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

require_once 'conexion.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['fecha'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit();
}

try {
    global $pdo;
    
    // Verificar si ya se cerró caja este día
    $sql = "SELECT id FROM cierres_caja WHERE fecha = :fecha";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['fecha' => $data['fecha']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'La caja de este día ya fue cerrada']);
        exit();
    }
    
    // Guardar cierre de caja
    $sql = "INSERT INTO cierres_caja (fecha, usuario_id, total_ventas, total_facturado, total_efectivo, total_tarjeta, observaciones, fecha_cierre) 
            VALUES (:fecha, :usuario_id, :total_ventas, :total_facturado, :total_efectivo, :total_tarjeta, :observaciones, NOW())";
    
    $stmt = $pdo->prepare($sql);
    $resultado = $stmt->execute([
        'fecha' => $data['fecha'],
        'usuario_id' => $_SESSION['usuario_id'],
        'total_ventas' => $data['total_ventas'],
        'total_facturado' => $data['total_facturado'],
        'total_efectivo' => $data['total_efectivo'],
        'total_tarjeta' => $data['total_tarjeta'],
        'observaciones' => $data['observaciones'] ?? ''
    ]);
    
    if ($resultado) {
        echo json_encode(['success' => true, 'message' => 'Cierre de caja registrado']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al guardar']);
    }
    
} catch (PDOException $e) {
    error_log("Error en cerrar_caja: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
}
?>