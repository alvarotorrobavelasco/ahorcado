<?php
include 'conexion.php'; // ASEGÚRATE DE QUE ESTO ESTÁ AL INICIO

// Si ya está logeado, redirigir automáticamente
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['usuario_rol'] == 'admin') {
        header("Location: administracion.php");
    } else {
        header("Location: juego.php");
    }
    exit();
}

$error_login = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $conexion->real_escape_string($_POST['usuario']);
    $pass = $conexion->real_escape_string($_POST['contraseña']);

    // Consulta de autenticación
    $sql = "SELECT id, usuario, rol FROM usuarios WHERE usuario = '$user' AND contraseña = '$pass'";
    $resultado = $conexion->query($sql);

    if ($resultado->num_rows == 1) {
        $usuario = $resultado->fetch_assoc();
        
        // Guardar datos del usuario en la sesión
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['usuario'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        
        // === SINCRONIZACIÓN DE PUNTUACIÓN AL LOGIN (CORRECCIÓN) ===
        // Recalcula la puntuación sumando todas las partidas terminadas.
        $usuario_id = $usuario['id'];
        $sql_sync = "SELECT SUM(score_obtenido) AS puntuacion_real 
                     FROM partidas 
                     WHERE usuario_id = '$usuario_id' AND terminada = 1";
        
        // Es crucial que $conexion esté disponible aquí, gracias al include de arriba.
        $res_sync = $conexion->query($sql_sync);
        // Si el resultado es NULL (no hay partidas), usamos 0.
        $puntuacion_sync = $res_sync->fetch_assoc()['puntuacion_real'] ?? 0;
        
        // Actualizar la columna 'puntuacion' en la tabla 'usuarios' con el valor real sincronizado.
        $conexion->query("UPDATE usuarios SET puntuacion = $puntuacion_sync WHERE id = '$usuario_id'");
        // ===============================================

        // Redirigir según el rol
        if ($usuario['rol'] == 'admin') {
            header("Location: administracion.php");
        } else {
            header("Location: juego.php");
        }
        exit();
    } else {
        $error_login = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
</html>
<head>
    <meta charset="UTF-8">
    <title>El Ahorcado - Login</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="login-page">
    <div class="login-container">
        <h2>🔒 El Ahorcado - Iniciar Sesión</h2>
        <p>Usuario Administrador: <b>admin</b> / <b>admin</b></p>
        <p>Usuario Jugador: <b>jugador1</b> / <b>1</b></p>
        <form action="index.php" method="POST">
            <div class="form-group">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" required>
            </div>
            <div class="form-group">
                <label for="contraseña">Contraseña:</label>
                <input type="password" id="contraseña" name="contraseña" required>
            </div>
            <button type="submit" class="btn-login">Entrar</button>
            <?php if (!empty($error_login)): ?>
                <p class="error-msg"><?php echo $error_login; ?></p>
            <?php endif; ?>
        </form>
    </div>
</body>
</html>