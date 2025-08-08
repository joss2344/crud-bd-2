<?php
$page_title = 'Gestión de Clientes';
require 'includes/header.php';
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_page = basename($_SERVER['SCRIPT_NAME']);
$action = $_GET['action'] ?? 'listar';
$errors = []; // Array para guardar los errores de validación

// --- LÓGICA PARA PROCESAR FORMULARIOS Y ACCIONES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Recolectar y limpiar datos para la nueva estructura
    $cliente_id = filter_input(INPUT_POST, 'cliente_id', FILTER_VALIDATE_INT); // Solo para edición
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    
    // Recopilar teléfonos y combinarlos con el prefijo
    $telefono1_prefijo = trim($_POST['prefijo_tel1'] ?? '');
    $telefono1_numero = trim($_POST['numero_tel1'] ?? '');
    $telefono1_completo = !empty($telefono1_numero) ? $telefono1_prefijo . ' ' . $telefono1_numero : null;

    $telefono2_prefijo = trim($_POST['prefijo_tel2'] ?? '');
    $telefono2_numero = trim($_POST['numero_tel2'] ?? '');
    $telefono2_completo = !empty($telefono2_numero) ? $telefono2_prefijo . ' ' . $telefono2_numero : null;

    $telefono3_prefijo = trim($_POST['prefijo_tel3'] ?? '');
    $telefono3_numero = trim($_POST['numero_tel3'] ?? '');
    $telefono3_completo = !empty($telefono3_numero) ? $telefono3_prefijo . ' ' . $telefono3_numero : null;

    $dni = !empty(trim($_POST['dni'] ?? '')) ? trim($_POST['dni']) : null;
    $rtn = !empty(trim($_POST['rtn'] ?? '')) ? trim($_POST['rtn']) : null;
    $direccion = !empty(trim($_POST['direccion'] ?? '')) ? trim($_POST['direccion']) : null;
    $membresia = !empty(trim($_POST['membresia'] ?? '')) ? trim($_POST['membresia']) : null;
    $ubicacion = !empty(trim($_POST['ubicacion'] ?? '')) ? trim($_POST['ubicacion']) : null;
    $id_usuario_registro = $_SESSION['user_id'] ?? null;

    // 2. Validar los datos
    if (empty($nombre_completo)) { $errors[] = "El nombre completo es obligatorio."; }
    if (empty($correo)) {
        $errors[] = "El correo electrónico es obligatorio.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El formato del correo electrónico no es válido.";
    }
    
    if (empty($telefono1_completo) && empty($telefono2_completo) && empty($telefono3_completo)) {
        $errors[] = "Debe proporcionar al menos un número de teléfono.";
    }

    function validarTelefono($tel, $campo_nombre) {
        if (!empty($tel)) {
            $solo_digitos = preg_replace('/[^0-9]/', '', $tel);
            if (!ctype_digit($solo_digitos)) {
                return "El campo $campo_nombre debe contener solo números.";
            }
            if (strlen($solo_digitos) < 8 || strlen($solo_digitos) > 15) { 
                return "El campo $campo_nombre debe tener entre 8 y 15 dígitos.";
            }
        }
        return null;
    }

    if ($error_tel1 = validarTelefono($telefono1_completo, 'Teléfono 1')) { $errors[] = $error_tel1; }
    if ($error_tel2 = validarTelefono($telefono2_completo, 'Teléfono 2')) { $errors[] = $error_tel2; }
    if ($error_tel3 = validarTelefono($telefono3_completo, 'Teléfono 3')) { $errors[] = $error_tel3; }

    if (!empty($dni)) {
        $solo_digitos_dni = preg_replace('/[^0-9]/', '', $dni);
        if (!ctype_digit($solo_digitos_dni)) {
            $errors[] = "El DNI debe contener solo números.";
        } elseif (strlen($solo_digitos_dni) !== 13) {
            $errors[] = "El DNI debe tener exactamente 13 dígitos.";
        }
    }

    if (!empty($rtn)) {
        $solo_digitos_rtn = preg_replace('/[^0-9]/', '', $rtn);
        if (!ctype_digit($solo_digitos_rtn)) {
            $errors[] = "El RTN debe contener solo números.";
        } elseif (strlen($solo_digitos_rtn) < 10 || strlen($solo_digitos_rtn) > 14) { 
            $errors[] = "El RTN debe tener entre 10 y 14 dígitos.";
        }
    }

    // 3. Si no hay errores, proceder con la base de datos
    if (empty($errors)) {
        switch ($action) {
            case 'crear':
                $stmt = $conexion->prepare("INSERT INTO Clientes (nombre_completo, telefono1, telefono2, telefono3, correo, DNI, RTN, direccion, membresia, ubicacion, id_usuario_registro) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssssssi", $nombre_completo, $telefono1_completo, $telefono2_completo, $telefono3_completo, $correo, $dni, $rtn, $direccion, $membresia, $ubicacion, $id_usuario_registro);
                if ($stmt->execute()) {
                    $_SESSION['notificacion'] = ['tipo' => 'success', 'mensaje' => 'Cliente creado con éxito'];
                } else {
                    error_log("Error DB al crear cliente: " . $stmt->error); 
                    $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'No se pudo crear el cliente.'];
                }
                header("Location: gestion_clientes.php");
                exit();

            case 'editar':
                if (!$cliente_id) {
                    $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'ID de cliente no válido para edición.'];
                } else {
                    $stmt = $conexion->prepare("UPDATE Clientes SET nombre_completo = ?, telefono1 = ?, telefono2 = ?, telefono3 = ?, correo = ?, DNI = ?, RTN = ?, direccion = ?, membresia = ?, ubicacion = ?, id_usuario_registro = ? WHERE cliente_id = ?");
                    $stmt->bind_param("ssssssssssii", $nombre_completo, $telefono1_completo, $telefono2_completo, $telefono3_completo, $correo, $dni, $rtn, $direccion, $membresia, $ubicacion, $id_usuario_registro, $cliente_id);
                    if ($stmt->execute()) {
                        $_SESSION['notificacion'] = ['tipo' => 'success', 'mensaje' => 'Cliente actualizado con éxito'];
                    } else {
                        error_log("Error DB al actualizar cliente: " . $stmt->error); 
                        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'No se pudo actualizar el cliente.'];
                    }
                }
                header("Location: gestion_clientes.php");
                exit();
        }
    } else {
        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Por favor, corrige los errores en el formulario.'];
    }
}

