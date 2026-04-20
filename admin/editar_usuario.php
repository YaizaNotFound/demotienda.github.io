<?php
// admin/editar_usuario.php
session_start();
require_once '../php/funciones.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$usuario = obtenerUsuarioPorId($id);

if (!$usuario) {
    $_SESSION['error'] = "Usuario no encontrado";
    header("Location: gestionar_usuarios.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $rol = $_POST['rol'];
    
    if (empty($nombre) || empty($email)) {
        $error = "Nombre y email son obligatorios";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El email no es válido";
    } else {
        if (actualizarUsuario($id, $nombre, $email, $rol)) {
            $_SESSION['mensaje'] = "Usuario actualizado correctamente";
            header("Location: gestionar_usuarios.php");
            exit();
        } else {
            $error = "Error al actualizar usuario";
        }
    }
}

include '../includes/header.php';
?>

<h1>Editar Usuario</h1>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="formulario">
    <div class="campo">
        <label>Nombre Completo:</label>
        <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
    </div>
    
    <div class="campo">
        <label>Email:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
    </div>
    
    <div class="campo">
        <label>Rol:</label>
        <select name="rol" required>
            <option value="cliente" <?php echo $usuario['rol'] == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
            <option value="vendedor" <?php echo $usuario['rol'] == 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
            <option value="admin" <?php echo $usuario['rol'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
        </select>
    </div>
    
    <div class="campo" style="background: #f9f9f9; padding: 10px; border-radius: 8px; margin-top: 15px;">
        <p><strong>🔒 Contraseña:</strong> Para cambiar tu contraseña, usa el enlace 
        <a href="cambiar_mi_password.php">"Cambiar mi contraseña"</a> en el panel de usuarios.</p>
        <small>Los administradores no pueden cambiar la contraseña de otros usuarios por seguridad.</small>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Actualizar Usuario</button>
        <a href="gestionar_usuarios.php" class="btn-secondary">Cancelar</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>