<?php
$page_title = 'Restablecer Contraseña';
require 'includes/header.php';
require 'includes/db.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $stmt = $conexion->prepare("SELECT usuario_id FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        // Genera el token y la fecha de expiración
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        $expira_en = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Guarda el token en la base de datos
        $update_stmt = $conexion->prepare("UPDATE usuarios SET reset_token = ?, reset_token_expira_en = ? WHERE email = ?");
        $update_stmt->bind_param("sss", $token_hash, $expira_en, $email);
        $update_stmt->execute();
        
        // --- SIMULACIÓN DE ENVÍO DE CORREO ---
        // Mostramos el enlace directamente en la pantalla.
        $link = "http://localhost:8080/TurboDynamics/restablecer_contrasena.php?token=" . $token;
        $mensaje = "<div class='mensaje-exito'>Si el correo existe, se ha generado un enlace de recuperación. <br><br><strong>Para este proyecto, haz clic aquí:</strong> <br><a href='{$link}'>{$link}</a></div>";

    } else {
        // Para no revelar si un email existe o no, mostramos el mismo mensaje
        $mensaje = "<div class='mensaje-exito'>Si tu correo está registrado, se ha generado un enlace de recuperación.</div>";
    }
}
?>

<body class="login-page-parts">
    <div class="stars"></div>
    <div class="login-page">
        <div class="card login-card">
            <h3>Restablecer Contraseña</h3>
            <p style="font-size: 0.9em; margin: 15px 0;">Ingresa tu correo electrónico para generar un enlace y recuperar tu cuenta.</p>

            <?php if (!empty($mensaje)) { echo $mensaje; } else { ?>
                <form action="solicitar_reset.php" method="POST">
                    <div class="input-group">
                        <input type="email" name="email" placeholder="tu-correo@ejemplo.com" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Generar enlace</button>
                </form>
            <?php } ?>
            <div class="forgot-password-link">
                <a href="login.php">Volver a Inicio de Sesión</a>
            </div>
        </div>
    </div>
    <style>.mensaje-exito a { color: #ffc107; font-weight: bold; }</style>
<?php require 'includes/footer.php'; ?>