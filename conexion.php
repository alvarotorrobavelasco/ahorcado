<?php
session_start();

// --- Configuración de la Base de Datos ---
$servidor = "localhost";
$usuario_bd = "root";    
$contraseña_bd = "";     
$nombre_bd = "ahorcado";

// Crear la conexión
$conexion = new mysqli($servidor, $usuario_bd, $contraseña_bd, $nombre_bd);

// Verificar la conexión
if ($conexion->connect_error) {

    die("Error de conexión a la base de datos.");
}

$conexion->set_charset("utf8mb4");

// --- Funciones de Utilidad ---

// Calcula la puntuación según las reglas del proyecto
function calcular_puntuacion($aciertos_letra, $fallos_letra, $palabra_acertada) {
    $score = 0;
    // Por cada letra acertada: +2 puntos.
    $score += $aciertos_letra * 2;
    // Por cada letra fallada: -1 punto.
    $score += $fallos_letra * -1;
    
    if ($palabra_acertada === true) {
        // Por cada palabra acertada: 10 puntos.
        $score += 10;
    } else {
        // Por cada palabra fallada: -5 puntos.
        $score += -5;
    }
    return $score;
}

// Redirige si no hay sesión iniciada
function check_login() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: index.php");
        exit();
    }
}
?>