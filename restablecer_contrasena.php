<?php
$page_title = 'Nueva Contraseña';
require 'includes/header.php';
require 'includes/db.php';

$error = '';
$token_valido = false;
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = "Token no proporcionado.";
} else {
    $token_hash = hash('sha256', $token);
    $stmt = $conexion->prepare("SELECT usuario_id FROM usuarios WHERE reset_token = ? AND reset_token_expira_en > NOW()");
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $token_valido = true;
    } else {
        $error = "El token es inválido o ha expirado.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valido) {
    if ($_POST['contrasena'] === $_POST['confirmar_contrasena']) {
        $nueva_contrasena = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);
        $token_hash = hash('sha256', $_POST['token']); // Usamos el token del hidden input
        
        $update_stmt = $conexion->prepare("UPDATE usuarios SET contrasena = ?, reset_token = NULL, reset_token_expira_en = NULL WHERE reset_token = ?");
        $update_stmt->bind_param("ss", $nueva_contrasena, $token_hash);
        $update_stmt->execute();

        $_SESSION['notificacion'] = ['tipo' => 'success', 'mensaje' => 'Contraseña actualizada con éxito'];
        header("Location: login.php");
        exit();
    } else {
        $error = "Las contraseñas no coinciden.";
    }
}
?>

<body class="login-page-parts">
    <div class="stars"></div>
    <div class="login-page">
        <div class="card login-card">
            <h3>Ingresa tu Nueva Contraseña</h3>

            <?php if (!empty($error)): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php elseif ($token_valido): ?>
                <form action="restablecer_contrasena.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <div class="input-group">
                        <input type="password" name="contrasena" placeholder="Nueva contraseña" required>
                    </div>
                    <div class="input-group">
                        <input type="password" name="confirmar_contrasena" placeholder="Confirmar nueva contraseña" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Cambiar Contraseña</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php require 'includes/footer.php'; ?>