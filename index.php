<?php
$page_title = 'Dashboard';
require 'includes/header.php';
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$current_page = basename($_SERVER['SCRIPT_NAME']);

// --- LÓGICA PARA OBTENER ESTADÍSTICAS (VERSIÓN SEGURA) ---

// Función auxiliar para ejecutar consultas y manejar errores
function ejecutarConsulta($conexion, $sql) {
    $resultado = $conexion->query($sql);
    if ($resultado === false) {
        return null; // Versión segura que no detiene la página
    }
    return $resultado;
}

// 1. Total de Clientes
$res_total_clientes = ejecutarConsulta($conexion, "SELECT COUNT(*) as total FROM Clientes");
$total_clientes = $res_total_clientes ? $res_total_clientes->fetch_assoc()['total'] : 0;

// 2. Total de Usuarios
$res_total_usuarios = ejecutarConsulta($conexion, "SELECT COUNT(*) as total FROM t_usuarios"); // CORREGIDO: de 'usuarios' a 't_usuarios'
$total_usuarios = $res_total_usuarios ? $res_total_usuarios->fetch_assoc()['total'] : 0;

// 3. Clientes registrados hoy
$res_clientes_hoy = ejecutarConsulta($conexion, "SELECT COUNT(*) as total FROM Clientes WHERE DATE(fecha_registro) = CURDATE()");
$clientes_hoy = $res_clientes_hoy ? $res_clientes_hoy->fetch_assoc()['total'] : 0;

// 4. Últimos 5 clientes registrados
$ultimos_clientes = ejecutarConsulta($conexion, "SELECT nombre_completo, fecha_registro FROM Clientes ORDER BY fecha_registro DESC LIMIT 5"); // CORREGIDO: 'nombre' y 'apellido' a 'nombre_completo'

// 5. Datos para el gráfico (clientes de los últimos 7 días)
$chart_data_query = ejecutarConsulta($conexion, "
    SELECT DATE_FORMAT(fecha_registro, '%Y-%m-%d') as dia, COUNT(*) as total
    FROM Clientes
    WHERE fecha_registro >= CURDATE() - INTERVAL 6 DAY
    GROUP BY dia
    ORDER BY dia ASC
");

$chart_labels = [];
$chart_values = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('d M', strtotime($date));
    $chart_values[$date] = 0;
}

if ($chart_data_query) {
    while($row = $chart_data_query->fetch_assoc()) {
        if(isset($chart_values[$row['dia']])) {
            $chart_values[$row['dia']] = $row['total'];
        }
    }
}

$json_labels = json_encode(array_values($chart_labels));
$json_values = json_encode(array_values($chart_values));

?>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header"> <img src="img/logo.png" alt="Logo"> <h2>Turbo Dynamics</h2> </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="active"><i class="fa-solid fa-tachometer-alt"></i> Dashboard</a>
            <a href="gestion_clientes.php"><i class="fa-solid fa-users"></i> Clientes</a>
            <a href="gestion_usuarios.php"><i class="fa-solid fa-user-shield"></i> Usuarios</a>
            <a href="gestion_productos.php"><i class="fa-solid fa-box"></i> Productos</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info"><i class="fa-solid fa-user"></i> <span><?php echo htmlspecialchars($_SESSION['nombre_completo']); ?></span></div>
            <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header">
            <h1><i class="fa-solid fa-tachometer-alt"></i> Dashboard</h1>
        </div>
        <div class="kpi-cards-container">
            <div class="kpi-card"><i class="fa-solid fa-users kpi-icon"></i><div class="kpi-text"><span class="kpi-value"><?php echo $total_clientes; ?></span><span class="kpi-label">Clientes Totales</span></div></div>
            <div class="kpi-card"><i class="fa-solid fa-user-plus kpi-icon" style="color: var(--primary-color);"></i><div class="kpi-text"><span class="kpi-value"><?php echo $clientes_hoy; ?></span><span class="kpi-label">Nuevos Clientes Hoy</span></div></div>
            <div class="kpi-card"><i class="fa-solid fa-user-shield kpi-icon"></i><div class="kpi-text"><span class="kpi-value"><?php echo $total_usuarios; ?></span><span class="kpi-label">Miembros del Equipo</span></div></div>
        </div>
        <div class="dashboard-row">
            <div class="card chart-container">
                <h3>Nuevos Clientes (Últimos 7 días)</h3>
                <canvas id="clientsChart"></canvas>
            </div>
            <div class="card activity-container">
                <h3>Actividad Reciente</h3>
                <ul class="activity-list">
                    <?php if ($ultimos_clientes && $ultimos_clientes->num_rows > 0): ?>
                        <?php while($cliente = $ultimos_clientes->fetch_assoc()): ?>
                        <li>
                            <div class="activity-icon"><i class="fa-solid fa-user"></i></div>
                            <div class="activity-text"><strong><?php echo htmlspecialchars($cliente['nombre_completo']); ?></strong><span>se unió como nuevo cliente.</span></div>
                            <div class="activity-time"><?php echo date('d M', strtotime($cliente['fecha_registro'])); ?></div>
                        </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li><div class="activity-text"><span>No hay actividad reciente.</span></div></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('clientsChart').getContext('2d');
    const clientsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo $json_labels; ?>,
            datasets: [{
                label: 'Nuevos Clientes',
                data: <?php echo $json_values; ?>,
                backgroundColor: 'rgba(59, 130, 246, 0.5)',
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                x: { grid: { display: false } }
            },
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        }
    });
});
</script>

<?php require 'includes/footer.php'; ?>