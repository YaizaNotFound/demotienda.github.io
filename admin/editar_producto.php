<?php
// admin/editar_producto.php
session_start();
require_once '../php/funciones.php';

// Solo admin real puede editar productos
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

if ($_SESSION['rol_activo'] != 'admin') {
    header("Location: ../index/home.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$producto = obtenerProductoPorId($id);

if (!$producto) {
    $_SESSION['error'] = "Producto no encontrado";
    header("Location: gestionar_productos.php");
    exit();
}

// Obtener categorías para el selector
$categorias = obtenerCategoriasBD();

// Extraer la categoría actual del código del producto (ej: "CAM" de "CAM-001")
$codigo_actual = $producto['codigo'];
$partes = explode('-', $codigo_actual);
$categoria_actual_codigo = $partes[0] ?? '';
$numero_actual = intval($partes[1] ?? 0);

// Buscar la categoría actual
$categoria_actual_id = null;
foreach ($categorias as $cat) {
    if ($cat['codigo'] == $categoria_actual_codigo) {
        $categoria_actual_id = $cat['id'];
        break;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria_id = $_POST['categoria_id'];
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if (empty($categoria_id) || empty($nombre) || $precio <= 0) {
        $error = "Categoría, nombre y precio son obligatorios";
    } else {
        $categoria = obtenerCategoriaPorId($categoria_id);
        if (!$categoria) {
            $error = "Categoría no válida";
        } else {
            // Determinar el código final
            if ($categoria['codigo'] == $categoria_actual_codigo) {
                // Misma categoría: mantener el mismo código
                $codigo = $producto['codigo'];
            } else {
                // Cambió de categoría: generar nuevo código
                $nuevo_codigo = generarNuevoCodigo($categoria['codigo']);
                if (!$nuevo_codigo) {
                    $error = "Error al generar el nuevo código para la categoría";
                } else {
                    $codigo = $nuevo_codigo;
                    // Mostrar aviso de que el código ha cambiado
                    $_SESSION['mensaje'] = "El código ha cambiado de {$producto['codigo']} a {$codigo}";
                }
            }
            
            if (empty($error)) {
                // Procesar nueva imagen si se subió
                if (isset($_FILES['nueva_imagen']) && $_FILES['nueva_imagen']['error'] === UPLOAD_ERR_OK) {
                    $archivo_tmp = $_FILES['nueva_imagen']['tmp_name'];
                    $extension = strtolower(pathinfo($_FILES['nueva_imagen']['name'], PATHINFO_EXTENSION));
                    
                    $extensiones_validas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (in_array($extension, $extensiones_validas)) {
                        // Eliminar imagen anterior si no es la default
                        if ($producto['imagen'] != 'default.jpg' && file_exists("../images/" . $producto['imagen'])) {
                            unlink("../images/" . $producto['imagen']);
                        }
                        
                        $imagen_nombre = uniqid() . '.' . $extension;
                        $ruta_destino = "../images/" . $imagen_nombre;
                        move_uploaded_file($archivo_tmp, $ruta_destino);
                        actualizarImagenProducto($id, $imagen_nombre);
                    } else {
                        $error = "Formato de imagen no válido";
                    }
                }
                
                if (empty($error)) {
                    if (actualizarProducto($id, $codigo, $nombre, $descripcion, $precio, $activo)) {
                        $_SESSION['mensaje'] = "Producto actualizado correctamente";
                        header("Location: gestionar_productos.php");
                        exit();
                    } else {
                        $error = "Error al actualizar producto";
                    }
                }
            }
        }
    }
}

include '../includes/header.php';
?>

<h1>Editar Producto</h1>

<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="formulario">
    <div class="campo">
        <label>Categoría:</label>
        <select name="categoria_id" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?php echo $categoria['id']; ?>" 
                        <?php echo ($categoria_actual_id == $categoria['id']) ? 'selected' : ''; ?>
                        data-codigo="<?php echo $categoria['codigo']; ?>">
                    <?php echo htmlspecialchars($categoria['nombre']); ?> (<?php echo $categoria['codigo']; ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <small id="aviso-cambio-codigo" style="display: none; color: #ff9800;">
            ⚠️ Si cambias de categoría, se generará un nuevo código automáticamente
        </small>
    </div>
    
    <div class="campo">
        <label>Código actual:</label>
        <input type="text" value="<?php echo htmlspecialchars($producto['codigo']); ?>" readonly disabled style="background: #f5f5f5;">
        <small>El código se genera automáticamente según la categoría</small>
    </div>
    
    <div class="campo">
        <label>Nombre del Producto:</label>
        <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
    </div>
    
    <div class="campo">
        <label>Descripción:</label>
        <textarea name="descripcion" rows="3"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
    </div>
    
    <div class="campo">
        <label>Precio (€):</label>
        <input type="number" step="0.01" name="precio" value="<?php echo $producto['precio']; ?>" required>
    </div>
    
    <div class="campo">
        <label>Imagen actual:</label>
        <div>
            <img src="../images/<?php echo $producto['imagen']; ?>" style="max-width: 150px; border-radius: 8px;">
        </div>
    </div>
    
    <div class="campo">
        <label>Cambiar imagen:</label>
        <input type="file" name="nueva_imagen" accept="image/jpeg,image/png,image/gif,image/webp">
        <small>Dejar vacío para mantener la imagen actual.</small>
    </div>
    
    <div class="campo">
        <label>
            <input type="checkbox" name="activo" <?php echo $producto['activo'] ? 'checked' : ''; ?>>
            Producto activo (visible en la tienda)
        </label>
    </div>
    
    <div class="campo">
        <button type="submit" class="btn">Actualizar Producto</button>
        <a href="gestionar_productos.php" class="btn-secondary">Cancelar</a>
    </div>
</form>

<script>
// Mostrar aviso cuando se cambia la categoría
const categoriaSelect = document.querySelector('select[name="categoria_id"]');
const avisoCambio = document.getElementById('aviso-cambio-codigo');
const categoriaActual = '<?php echo $categoria_actual_codigo; ?>';

categoriaSelect.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const nuevoCodigo = selectedOption.getAttribute('data-codigo');
    
    if (nuevoCodigo !== categoriaActual && this.value !== '') {
        avisoCambio.style.display = 'block';
    } else {
        avisoCambio.style.display = 'none';
    }
});
</script>

<?php include '../includes/footer.php'; ?>