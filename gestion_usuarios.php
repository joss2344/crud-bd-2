<?php
$page_title = 'Gestión de Usuarios';
require 'includes/header.php';
require 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_page = basename($_SERVER['SCRIPT_NAME']);
$action = $_GET['action'] ?? 'listar';
$errors = []; // Array para errores de validación

// Función auxiliar para validar teléfonos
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
    return null; // No hay error
}

// --- LÓGICA PARA PROCESAR FORMULARIOS Y ACCIONES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recolectar datos
    $usuario_id = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $nombre_usuario = trim($_POST['nombre_usuario'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    $telefono1_prefijo = trim($_POST['prefijo_tel1'] ?? '');
    $telefono1_numero = trim($_POST['numero_tel1'] ?? '');
    $telefono1_completo = !empty($telefono1_numero) ? $telefono1_prefijo . ' ' . $telefono1_numero : '';

    $telefono2_prefijo = trim($_POST['prefijo_tel2'] ?? '');
    $telefono2_numero = trim($_POST['numero_tel2'] ?? '');
    $telefono2_completo = !empty($telefono2_numero) ? $telefono2_prefijo . ' ' . $telefono2_numero : '';

    $rol_id = filter_input(INPUT_POST, 'rol_id', FILTER_VALIDATE_INT);
    $id_departamento = filter_input(INPUT_POST, 'id_departamento', FILTER_VALIDATE_INT);
    $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');
    $foto = ''; // Lógica de subida de fotos pendiente
    $contrasena = $_POST['contrasena'] ?? '';

    // Validar datos
    if (empty($nombre_completo)) { $errors[] = "El nombre completo es obligatorio."; }
    if (empty($nombre_usuario)) { $errors[] = "El nombre de usuario es obligatorio."; }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "El formato del correo no es válido."; }
    if ($action === 'crear' && empty($contrasena)) { $errors[] = "La contraseña es obligatoria al crear un usuario."; }
    if (!empty($contrasena) && strlen($contrasena) < 6) { $errors[] = "La contraseña debe tener al menos 6 caracteres."; }
    if (empty($rol_id)) { $errors[] = "El rol del usuario es obligatorio."; }
    if ($error_tel1 = validarTelefono($telefono1_completo, 'Teléfono 1')) { $errors[] = $error_tel1; }
    if ($error_tel2 = validarTelefono($telefono2_completo, 'Teléfono 2')) { $errors[] = $error_tel2; }

    // Si no hay errores, proceder
    if (empty($errors)) {
        switch ($action) {
            case 'crear':
                $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);
                $stmt = $conexion->prepare("INSERT INTO t_usuarios (nombre_completo, nombre_usuario, password, email, telefono1, telefono2, rol_id, fecha_nacimiento, foto, id_departamento) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssiiss", $nombre_completo, $nombre_usuario, $contrasena_hash, $email, $telefono1_completo, $telefono2_completo, $rol_id, $fecha_nacimiento, $foto, $id_departamento);
                
                if($stmt->execute()){
                    $_SESSION['notificacion'] = ['tipo' => 'success', 'mensaje' => 'Usuario creado con éxito'];
                } else {
                    $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Error al crear usuario: ' . $conexion->error];
                }
                header("Location: gestion_usuarios.php");
                exit();

            case 'editar':
                if (!$usuario_id) {
                     $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'ID de usuario no válido.'];
                } else {
                    $sql_update = "UPDATE t_usuarios SET nombre_completo = ?, nombre_usuario = ?, email = ?, telefono1 = ?, telefono2 = ?, rol_id = ?, fecha_nacimiento = ?, foto = ?, id_departamento = ? ";
                    $params = [$nombre_completo, $nombre_usuario, $email, $telefono1_completo, $telefono2_completo, $rol_id, $fecha_nacimiento, $foto, $id_departamento];
                    $types = "sssssiiss";
                    
                    if (!empty($contrasena)) {
                        $sql_update .= ", password = ? ";
                        $params[] = password_hash($contrasena, PASSWORD_DEFAULT);
                        $types .= "s";
                    }
                    $sql_update .= " WHERE id_usuario = ?";
                    $params[] = $usuario_id;
                    $types .= "i";

                    $stmt = $conexion->prepare($sql_update);
                    $stmt->bind_param($types, ...$params);

                    if($stmt->execute()){
                        $_SESSION['notificacion'] = ['tipo' => 'success', 'mensaje' => 'Usuario actualizado con éxito'];
                    } else {
                        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Error al actualizar usuario: ' . $conexion->error];
                    }
                }
                header("Location: gestion_usuarios.php");
                exit();
        }
    } else {
        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Por favor, corrige los errores.'];
    }
}

