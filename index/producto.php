<?php
// index/producto.php
session_start();
require_once '../php/funciones.php';

// Asegurar que rol_activo existe
if (!isset($_SESSION['rol_activo']) && isset($_SESSION['usuario_rol'])) {
    $_SESSION['rol_activo'] = $_SESSION['usuario_rol'];
}

$id = $_GET['id'] ?? 0;
$producto = obtenerProductoPorId($id);

if (!$producto || !$producto['activo']) {
    header("Location: home.php");
    exit();
}

// Obtener tallas disponibles con stock
$tallas_disponibles = obtenerTallasConStock($id);

// Determinar destino del carrito para el enlace
$carrito_destino = '';
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['rol_activo'] == 'admin' || $_SESSION['rol_activo'] == 'vendedor') {
        $carrito_destino = '../vendedor/carrito.php';
    } else {
        $carrito_destino = 'carrito_online.php';
    }
} else {
    $carrito_destino = 'carrito_online.php';
}

include '../includes/header.php';
?>

<div class="producto-detalle">
    <div class="producto-imagen">
        <img src="../images/<?php echo htmlspecialchars($producto['imagen']); ?>" 
             alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
    </div>
    
    <div class="producto-info">
        <h1><?php echo htmlspecialchars($producto['nombre']); ?></h1>
        <p class="codigo">Código: <?php echo htmlspecialchars($producto['codigo']); ?></p>
        <p class="precio-detalle"><?php echo number_format($producto['precio'], 2); ?> €</p>
        
        <div class="descripcion">
            <h3>Descripción</h3>
            <p><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
        </div>
        
        <?php if (!empty($tallas_disponibles)): ?>
            
            <!-- Mensaje de feedback -->
            <div id="mensaje-feedback" class="mensaje-feedback" style="display: none;"></div>
            
            <form id="form-agregar-carrito" class="form-compra">
                <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                
                <div class="campo-talla">
                    <label>Talla:</label>
                    <select name="talla_id" id="talla_id" required>
                        <option value="">Selecciona una talla</option>
                        <?php foreach ($tallas_disponibles as $talla): ?>
                            <option value="<?php echo $talla['talla_id']; ?>" data-stock="<?php echo $talla['stock']; ?>">
                                <?php echo $talla['talla_nombre']; ?> 
                                (Stock: <?php echo $talla['stock']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="campo-cantidad">
                    <label>Cantidad:</label>
                    <input type="number" name="cantidad" id="cantidad" value="1" min="1" max="10" required>
                    <span id="stock-disponible" class="stock-info"></span>
                </div>
                
                <button type="submit" class="btn-comprar">
                    <?php echo (isset($_SESSION['usuario_id']) && ($_SESSION['rol_activo'] == 'admin' || $_SESSION['rol_activo'] == 'vendedor')) ? 'Añadir al Carrito de Venta' : 'Añadir al Carrito'; ?>
                </button>
            </form>
            
            <div class="ver-carrito">
                <a href="<?php echo $carrito_destino; ?>" class="btn-ver-carrito">Ver Carrito →</a>
            </div>
            
        <?php else: ?>
            <p class="sin-stock">Lo sentimos, este producto no tiene stock disponible.</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Mostrar stock disponible al seleccionar talla
const tallaSelect = document.getElementById('talla_id');
const cantidadInput = document.getElementById('cantidad');
const stockInfo = document.getElementById('stock-disponible');
const mensajeFeedback = document.getElementById('mensaje-feedback');

tallaSelect.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const stock = selectedOption.getAttribute('data-stock');
    if (stock) {
        stockInfo.textContent = `Stock disponible: ${stock} unidades`;
        cantidadInput.max = Math.min(10, parseInt(stock));
        if (parseInt(cantidadInput.value) > parseInt(stock)) {
            cantidadInput.value = stock;
        }
    } else {
        stockInfo.textContent = '';
    }
});

// Validar cantidad antes de enviar
cantidadInput.addEventListener('change', function() {
    const selectedOption = tallaSelect.options[tallaSelect.selectedIndex];
    const stock = selectedOption.getAttribute('data-stock');
    if (stock && parseInt(this.value) > parseInt(stock)) {
        mostrarMensaje(`La cantidad no puede superar el stock disponible (${stock})`, 'error');
        this.value = stock;
    }
});