// Lógica para la acción de BORRAR (GET request)
if ($action === 'borrar') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $conexion->prepare("DELETE FROM Clientes WHERE cliente_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['notificacion'] = ['tipo' => 'info', 'mensaje' => 'Cliente borrado correctamente'];
        } else {
            error_log("Error DB al borrar cliente: " . $stmt->error); 
            $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'No se pudo borrar el cliente.'];
        }
    } else {
        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'ID de cliente no válido para borrar.'];
    }
    header("Location: gestion_clientes.php");
    exit();
}
?>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header"> <img src="img/logo.png" alt="Logo"> <h2>Turbo Dynamics</h2> </div>
        <nav class="sidebar-nav">
            <a href="index.php"><i class="fa-solid fa-tachometer-alt"></i> Dashboard</a>
            <a href="gestion_clientes.php" class="active"><i class="fa-solid fa-users"></i> Clientes</a>
            <a href="gestion_usuarios.php"><i class="fa-solid fa-user-shield"></i> Usuarios</a>
            <a href="gestion_productos.php"><i class="fa-solid fa-box"></i> Productos</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info"><i class="fa-solid fa-user"></i> <span><?php echo htmlspecialchars($_SESSION['nombre_completo'] ?? 'Invitado'); ?></span></div>
            <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
    <?php 
    // --- VISTAS (HTML) ---
    switch ($action):
        case 'crear':
        case 'editar':
            $cliente = null;
            if ($action === 'editar' && $_SERVER['REQUEST_METHOD'] === 'GET') {
                $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
                if ($id) {
                    $stmt = $conexion->prepare("SELECT * FROM Clientes WHERE cliente_id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $cliente = $stmt->get_result()->fetch_assoc();
                    if (!$cliente) {
                        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Cliente no encontrado.'];
                        header("Location: gestion_clientes.php");
                        exit();
                    }
                } else {
                    $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'ID de cliente no válido para editar.'];
                    header("Location: gestion_clientes.php");
                    exit();
                }
            }
    ?>
            <div class="header">
                <h1><i class="fa-solid fa-user-plus"></i> <?php echo $action === 'editar' ? 'Editar Cliente' : 'Añadir Nuevo Cliente'; ?></h1>
                <a href="gestion_clientes.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Cancelar</a>
            </div>
            <div class="card">
                <?php if (!empty($errors)): ?>
                    <div class="error-container">
                        <strong>Por favor, corrige los siguientes errores:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="gestion_clientes.php?action=<?php echo htmlspecialchars($action); ?>" method="POST">
                    <input type="hidden" name="cliente_id" value="<?php echo htmlspecialchars($_POST['cliente_id'] ?? $cliente['cliente_id'] ?? ''); ?>">
                    
                    <div class="input-group"><label>Nombre Completo</label><input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($_POST['nombre_completo'] ?? $cliente['nombre_completo'] ?? ''); ?>" required></div>
                    <div class="input-group"><label>Correo</label><input type="email" name="correo" value="<?php echo htmlspecialchars($_POST['correo'] ?? $cliente['correo'] ?? ''); ?>" required></div>
                    
                    <div class="input-group"><label>DNI</label><input type="text" name="dni" value="<?php echo htmlspecialchars($_POST['dni'] ?? $cliente['DNI'] ?? ''); ?>" placeholder="ej: 0801199012345" class="numeric-mask" maxlength="13"></div>
                    <div class="input-group"><label>RTN</label><input type="text" name="rtn" value="<?php echo htmlspecialchars($_POST['rtn'] ?? $cliente['RTN'] ?? ''); ?>" placeholder="ej: 08011990123456" class="numeric-mask" maxlength="20"></div>

                    <div class="input-group">
                        <label>Teléfono 1</label>
                        <div class="phone-input-container">
                            <?php 
                            $tel1_prefijo = $_POST['prefijo_tel1'] ?? (isset($cliente['telefono1']) ? explode(' ', $cliente['telefono1'])[0] : '+504'); 
                            $tel1_numero = $_POST['numero_tel1'] ?? (isset($cliente['telefono1']) ? trim(substr($cliente['telefono1'], strpos($cliente['telefono1'], ' ') + 1)) : '');
                            ?>
                            <select name="prefijo_tel1">
                                <option value="+504" <?php echo ($tel1_prefijo == '+504') ? 'selected' : ''; ?>>+504 (HN)</option>
                                <option value="+502" <?php echo ($tel1_prefijo == '+502') ? 'selected' : ''; ?>>+502 (GT)</option>
                                <option value="+503" <?php echo ($tel1_prefijo == '+503') ? 'selected' : ''; ?>>+503 (SV)</option>
                                <option value="+505" <?php echo ($tel1_prefijo == '+505') ? 'selected' : ''; ?>>+505 (NI)</option>
                                <option value="+506" <?php echo ($tel1_prefijo == '+506') ? 'selected' : ''; ?>>+506 (CR)</option>
                                <option value="+507" <?php echo ($tel1_prefijo == '+507') ? 'selected' : ''; ?>>+507 (PA)</option>
                            </select>
                            <input type="text" name="numero_tel1" placeholder="xxxx-xxxx" value="<?php echo htmlspecialchars($tel1_numero); ?>" class="phone-input-mask">
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label>Teléfono 2 (Opcional)</label>
                        <div class="phone-input-container">
                            <?php 
                            $tel2_prefijo = $_POST['prefijo_tel2'] ?? (isset($cliente['telefono2']) ? explode(' ', $cliente['telefono2'])[0] : '+504'); 
                            $tel2_numero = $_POST['numero_tel2'] ?? (isset($cliente['telefono2']) ? trim(substr($cliente['telefono2'], strpos($cliente['telefono2'], ' ') + 1)) : '');
                            ?>
                            <select name="prefijo_tel2">
                                <option value="+504" <?php echo ($tel2_prefijo == '+504') ? 'selected' : ''; ?>>+504 (HN)</option>
                                <option value="+502" <?php echo ($tel2_prefijo == '+502') ? 'selected' : ''; ?>>+502 (GT)</option>
                                <option value="+503" <?php echo ($tel2_prefijo == '+503') ? 'selected' : ''; ?>>+503 (SV)</option>
                                <option value="+505" <?php echo ($tel2_prefijo == '+505') ? 'selected' : ''; ?>>+505 (NI)</option>
                                <option value="+506" <?php echo ($tel2_prefijo == '+506') ? 'selected' : ''; ?>>+506 (CR)</option>
                                <option value="+507" <?php echo ($tel2_prefijo == '+507') ? 'selected' : ''; ?>>+507 (PA)</option>
                            </select>
                            <input type="text" name="numero_tel2" placeholder="xxxx-xxxx" value="<?php echo htmlspecialchars($tel2_numero); ?>" class="phone-input-mask">
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Teléfono 3 (Opcional)</label>
                        <div class="phone-input-container">
                            <?php 
                            $tel3_prefijo = $_POST['prefijo_tel3'] ?? (isset($cliente['telefono3']) ? explode(' ', $cliente['telefono3'])[0] : '+504'); 
                            $tel3_numero = $_POST['numero_tel3'] ?? (isset($cliente['telefono3']) ? trim(substr($cliente['telefono3'], strpos($cliente['telefono3'], ' ') + 1)) : '');
                            ?>
                            <select name="prefijo_tel3">
                                <option value="+504" <?php echo ($tel3_prefijo == '+504') ? 'selected' : ''; ?>>+504 (HN)</option>
                                <option value="+502" <?php echo ($tel3_prefijo == '+502') ? 'selected' : ''; ?>>+502 (GT)</option>
                                <option value="+503" <?php echo ($tel3_prefijo == '+503') ? 'selected' : ''; ?>>+503 (SV)</option>
                                <option value="+505" <?php echo ($tel3_prefijo == '+505') ? 'selected' : ''; ?>>+505 (NI)</option>
                                <option value="+506" <?php echo ($tel3_prefijo == '+506') ? 'selected' : ''; ?>>+506 (CR)</option>
                                <option value="+507" <?php echo ($tel3_prefijo == '+507') ? 'selected' : ''; ?>>+507 (PA)</option>
                            </select>
                            <input type="text" name="numero_tel3" placeholder="xxxx-xxxx" value="<?php echo htmlspecialchars($tel3_numero); ?>" class="phone-input-mask">
                        </div>
                    </div>
                    
                    <div class="input-group"><label>Dirección</label><input type="text" name="direccion" value="<?php echo htmlspecialchars($_POST['direccion'] ?? $cliente['direccion'] ?? ''); ?>"></div>
                    <div class="input-group"><label>Membresía</label><input type="text" name="membresia" value="<?php echo htmlspecialchars($_POST['membresia'] ?? $cliente['membresia'] ?? ''); ?>" placeholder="Ej: Premium, Gold"></div>
                    <div class="input-group"><label>Ubicación / Referencia</label><input type="text" name="ubicacion" value="<?php echo htmlspecialchars($_POST['ubicacion'] ?? $cliente['ubicacion'] ?? ''); ?>" placeholder="Ej: Cerca de la gasolinera X"></div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> <?php echo $action === 'editar' ? 'Actualizar Cliente' : 'Guardar Cliente'; ?></button>
                </form>
            </div>
        <?php 
            break;
        default: 
            $busqueda = $_GET['busqueda'] ?? '';
            $resultado = null;

            if (!empty($busqueda)) {
                $termino_busqueda = "%" . $busqueda . "%";
                $stmt = $conexion->prepare("SELECT * FROM Clientes WHERE nombre_completo LIKE ? OR correo LIKE ? OR DNI LIKE ? OR RTN LIKE ? ORDER BY nombre_completo ASC");
                if ($stmt) {
                    $stmt->bind_param("ssss", $termino_busqueda, $termino_busqueda, $termino_busqueda, $termino_busqueda);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                } else {
                    error_log("Error al preparar la consulta de búsqueda de clientes: " . $conexion->error);
                }
            } else {
                $resultado = $conexion->query("SELECT * FROM Clientes ORDER BY nombre_completo ASC");
            }
    ?>
            <div class="header">
                <h1><i class="fa-solid fa-users"></i> Gestión de Clientes</h1>
                <div style="display: flex; align-items: center; gap: 20px;">
                    <form action="gestion_clientes.php" method="GET" class="search-form">
                        <input type="search" name="busqueda" placeholder="Buscar cliente..." value="<?php echo htmlspecialchars($busqueda); ?>">
                        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-search"></i></button>
                    </form>
                    <a href="gestion_clientes.php?action=crear" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Añadir Cliente</a>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Nombre Completo</th>
                        <th>Correo</th>
                        <th>Teléfono 1</th>
                        <th>DNI</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && $resultado->num_rows > 0): while($cliente = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($cliente['nombre_completo']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['correo']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['telefono1']); ?></td>
                            <td><?php echo htmlspecialchars($cliente['DNI'] ?? 'N/A'); ?></td>
                            <td class="actions">
                                <a href="gestion_clientes.php?action=editar&id=<?php echo $cliente['cliente_id']; ?>" class="btn btn-edit"><i class="fa-solid fa-pencil"></i></a>
                                <a href="gestion_clientes.php?action=borrar&id=<?php echo $cliente['cliente_id']; ?>" class="btn btn-delete" onclick="confirmarBorrado(event, this.href)"><i class="fa-solid fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="5">No se encontraron clientes.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
    <?php 
            break;
    endswitch; 
    ?>
    </main>
</div>
<?php require 'includes/footer.php'; ?>