// Lógica para borrar usuario (GET request)
if ($action === 'borrar') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id && $id != $_SESSION['user_id']) { // No permitir borrar al usuario logueado
        $stmt = $conexion->prepare("DELETE FROM t_usuarios WHERE id_usuario = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['notificacion'] = ['tipo' => 'info', 'mensaje' => 'Usuario borrado correctamente'];
        } else {
            $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'Error al borrar usuario: ' . $conexion->error];
        }
    } elseif ($id == $_SESSION['user_id']) {
        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'No puedes borrar tu propio usuario.'];
    } else {
        $_SESSION['notificacion'] = ['tipo' => 'error', 'mensaje' => 'ID de usuario no válido.'];
    }
    header("Location: gestion_usuarios.php");
    exit();
}
?>

<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header"> <img src="img/logo.png" alt="Logo"> <h2>Turbo Dynamics</h2> </div>
        <nav class="sidebar-nav">
            <a href="index.php"><i class="fa-solid fa-tachometer-alt"></i> Dashboard</a>
            <a href="gestion_clientes.php"><i class="fa-solid fa-users"></i> Clientes</a>
            <a href="gestion_usuarios.php" class="active"><i class="fa-solid fa-user-shield"></i> Usuarios</a>
            <a href="gestion_productos.php"><i class="fa-solid fa-box"></i> Productos</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info"><i class="fa-solid fa-user"></i> <span><?php echo htmlspecialchars($_SESSION['nombre_completo'] ?? 'Invitado'); ?></span></div>
            <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
        </div>
    </aside>

    <main class="main-content">
        <?php 
            // Vistas (HTML)
            switch ($action):
                case 'crear':
                case 'editar':
                    $usuario_data = null;
                    if ($action === 'editar' && $_SERVER['REQUEST_METHOD'] === 'GET') {
                        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
                        if ($id) {
                            $stmt = $conexion->prepare("SELECT * FROM t_usuarios WHERE id_usuario = ?");
                            $stmt->bind_param("i", $id);
                            $stmt->execute();
                            $usuario_data = $stmt->get_result()->fetch_assoc();
                        }
                    }

                    $roles_res = $conexion->query("SELECT id_rol, nombre_rol FROM t_rol ORDER BY nombre_rol ASC");
                    $roles = [];
                    while($row = $roles_res->fetch_assoc()) { $roles[] = $row; }

                    $departamentos_res = $conexion->query("SELECT id_departamento, nombre_departamento FROM t_us_departamento ORDER BY nombre_departamento ASC");
                    $departamentos = [];
                    while($row = $departamentos_res->fetch_assoc()) { $departamentos[] = $row; }
        ?>
                <div class="header">
                    <h1><i class="fa-solid fa-user-pen"></i> <?php echo $action === 'editar' ? 'Editar Usuario' : 'Añadir Nuevo Usuario'; ?></h1>
                    <a href="gestion_usuarios.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Cancelar</a>
                </div>
                <div class="card">
                    <?php if (!empty($errors)): ?>
                        <div class="error-container">
                            <strong>Por favor, corrige los siguientes errores:</strong>
                            <ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>
                    <form action="gestion_usuarios.php?action=<?php echo htmlspecialchars($action); ?>" method="POST">
                        <input type="hidden" name="usuario_id" value="<?php echo htmlspecialchars($_POST['usuario_id'] ?? $usuario_data['id_usuario'] ?? ''); ?>">
                        
                        <div class="input-group"><label>Nombre Completo</label><input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($_POST['nombre_completo'] ?? $usuario_data['nombre_completo'] ?? ''); ?>" required></div>
                        <div class="input-group"><label>Usuario (para login)</label><input type="text" name="nombre_usuario" value="<?php echo htmlspecialchars($_POST['nombre_usuario'] ?? $usuario_data['nombre_usuario'] ?? ''); ?>" required></div>
                        <div class="input-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $usuario_data['email'] ?? ''); ?>"></div>

                        <div class="input-group">
                            <label>Teléfono 1</label>
                            <div class="phone-input-container">
                                <?php 
                                $tel1_prefijo = $_POST['prefijo_tel1'] ?? (isset($usuario_data['telefono1']) ? explode(' ', $usuario_data['telefono1'])[0] : '+504'); 
                                $tel1_numero = $_POST['numero_tel1'] ?? (isset($usuario_data['telefono1']) ? trim(substr($usuario_data['telefono1'], strpos($usuario_data['telefono1'], ' ') + 1)) : '');
                                ?>
                                <select name="prefijo_tel1">
                                    <option value="+504" <?php echo ($tel1_prefijo == '+504') ? 'selected' : ''; ?>>+504 (HN)</option>
                                    <option value="+502" <?php echo ($tel1_prefijo == '+502') ? 'selected' : ''; ?>>+502 (GT)</option>
                                </select>
                                <input type="text" name="numero_tel1" placeholder="xxxx-xxxx" value="<?php echo htmlspecialchars($tel1_numero); ?>" class="phone-mask">
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label>Teléfono 2 (Opcional)</label>
                            <div class="phone-input-container">
                                <?php 
                                $tel2_prefijo = $_POST['prefijo_tel2'] ?? (isset($usuario_data['telefono2']) ? explode(' ', $usuario_data['telefono2'])[0] : '+504'); 
                                $tel2_numero = $_POST['numero_tel2'] ?? (isset($usuario_data['telefono2']) ? trim(substr($usuario_data['telefono2'], strpos($usuario_data['telefono2'], ' ') + 1)) : '');
                                ?>
                                <select name="prefijo_tel2">
                                    <option value="+504" <?php echo ($tel2_prefijo == '+504') ? 'selected' : ''; ?>>+504 (HN)</option>
                                </select>
                                <input type="text" name="numero_tel2" placeholder="xxxx-xxxx" value="<?php echo htmlspecialchars($tel2_numero); ?>" class="phone-mask">
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Rol / Puesto</label>
                            <select name="rol_id" required>
                                <option value="">Seleccione un Rol</option>
                                <?php $rol_actual_id = $_POST['rol_id'] ?? $usuario_data['rol_id'] ?? ''; ?>
                                <?php foreach ($roles as $rol): ?>
                                    <option value="<?php echo htmlspecialchars($rol['id_rol']); ?>" <?php echo ($rol_actual_id == $rol['id_rol']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="input-group">
                            <label>Departamento (Opcional)</label>
                            <select name="id_departamento">
                                <option value="">Seleccione un Departamento</option>
                                <?php $depto_actual_id = $_POST['id_departamento'] ?? $usuario_data['id_departamento'] ?? ''; ?>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?php echo htmlspecialchars($depto['id_departamento']); ?>" <?php echo ($depto_actual_id == $depto['id_departamento']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($depto['nombre_departamento']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="input-group"><label>Fecha de Nacimiento</label><input type="date" name="fecha_nacimiento" value="<?php echo htmlspecialchars($_POST['fecha_nacimiento'] ?? $usuario_data['fecha_nacimiento'] ?? ''); ?>"></div>
                        <div class="input-group"><label>Contraseña</label><input type="password" name="contrasena" placeholder="<?php echo $action === 'editar' ? 'Dejar en blanco para no cambiar' : ''; ?>" <?php echo $action === 'crear' ? 'required' : ''; ?>></div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> <?php echo $action === 'editar' ? 'Actualizar Usuario' : 'Guardar Usuario'; ?></button>
                    </form>
                </div>
            <?php 
                break;
            default:
                // Lógica para listar usuarios
                $resultado = $conexion->query("
                    SELECT u.*, r.nombre_rol, d.nombre_departamento
                    FROM t_usuarios u
                    LEFT JOIN t_rol r ON u.rol_id = r.id_rol
                    LEFT JOIN t_us_departamento d ON u.id_departamento = d.id_departamento
                    ORDER BY u.nombre_completo ASC
                ");
        ?>
                <div class="header">
                    <h1><i class="fa-solid fa-user-shield"></i> Gestión de Usuarios</h1>
                    <a href="gestion_usuarios.php?action=crear" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Añadir Usuario</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre Completo</th>
                            <th>Usuario (Login)</th>
                            <th>Rol / Puesto</th>
                            <th>Departamento</th>
                            <th>Email</th>
                            <th>Teléfono 1</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && $resultado->num_rows > 0): while($usuario = $resultado->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre_rol'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre_departamento'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['telefono1']); ?></td>
                                <td class="actions">
                                    <a href="gestion_usuarios.php?action=editar&id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-edit"><i class="fa-solid fa-pencil"></i></a>
                                    <?php if ($usuario['id_usuario'] != $_SESSION['user_id']): ?>
                                        <a href="gestion_usuarios.php?action=borrar&id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-delete" onclick="confirmarBorrado(event, this.href)"><i class="fa-solid fa-trash"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="7">No se encontraron usuarios.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
        <?php break; endswitch; ?>
    </main>
</div>
<?php require 'includes/footer.php'; ?>