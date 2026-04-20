<?php
// index/home.php
session_start();
require_once '../php/funciones.php';

// Asegurar que rol_activo existe para mostrar el menú correcto
if (!isset($_SESSION['rol_activo']) && isset($_SESSION['usuario_rol'])) {
    $_SESSION['rol_activo'] = $_SESSION['usuario_rol'];
}

$productos = obtenerProductos();
include '../includes/header.php';
?>

<h1>Nuestros Productos</h1>

<div class="productos-grid">
    <?php foreach ($productos as $producto): ?>
        <div class="producto-card">
            <a href="producto.php?id=<?php echo $producto['id']; ?>" class="producto-link">
                <img src="../images/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                <p class="precio"><?php echo number_format($producto['precio'], 2); ?> €</p>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>