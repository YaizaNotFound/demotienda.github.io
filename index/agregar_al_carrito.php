<?php
// index/agregar_al_carrito.php
session_start();
require_once '../php/funciones.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'nuevo_stock' => null];

// Verificar que el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    $response['message'] = 'Debes iniciar sesión para añadir productos al carrito';
    echo json_encode($response);
    exit();
}

$producto_id = $_POST['producto_id'] ?? 0;
$talla_id = $_POST['talla_id'] ?? 0;
$cantidad = intval($_POST['cantidad'] ?? 0);
$carrito_destino = $_POST['carrito_destino'] ?? '';

if (!$producto_id || !$talla_id || $cantidad <= 0) {
    $response['message'] = 'Datos incompletos';
    echo json_encode($response);
    exit();
}

// Verificar stock disponible
$stock_disponible = obtenerStockProductoTalla($producto_id, $talla_id);

if ($stock_disponible < $cantidad) {
    $response['message'] = "Stock insuficiente. Solo hay $stock_disponible unidades disponibles.";
    echo json_encode($response);
    exit();
}

// Determinar qué carrito usar
if (strpos($carrito_destino, 'vendedor') !== false) {
    // Carrito de vendedor/admin
    if (!isset($_SESSION['carrito_venta'])) {
        $_SESSION['carrito_venta'] = [];
    }
    
    $producto = obtenerProductoPorId($producto_id);
    $talla = obtenerTallaPorId($talla_id);
    
    $key = $producto_id . '_' . $talla_id;
    
    if (isset($_SESSION['carrito_venta'][$key])) {
        $nueva_cantidad = $_SESSION['carrito_venta'][$key]['cantidad'] + $cantidad;
        // Verificar que la nueva cantidad no supere el stock
        if ($nueva_cantidad <= $stock_disponible) {
            $_SESSION['carrito_venta'][$key]['cantidad'] = $nueva_cantidad;
        } else {
            $response['message'] = "No puedes añadir más. Stock máximo: $stock_disponible";
            echo json_encode($response);
            exit();
        }
    } else {
        $_SESSION['carrito_venta'][$key] = [
            'producto_id' => $producto_id,
            'producto_nombre' => $producto['nombre'],
            'talla_id' => $talla_id,
            'talla_nombre' => $talla['nombre'],
            'precio' => $producto['precio'],
            'cantidad' => $cantidad
        ];
    }
    
    $response['success'] = true;
    $response['message'] = "Producto añadido al carrito de venta";
    $response['nuevo_stock'] = $stock_disponible - $cantidad;
    
} else {
    // Carrito de cliente online
    if (!isset($_SESSION['carrito_online'])) {
        $_SESSION['carrito_online'] = [];
    }
    
    $producto = obtenerProductoPorId($producto_id);
    $talla = obtenerTallaPorId($talla_id);
    
    $key = $producto_id . '_' . $talla_id;
    
    if (isset($_SESSION['carrito_online'][$key])) {
        $nueva_cantidad = $_SESSION['carrito_online'][$key]['cantidad'] + $cantidad;
        if ($nueva_cantidad <= $stock_disponible) {
            $_SESSION['carrito_online'][$key]['cantidad'] = $nueva_cantidad;
        } else {
            $response['message'] = "No puedes añadir más. Stock máximo: $stock_disponible";
            echo json_encode($response);
            exit();
        }
    } else {
        $_SESSION['carrito_online'][$key] = [
            'producto_id' => $producto_id,
            'producto_nombre' => $producto['nombre'],
            'talla_id' => $talla_id,
            'talla_nombre' => $talla['nombre'],
            'precio' => $producto['precio'],
            'cantidad' => $cantidad
        ];
    }
    
    $response['success'] = true;
    $response['message'] = "Producto añadido a tu carrito";
    $response['nuevo_stock'] = $stock_disponible - $cantidad;
}

echo json_encode($response);
?>