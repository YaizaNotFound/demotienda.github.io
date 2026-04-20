<?php
// php/conexion.php
$host = 'localhost';
$dbname = 'tienda_ropa';
$user = 'root';        // Cambia por tu usuario de MySQL
$password = '';        // Cambia por tu contraseña

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>