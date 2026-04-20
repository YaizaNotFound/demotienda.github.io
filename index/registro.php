<?php
// index/registro.php
session_start();
require_once '../php/funciones.php';

// Si ya está logueado, redirigir al home
if (isset($_SESSION['usuario_id'])) {
    header("Location: home.php");
    exit();
}

include '../includes/header.php';
?>

<h1>Registro de Nuevo Usuario</h1>

<?php if (isset($_SESSION['error_registro'])): ?>
    <div class="error">
        <?php 
        echo $_SESSION['error_registro']; 
        unset($_SESSION['error_registro']);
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

<form action="../php/procesar_registro.php" method="POST" class="formulario">
    <div class="campo">
        <label>Nombre Completo:</label>
        <input type="text" name="nombre" required>
    </div>
    
    <div class="campo">
        <label>Email:</label>
        <input type="email" name="email" required>
    </div>
    
    <div class="campo">
        <label>Contraseña:</label>
        <input type="password" name="password" required>
    </div>
    
    <div class="campo">
        <label>Confirmar Contraseña:</label>
        <input type="password" name="confirmar_password" required>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Registrarse</button>
        <a href="login.php" class="btn-secondary">Volver al Login</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>