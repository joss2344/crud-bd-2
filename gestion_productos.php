<?php
require 'includes/header.php';
require_once 'includes/db.php';

// Inicia la sesión y verifica al usuario
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = 'Inventario de Repuestos';

// Obtener el término de búsqueda de la URL
$busqueda = trim($_GET['busqueda'] ?? '');

function getProductos($conexion, $termino_busqueda) {
    // --- CONSULTA MEJORADA CON FILTRO DE BÚSQUEDA ---
    $sql = "
        SELECT 
            r.repuesto_id, 
            r.codigo_sku, 
            r.nombre_repuesto, 
            r.descripcion, 
            r.stock, 
            r.precio_venta,
            cr.nombre_categoria
        FROM 
            repuestos AS r
        LEFT JOIN 
            categorias_repuestos AS cr ON r.categoria_id = cr.categoria_id
    ";

    // Si hay un término de búsqueda, añadimos el filtro WHERE
    if (!empty($termino_busqueda)) {
        // Buscamos coincidencias en el nombre, sku o si es un ID exacto
        $sql .= " WHERE r.nombre_repuesto LIKE ? OR r.codigo_sku LIKE ? OR r.repuesto_id = ?";
    }

    $sql .= " ORDER BY r.nombre_repuesto ASC";
    
    $stmt = $conexion->prepare($sql);

    // Si hay búsqueda, vinculamos los parámetros para seguridad
    if (!empty($termino_busqueda)) {
        $param_like = "%" . $termino_busqueda . "%";
        $stmt->bind_param("ssi", $param_like, $param_like, $termino_busqueda);
    }
    
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    $productos = [];
    if ($resultado && $resultado->num_rows > 0) {
        // La línea corregida y verificada:
        while ($row = $resultado->fetch_assoc()) {
            $productos[] = $row;
        }
    }
    $stmt->close();
    return $productos;
}

// Pasamos el término de búsqueda a la función
$productos = getProductos($conexion, $busqueda);
?>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header"> <img src="img/logo.png" alt="Logo"> <h2>Turbo Dynamics</h2> </div>
        <nav class="sidebar-nav">
            <a href="index.php"><i class="fa-solid fa-tachometer-alt"></i> Dashboard</a>
            <a href="gestion_clientes.php"><i class="fa-solid fa-users"></i> Clientes</a>
            <a href="gestion_usuarios.php"><i class="fa-solid fa-user-shield"></i> Usuarios</a>
            <a href="gestion_productos.php" class="active"><i class="fa-solid fa-box"></i> Productos</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info"><i class="fa-solid fa-user"></i> <span><?php echo htmlspecialchars($_SESSION['nombre_completo'] ?? 'Invitado'); ?></span></div>
            <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="header">
            <h1><i class="fa-solid fa-box"></i> Inventario de Repuestos</h1>
            
            <form action="gestion_productos.php" method="GET" class="search-form">
                <input 
                    type="search" 
                    name="busqueda" 
                    placeholder="Buscar por ID, Nombre, SKU..." 
                    value="<?php echo htmlspecialchars($busqueda); ?>"
                >
                <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-search"></i></button>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Código (SKU)</th>
                    <th>Nombre del Repuesto</th>
                    <th>Categoría</th>
                    <th>Descripción</th>
                    <th>Stock</th>
                    <th>Precio de Venta</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">
                            <?php if (!empty($busqueda)): ?>
                                No se encontraron productos para "<?php echo htmlspecialchars($busqueda); ?>".
                            <?php else: ?>
                                No hay productos registrados.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($producto['repuesto_id']); ?></td>
                            <td><?php echo htmlspecialchars($producto['codigo_sku']); ?></td>
                            <td><?php echo htmlspecialchars($producto['nombre_repuesto']); ?></td>
                            <td><?php echo htmlspecialchars($producto['nombre_categoria'] ?? 'Sin categoría'); ?></td>
                            <td><?php echo htmlspecialchars($producto['descripcion']); ?></td>
                            <td><?php echo htmlspecialchars($producto['stock']); ?></td>
                            <td>L <?php echo number_format(htmlspecialchars($producto['precio_venta']), 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
</div>

<?php
require 'includes/footer.php';
?>