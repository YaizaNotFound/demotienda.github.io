<?php
// php/obtener_detalles_venta.php
require_once 'funciones.php';

header('Content-Type: application/json');

$venta_id = $_GET['venta_id'] ?? 0;

if ($venta_id) {
    $detalles = obtenerDetallesVenta($venta_id);
    echo json_encode($detalles);
} else {
    echo json_encode([]);
}
?>