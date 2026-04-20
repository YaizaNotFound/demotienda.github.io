<?php
// admin/gestionar_usuarios.php
session_start();
require_once '../php/funciones.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: ../index/login.php");
    exit();
}

// Procesar acciones
if (isset($_GET['inhabilitar'])) {
    $id = intval($_GET['inhabilitar']);
    if ($id != $_SESSION['usuario_id']) {
        if (inhabilitarUsuario($id)) {
            $_SESSION['mensaje'] = "Usuario inhabilitado correctamente";
        } else {
            $_SESSION['error'] = "Error al inhabilitar usuario";
        }
    } else {
        $_SESSION['error'] = "No puedes inhabilitarte a ti mismo";
    }
    header("Location: gestionar_usuarios.php");
    exit();
}

if (isset($_GET['habilitar'])) {
    $id = intval($_GET['habilitar']);
    if (habilitarUsuario($id)) {
        $_SESSION['mensaje'] = "Usuario habilitado correctamente";
    } else {
        $_SESSION['error'] = "Error al habilitar usuario";
    }
    header("Location: gestionar_usuarios.php");
    exit();
}

$usuarios = obtenerUsuarios();

include '../includes/header.php';
?>

<h1>Gestión de Usuarios</h1>

<?php if (isset($_SESSION['mensaje'])): ?>
    <div class="mensaje-exito"><?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<div style="margin-bottom: 20px;">
    <a href="crear_usuario.php" class="btn">+ Crear Nuevo Usuario</a>
</div>

<!-- Versión de escritorio: tabla -->
<div class="usuarios-tabla-escritorio">
    <table class="tabla-datos">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Fecha Registro</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $usuario): ?>
                <tr class="<?php echo $usuario['activo'] ? '' : 'usuario-inactivo'; ?>">
                    <td style="text-align: center;"><?php echo $usuario['id']; ?></td>
                    <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                    <td>
                        <span class="rol-badge rol-<?php echo $usuario['rol']; ?>">
                            <?php 
                            switch($usuario['rol']) {
                                case 'admin': echo 'Administrador'; break;
                                case 'vendedor': echo 'Vendedor'; break;
                                case 'cliente': echo 'Cliente'; break;
                                default: echo $usuario['rol'];
                            }
                            ?>
                        </span>
                    </td>
                    <td style="text-align: center;">
                        <?php if ($usuario['activo']): ?>
                            <span class="estado-activo-badge">✅ Activo</span>
                        <?php else: ?>
                            <span class="estado-inactivo-badge">⛔ Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></td>
                    <td style="white-space: nowrap;">
                        <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn-small">✏️ Editar</a>
                        
                        <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                            <?php if ($usuario['activo']): ?>
                                <a href="?inhabilitar=<?php echo $usuario['id']; ?>" 
                                   class="btn-small btn-warning" 
                                   onclick="return confirm('¿Inhabilitar a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                                    ⛔ Inhabilitar
                                </a>
                            <?php else: ?>
                                <a href="?habilitar=<?php echo $usuario['id']; ?>" 
                                   class="btn-small btn-success" 
                                   onclick="return confirm('¿Habilitar a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                                    ✅ Habilitar
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                            <a href="eliminar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                               class="btn-small btn-danger" 
                               onclick="return confirm('¿Eliminar permanentemente a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                                🗑️ Eliminar
                            </a>
                        <?php else: ?>
                            <span class="btn-small disabled">👤 Tú</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Versión móvil: tarjetas -->
