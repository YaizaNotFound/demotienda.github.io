<?php
// admin/gestionar_categorias.php
session_start();
require_once '../php/funciones.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

if ($_SESSION['rol_activo'] != 'admin') {
    header("Location: ../index/home.php");
    exit();
}

$error = '';
$exito = '';

// Procesar creación de categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'crear') {
    $codigo = strtoupper(trim($_POST['codigo']));
    $nombre = trim($_POST['nombre']);
    
    if (empty($codigo) || empty($nombre)) {
        $error = "Todos los campos son obligatorios";
    } elseif (strlen($codigo) > 10) {
        $error = "El código no puede tener más de 10 caracteres";
    } elseif (!preg_match('/^[A-Z0-9]+$/', $codigo)) {
        $error = "El código solo puede contener letras mayúsculas y números";
    } elseif (existeCategoriaCodigo($codigo)) {
        $error = "El código '{$codigo}' ya existe. No se pueden crear códigos duplicados.";
    } else {
        if (crearCategoria($codigo, $nombre)) {
            $exito = "Categoría '{$nombre}' ({$codigo}) creada correctamente";
        } else {
            $error = "Error al crear categoría";
        }
    }
}

// Procesar edición de categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'editar') {
    $id = intval($_POST['id']);
    $codigo = strtoupper(trim($_POST['codigo']));
    $nombre = trim($_POST['nombre']);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if (empty($codigo) || empty($nombre)) {
        $error = "Todos los campos son obligatorios";
    } elseif (strlen($codigo) > 10) {
        $error = "El código no puede tener más de 10 caracteres";
    } elseif (!preg_match('/^[A-Z0-9]+$/', $codigo)) {
        $error = "El código solo puede contener letras mayúsculas y números";
    } elseif (existeCategoriaCodigo($codigo, $id)) {
        $error = "El código '{$codigo}' ya existe en otra categoría.";
    } else {
        $validacion = validarCambioCodigoCategoria($id, $codigo);
        if ($validacion['error']) {
            $warning = $validacion['error'];
        } else {
            if (actualizarCategoria($id, $codigo, $nombre, $activo)) {
                $exito = "Categoría actualizada correctamente";
            } else {
                $error = "Error al actualizar categoría";
            }
        }
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $categoria = obtenerCategoriaPorId($id);
    
    if (!$categoria) {
        $error = "Categoría no encontrada";
    } else {
        $total_productos = contarProductosPorCategoria($categoria['codigo']);
        if ($total_productos > 0) {
            $error = "No se puede eliminar la categoría '{$categoria['nombre']}' porque tiene {$total_productos} producto(s) asociado(s).";
        } else {
            if (eliminarCategoria($id)) {
                $exito = "Categoría '{$categoria['nombre']}' eliminada correctamente";
            } else {
                $error = "Error al eliminar categoría";
            }
        }
    }
}

// Procesar sincronización
if (isset($_GET['sincronizar'])) {
    if (sincronizarUltimosNumeros()) {
        $exito = "Últimos números sincronizados correctamente con los productos existentes";
    } else {
        $error = "Error al sincronizar";
    }
}

$categorias = obtenerCategoriasBD();

include '../includes/header.php';
?>

<h1>Gestión de Categorías</h1>

<?php if ($error): ?>
    <div class="error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if (isset($warning)): ?>
    <div class="warning">⚠️ <?php echo htmlspecialchars($warning); ?></div>
<?php endif; ?>

<?php if ($exito): ?>
    <div class="mensaje-exito"><?php echo htmlspecialchars($exito); ?></div>
<?php endif; ?>

<!-- Formulario para crear nueva categoría -->
<div class="formulario-categoria">
    <h2>➕ Crear Nueva Categoría</h2>
    <form method="POST" class="formulario-inline">
        <input type="hidden" name="action" value="crear">
        <div class="campo-inline">
            <label>Código:</label>
            <input type="text" name="codigo" placeholder="Ej: CAM" maxlength="10" required 
                   pattern="[A-Z0-9]+" title="Solo letras mayúsculas y números">
            <small>Máximo 10 caracteres, solo mayúsculas y números</small>
        </div>
        <div class="campo-inline">
            <label>Nombre:</label>
            <input type="text" name="nombre" placeholder="Ej: Camiseta" required>
        </div>
        <button type="submit" class="btn">Crear Categoría</button>
    </form>
</div>

