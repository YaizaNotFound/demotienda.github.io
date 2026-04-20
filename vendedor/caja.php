<?php
// vendedor/caja.php
session_start();
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] != 'vendedor' && $_SESSION['usuario_rol'] != 'admin')) {
    header("Location: ../index/login.php");
    exit();
}

require_once '../php/conexion.php';
require_once '../php/funciones.php';

// Obtener parámetros de filtro
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'hoy';
$fecha_especifica = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');

// Obtener ventas según el filtro
switch($filtro) {
    case 'hoy':
        $ventas = obtenerVentasDelDia(date('Y-m-d'));
        $titulo = "Caja del Día - " . date('d/m/Y');
        break;
    case 'ultimos30':
        $ventas = obtenerVentasUltimos30Dias();
        $titulo = "Últimos 30 Días";
        break;
    case 'historico':
        $ventas = obtenerTodasLasVentas();
        $titulo = "Histórico Completo";
        break;
    case 'fecha':
        $ventas = obtenerVentasDelDia($fecha_especifica);
        $titulo = "Ventas del Día: " . date('d/m/Y', strtotime($fecha_especifica));
        break;
    default:
        $ventas = obtenerVentasDelDia(date('Y-m-d'));
        $titulo = "Caja del Día";
}

// Calcular totales para caja
$totales = calcularTotalesCaja($ventas);

include '../includes/header.php';
?>



<style>
    .filtros-caja {
        margin: 20px 0;
        padding: 15px;
        background: #f5f5f5;
        border-radius: 5px;
    }
    
    .filtros-caja form {
        display: inline-block;
        margin-right: 15px;
    }
    
    .resumen-caja {
        background: #e8f5e9;
        padding: 15px;
        margin: 20px 0;
        border-radius: 5px;
        border-left: 4px solid #4caf50;
    }
    
    .resumen-caja h3 {
        margin-top: 0;
        color: #2e7d32;
    }
    
    .resumen-stats {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        margin-top: 10px;
    }
    
    .stat-card {
        background: white;
        padding: 10px 15px;
        border-radius: 5px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        min-width: 150px;
    }
    
    .stat-card .label {
        font-size: 12px;
        color: #666;
        margin-bottom: 5px;
    }
    
    .stat-card .value {
        font-size: 20px;
        font-weight: bold;
        color: #333;
    }
    
    .btn-cierre {
        background: #ff9800;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        margin-top: 10px;
    }
    
    .btn-cierre:hover {
        background: #f57c00;
    }
    
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 600px;
        border-radius: 8px;
    }
    
    .cierre-stats {
        margin: 20px 0;
        padding: 15px;
        background: #fff3e0;
        border-radius: 5px;
    }
</style>

<h1><?php echo $titulo; ?></h1>

<!-- Filtros -->
<div class="filtros-caja">
    <form method="GET" action="">
        <button type="submit" name="filtro" value="hoy" class="btn-secondary">📅 Caja del Día</button>
        <button type="submit" name="filtro" value="ultimos30" class="btn-secondary">📊 Últimos 30 Días</button>
        <button type="submit" name="filtro" value="historico" class="btn-secondary">📚 Histórico</button>
    </form>
    
    <form method="GET" action="" style="display: inline-block;">
        <input type="hidden" name="filtro" value="fecha">
        <input type="date" name="fecha" value="<?php echo $fecha_especifica; ?>" required>
        <button type="submit" class="btn-primary">Buscar por Día</button>
    </form>
</div>

<!-- Resumen de Caja -->
<?php if ($filtro == 'hoy' && !empty($ventas)): ?>
<div class="resumen-caja">
    <h3>💰 Resumen de Caja del Día</h3>
    <div class="resumen-stats">
        <div class="stat-card">
            <div class="label">Total Ventas</div>
            <div class="value"><?php echo count($ventas); ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Total Facturado</div>
            <div class="value"><?php echo number_format($totales['total_general'], 2); ?> €</div>
        </div>
        <div class="stat-card">
            <div class="label">Efectivo</div>
            <div class="value"><?php echo number_format($totales['total_efectivo'], 2); ?> €</div>
        </div>
        <div class="stat-card">
            <div class="label">Tarjeta</div>
            <div class="value"><?php echo number_format($totales['total_tarjeta'], 2); ?> €</div>
        </div>
    </div>
    <button onclick="abrirModalCierre()" class="btn-cierre">🔒 Cerrar Caja</button>
</div>
<?php endif; ?>

<!-- Tabla de Ventas -->
<div class="tabla-wrapper"></div>
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>ID Venta</th>
                <th>Fecha</th>
                <th>Vendedor</th>
                <th>Total</th>
                <th>Método Pago</th>
                <th>Detalles</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ventas)): ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No hay ventas para mostrar</td>
                </tr>
            <?php else: ?>
                <?php foreach ($ventas as $venta): ?>
                    <tr>
                        <td><?php echo $venta['id']; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha'])); ?></td>
                        <td><?php echo htmlspecialchars($venta['vendedor_nombre']); ?></td>
                        <td><?php echo number_format($venta['total'], 2); ?> €</td>
                        <td><?php echo $venta['metodo_pago'] == 'efectivo' ? '💵 Efectivo' : '💳 Tarjeta'; ?></td>
                        <td>
                            <button onclick="verDetalles(<?php echo $venta['id']; ?>)" class="btn-small">Ver</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal para detalles de venta -->
