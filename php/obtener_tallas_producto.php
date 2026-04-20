<?php
// php/obtener_tallas_producto.php
require_once 'funciones.php';

header('Content-Type: application/json');

$producto_id = $_GET['producto_id'] ?? 0;

if ($producto_id) {
    $tallas = obtenerTallasConStock($producto_id);
    echo json_encode($tallas);
} else {
    echo json_encode([]);
}
?>