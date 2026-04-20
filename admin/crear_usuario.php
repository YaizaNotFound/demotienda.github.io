<?php
// admin/crear_usuario.php
session_start();
require_once '../php/funciones.php';

// Solo admin real puede crear usuarios
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmar = $_POST['confirmar_password'];
    $rol = $_POST['rol'];
    
    // Validaciones
    if (empty($nombre) || empty($email) || empty($password)) {
        $error = "Todos los campos son obligatorios";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El email no es válido";
    } elseif ($password !== $confirmar) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($password) < 4) {
        $error = "La contraseña debe tener al menos 4 caracteres";
    } else {
        if (crearUsuario($nombre, $email, $password, $rol)) {
            $_SESSION['mensaje'] = "Usuario creado correctamente";
            header("Location: gestionar_usuarios.php");
            exit();
        } else {
            $error = "Error al crear usuario. El email puede estar duplicado.";
        }
    }
}

// Incluir header SOLO UNA VEZ
include '../includes/header.php';
?>

<h1>Crear Nuevo Usuario</h1>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="formulario">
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
        <label>Rol:</label>
        <select name="rol" required>
            <option value="cliente">Cliente</option>
            <option value="vendedor">Vendedor</option>
            <option value="admin">Administrador</option>
        </select>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Crear Usuario</button>
        <a href="gestionar_usuarios.php" class="btn-secondary">Cancelar</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>