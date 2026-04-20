<?php
// admin/cambiar_mi_password.php
session_start();
require_once '../php/funciones.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index/login.php");
    exit();
}

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_actual = $_POST['password_actual'] ?? '';
    $nueva_password = $_POST['nueva_password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    
    if (empty($password_actual) || empty($nueva_password) || empty($confirmar_password)) {
        $error = "Todos los campos son obligatorios";
    } elseif (strlen($nueva_password) < 4) {
        $error = "La nueva contraseña debe tener al menos 4 caracteres";
    } elseif ($nueva_password !== $confirmar_password) {
        $error = "Las contraseñas nuevas no coinciden";
    } else {
        global $pdo;
        $sql = "SELECT password FROM usuarios WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $_SESSION['usuario_id']]);
        $hash_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($hash_actual && password_verify($password_actual, $hash_actual['password'])) {
            if (cambiarPassword($_SESSION['usuario_id'], $nueva_password)) {
                $exito = "Contraseña cambiada correctamente";
            } else {
                $error = "Error al cambiar la contraseña";
            }
        } else {
            $error = "La contraseña actual es incorrecta";
        }
    }
}

include '../includes/header.php';
?>

<h1>Cambiar mi Contraseña</h1>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($exito): ?>
    <div class="mensaje-exito"><?php echo $exito; ?></div>
<?php endif; ?>

<form method="POST" class="formulario">
    <div class="campo">
        <label>Contraseña actual:</label>
        <input type="password" name="password_actual" required>
    </div>
    
    <div class="campo">
        <label>Nueva contraseña:</label>
        <input type="password" name="nueva_password" required>
        <small>Mínimo 4 caracteres</small>
    </div>
    
    <div class="campo">
        <label>Confirmar nueva contraseña:</label>
        <input type="password" name="confirmar_password" required>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Cambiar Contraseña</button>
        <a href="gestionar_usuarios.php" class="btn-secondary">Cancelar</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>