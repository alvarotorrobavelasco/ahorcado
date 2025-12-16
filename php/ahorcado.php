<?php
// Configurar cabeceras para respuesta JSON
header('Content-Type: application/json; charset=utf-8');

// Base de datos simulada para las palabras por categorías
$palabrasPorCategoria = [
    'animales' => [
        'perro', 'gato', 'elefante', 'leon', 'tigre', 'jirafa', 'conejo', 'pajaro', 'pez', 'caballo'
    ],
    'frutas' => [
        'manzana', 'banana', 'naranja', 'uva', 'fresa', 'mango', 'sandia', 'pera', 'kiwi', 'limon'
    ],
    'deportes' => [
        'futbol', 'tenis', 'basket', 'natacion', 'ciclismo', 'atletismo', 'voleibol', 'beisbol', 'boxeo', 'golf'
    ],
    'paises' => [
        'espana', 'francia', 'alemania', 'italia', 'portugal', 'brasil', 'argentina', 'mexico', 'chile', 'colombia'
    ]
];

// Iniciar sesión para mantener el estado del juego
session_start();

// Obtener la acción solicitada
$accion = $_POST['accion'] ?? '';

// Función para calcular la puntuación
function calcularPuntuacion($aciertos, $fallos, $palabraAcertada) {
    $puntuacion = 0;
    
    // Por cada letra acertada: +2 puntos
    $puntuacion += $aciertos * 2;
    
    // Por cada letra fallada: -1 punto
    $puntuacion += $fallos * -1;
    
    // Por acertar la palabra: +10 puntos
    if ($palabraAcertada) {
        $puntuacion += 10;
    } else {
        // Por fallar la palabra: -5 puntos
        $puntuacion += -5;
    }
    
    return $puntuacion;
}

// Función para iniciar una nueva partida
function iniciarPartida($categoria) {
    global $palabrasPorCategoria;
    
    // Verificar si la categoría existe
    if (!isset($palabrasPorCategoria[$categoria])) {
        return ['estado' => 'error', 'mensaje' => 'Categoría no válida'];
    }
    
    // Seleccionar una palabra aleatoria de la categoría
    $palabras = $palabrasPorCategoria[$categoria];
    $palabraSecreta = $palabras[array_rand($palabras)];
    
    // Crear el progreso inicial (guiones bajos para cada letra)
    $progreso = str_repeat('_', strlen($palabraSecreta));
    
    // Guardar el estado del juego en la sesión
    $_SESSION['palabra_secreta'] = $palabraSecreta;
    $_SESSION['progreso'] = $progreso;
    $_SESSION['fallos'] = 0;
    $_SESSION['aciertos'] = 0;
    $_SESSION['letras_jugadas'] = [];
    $_SESSION['categoria'] = ucfirst($categoria);
    $_SESSION['juego_activo'] = true;
    
    // Devolver los datos iniciales
    return [
        'estado' => 'ok',
        'palabra_secreta' => $palabraSecreta,
        'progreso' => $progreso,
        'fallos_letra' => 0,
        'aciertos_letra' => 0,
        'letras_jugadas' => [],
        'categoria' => ucfirst($categoria),
        'estado_juego' => 'continuar'
    ];
}

