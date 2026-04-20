<?php
// vendedor/carrito.php
session_start();
require_once '../php/funciones.php';

// Verificar que el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index/login.php");
    exit();
}

// Verificar permiso para acceder (vendedor o admin usando rol activo)
if ($_SESSION['rol_activo'] != 'vendedor' && $_SESSION['rol_activo'] != 'admin') {
    header("Location: ../index/home.php");
    exit();
}

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito_venta'])) {
    $_SESSION['carrito_venta'] = [];
}

// Agregar producto al carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'agregar') {
    $producto_id = $_POST['producto_id'];
    $talla_id = $_POST['talla_id'];
    $cantidad = intval($_POST['cantidad']);
    
    // Obtener información del producto
    $producto = obtenerProductoPorId($producto_id);
    $talla = obtenerTallaPorId($talla_id);
    $stock_disponible = obtenerStockProductoTalla($producto_id, $talla_id);
    
    if ($stock_disponible >= $cantidad && $producto && $talla) {
        $key = $producto_id . '_' . $talla_id;
        
        if (isset($_SESSION['carrito_venta'][$key])) {
            $_SESSION['carrito_venta'][$key]['cantidad'] += $cantidad;
        } else {
            $_SESSION['carrito_venta'][$key] = [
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
    header("Location: carrito.php");
    exit();
}

// Eliminar producto del carrito
if (isset($_GET['eliminar'])) {
    $key = $_GET['eliminar'];
    if (isset($_SESSION['carrito_venta'][$key])) {
        unset($_SESSION['carrito_venta'][$key]);
    }
    header("Location: carrito.php");
    exit();
}

// Vaciar carrito
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito_venta'] = [];
    header("Location: carrito.php");
    exit();
}

// Procesar pago
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'pagar') {
    $metodo_pago = $_POST['metodo_pago'];
    $vendedor_id = $_SESSION['usuario_id'];
    $total = floatval($_POST['total']);
    
    if (empty($_SESSION['carrito_venta'])) {
        $_SESSION['error_carrito'] = "El carrito está vacío";
        header("Location: carrito.php");
        exit();
    }
    
    // Crear la venta
    $venta_id = crearVentaFisica($vendedor_id, $total, $metodo_pago);
    
    if ($venta_id) {
        // Guardar detalles y actualizar stock
        foreach ($_SESSION['carrito_venta'] as $item) {
            $producto_talla_id = obtenerProductoTallaId($item['producto_id'], $item['talla_id']);
            guardarDetalleVenta($venta_id, $producto_talla_id, $item['cantidad'], $item['precio']);
            // Actualizar stock (restar cantidad)
            actualizarStockProducto($item['producto_id'], $item['talla_id'], -$item['cantidad']);
        }
        
        // Vaciar carrito
        $_SESSION['carrito_venta'] = [];
        $_SESSION['mensaje_carrito'] = "Venta realizada correctamente. Total: " . number_format($total, 2) . " €";
        header("Location: carrito.php");
        exit();
    } else {
        $_SESSION['error_carrito'] = "Error al procesar la venta";
        header("Location: carrito.php");
        exit();
    }
}

// Calcular total
$total_carrito = 0;
foreach ($_SESSION['carrito_venta'] as $item) {
    $total_carrito += $item['precio'] * $item['cantidad'];
}

// Obtener productos para el selector
$productos = obtenerProductosConStock();

include '../includes/header.php';
?>

<h1>Carrito de Venta (Tienda Física)</h1>

<?php if (isset($_SESSION['mensaje_carrito'])): ?>
    <div class="mensaje-exito"><?php echo $_SESSION['mensaje_carrito']; unset($_SESSION['mensaje_carrito']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['error_carrito'])): ?>
    <div class="error"><?php echo $_SESSION['error_carrito']; unset($_SESSION['error_carrito']); ?></div>
<?php endif; ?>

<div class="carrito-container">
    <!-- Formulario para agregar productos -->
    <div class="agregar-producto">
        <h2>Agregar Producto</h2>
        <form method="POST" class="form-agregar">
            <input type="hidden" name="action" value="agregar">
            
            <div class="campo">
                <label>Producto:</label>
                <select name="producto_id" id="producto_id" required onchange="cargarTallas(this.value)">
                    <option value="">Selecciona un producto</option>
                    <?php foreach ($productos as $producto): ?>
                        <option value="<?php echo $producto['id']; ?>">
                            <?php echo htmlspecialchars($producto['nombre']); ?> - <?php echo number_format($producto['precio'], 2); ?> €
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="campo">
                <label>Talla:</label>
                <select name="talla_id" id="talla_id" required>
                    <option value="">Primero selecciona un producto</option>
                </select>
            </div>
            
            <div class="campo">
                <label>Cantidad:</label>
                <input type="number" name="cantidad" value="1" min="1" required>
            </div>
            
            <button type="submit" class="btn">Agregar al Carrito</button>
        </form>
    </div>
    
    <!-- Listado del carrito -->
    <div class="carrito-lista">
        <h2>Carrito Actual</h2>
        
        <?php if (empty($_SESSION['carrito_venta'])): ?>
            <p>El carrito está vacío</p>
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
                    <?php foreach ($_SESSION['carrito_venta'] as $key => $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['producto_nombre']); ?></td>
                            <td><?php echo $item['talla_nombre']; ?></td>
                            <td><?php echo number_format($item['precio'], 2); ?> €</td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td><?php echo number_format($item['precio'] * $item['cantidad'], 2); ?> €</td>
                            <td><a href="carrito.php?eliminar=<?php echo $key; ?>" class="btn-small btn-danger">Eliminar</a></td>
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
                <a href="carrito.php?vaciar=1" class="btn-secondary" onclick="return confirm('¿Vaciar carrito?')">Vaciar Carrito</a>
                
                <form method="POST" style="display: inline;" onsubmit="return confirm('¿Confirmar venta?')">
                    <input type="hidden" name="action" value="pagar">
                    <input type="hidden" name="total" value="<?php echo $total_carrito; ?>">
                    <select name="metodo_pago" required style="padding: 8px; margin-right: 10px;">
                        <option value="">Método de pago</option>
                        <option value="efectivo">Efectivo</option>
                        <option value="tarjeta_tpv">Tarjeta (TPV)</option>
                    </select>
                    <button type="submit" class="btn-pagar">Cobrar y Finalizar Venta</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function cargarTallas(productoId) {
    if (productoId) {
        fetch(`../php/obtener_tallas_producto.php?producto_id=${productoId}`)
            .then(response => response.json())
            .then(data => {
                const tallaSelect = document.getElementById('talla_id');
                tallaSelect.innerHTML = '<option value="">Selecciona una talla</option>';
                data.forEach(talla => {
                    tallaSelect.innerHTML += `<option value="${talla.talla_id}">${talla.talla_nombre} (Stock: ${talla.stock})</option>`;
                });
            });
    }
}
</script>

<?php include '../includes/footer.php'; ?>