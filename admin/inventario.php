<?php
// admin/inventario.php
session_start();
require_once '../php/funciones.php';

// Solo admin REAL puede ver inventario
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

// Si rol activo no es admin, redirigir
if ($_SESSION['rol_activo'] != 'admin') {
    header("Location: ../index/home.php");
    exit();
}

$error = '';
$exito = '';

// Obtener tallas
$tallas = obtenerTallas();

// Obtener stock completo con manejo de errores
try {
    $stock = obtenerStockCompleto();
    if ($stock === null || !is_array($stock)) {
        $stock = [];
        $error = "No se pudo cargar el inventario";
    }
} catch (Exception $e) {
    $stock = [];
    $error = "Error al cargar inventario: " . $e->getMessage();
}

// Procesar actualización de stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_stock'])) {
    try {
        foreach ($_POST['stock'] as $producto_id => $tallas_stock) {
            foreach ($tallas_stock as $talla_id => $cantidad) {
                if (is_numeric($cantidad) && $cantidad >= 0) {
                    actualizarStock($producto_id, $talla_id, intval($cantidad));
                }
            }
        }
        $_SESSION['mensaje'] = "Stock actualizado correctamente";
        header("Location: inventario.php");
        exit();
    } catch (Exception $e) {
        $error = "Error al actualizar stock: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<h1>Gestión de Inventario</h1>

<?php if (isset($_SESSION['mensaje'])): ?>
    <div class="mensaje-exito">
        <?php 
        echo $_SESSION['mensaje']; 
        unset($_SESSION['mensaje']);
        ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (empty($tallas)): ?>
    <div class="error">No hay tallas configuradas en el sistema.</div>
<?php elseif (empty($stock)): ?>
    <div class="error">No hay productos con stock para mostrar.</div>
<?php else: ?>
    <form method="POST">
        <table class="tabla-datos tabla-inventario">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Código</th>
                    <?php foreach ($tallas as $talla): ?>
                        <th><?php echo htmlspecialchars($talla['nombre']); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php 
                $producto_actual = '';
                $producto_data = [];
                
                // Organizar datos por producto
                foreach ($stock as $item):
                    if (!isset($item['producto_id']) || !isset($item['producto_nombre'])) {
                        continue;
                    }
                    
                    if ($producto_actual != $item['producto_id']):
                        // Mostrar fila del producto anterior
                        if ($producto_actual != '' && !empty($producto_data)):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($producto_data['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($producto_data['codigo']); ?></td>
                                <?php foreach ($tallas as $talla): ?>
                                    <td>
                                        <input type="number" 
                                               name="stock[<?php echo $producto_data['id']; ?>][<?php echo $talla['id']; ?>]" 
                                               value="<?php echo $producto_data['stocks'][$talla['id']] ?? 0; ?>" 
                                               style="width: 70px; text-align: center;" 
                                               min="0">
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php
                        endif;
                        
                        $producto_actual = $item['producto_id'];
                        $producto_data = [
                            'id' => $item['producto_id'],
                            'nombre' => $item['producto_nombre'],
                            'codigo' => $item['codigo'] ?? '',
                            'stocks' => []
                        ];
                    endif;
                    
                    if (isset($item['talla_id']) && isset($item['stock'])) {
                        $producto_data['stocks'][$item['talla_id']] = $item['stock'];
                    }
                endforeach;
                
                // Mostrar último producto
                if ($producto_actual != '' && !empty($producto_data)):
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($producto_data['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($producto_data['codigo']); ?></td>
                        <?php foreach ($tallas as $talla): ?>
                            <td>
                                <input type="number" 
                                       name="stock[<?php echo $producto_data['id']; ?>][<?php echo $talla['id']; ?>]" 
                                       value="<?php echo $producto_data['stocks'][$talla['id']] ?? 0; ?>" 
                                       style="width: 70px; text-align: center;" 
                                       min="0">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                endif;
                ?>
            </tbody>
        </table>
        
        <div style="margin-top: 20px; text-align: center;">
            <button type="submit" name="actualizar_stock" class="btn">Guardar Cambios de Stock</button>
        </div>
    </form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>