<?php
// admin/eliminar_usuario.php
session_start();
require_once '../php/funciones.php';

// Solo admin real puede eliminar usuarios
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

$id = $_GET['id'] ?? 0;

// No permitir eliminar el propio usuario
if ($id == $_SESSION['usuario_id']) {
    $_SESSION['error'] = "No puedes eliminar tu propio usuario";
    header("Location: gestionar_usuarios.php");
    exit();
}

if ($id) {
    if (eliminarUsuario($id)) {
        $_SESSION['mensaje'] = "Usuario eliminado correctamente";
    } else {
        $_SESSION['error'] = "No se puede eliminar el usuario. Tiene pedidos o ventas asociadas.";
    }
} else {
    $_SESSION['error'] = "ID de usuario no válido";
}

header("Location: gestionar_usuarios.php");
exit();
?>