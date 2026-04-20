<?php
// php/procesar_login.php
session_start();
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index/login.php");
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['error_login'] = "Por favor, complete todos los campos";
    header("Location: ../index/login.php");
    exit();
}

try {
    $sql = "SELECT id, nombre, email, password, rol, activo FROM usuarios WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Verificar si el usuario existe y está activo
    if (!$usuario) {
        $_SESSION['error_login'] = "Email o contraseña incorrectos";
        header("Location: ../index/login.php");
        exit();
    }
    
    if ($usuario['activo'] != 1) {
        $_SESSION['error_login'] = "Tu cuenta está inhabilitada. Contacta con el administrador.";
        header("Location: ../index/login.php");
        exit();
    }
    
    if (password_verify($password, $usuario['password'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        $_SESSION['rol_activo'] = $usuario['rol'];
        
        switch ($usuario['rol']) {
            case 'admin':
                header("Location: ../admin/dashboard.php");
                break;
            case 'vendedor':
                header("Location: ../vendedor/panel.php");
                break;
            default:
                header("Location: ../index/home.php");
        }
        exit();
    } else {
        $_SESSION['error_login'] = "Email o contraseña incorrectos";
        header("Location: ../index/login.php");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_login'] = "Error al procesar el login";
    header("Location: ../index/login.php");
    exit();
}
?>