// Función para procesar una letra
function jugarLetra($letra) {
    // Verificar que el juego esté activo
    if (!isset($_SESSION['juego_activo']) || !$_SESSION['juego_activo']) {
        return ['estado' => 'error', 'mensaje' => 'El juego no está activo'];
    }
    
    // Validar que sea una sola letra
    if (strlen($letra) != 1 || !ctype_alpha($letra)) {
        return ['estado' => 'error', 'mensaje' => 'Debe ingresar una sola letra válida'];
    }
    
    $letra = strtolower($letra);
    $palabraSecreta = $_SESSION['palabra_secreta'];
    $progreso = $_SESSION['progreso'];
    $letrasJugadas = $_SESSION['letras_jugadas'];
    
    // Verificar si la letra ya fue jugada
    if (in_array($letra, $letrasJugadas)) {
        return [
            'estado' => 'repetida',
            'mensaje' => "La letra '$letra' ya fue jugada",
            'progreso' => $progreso,
            'fallos_letra' => $_SESSION['fallos'],
            'aciertos_letra' => $_SESSION['aciertos'],
            'letras_jugadas' => $letrasJugadas,
            'categoria' => $_SESSION['categoria']
        ];
    }
    
    // Añadir la letra a las jugadas
    $letrasJugadas[] = $letra;
    
    // Verificar si la letra está en la palabra
    $acierto = false;
    $nuevoProgreso = '';
    $letrasAcertadas = 0;
    
    for ($i = 0; $i < strlen($palabraSecreta); $i++) {
        if ($palabraSecreta[$i] == $letra) {
            $nuevoProgreso .= $letra;
            $letrasAcertadas++;
            $acierto = true;
        } else {
            $nuevoProgreso .= $progreso[$i];
        }
    }
    
    // Actualizar el progreso
    $_SESSION['progreso'] = $nuevoProgreso;
    
    // Actualizar contadores
    if ($acierto) {
        $_SESSION['aciertos'] += $letrasAcertadas;
    } else {
        $_SESSION['fallos']++;
    }
    
    // Actualizar letras jugadas
    $_SESSION['letras_jugadas'] = $letrasJugadas;
    
    // Determinar el estado del juego
    $estadoJuego = 'continuar';
    $palabraAcertada = false;
    
    // Verificar si se ha adivinado la palabra completa
    if ($_SESSION['progreso'] == $palabraSecreta) {
        $estadoJuego = 'ganada';
        $palabraAcertada = true;
    } 
    // Verificar si se han alcanzado los fallos máximos
    elseif ($_SESSION['fallos'] >= 6) {
        $estadoJuego = 'perdida';
        $palabraAcertada = false;
    }
    
    // Si el juego termina, calcular la puntuación
    $puntuacion = null;
    if ($estadoJuego != 'continuar') {
        $puntuacion = calcularPuntuacion($_SESSION['aciertos'], $_SESSION['fallos'], $palabraAcertada);
        $_SESSION['juego_activo'] = false;
    }
    
    // Devolver la respuesta
    return [
        'estado' => 'ok',
        'progreso' => $_SESSION['progreso'],
        'fallos_letra' => $_SESSION['fallos'],
        'aciertos_letra' => $_SESSION['aciertos'],
        'letras_jugadas' => $letrasJugadas,
        'categoria' => $_SESSION['categoria'],
        'estado_juego' => $estadoJuego,
        'palabra_secreta' => $estadoJuego != 'continuar' ? $palabraSecreta : null,
        'score_final' => $puntuacion
    ];
}

// Función para resolver la palabra completa
function resolverPalabra($intento) {
    // Verificar que el juego esté activo
    if (!isset($_SESSION['juego_activo']) || !$_SESSION['juego_activo']) {
        return ['estado' => 'error', 'mensaje' => 'El juego no está activo'];
    }
    
    $palabraSecreta = $_SESSION['palabra_secreta'];
    $intento = strtolower(trim($intento));
    
    // Verificar si el intento es correcto
    $palabraAcertada = ($intento == $palabraSecreta);
    
    // Actualizar el progreso si se acertó
    if ($palabraAcertada) {
        $_SESSION['progreso'] = $palabraSecreta;
    }
    
    // Calcular la puntuación
    $puntuacion = calcularPuntuacion($_SESSION['aciertos'], $_SESSION['fallos'], $palabraAcertada);
    
    // Finalizar el juego
    $_SESSION['juego_activo'] = false;
    
    // Determinar el estado del juego
    $estadoJuego = $palabraAcertada ? 'ganada' : 'perdida';
    
    return [
        'estado' => 'ok',
        'progreso' => $_SESSION['progreso'],
        'fallos_letra' => $palabraAcertada ? $_SESSION['fallos'] : $_SESSION['fallos'] + 1,
        'aciertos_letra' => $palabraAcertada ? strlen($palabraSecreta) : $_SESSION['aciertos'],
        'letras_jugadas' => $_SESSION['letras_jugadas'],
        'categoria' => $_SESSION['categoria'],
        'estado_juego' => $estadoJuego,
        'palabra_secreta' => $palabraSecreta,
        'score_final' => $puntuacion,
        'mensaje' => $palabraAcertada ? '¡Palabra acertada!' : 'Intento fallido.'
    ];
}

// Función para terminar la partida
function terminarPartida() {
    // Simplemente desactivar el juego
    if (isset($_SESSION['juego_activo'])) {
        $_SESSION['juego_activo'] = false;
    }
    
    return [
        'estado' => 'ok',
        'mensaje' => 'Partida terminada'
    ];
}

// Procesar la acción solicitada
switch ($accion) {
    case 'iniciar_partida':
        $categoria = $_POST['categoria'] ?? '';
        echo json_encode(iniciarPartida($categoria));
        break;
        
    case 'jugar_letra':
        $letra = $_POST['letra'] ?? '';
        echo json_encode(jugarLetra($letra));
        break;
        
    case 'resolver_palabra':
        $intento = $_POST['intento'] ?? '';
        echo json_encode(resolverPalabra($intento));
        break;
        
    case 'terminar_partida':
        echo json_encode(terminarPartida());
        break;
        
    default:
        echo json_encode(['estado' => 'error', 'mensaje' => 'Acción no válida']);
        break;
}
?>