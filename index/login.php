<?php
// index/login.php
session_start();
require_once '../php/funciones.php';

// Si ya está logueado, redirigir según su rol
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['usuario_rol'] == 'admin') {
        header("Location: ../admin/dashboard.php");
    } elseif ($_SESSION['usuario_rol'] == 'vendedor') {
        header("Location: ../vendedor/panel.php");
    } else {
        header("Location: home.php");
    }
    exit();
}

include '../includes/header.php';
?>

<h1>Iniciar Sesión</h1>

<?php if (isset($_SESSION['error_login'])): ?>
    <div class="error">
        <?php 
        echo $_SESSION['error_login']; 
        unset($_SESSION['error_login']);
        ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['exito_registro'])): ?>
    <div class="mensaje-exito">
        <?php 
        echo $_SESSION['exito_registro']; 
        unset($_SESSION['exito_registro']);
        ?>
    </div>
<?php endif; ?>

<form action="../php/procesar_login.php" method="POST" class="formulario">
    <div class="campo">
        <label>Email:</label>
        <input type="email" name="email" required>
    </div>
    
    <div class="campo">
        <label>Contraseña:</label>
        <input type="password" name="password" required>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Iniciar Sesión</button>
    </div>
</form>

<p style="margin-top: 20px; text-align: center;">
    ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
</p>

<?php include '../includes/footer.php'; ?>