// Enviar formulario con AJAX
document.getElementById('form-agregar-carrito').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const productoId = document.querySelector('input[name="producto_id"]').value;
    const tallaId = tallaSelect.value;
    const cantidad = cantidadInput.value;
    const carritoDestino = '<?php echo $carrito_destino; ?>';
    
    if (!tallaId) {
        mostrarMensaje('Por favor, selecciona una talla', 'error');
        return;
    }
    
    // Verificar stock nuevamente
    const selectedOption = tallaSelect.options[tallaSelect.selectedIndex];
    const stock = selectedOption.getAttribute('data-stock');
    if (parseInt(cantidad) > parseInt(stock)) {
        mostrarMensaje(`Stock insuficiente. Solo hay ${stock} unidades disponibles.`, 'error');
        return;
    }
    
    // Enviar petición AJAX
    fetch('agregar_al_carrito.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `producto_id=${productoId}&talla_id=${tallaId}&cantidad=${cantidad}&carrito_destino=${encodeURIComponent(carritoDestino)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarMensaje(data.message, 'success');
            // Actualizar el stock mostrado
            const nuevoStock = data.nuevo_stock;
            if (nuevoStock !== undefined) {
                selectedOption.setAttribute('data-stock', nuevoStock);
                selectedOption.text = selectedOption.text.replace(/\(Stock: \d+\)/, `(Stock: ${nuevoStock})`);
                if (parseInt(cantidadInput.value) > nuevoStock) {
                    cantidadInput.value = nuevoStock;
                }
                stockInfo.textContent = `Stock disponible: ${nuevoStock} unidades`;
            }
            // Limpiar formulario (opcional)
            cantidadInput.value = 1;
        } else {
            mostrarMensaje(data.message, 'error');
        }
    })
    .catch(error => {
        mostrarMensaje('Error al agregar al carrito', 'error');
    });
});

function mostrarMensaje(mensaje, tipo) {
    mensajeFeedback.textContent = mensaje;
    mensajeFeedback.className = 'mensaje-feedback ' + tipo;
    mensajeFeedback.style.display = 'block';
    
    setTimeout(() => {
        mensajeFeedback.style.display = 'none';
    }, 3000);
}
</script>

<style>
.producto-detalle {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-top: 2rem;
    background: white;
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.producto-imagen img {
    width: 100%;
    border-radius: 12px;
    object-fit: cover;
}

.producto-info h1 {
    text-align: left;
    margin-top: 0;
}

.producto-info h1::after {
    left: 0;
    transform: none;
}

.codigo {
    color: #666;
    font-size: 0.85rem;
}

.precio-detalle {
    font-size: 2rem;
    color: #E00025;
    font-weight: bold;
    margin: 1rem 0;
}

.descripcion {
    margin: 1.5rem 0;
    padding: 1rem 0;
    border-top: 1px solid #ddd;
    border-bottom: 1px solid #ddd;
}

.form-compra {
    margin-top: 1.5rem;
}

.campo-talla, .campo-cantidad {
    margin-bottom: 1rem;
}

.campo-talla label, .campo-cantidad label {
    display: inline-block;
    width: 80px;
    font-weight: bold;
}

.campo-talla select, .campo-cantidad input {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.stock-info {
    margin-left: 10px;
    font-size: 0.85rem;
    color: #666;
}

.btn-comprar {
    background-color: #E00025;
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 1rem;
    margin-top: 1rem;
    width: 100%;
}

.btn-comprar:hover {
    background-color: #B8001F;
}

.ver-carrito {
    margin-top: 1rem;
    text-align: right;
}

.btn-ver-carrito {
    display: inline-block;
    color: #E00025;
    text-decoration: none;
    font-weight: bold;
}

.btn-ver-carrito:hover {
    text-decoration: underline;
}

.mensaje-feedback {
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 1rem;
    text-align: center;
}

.mensaje-feedback.success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.mensaje-feedback.error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.sin-stock {
    color: red;
    padding: 1rem;
    background: #ffe6e6;
    border-radius: 4px;
}

@media (max-width: 768px) {
    .producto-detalle {
        grid-template-columns: 1fr;
        padding: 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>