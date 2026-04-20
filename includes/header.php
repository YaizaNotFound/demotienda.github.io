<?php
// includes/header.php - VERSIÓN CON MENÚ HAMBURGUESA
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inicializar rol activo
if (!isset($_SESSION['rol_activo']) && isset($_SESSION['usuario_rol'])) {
    $_SESSION['rol_activo'] = $_SESSION['usuario_rol'];
}

// Función para verificar permisos (solo si no existe)
if (!function_exists('tienePermiso')) {
    function tienePermiso($rol_necesario) {
        $rol_activo = $_SESSION['rol_activo'] ?? 'cliente';
        $roles_permisos = [
            'admin' => ['admin', 'vendedor', 'cliente'],
            'vendedor' => ['vendedor', 'cliente'],
            'cliente' => ['cliente']
        ];
        return in_array($rol_necesario, $roles_permisos[$rol_activo] ?? []);
    }
}

// Procesar cambio de rol
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_rol'])) {
    $nuevo_rol = $_POST['nuevo_rol'] ?? '';
    $rol_real = $_SESSION['usuario_rol'] ?? '';
    
    $permisos_cambio = [
        'admin' => ['admin', 'vendedor', 'cliente'],
        'vendedor' => ['vendedor', 'cliente'],
        'cliente' => ['cliente']
    ];
    
    if (!empty($nuevo_rol) && !empty($rol_real) && in_array($nuevo_rol, $permisos_cambio[$rol_real] ?? [])) {
        $_SESSION['rol_activo'] = $nuevo_rol;
        $_SESSION['mensaje_rol'] = "Rol cambiado a: " . ucfirst($nuevo_rol);
    }
    
    switch ($_SESSION['rol_activo']) {
        case 'admin':
            $redirect_url = '../admin/dashboard.php';
            break;
        case 'vendedor':
            $redirect_url = '../vendedor/panel.php';
            break;
        default:
            $redirect_url = '../index/home.php';
    }
    
    header("Location: " . $redirect_url);
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Tienda de Ropa</title>
    <link rel="stylesheet" href="../style/estilo.css">
</head>
<body>
    <header>
        <!-- Botón hamburguesa para móvil -->
        <div class="menu-toggle" id="menu-toggle">
            <span></span>
            <span></span>
            <span></span>
        </div>
        
        <nav class="nav-menu" id="nav-menu">
            <ul>
                <li><a href="../index/home.php">Inicio</a></li>
                <li><a href="../index/quienes-somos.php">Quiénes Somos</a></li>
                <li><a href="../index/horario.php">Horario</a></li>
                
                <?php if (isset($_SESSION['usuario_id'])): ?>
                    
                    <?php if ($_SESSION['rol_activo'] == 'admin'): ?>
                        <li><a href="../admin/dashboard.php">Dashboard Admin</a></li>
                        <li><a href="../admin/gestionar_usuarios.php">Usuarios</a></li>
                        <li><a href="../admin/gestionar_productos.php">Productos</a></li>
                        <li><a href="../admin/inventario.php">Inventario</a></li>
                        <li><a href="../admin/gestionar_categorias.php">Categorías</a></li>
                        <li><a href="../vendedor/carrito.php">Carrito Venta</a></li>
                        <li><a href="../vendedor/caja.php">Caja</a></li>
                       
                    <?php elseif ($_SESSION['rol_activo'] == 'vendedor'): ?>
                        <li><a href="../vendedor/panel.php">Panel Vendedor</a></li>
                        <li><a href="../vendedor/carrito.php">Carrito Venta</a></li>
                        <li><a href="../vendedor/caja.php">Caja</a></li>
                    
                    <?php elseif ($_SESSION['rol_activo'] == 'cliente'): ?>
                        <li><a href="../index/mis_pedidos.php">Mis Pedidos</a></li>
                        <li><a href="../index/carrito_online.php">Mi Carrito</a></li>
                    <?php endif; ?>
                    
                    <li class="rol-selector">
                        <form method="POST" class="form-rol">
                            <label>🎭 Rol:</label>
                            <select name="nuevo_rol" onchange="this.form.submit()">
                                <?php if ($_SESSION['usuario_rol'] == 'admin'): ?>
                                    <option value="admin" <?php echo ($_SESSION['rol_activo'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="vendedor" <?php echo ($_SESSION['rol_activo'] ?? '') == 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
                                    <option value="cliente" <?php echo ($_SESSION['rol_activo'] ?? '') == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                <?php elseif ($_SESSION['usuario_rol'] == 'vendedor'): ?>
                                    <option value="vendedor" <?php echo ($_SESSION['rol_activo'] ?? '') == 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
                                    <option value="cliente" <?php echo ($_SESSION['rol_activo'] ?? '') == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                <?php else: ?>
                                    <option value="cliente" selected>Cliente</option>
                                <?php endif; ?>
                            </select>
                            <input type="hidden" name="cambiar_rol" value="1">
                        </form>
                    </li>
                    <li><a href="../index/perfil.php">👤 Mi Perfil</a></li>
                    <li><a href="../php/logout.php">Cerrar Sesión (<?php echo $_SESSION['usuario_nombre']; ?>)</a></li>
                    
                <?php else: ?>
                    <li><a href="../index/login.php">Iniciar Sesión</a></li>
                    <li><a href="../index/registro.php">Registrarse</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        
        <!-- Mensajes flotantes -->
        <?php if (isset($_SESSION['mensaje_rol'])): ?>
            <div id="mensaje-rol-flotante" class="mensaje-rol-flotante">
                <?php echo $_SESSION['mensaje_rol']; unset($_SESSION['mensaje_rol']); ?>
            </div>
            <script>
                setTimeout(function() {
                    var mensaje = document.getElementById('mensaje-rol-flotante');
                    if (mensaje) {
                        mensaje.style.opacity = '0';
                        setTimeout(function() { if (mensaje) mensaje.remove(); }, 500);
                    }
                }, 3000);
            </script>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_rol']) && isset($_SESSION['rol_activo']) && $_SESSION['usuario_rol'] != $_SESSION['rol_activo']): ?>
            <div id="aviso-rol-flotante" class="aviso-rol-flotante">
                ⚡ Estás actuando como <strong><?php echo ucfirst($_SESSION['rol_activo']); ?></strong> 
                (tu rol real es <?php echo ucfirst($_SESSION['usuario_rol']); ?>)
                <button onclick="cerrarAvisoRol()" class="cerrar-aviso">✖</button>
            </div>
            <script>
                function cerrarAvisoRol() {
                    var aviso = document.getElementById('aviso-rol-flotante');
                    if (aviso) {
                        aviso.style.opacity = '0';
                        setTimeout(function() { if (aviso) aviso.remove(); }, 500);
                    }
                }
                setTimeout(function() {
                    var aviso = document.getElementById('aviso-rol-flotante');
                    if (aviso) {
                        aviso.style.opacity = '0';
                        setTimeout(function() { if (aviso) aviso.remove(); }, 500);
                    }
                }, 5000);
            </script>
        <?php endif; ?>
    </header>
    <main>