<div id="modal-detalles" class="modal">
    <div class="modal-content">
        <h2>Detalles de la Venta</h2>
        <div id="detalles-contenido"></div>
        <button onclick="cerrarModal('modal-detalles')" class="btn-secondary">Cerrar</button>
    </div>
</div>

<!-- Modal para cierre de caja - VERSIÓN SIMPLIFICADA -->
<div id="modal-cierre" class="modal">
    <div class="modal-content">
        <h2>🔒 Cierre de Caja - <?php echo date('d/m/Y'); ?></h2>
        
        <div class="cierre-stats">
            <div class="resumen-stats">
                <div class="stat-card">
                    <div class="label">Total Ventas del Día</div>
                    <div class="value"><?php echo count($ventas); ?></div>
                </div>
                <div class="stat-card">
                    <div class="label">Total Facturado</div>
                    <div class="value"><?php echo number_format($totales['total_general'], 2); ?> €</div>
                </div>
                <div class="stat-card">
                    <div class="label">💵 Efectivo</div>
                    <div class="value"><?php echo number_format($totales['total_efectivo'], 2); ?> €</div>
                </div>
                <div class="stat-card">
                    <div class="label">💳 Tarjeta</div>
                    <div class="value"><?php echo number_format($totales['total_tarjeta'], 2); ?> €</div>
                </div>
            </div>
        </div>
        
        <div style="margin: 20px 0; padding: 15px; background: #fff3e0; border-radius: 5px;">
            <p style="margin: 0; font-size: 14px;">
                <strong>⚠️ Importante:</strong> Al cerrar la caja se registrará que has finalizado la jornada.<br>
                No podrás agregar más ventas a este día después del cierre.
            </p>
        </div>
        
        <form id="form-cierre-caja">
            <div class="form-group">
                <label for="observaciones">Observaciones (opcional):</label>
                <textarea id="observaciones" name="observaciones" rows="2" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" placeholder="Ej: Billetes de 500, incidencias, etc."></textarea>
            </div>
            
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" onclick="cerrarModal('modal-cierre')" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary">✅ Confirmar Cierre de Caja</button>
            </div>
        </form>
    </div>
</div>

<script>
function verDetalles(ventaId) {
    fetch(`../php/obtener_detalles_venta.php?venta_id=${ventaId}`)
        .then(response => response.json())
        .then(data => {
            let html = '<table class="tabla-carrito"><thead><tr><th>Producto</th><th>Talla</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>';
            data.forEach(item => {
                html += `<tr>
                             <td>${item.producto_nombre}</td>
                             <td>${item.talla_nombre}</td>
                             <td>${item.cantidad}</td>
                             <td>${item.precio_unitario} €</td>
                             <td>${(item.cantidad * item.precio_unitario).toFixed(2)} €</td>
                         </tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('detalles-contenido').innerHTML = html;
            document.getElementById('modal-detalles').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los detalles');
        });
}

function abrirModalCierre() {
    document.getElementById('modal-cierre').style.display = 'block';
}

function cerrarModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

document.getElementById('form-cierre-caja').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const montoInicial = parseFloat(document.getElementById('monto_inicial').value);
    const montoFinal = parseFloat(document.getElementById('monto_final').value);
    const observaciones = document.getElementById('observaciones').value;
    const totalEfectivo = <?php echo $totales['total_efectivo']; ?>;
    
    // Validar que el monto final sea correcto
    const montoEsperado = montoInicial + totalEfectivo;
    if (Math.abs(montoFinal - montoEsperado) > 0.01) {
        alert(`El monto final no coincide. Debería ser: ${montoEsperado.toFixed(2)} €`);
        return;
    }
    
    // Enviar datos para guardar el cierre
    fetch('../php/cerrar_caja.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            fecha: '<?php echo date('Y-m-d'); ?>',
            monto_inicial: montoInicial,
            monto_final: montoFinal,
            total_ventas: <?php echo count($ventas); ?>,
            total_facturado: <?php echo $totales['total_general']; ?>,
            total_efectivo: <?php echo $totales['total_efectivo']; ?>,
            total_tarjeta: <?php echo $totales['total_tarjeta']; ?>,
            observaciones: observaciones
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Caja cerrada exitosamente');
            cerrarModal('modal-cierre');
            location.reload();
        } else {
            alert('Error al cerrar caja: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al procesar el cierre de caja');
    });
});

// Cerrar modales al hacer clic fuera
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

<?php include '../includes/footer.php'; ?>