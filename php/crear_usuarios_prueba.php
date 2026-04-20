<?php
// php/crear_usuarios_prueba.php
require_once 'conexion.php';

// Contraseña para todos los usuarios de prueba: 123456
$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Hash generado: " . $hash . "<br><br>";

// Eliminar usuarios de prueba anteriores (opcional)
$pdo->exec("DELETE FROM usuarios WHERE email IN ('admin@tienda.com', 'ana@tienda.com', 'carlos@tienda.com', 'laura@gmail.com', 'pedro@gmail.com')");

// Insertar usuarios
$usuarios = [
    ['Admin Principal', 'admin@tienda.com', $hash, 'admin'],
    ['Vendedor Ana', 'ana@tienda.com', $hash, 'vendedor'],
    ['Vendedor Carlos', 'carlos@tienda.com', $hash, 'vendedor'],
    ['Cliente Laura', 'laura@gmail.com', $hash, 'cliente'],
    ['Cliente Pedro', 'pedro@gmail.com', $hash, 'cliente']
];

foreach ($usuarios as $usuario) {
    $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (:nombre, :email, :password, :rol)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nombre' => $usuario[0],
        'email' => $usuario[1],
        'password' => $usuario[2],
        'rol' => $usuario[3]
    ]);
    echo "Usuario creado: " . $usuario[0] . " (" . $usuario[1] . ") - Rol: " . $usuario[3] . "<br>";
}

echo "<br><strong>¡Usuarios creados correctamente!</strong><br>";
echo "Contraseña para todos: <strong>123456</strong><br>";
echo "<a href='../index/login.php'>Ir al login</a>";
?>