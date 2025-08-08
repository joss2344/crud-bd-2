<?php
// Configuración de la base de datos
$servidor = "localhost";
$usuario_db = "root";
$password_db = ""; // En XAMPP por defecto no hay contraseña
$database = "turbodynamics_db";

// Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $password_db, $database);

// Verificar la conexión. Si falla, el script se detiene aquí.
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}
?>