<div class="usuarios-tarjetas-movil">
    <?php foreach ($usuarios as $usuario): ?>
        <div class="usuario-card <?php echo $usuario['activo'] ? '' : 'usuario-inactivo'; ?>">
            <div class="usuario-card-header">
                <div class="usuario-avatar">
                    <?php echo strtoupper(substr($usuario['nombre'], 0, 1)); ?>
                </div>
                <div class="usuario-titulo">
                    <h3><?php echo htmlspecialchars($usuario['nombre']); ?></h3>
                    <span class="rol-badge rol-<?php echo $usuario['rol']; ?>">
                        <?php 
                        switch($usuario['rol']) {
                            case 'admin': echo 'Administrador'; break;
                            case 'vendedor': echo 'Vendedor'; break;
                            case 'cliente': echo 'Cliente'; break;
                            default: echo $usuario['rol'];
                        }
                        ?>
                    </span>
                </div>
            </div>
            
            <div class="usuario-card-info">
                <div class="info-item">
                    <span class="info-label">📧 Email:</span>
                    <span class="info-valor"><?php echo htmlspecialchars($usuario['email']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">🆔 ID:</span>
                    <span class="info-valor"><?php echo $usuario['id']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📅 Registro:</span>
                    <span class="info-valor"><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📊 Estado:</span>
                    <span class="info-valor">
                        <?php if ($usuario['activo']): ?>
                            <span class="estado-activo-badge">✅ Activo</span>
                        <?php else: ?>
                            <span class="estado-inactivo-badge">⛔ Inactivo</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            
            <div class="usuario-card-acciones">
                <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn-small">✏️ Editar</a>
                
                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                    <?php if ($usuario['activo']): ?>
                        <a href="?inhabilitar=<?php echo $usuario['id']; ?>" 
                           class="btn-small btn-warning" 
                           onclick="return confirm('¿Inhabilitar a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                            ⛔ Inhabilitar
                        </a>
                    <?php else: ?>
                        <a href="?habilitar=<?php echo $usuario['id']; ?>" 
                           class="btn-small btn-success" 
                           onclick="return confirm('¿Habilitar a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                            ✅ Habilitar
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                    <a href="eliminar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                       class="btn-small btn-danger" 
                       onclick="return confirm('¿Eliminar permanentemente a <?php echo htmlspecialchars($usuario['nombre']); ?>?')">
                        🗑️ Eliminar
                    </a>
                <?php else: ?>
                    <span class="btn-small disabled">👤 Tú</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<style>
/* Estilos base */
.usuario-inactivo {
    background-color: #fff3cd !important;
    opacity: 0.8;
}

.estado-activo-badge {
    display: inline-block;
    background-color: #4CAF50;
    color: white;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
}

.estado-inactivo-badge {
    display: inline-block;
    background-color: #ff9800;
    color: white;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
}

.btn-warning {
    background-color: #ff9800;
}

.btn-warning:hover {
    background-color: #e68900;
}

.btn-success {
    background-color: #4CAF50;
}

.btn-success:hover {
    background-color: #45a049;
}

.disabled {
    background-color: #ccc;
    cursor: not-allowed;
    opacity: 0.7;
}

/* Tarjetas móvil - ocultas por defecto */
.usuarios-tarjetas-movil {
    display: none;
}

/* Escritorio: tabla visible */
@media (min-width: 769px) {
    .usuarios-tabla-escritorio {
        display: block;
    }
    .usuarios-tarjetas-movil {
        display: none;
    }
}

/* Móvil: tarjetas visibles, tabla oculta */
@media (max-width: 768px) {
    .usuarios-tabla-escritorio {
        display: none;
    }
    
    .usuarios-tarjetas-movil {
        display: block;
    }
    
    .usuario-card {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-left: 4px solid #E00025;
    }
    
    .usuario-card.usuario-inactivo {
        border-left-color: #ff9800;
        background-color: #fff3cd;
    }
    
    .usuario-card-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #eee;
    }
    
    .usuario-avatar {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #E00025, #B8001F);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: bold;
        color: white;
    }
    
    .usuario-titulo h3 {
        margin: 0 0 0.25rem 0;
        font-size: 1rem;
    }
    
    .usuario-card-info {
        margin-bottom: 1rem;
    }
    
    .info-item {
        display: flex;
        padding: 0.5rem 0;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .info-label {
        width: 100px;
        font-weight: bold;
        font-size: 0.8rem;
        color: #555;
    }
    
    .info-valor {
        flex: 1;
        font-size: 0.8rem;
        color: #333;
        word-break: break-word;
    }
    
    .usuario-card-acciones {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        border-top: 1px solid #eee;
    }
    
    .usuario-card-acciones .btn-small {
        flex: 1;
        text-align: center;
        font-size: 0.7rem;
        padding: 6px 8px;
    }
}

/* Tablets */
@media (min-width: 769px) and (max-width: 1024px) {
    .tabla-datos th,
    .tabla-datos td {
        padding: 8px 4px;
        font-size: 0.8rem;
    }
    
    .btn-small {
        padding: 3px 6px;
        font-size: 0.65rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>