<!-- Versión escritorio: tabla -->
<div class="categorias-tabla-escritorio">
    <h2>📋 Categorías Existentes</h2>
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>ID</th>
                <th>Código</th>
                <th>Nombre</th>
                <th>Último Número</th>
                <th>Productos</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categorias as $categoria): 
                $total_productos = contarProductosPorCategoria($categoria['codigo']);
            ?>
                <form method="POST" style="display: contents;">
                    <input type="hidden" name="action" value="editar">
                    <input type="hidden" name="id" value="<?php echo $categoria['id']; ?>">
                    <tr>
                        <td><?php echo $categoria['id']; ?></td>
                        <td>
                            <input type="text" name="codigo" 
                                   value="<?php echo htmlspecialchars($categoria['codigo']); ?>" 
                                   required pattern="[A-Z0-9]+" 
                                   style="width: 80px;">
                        </td>
                        <td>
                            <input type="text" name="nombre" 
                                   value="<?php echo htmlspecialchars($categoria['nombre']); ?>" 
                                   required>
                        </td>
                        <td style="text-align: center;">
                            <?php echo $categoria['ultimo_numero']; ?>
                            <small>(Próximo: <?php echo $categoria['ultimo_numero'] + 1; ?>)</small>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($total_productos > 0): ?>
                                <span class="badge-productos"><?php echo $total_productos; ?> producto(s)</span>
                            <?php else: ?>
                                <span class="badge-sin-productos">0 productos</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <label class="switch">
                                <input type="checkbox" name="activo" value="1" <?php echo $categoria['activo'] ? 'checked' : ''; ?>>
                                <span class="slider"></span>
                            </label>
                        </td>
                        <td style="white-space: nowrap;">
                            <button type="submit" class="btn-small">💾 Guardar</button>
                            <?php if ($total_productos == 0): ?>
                                <a href="?eliminar=<?php echo $categoria['id']; ?>" 
                                   class="btn-small btn-danger" 
                                   onclick="return confirm('¿Eliminar la categoría «<?php echo htmlspecialchars($categoria['nombre']); ?>»?')">
                                    🗑️ Eliminar
                                </a>
                            <?php else: ?>
                                <span class="btn-small disabled" title="No se puede eliminar porque tiene productos asociados">
                                    🔒 Eliminar
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </form>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Versión móvil: tarjetas -->
<div class="categorias-tarjetas-movil">
    <h2>📋 Categorías Existentes</h2>
    <?php foreach ($categorias as $categoria): 
        $total_productos = contarProductosPorCategoria($categoria['codigo']);
    ?>
        <div class="categoria-card">
            <form method="POST" class="categoria-form">
                <input type="hidden" name="action" value="editar">
                <input type="hidden" name="id" value="<?php echo $categoria['id']; ?>">
                
                <div class="categoria-card-header">
                    <div class="categoria-codigo">
                        <span class="codigo-label">Código:</span>
                        <input type="text" name="codigo" 
                               value="<?php echo htmlspecialchars($categoria['codigo']); ?>" 
                               required pattern="[A-Z0-9]+" 
                               class="codigo-input">
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="activo" value="1" <?php echo $categoria['activo'] ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <div class="categoria-card-info">
                    <div class="info-item">
                        <span class="info-label">📝 Nombre:</span>
                        <input type="text" name="nombre" 
                               value="<?php echo htmlspecialchars($categoria['nombre']); ?>" 
                               required class="nombre-input">
                    </div>
                    <div class="info-item">
                        <span class="info-label">🔢 Último número:</span>
                        <span class="info-valor"><?php echo $categoria['ultimo_numero']; ?> 
                            <small>(Próximo: <?php echo $categoria['ultimo_numero'] + 1; ?>)</small>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">📦 Productos:</span>
                        <span class="info-valor">
                            <?php if ($total_productos > 0): ?>
                                <span class="badge-productos"><?php echo $total_productos; ?> producto(s)</span>
                            <?php else: ?>
                                <span class="badge-sin-productos">0 productos</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <div class="categoria-card-acciones">
                    <button type="submit" class="btn-small">💾 Guardar cambios</button>
                    <?php if ($total_productos == 0): ?>
                        <a href="?eliminar=<?php echo $categoria['id']; ?>" 
                           class="btn-small btn-danger" 
                           onclick="return confirm('¿Eliminar la categoría «<?php echo htmlspecialchars($categoria['nombre']); ?>»?')">
                            🗑️ Eliminar
                        </a>
                    <?php else: ?>
                        <span class="btn-small disabled" title="No se puede eliminar porque tiene productos asociados">
                            🔒 Eliminar
                        </span>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
    
    <!-- Panel de sincronización -->
    <div class="panel-sincronizacion">
        <h3>🔄 Sincronización</h3>
        <p>Si has añadido productos manualmente o has importado datos, puedes sincronizar los últimos números automáticamente.</p>
        <a href="?sincronizar=1" class="btn-secondary" onclick="return confirm('¿Sincronizar últimos números con los productos existentes?')">
            Sincronizar desde productos
        </a>
    </div>
