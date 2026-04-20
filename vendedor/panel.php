<?php
// vendedor/panel.php
session_start();
require_once '../php/funciones.php';

// PRIMERO: Verificar que el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index/login.php");
    exit();
}

// SEGUNDO: Verificar rol activo
if (!isset($_SESSION['rol_activo'])) {
    $_SESSION['rol_activo'] = $_SESSION['usuario_rol'];
}

// TERCERO: Si rol activo no es vendedor, redirigir
if ($_SESSION['rol_activo'] != 'vendedor') {
    if ($_SESSION['rol_activo'] == 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../index/home.php");
    }
    exit();
}

include '../includes/header.php';
?>

<h1>Panel de Vendedor</h1>
<p class="bienvenida">Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></p>

<div class="dashboard-cards">
    
    <a href="carrito.php" class="dashboard-card">
        <div class="card-icon">🛒</div>
        <h3>Carrito de Venta</h3>
        <p>Registrar venta en tienda física</p>
    </a>

    <a href="caja.php" class="dashboard-card">
        <div class="card-icon">🏦</div>
        <h3>Caja Diaria</h3>
        <p>Historial y control de caja</p>
    </a>

</div>

<style>
.bienvenida {
    text-align: center;
    font-size: 1.1rem;
    color: #555;
    margin-bottom: 2rem;
}

.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.dashboard-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s;
    text-decoration: none;
    color: #333;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 160px;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    border-color: #E00025;
}

.card-icon {
    font-size: 2.5rem;
    margin-bottom: 0.75rem;
}

.dashboard-card h3 {
    color: #E00025;
    margin-bottom: 0.5rem;
    font-size: 1.1rem;
}

.dashboard-card p {
    font-size: 0.8rem;
    color: #666;
    margin: 0;
}
</style>

<?php include '../includes/footer.php'; ?>