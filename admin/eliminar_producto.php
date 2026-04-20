<?php
// admin/eliminar_producto.php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}
require_once '../php/funciones.php';

$id = $_GET['id'] ?? 0;

if ($id) {
    if (eliminarProducto($id)) {
        $_SESSION['mensaje'] = "Producto eliminado correctamente";
    } else {
        $_SESSION['mensaje'] = "Error al eliminar producto";
    }
}

header("Location: gestionar_productos.php");
exit();
?>