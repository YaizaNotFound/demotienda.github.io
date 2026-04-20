<?php
// php/procesar_registro.php
session_start();
require_once 'conexion.php';

// Verificar que viene del formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index/registro.php");
    exit();
}

// Recoger y limpiar datos
$nombre = trim($_POST['nombre'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmar = $_POST['confirmar_password'] ?? '';

// Validaciones
$errores = [];

if (empty($nombre)) {
    $errores[] = "El nombre es obligatorio";
}

if (empty($email)) {
    $errores[] = "El email es obligatorio";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El email no es válido";
}

if (empty($password)) {
    $errores[] = "La contraseña es obligatoria";
} elseif (strlen($password) < 4) {
    $errores[] = "La contraseña debe tener al menos 4 caracteres";
}

if ($password !== $confirmar) {
    $errores[] = "Las contraseñas no coinciden";
}

// Si hay errores, volver con mensaje
if (!empty($errores)) {
    $_SESSION['error_registro'] = implode("<br>", $errores);
    header("Location: ../index/registro.php");
    exit();
}

// Verificar si el email ya existe
try {
    $sql = "SELECT id FROM usuarios WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $email]);
    
    if ($stmt->fetch()) {
        $_SESSION['error_registro'] = "El email ya está registrado. Por favor, usa otro o inicia sesión.";
        header("Location: ../index/registro.php");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_registro'] = "Error al verificar el email: " . $e->getMessage();
    header("Location: ../index/registro.php");
    exit();
}

// Crear hash de la contraseña
$hash = password_hash($password, PASSWORD_DEFAULT);

// Insertar nuevo usuario (por defecto rol 'cliente')
try {
    $sql = "INSERT INTO usuarios (nombre, email, password, rol, fecha_registro) 
            VALUES (:nombre, :email, :password, 'cliente', NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nombre' => $nombre,
        'email' => $email,
        'password' => $hash
    ]);
    
    $_SESSION['exito_registro'] = "¡Registro exitoso! Ya puedes iniciar sesión.";
    header("Location: ../index/login.php");
    exit();
    
} catch (PDOException $e) {
    $_SESSION['error_registro'] = "Error al registrar usuario: " . $e->getMessage();
    header("Location: ../index/registro.php");
    exit();
}
?>