</div>

<style>
/* Formulario de creación */
.formulario-categoria {
    background: #f9f9f9;
    padding: 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    border: 1px solid #e0e0e0;
}

.formulario-inline {
    display: flex;
    gap: 1.5rem;
    align-items: flex-end;
    flex-wrap: wrap;
}

.campo-inline {
    flex: 1;
    min-width: 200px;
}

.campo-inline label {
    display: block;
    margin-bottom: 0.25rem;
    font-weight: bold;
    font-size: 0.85rem;
    color: #555;
}

.campo-inline input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

.campo-inline small {
    font-size: 0.7rem;
    color: #888;
    display: block;
    margin-top: 0.25rem;
}

/* Badges */
.badge-productos {
    display: inline-block;
    background: #E00025;
    color: white;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: bold;
}

.badge-sin-productos {
    display: inline-block;
    background: #4CAF50;
    color: white;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: bold;
}

/* Switch toggle */
.switch {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 22px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: 0.3s;
    border-radius: 22px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 2px;
    bottom: 2px;
    background-color: white;
    transition: 0.3s;
    border-radius: 50%;
}

input:checked + .slider {
    background-color: #E00025;
}

input:checked + .slider:before {
    transform: translateX(22px);
}

/* Mensaje warning */
.warning {
    background-color: #fff3cd;
    color: #856404;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #ffc107;
}

/* Panel sincronización */
.panel-sincronizacion {
    margin-top: 2rem;
    padding: 1.5rem;
    background: #e3f2fd;
    border-radius: 12px;
    border: 1px solid #bbdef5;
    text-align: center;
}

.panel-sincronizacion h3 {
    margin-top: 0;
    color: #1565c0;
}

.panel-sincronizacion p {
    margin-bottom: 1rem;
    color: #555;
}

/* Tarjetas móvil - ocultas por defecto */
.categorias-tarjetas-movil {
    display: none;
}

/* Escritorio: tabla visible */
@media (min-width: 769px) {
    .categorias-tabla-escritorio {
        display: block;
    }
    .categorias-tarjetas-movil {
        display: none;
    }
}

/* Móvil: tarjetas visibles, tabla oculta */
@media (max-width: 768px) {
    .categorias-tabla-escritorio {
        display: none;
    }
    
    .categorias-tarjetas-movil {
        display: block;
    }
    
    .formulario-categoria {
        padding: 1rem;
    }
    
    .formulario-inline {
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .campo-inline {
        width: 100%;
        min-width: auto;
    }
    
    .categoria-card {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-left: 4px solid #E00025;
    }
    
    .categoria-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #eee;
    }
    
    .categoria-codigo {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex: 1;
    }
    
    .codigo-label {
        font-weight: bold;
        font-size: 0.8rem;
        color: #555;
    }
    
    .codigo-input {
        width: 80px;
        padding: 6px;
        border: 1px solid #ddd;
        border-radius: 4px;
        text-align: center;
        font-weight: bold;
    }
    
    .categoria-card-info {
        margin-bottom: 1rem;
    }
    
    .info-item {
        display: flex;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .info-label {
        width: 110px;
        font-weight: bold;
        font-size: 0.8rem;
        color: #555;
    }
    
    .info-valor {
        flex: 1;
        font-size: 0.8rem;
        color: #333;
    }
    
    .nombre-input {
        flex: 1;
        padding: 6px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 0.8rem;
    }
    
    .categoria-card-acciones {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        border-top: 1px solid #eee;
    }
    
    .categoria-card-acciones .btn-small {
        flex: 1;
        text-align: center;
    }
    
    .panel-sincronizacion {
        margin-top: 1.5rem;
        padding: 1rem;
    }
    
    .panel-sincronizacion h3 {
        font-size: 1rem;
    }
    
    .panel-sincronizacion p {
        font-size: 0.8rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>