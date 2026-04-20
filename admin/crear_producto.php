<?php
// admin/crear_producto.php
session_start();
require_once '../php/funciones.php';

// Solo admin real puede crear productos
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

if ($_SESSION['rol_activo'] != 'admin') {
    header("Location: ../index/home.php");
    exit();
}

$error = '';
$tallas = obtenerTallas();
$categorias = obtenerCategoriasBD();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria_id = $_POST['categoria_id'];
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    
    if (empty($categoria_id) || empty($nombre) || $precio <= 0) {
        $error = "Categoría, nombre y precio son obligatorios";
    } else {
        $categoria = obtenerCategoriaPorId($categoria_id);
        if (!$categoria) {
            $error = "Categoría no válida";
        } else {
            // Generar nuevo código automáticamente
            $codigo = generarNuevoCodigo($categoria['codigo']);
            
            if (!$codigo) {
                $error = "Error al generar el código del producto";
            } else {
                // Procesar imagen
                $imagen_nombre = 'default.jpg';
                
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $archivo_tmp = $_FILES['imagen']['tmp_name'];
                    $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                    
                    $extensiones_validas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (in_array($extension, $extensiones_validas)) {
                        $imagen_nombre = uniqid() . '.' . $extension;
                        $ruta_destino = "../images/" . $imagen_nombre;
                        move_uploaded_file($archivo_tmp, $ruta_destino);
                    } else {
                        $error = "Formato de imagen no válido";
                    }
                }
                
                if (empty($error)) {
                    // Crear producto
                    $producto_id = crearProductoConRetorno($codigo, $nombre, $descripcion, $precio, $imagen_nombre);
                    
                    if ($producto_id) {
                        // Guardar tallas seleccionadas
                        if (isset($_POST['tallas']) && is_array($_POST['tallas'])) {
                            foreach ($_POST['tallas'] as $talla_id => $datos) {
                                if (isset($datos['activa']) && $datos['activa'] == '1') {
                                    $stock = isset($datos['stock']) ? intval($datos['stock']) : 0;
                                    guardarStockProducto($producto_id, $talla_id, $stock);
                                }
                            }
                        }
                        
                        $_SESSION['mensaje'] = "Producto creado correctamente. Código: " . $codigo;
                        header("Location: gestionar_productos.php");
                        exit();
                    } else {
                        $error = "Error al crear producto";
                    }
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<h1>Crear Nuevo Producto</h1>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="formulario">
    <div class="campo">
        <label>Categoría:</label>
        <select name="categoria_id" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?php echo $categoria['id']; ?>">
                    <?php echo htmlspecialchars($categoria['nombre']); ?> (<?php echo $categoria['codigo']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <small>El código se generará automáticamente (ej: CAM-001, CAM-002...)</small>
    </div>
    
    <div class="campo">
        <label>Nombre del Producto:</label>
        <input type="text" name="nombre" required>
    </div>
    
    <div class="campo">
        <label>Descripción:</label>
        <textarea name="descripcion" rows="3"></textarea>
    </div>
    
    <div class="campo">
        <label>Precio (€):</label>
        <input type="number" step="0.01" name="precio" required>
    </div>
    
    <div class="campo">
        <label>Imagen:</label>
        <input type="file" name="imagen" accept="image/*">
        <small>Opcional. Formatos: JPG, PNG, GIF, WEBP</small>
    </div>
    
    <div class="campo">
        <label>Tallas y Stock (opcional):</label>
        <table class="tabla-tallas">
            <thead>
                <tr>
                    <th>Talla</th>
                    <th>Activar</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tallas as $talla): ?>
                <tr>
                    <td><?php echo $talla['nombre']; ?></td>
                    <td style="text-align: center;">
                        <input type="checkbox" name="tallas[<?php echo $talla['id']; ?>][activa]" value="1">
                    </td>
                    <td>
                        <input type="number" name="tallas[<?php echo $talla['id']; ?>][stock]" 
                               value="0" min="0" style="width: 80px;" disabled>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <small>Marca las tallas disponibles y asigna stock inicial</small>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Crear Producto</button>
        <a href="gestionar_productos.php" class="btn-secondary">Cancelar</a>
    </div>
</form>

<script>
document.querySelectorAll('input[type="checkbox"][name*="[activa]"]').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        var row = this.closest('tr');
        var stockInput = row.querySelector('input[type="number"]');
        stockInput.disabled = !this.checked;
        if (!this.checked) {
            stockInput.value = 0;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>