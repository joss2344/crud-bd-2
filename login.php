<?php
$page_title = 'Inicio de Sesión';
require 'includes/header.php';

// No necesitas session_start() aquí si ya está en header.php, que es lo correcto.
// if (isset($_SESSION['user_id'])) {
//     header("Location: index.php");
//     exit();
// }

require 'includes/db.php';
$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST['usuario'] ?? ''; // Usar operador null coalescing
    $contrasena = $_POST['contrasena'] ?? ''; // Usar operador null coalescing

    // *** CAMBIO CLAVE: Cambiar 'usuarios' a 't_usuarios' ***
    // Y seleccionar 'nombre_usuario' y 'password' que son los nuevos nombres de columna
    $stmt = $conexion->prepare("SELECT id_usuario, nombre_usuario, password, nombre_completo FROM t_usuarios WHERE nombre_usuario = ?");
    
    if ($stmt === false) { 
        // Log el error real de la preparación de la consulta
        error_log("Error al preparar la consulta de login: " . $conexion->error);
        $error = "Error interno del sistema al intentar iniciar sesión.";
    } else {
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $user = $resultado->fetch_assoc();
            // password de la DB es 'password', no 'contrasena'
            if (password_verify($contrasena, $user['password'])) { 
                $_SESSION['user_id'] = $user['id_usuario']; // id_usuario, no usuario_id
                $_SESSION['user_name'] = $user['nombre_usuario']; // nombre_usuario, no usuario
                $_SESSION['nombre_completo'] = $user['nombre_completo'];
                header("Location: index.php");
                exit();
            }
        }
        $error = "Usuario o contraseña incorrectos.";
        $stmt->close();
    }
}
?>

<body class="login-page-parts">

    <div class="parts-container">
        <div class="part-layer" id="turbos"></div>
        <div class="part-layer" id="engranajes"></div>
        <div class="part-layer" id="pistones"></div>
    </div>

    <div class="login-page">
        <div class="card login-card">
            <div class="logo-container">
                <img src="img/logo.png" alt="Logo Turbo Dynamics">
                <h2>TURBO DYNAMICS</h2>
            </div>
            <h3>Iniciar Sesión</h3>
            <br>
            <?php if(!empty($error)): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="input-group">
                    <input type="text" id="usuario" name="usuario" placeholder="Usuario" required>
                </div>
                <div class="input-group">
                    <input type="password" id="contrasena" name="contrasena" placeholder="Contraseña" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-right-to-bracket"></i> Entrar</button>
                <div class="forgot-password-link">
                    <a href="solicitar_reset.php">¿Olvidaste tu contraseña?</a>
                </div>
            </form>
            
        </div>
    </div>

<?php require 'includes/footer.php'; ?>