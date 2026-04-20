<?php
// admin/sincronizar_categorias.php
session_start();
require_once '../php/funciones.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

if (sincronizarUltimosNumeros()) {
    $_SESSION['mensaje'] = "Categorías sincronizadas correctamente";
} else {
    $_SESSION['error'] = "Error al sincronizar categorías";
}

header("Location: gestionar_categorias.php");
exit();
?>
