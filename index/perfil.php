<?php
// index/perfil.php
session_start();
require_once '../php/funciones.php';

// Verificar que el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$error = '';
$exito = '';

// Obtener datos del usuario
$usuario = obtenerUsuarioPorId($usuario_id);
$fecha_registro = obtenerFechaRegistroUsuario($usuario_id);

if (!$usuario) {
    header("Location: home.php");
    exit();
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'cambiar_password') {
    $password_actual = $_POST['password_actual'] ?? '';
    $nueva_password = $_POST['nueva_password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    
    if (empty($password_actual) || empty($nueva_password) || empty($confirmar_password)) {
        $error = "Todos los campos son obligatorios";
    } elseif (strlen($nueva_password) < 4) {
        $error = "La nueva contraseña debe tener al menos 4 caracteres";
    } elseif ($nueva_password !== $confirmar_password) {
        $error = "Las contraseñas nuevas no coinciden";
    } else {
        global $pdo;
        $sql = "SELECT password FROM usuarios WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $usuario_id]);
        $hash_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($hash_actual && password_verify($password_actual, $hash_actual['password'])) {
            if (cambiarPassword($usuario_id, $nueva_password)) {
                $exito = "Contraseña cambiada correctamente";
            } else {
                $error = "Error al cambiar la contraseña";
            }
        } else {
            $error = "La contraseña actual es incorrecta";
        }
    }
}

include '../includes/header.php';
?>

<h1>Mi Perfil</h1>

<div class="perfil-container">
    
    <!-- Tarjeta de información del usuario -->
    <div class="perfil-card">
        <div class="perfil-avatar">
            <div class="avatar-icon">
                <?php 
                $inicial = strtoupper(substr($usuario['nombre'], 0, 1));
                echo $inicial;
                ?>
            </div>
        </div>
        
        <div class="perfil-info">
            <h2><?php echo htmlspecialchars($usuario['nombre']); ?></h2>
            <p class="perfil-rol">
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
            </p>
        </div>
    </div>
    
    <!-- Datos del usuario -->
    <div class="perfil-datos">
        <h3>📋 Información Personal</h3>
        
        <div class="dato-grupo">
            <label>Nombre completo:</label>
            <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
        </div>
        
        <div class="dato-grupo">
            <label>Email:</label>
            <span><?php echo htmlspecialchars($usuario['email']); ?></span>
        </div>
        
        <div class="dato-grupo">
            <label>Rol:</label>
            <span>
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
        
        <div class="dato-grupo">
            <label>Fecha de registro:</label>
            <span><?php echo date('d/m/Y H:i', strtotime($fecha_registro)); ?></span>
        </div>
    </div>
    
    <!-- Cambiar contraseña -->
    <div class="perfil-password">
        <h3>🔒 Cambiar Contraseña</h3>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($exito): ?>
            <div class="mensaje-exito"><?php echo $exito; ?></div>
        <?php endif; ?>
        
        <form method="POST" class="formulario-password">
            <input type="hidden" name="action" value="cambiar_password">
            
            <div class="campo">
                <label>Contraseña actual:</label>
                <input type="password" name="password_actual" required>
            </div>
            
            <div class="campo">
                <label>Nueva contraseña:</label>
                <input type="password" name="nueva_password" required>
                <small>Mínimo 4 caracteres</small>
            </div>
            
            <div class="campo">
                <label>Confirmar nueva contraseña:</label>
                <input type="password" name="confirmar_password" required>
            </div>
            
            <div class="campo">
                <button type="submit" class="btn">Cambiar Contraseña</button>
            </div>
        </form>
    </div>
    
    <!-- Botón para volver según el rol -->
    <div class="perfil-volver">
        <?php if ($_SESSION['usuario_rol'] == 'admin'): ?>
            <a href="../admin/dashboard.php" class="btn-secondary">← Volver al Dashboard</a>
        <?php elseif ($_SESSION['usuario_rol'] == 'vendedor'): ?>
            <a href="../vendedor/panel.php" class="btn-secondary">← Volver al Panel</a>
        <?php else: ?>
            <a href="home.php" class="btn-secondary">← Volver a la Tienda</a>
        <?php endif; ?>
    </div>
</div>

<style>
.perfil-container {
    max-width: 600px;
    margin: 0 auto;
}

.perfil-card {
    background: white;
    border-radius: 16px;
    padding: 2rem;
    text-align: center;
    margin-bottom: 2rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.perfil-avatar {
    display: flex;
    justify-content: center;
    margin-bottom: 1rem;
}

.avatar-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #E00025, #B8001F);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    font-weight: bold;
    color: white;
}

.perfil-info h2 {
    margin: 0 0 0.5rem 0;
    color: #333;
}

.perfil-rol {
    margin: 0;
}

.perfil-datos,
.perfil-password {
    background: white;
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.perfil-datos h3,
.perfil-password h3 {
    margin-top: 0;
    margin-bottom: 1.5rem;
    color: #E00025;
    border-bottom: 2px solid #E00025;
    display: inline-block;
    padding-bottom: 0.25rem;
}

.dato-grupo {
    display: flex;
    padding: 0.75rem 0;
    border-bottom: 1px solid #eee;
}

.dato-grupo label {
    width: 140px;
    font-weight: bold;
    color: #555;
}

.dato-grupo span {
    flex: 1;
    color: #333;
}

.formulario-password {
    margin-top: 1rem;
}

.formulario-password .campo {
    margin-bottom: 1rem;
}

.formulario-password label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
    color: #555;
}

.formulario-password input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
}

.formulario-password input:focus {
    outline: none;
    border-color: #E00025;
}

.formulario-password small {
    display: block;
    margin-top: 0.25rem;
    color: #888;
    font-size: 0.75rem;
}

.perfil-volver {
    text-align: center;
    margin-top: 1rem;
}

@media (max-width: 768px) {
    .dato-grupo {
        flex-direction: column;
    }
    
    .dato-grupo label {
        width: 100%;
        margin-bottom: 0.25rem;
    }
    
    .perfil-container {
        padding: 0 1rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>