<?php
// admin/gestionar_productos.php
session_start();
require_once '../php/funciones.php';
require_once '../includes/header.php';

// Solo admin real puede gestionar productos
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

// Obtener productos con manejo de errores
try {
    $productos = obtenerProductosConStock();
    if ($productos === null || !is_array($productos)) {
        $productos = [];
        $_SESSION['mensaje'] = "No se pudieron cargar los productos";
    }
} catch (Exception $e) {
    $productos = [];
    $_SESSION['mensaje'] = "Error al cargar productos: " . $e->getMessage();
}
?>

<h1>Gestión de Productos</h1>

<?php if (isset($_SESSION['mensaje'])): ?>
    <div class="mensaje-exito">
        <?php 
        echo $_SESSION['mensaje']; 
        unset($_SESSION['mensaje']);
        ?>
    </div>
<?php endif; ?>

<div style="margin-bottom: 20px;">
    <a href="crear_producto.php" class="btn">+ Crear Nuevo Producto</a>
</div>

<?php if (empty($productos)): ?>
    <div class="error">No hay productos disponibles. Crea tu primer producto.</div>
<?php else: ?>
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>ID</th>
                <th>Imagen</th>
                <th>Código</th>
                <th>Nombre</th>
                <th>Precio</th>
                <th>Stock Total</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td><?php echo $producto['id']; ?></td>
                    <td>
                        <?php if (!empty($producto['imagen']) && file_exists("../images/" . $producto['imagen'])): ?>
                            <img src="../images/<?php echo $producto['imagen']; ?>" style="width: 50px; height: 50px; object-fit: cover;">
                        <?php else: ?>
                            <img src="../images/default.jpg" style="width: 50px; height: 50px; object-fit: cover;">
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($producto['codigo']); ?></td>
                    <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                    <td><?php echo number_format($producto['precio'], 2); ?> €</td>
                    <td><?php echo $producto['stock_total'] ?? 0; ?></td>
                    <td>
                        <span class="estado-badge estado-<?php echo $producto['activo'] ? 'activo' : 'inactivo'; ?>">
                            <?php echo $producto['activo'] ? 'Activo' : 'Inactivo'; ?>
                        </span>
                    </td>
                    <td>
                        <a href="editar_producto.php?id=<?php echo $producto['id']; ?>" class="btn-small">Editar</a>
                        <a href="eliminar_producto.php?id=<?php echo $producto['id']; ?>" 
                           class="btn-small btn-danger" 
                           onclick="return confirm('¿Eliminar este producto?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>