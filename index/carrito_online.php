<?php
// index/carrito_online.php
session_start();
require_once '../php/funciones.php';

// Inicializar carrito online si no existe
if (!isset($_SESSION['carrito_online'])) {
    $_SESSION['carrito_online'] = [];
}

// Agregar producto al carrito online
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'agregar') {
    $producto_id = $_POST['producto_id'];
    $talla_id = $_POST['talla_id'];
    $cantidad = intval($_POST['cantidad']);
    
    $producto = obtenerProductoPorId($producto_id);
    $talla = obtenerTallaPorId($talla_id);
    $stock_disponible = obtenerStockProductoTalla($producto_id, $talla_id);
    
    if ($stock_disponible >= $cantidad && $producto && $talla) {
        $key = $producto_id . '_' . $talla_id;
        
        if (isset($_SESSION['carrito_online'][$key])) {
            $_SESSION['carrito_online'][$key]['cantidad'] += $cantidad;
        } else {
            $_SESSION['carrito_online'][$key] = [
                'producto_id' => $producto_id,
                'producto_nombre' => $producto['nombre'],
                'talla_id' => $talla_id,
                'talla_nombre' => $talla['nombre'],
                'precio' => $producto['precio'],
                'cantidad' => $cantidad
            ];
        }
        $_SESSION['mensaje_carrito'] = "Producto agregado al carrito";
    } else {
        $_SESSION['error_carrito'] = "Stock insuficiente";
    }
    header("Location: carrito_online.php");
    exit();
}

// Eliminar producto del carrito
if (isset($_GET['eliminar'])) {
    $key = $_GET['eliminar'];
    if (isset($_SESSION['carrito_online'][$key])) {
        unset($_SESSION['carrito_online'][$key]);
    }
    header("Location: carrito_online.php");
    exit();
}

// Vaciar carrito
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito_online'] = [];
    header("Location: carrito_online.php");
    exit();
}

// Procesar pedido (simulado, sin pasarela de pago real)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'finalizar') {
    if (empty($_SESSION['carrito_online'])) {
        $_SESSION['error_carrito'] = "El carrito está vacío";
        header("Location: carrito_online.php");
        exit();
    }
    
    // Simular pedido (en el futuro se guardará en pedidos_online)
    $_SESSION['mensaje_carrito'] = "Pedido realizado correctamente. Total: " . number_format($total_carrito, 2) . " € (Simulación - Pasarela de pago no implementada)";
    $_SESSION['carrito_online'] = [];
    header("Location: carrito_online.php");
    exit();
}

// Calcular total
$total_carrito = 0;
foreach ($_SESSION['carrito_online'] as $item) {
    $total_carrito += $item['precio'] * $item['cantidad'];
}

include '../includes/header.php';
?>

<h1>Mi Carrito (Cliente Online)</h1>

<?php if (isset($_SESSION['mensaje_carrito'])): ?>
    <div class="mensaje-exito"><?php echo $_SESSION['mensaje_carrito']; unset($_SESSION['mensaje_carrito']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['error_carrito'])): ?>
    <div class="error"><?php echo $_SESSION['error_carrito']; unset($_SESSION['error_carrito']); ?></div>
<?php endif; ?>

<?php if (empty($_SESSION['carrito_online'])): ?>
    <p>Tu carrito está vacío. <a href="home.php">Seguir comprando</a></p>
<?php else: ?>
    <table class="tabla-carrito">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Talla</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($_SESSION['carrito_online'] as $key => $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['producto_nombre']); ?></td>
                    <td><?php echo $item['talla_nombre']; ?></td>
                    <td><?php echo number_format($item['precio'], 2); ?> €</td>
                    <td><?php echo $item['cantidad']; ?></td>
                    <td><?php echo number_format($item['precio'] * $item['cantidad'], 2); ?> €</td>
                    <td><a href="carrito_online.php?eliminar=<?php echo $key; ?>" class="btn-small btn-danger">Eliminar</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4"><strong>TOTAL</strong></td>
                <td colspan="2"><strong><?php echo number_format($total_carrito, 2); ?> €</strong></td>
            </tr>
        </tfoot>
    </table>
    
    <div class="acciones-carrito">
        <a href="carrito_online.php?vaciar=1" class="btn-secondary" onclick="return confirm('¿Vaciar carrito?')">Vaciar Carrito</a>
        <a href="home.php" class="btn">Seguir Comprando</a>
        
        <form method="POST" style="display: inline;" onsubmit="return confirm('¿Finalizar pedido? (Simulación - Sin pago real)')">
            <input type="hidden" name="action" value="finalizar">
            <button type="submit" class="btn-pagar">Finalizar Pedido</button>
        </form>
    </div>
<?php endif; ?>

<style>
.tabla-carrito {
    width: 100%;
    border-collapse: collapse;
}

.tabla-carrito th, .tabla-carrito td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.tabla-carrito th {
    background-color: #f5f5f5;
}

.total-row {
    background: #f5f5f5;
    font-weight: bold;
}

.acciones-carrito {
    margin-top: 1.5rem;
    text-align: right;
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn-pagar {
    background: #4CAF50;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.btn-pagar:hover {
    background: #45a049;
}
</style>

<?php include '../includes/footer.php'; ?>