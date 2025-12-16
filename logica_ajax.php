<?php
// === CORRECCIÓN CLAVE PARA EL ERROR DE PARSERERROR/SYNTAXERROR ===
// Evita que PHP imprima Warnings o Notices que rompen la respuesta JSON.
error_reporting(0);
ini_set('display_errors', 0);
// =================================================================
include 'conexion.php';

// Asegúrate de que el usuario esté logeado para cualquier acción
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

$accion = $_POST['accion'] ?? '';
$usuario_id = $_SESSION['usuario_id'];
$respuesta = ['estado' => 'error', 'mensaje' => 'Acción no válida'];

// Para las acciones de administración, se puede necesitar la comprobación de rol
$es_admin = isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] == 'admin';

switch ($accion) {
    case 'iniciar_partida':
        // Si hay una partida activa de la sesión anterior, la terminamos como fallida.
        if (isset($_SESSION['partida_activa']) && $_SESSION['partida_activa']) {
            $aciertos = $_SESSION['aciertos_letra'] ?? 0;
            $fallos = $_SESSION['fallos_letra'] ?? 0;
            // Aquí usamos 'false' para indicar que no fue acertada al terminar de forma anticipada
            $score = calcular_puntuacion($aciertos, $fallos, false);
            // Se asume que $conexion está disponible desde 'conexion.php'
            $conexion->query("UPDATE partidas SET palabra_acertada = 0, score_obtenido = $score, terminada = 1 WHERE id = '{$_SESSION['partida_id']}' AND terminada = 0");
            $conexion->query("UPDATE usuarios SET puntuacion = puntuacion + $score WHERE id = '$usuario_id'");
        }

        $categoria_id = $conexion->real_escape_string($_POST['categoria_id']);

        // 1. Seleccionar palabra aleatoria
        $sql_palabra = "SELECT id, palabra FROM palabras WHERE categoria_id = '$categoria_id' ORDER BY RAND() LIMIT 1";
        $res_palabra = $conexion->query($sql_palabra);

        if ($res_palabra->num_rows > 0) {
            $palabra_data = $res_palabra->fetch_assoc();
            $palabra_id = $palabra_data['id'];
            $palabra_secreta = strtolower($palabra_data['palabra']);
            // Reemplazar espacios por un carácter para el progreso (ej. un guion bajo para mantener la longitud original visible)
            $palabra_limpia_sin_espacios = str_replace(' ', '', $palabra_secreta);
            $progreso_inicial = '';
            
            // Inicializar el progreso, respetando los espacios si existen
            for ($i = 0; $i < strlen($palabra_secreta); $i++) {
                $progreso_inicial .= ($palabra_secreta[$i] == ' ') ? ' ' : '_';
            }
            
            // 2. Iniciar nueva partida en BD
            // Añadir 'terminada=0' para asegurar que es una partida en curso
            $conexion->query("INSERT INTO partidas (usuario_id, palabra_id, fecha_inicio, terminada) VALUES ('$usuario_id', '$palabra_id', NOW(), 0)");
            $partida_id = $conexion->insert_id;

            // 3. Inicializar variables de sesión para el juego
            $_SESSION['partida_activa'] = true;
            $_SESSION['partida_id'] = $partida_id;
            $_SESSION['palabra_secreta'] = $palabra_secreta; // La palabra CON espacios
            $_SESSION['palabra_comparacion'] = $palabra_limpia_sin_espacios; // La palabra SIN espacios para la comprobación final
            $_SESSION['letras_jugadas'] = [];
            $_SESSION['progreso_palabra'] = $progreso_inicial; // Progreso CON espacios
            $_SESSION['aciertos_letra'] = 0; 
            $_SESSION['fallos_letra'] = 0;  
            $_SESSION['ronda_actual'] = 1;

            // 4. Obtener nombre de la categoría
            $sql_cat = "SELECT nombre FROM categorias WHERE id = '$categoria_id'";
            $res_cat = $conexion->query($sql_cat);
            $categoria_nombre = $res_cat->fetch_assoc()['nombre'] ?? 'Desconocida';

            $respuesta = [
                'estado' => 'ok',
                'progreso' => $_SESSION['progreso_palabra'],
                'longitud' => strlen($palabra_secreta),
                'categoria' => $categoria_nombre,
                'errores' => 0,
                'aciertos_letra' => 0,
                'fallos_letra' => 0,  
                'estado_juego' => 'continuar',
                'letras_jugadas' => $_SESSION['letras_jugadas']
            ];
        } else {
            $respuesta['mensaje'] = 'No hay palabras en esta categoría.';
        }
        break;

    case 'jugar_letra':
        if (!isset($_SESSION['partida_activa']) || !$_SESSION['partida_activa']) {
            $respuesta['mensaje'] = 'El juego no está iniciado. Inicie una partida.'; 
            break;
        }

        $letra = strtolower(trim($_POST['letra'] ?? ''));

        if (strlen($letra) != 1 || !ctype_alpha($letra)) {
            $respuesta['mensaje'] = 'Debe ingresar una sola letra válida.';
            break;
        }

        // 1. Validar si ya fue jugada
        if (in_array($letra, $_SESSION['letras_jugadas'])) {
            $respuesta = [
                'estado' => 'repetida',
                'mensaje' => "La letra '$letra' ya fue jugada.",
                'progreso' => $_SESSION['progreso_palabra'],
                'fallos_letra' => $_SESSION['fallos_letra']
            ];
            break;
        }

        $_SESSION['letras_jugadas'][] = $letra;
        $palabra_secreta = strtolower($_SESSION['palabra_secreta']);
        $progreso = $_SESSION['progreso_palabra'];
        $acierto = false;
        $nueva_progreso = $progreso;
        $letras_acertadas_en_turno = 0;

        // 2. Verificar si la letra está en la palabra y actualizar progreso
        for ($i = 0; $i < strlen($palabra_secreta); $i++) {
            if ($palabra_secreta[$i] == $letra) {
                // Solo se actualiza si es un guion bajo, aunque en este caso solo debería haber '_' o ' '
                if ($nueva_progreso[$i] == '_') { 
                    $nueva_progreso[$i] = $letra;
                    $letras_acertadas_en_turno++;
                }
                $acierto = true;
            }
        }

        // 3. Actualizar contadores y BD
        if ($acierto) {
            $_SESSION['progreso_palabra'] = $nueva_progreso;
            $_SESSION['aciertos_letra'] += $letras_acertadas_en_turno;
            // Solo sumar al contador de aciertos de la BD si realmente se reveló alguna letra.
            if ($letras_acertadas_en_turno > 0) {
                 $conexion->query("UPDATE partidas SET aciertos = aciertos + $letras_acertadas_en_turno WHERE id = '{$_SESSION['partida_id']}'");
            }
        } else {
            $_SESSION['fallos_letra']++;
            $conexion->query("UPDATE partidas SET fallos = fallos + 1 WHERE id = '{$_SESSION['partida_id']}'");
        }

        // 4. Determinar estado del juego (ganado/perdido/continuar)
        $estado_juego = 'continuar';
        // Para la comprobación, eliminamos los espacios del progreso actual para compararlo con la palabra limpia
        $progreso_sin_espacios = str_replace(' ', '', $nueva_progreso); 
        
        if ($progreso_sin_espacios == $_SESSION['palabra_comparacion']) {
            $estado_juego = 'ganada';
            $palabra_acertada = 1;
        } elseif ($_SESSION['fallos_letra'] >= 6) {
            $estado_juego = 'perdida';
            $palabra_acertada = 0;
        }

        // 5. Gestión de Ronda (aunque 20 rondas es mucho, mantengo tu lógica original)
        $_SESSION['ronda_actual']++;
        if ($_SESSION['ronda_actual'] > 20 && $estado_juego == 'continuar') { 
            $estado_juego = 'perdida';
        }

        // 6. Finalizar partida si es necesario
        if ($estado_juego != 'continuar') {
            $palabra_acertada = ($estado_juego == 'ganada');
            $score = calcular_puntuacion($_SESSION['aciertos_letra'], $_SESSION['fallos_letra'], $palabra_acertada);

            // Actualizar partida y puntuación final del usuario
            $conexion->query("UPDATE partidas SET palabra_acertada = " . ($palabra_acertada ? 1 : 0) . ", score_obtenido = $score, terminada = 1 WHERE id = '{$_SESSION['partida_id']}'");
            $conexion->query("UPDATE usuarios SET puntuacion = puntuacion + $score WHERE id = '$usuario_id'");

            $_SESSION['partida_activa'] = false; // Desactiva el juego
        }

        $respuesta = [
            'estado' => 'ok',
            'progreso' => $_SESSION['progreso_palabra'],
            'aciertos_letra' => $_SESSION['aciertos_letra'],
            'fallos_letra' => $_SESSION['fallos_letra'],
            'letras_jugadas' => $_SESSION['letras_jugadas'],
            'estado_juego' => $estado_juego,
            'palabra_secreta' => ($estado_juego != 'continuar') ? $palabra_secreta : null, // Revelar solo al terminar
            'score_final' => $score ?? null,
            'ronda' => $_SESSION['ronda_actual']
        ];
        break;

    case 'terminar_partida': // Botón de resolver o rendirse
        if (!isset($_SESSION['partida_activa']) || !$_SESSION['partida_activa']) {
            $respuesta['mensaje'] = 'El juego no está activo.';
            break;
        }

        $palabra_secreta = $_SESSION['palabra_secreta'];
        $score = calcular_puntuacion($_SESSION['aciertos_letra'], $_SESSION['fallos_letra'], false); // Palabra fallada

        // Finalizar partida
        $conexion->query("UPDATE partidas SET palabra_acertada = 0, score_obtenido = $score, terminada = 1 WHERE id = '{$_SESSION['partida_id']}'");
        $conexion->query("UPDATE usuarios SET puntuacion = puntuacion + $score WHERE id = '$usuario_id'");

        $_SESSION['partida_activa'] = false;

        $respuesta = [
            'estado' => 'ok',
            'estado_juego' => 'perdida',
            'mensaje' => 'Partida terminada. La palabra era: ' . $palabra_secreta,
            'palabra_secreta' => $palabra_secreta,
            'score_final' => $score
        ];
        break;
        case 'resolver_palabra': // NUEVO: Resolver palabra completa
        if (!isset($_SESSION['partida_activa']) || !$_SESSION['partida_activa']) {
            $respuesta['mensaje'] = 'El juego no está iniciado. Inicie una partida.'; 
            break;
        }

        $intento = strtolower(trim($_POST['intento'] ?? ''));
        $palabra_secreta = strtolower($_SESSION['palabra_secreta']);
        
        // La palabra de comparación es sin espacios, así que limpiamos el intento
        $intento_limpio = str_replace(' ', '', $intento);
        $palabra_comparacion = $_SESSION['palabra_comparacion']; // Ya está sin espacios
        
        $palabra_acertada = false;
        $estado_juego = 'perdida';
        
        if ($intento_limpio === $palabra_comparacion) {
            $palabra_acertada = true;
            $estado_juego = 'ganada';
            // Al ganar de golpe, forzamos el progreso a mostrar la palabra completa
            $_SESSION['progreso_palabra'] = $palabra_secreta; 
            // Esto solo es para asegurar el progreso y el score final.
            $aciertos_finales = strlen($palabra_comparacion); 
            $fallos_actuales = $_SESSION['fallos_letra'];
        } else {
            $aciertos_finales = $_SESSION['aciertos_letra'];
            // Sumamos un fallo por el intento fallido
            $_SESSION['fallos_letra']++; 
            $fallos_actuales = $_SESSION['fallos_letra'];
            $palabra_acertada = false;
            
        }

        // 1. Calcular el Score y finalizar la partida
        $score = calcular_puntuacion($aciertos_finales, $fallos_actuales, $palabra_acertada);

        // 2. Actualizar partida y puntuación final del usuario
        $conexion->query("UPDATE partidas SET palabra_acertada = " . ($palabra_acertada ? 1 : 0) . ", score_obtenido = $score, terminada = 1 WHERE id = '{$_SESSION['partida_id']}'");
        $conexion->query("UPDATE usuarios SET puntuacion = puntuacion + $score WHERE id = '$usuario_id'");

        $_SESSION['partida_activa'] = false; // Desactiva el juego

        $respuesta = [
            'estado' => 'ok',
            'progreso' => $_SESSION['progreso_palabra'], // Muestra la palabra completa (o el progreso hasta ahora)
            'aciertos_letra' => $aciertos_finales,
            'fallos_letra' => $fallos_actuales,
            'letras_jugadas' => $_SESSION['letras_jugadas'],
            'estado_juego' => $estado_juego,
            'palabra_secreta' => $palabra_secreta, 
            'score_final' => $score,
            'mensaje' => ($palabra_acertada ? '¡Palabra acertada!' : 'Intento fallido.')
        ];
        break;
    // ===============================
    // Lógica del Perfil (perfil.php)
    // ===============================

   case 'datos_usuario': // Ver partidas jugadas y puntuación 

        // 1. Obtener datos básicos del usuario
        $sql = "SELECT usuario, rol FROM usuarios WHERE id = '$usuario_id'";
        $res = $conexion->query($sql);
        $usuario_data = $res->fetch_assoc();
        
        // 2. CALCULAR PUNTUACIÓN REAL (Sincronización fuerte)
        $sql_score_total = "SELECT SUM(score_obtenido) AS puntuacion_real 
                            FROM partidas 
                            WHERE usuario_id = '$usuario_id' AND terminada = 1";
        $res_score = $conexion->query($sql_score_total);
        // Usamos ?? 0 para evitar errores si el SUM devuelve NULL
        $puntuacion_real = $res_score->fetch_assoc()['puntuacion_real'] ?? 0;

        // Opcional pero recomendado: Actualizar la columna 'puntuacion' del usuario con el valor real
        // Esto resuelve la desincronización si se borran partidas.
        $conexion->query("UPDATE usuarios SET puntuacion = $puntuacion_real WHERE id = '$usuario_id'");

        // 3. Obtener Historial de Partidas
        $sql_partidas = "SELECT 
                            p.id, 
                            c.nombre AS categoria, 
                            pa.palabra, 
                            p.palabra_acertada, 
                            p.aciertos, 
                            p.fallos, 
                            p.score_obtenido, 
                            p.fecha_inicio 
                         FROM partidas p 
                         JOIN palabras pa ON p.palabra_id = pa.id
                         JOIN categorias c ON pa.categoria_id = c.id
                         WHERE p.usuario_id = '$usuario_id' AND p.terminada = 1 
                         ORDER BY p.fecha_inicio DESC";
        $res_partidas = $conexion->query($sql_partidas);
        $partidas = [];
        // Debe haber un while para recorrer los resultados
        while ($fila = $res_partidas->fetch_assoc()) {
            $partidas[] = $fila;
        }

        // 4. Devolver la respuesta al frontend (perfil.php)
        $respuesta = [
            'estado' => 'ok',
            'usuario' => $usuario_data['usuario'],
            // Usamos la puntuación CALCULADA y aseguramos que es un entero
            'puntuacion_total' => (int)$puntuacion_real,
            'partidas_jugadas' => $partidas
        ];
        break;

    case 'cambiar_contraseña': // 
        $nueva_pass = $conexion->real_escape_string($_POST['nueva_contraseña']);
        $confirm_pass = $conexion->real_escape_string($_POST['confirmar_contraseña']);

        if (empty($nueva_pass) || $nueva_pass !== $confirm_pass) {
            $respuesta['mensaje'] = 'Las contraseñas no coinciden o están vacías.';
            break;
        }
        // NOTA: En un proyecto real, DEBES usar password_hash() para almacenar contraseñas.
        $conexion->query("UPDATE usuarios SET contraseña = '$nueva_pass' WHERE id = '$usuario_id'");
        $respuesta = ['estado' => 'ok', 'mensaje' => 'Contraseña actualizada con éxito.'];
        break;

    // ===============================
    // Lógica de Administración (administracion.php)
    // ===============================

    // --- Gestión de Usuarios (Se mantiene sin cambios) ---
    case 'obtener_usuarios_admin': 
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        // Se podría añadir filtro de búsqueda aquí
        $sql = "SELECT id, usuario, puntuacion, rol FROM usuarios ORDER BY puntuacion DESC";
        $res = $conexion->query($sql);
        $usuarios = [];
        while ($fila = $res->fetch_assoc()) {
            $usuarios[] = $fila;
        }
        $respuesta = ['estado' => 'ok', 'usuarios' => $usuarios];
        break;

    case 'actualizar_usuario': 
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $target_id = $conexion->real_escape_string($_POST['id']);
        $puntuacion = (int)$_POST['puntuacion'];
        $rol = $conexion->real_escape_string($_POST['rol']);
        $sql = "UPDATE usuarios SET puntuacion = $puntuacion, rol = '$rol' WHERE id = '$target_id'";
        $conexion->query($sql);
        $respuesta = ['estado' => 'ok', 'mensaje' => 'Usuario actualizado.'];
        break;

    case 'eliminar_usuario':
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $target_id = $conexion->real_escape_string($_POST['id']);
        // Primero eliminar partidas asociadas
        $conexion->query("DELETE FROM partidas WHERE usuario_id = '$target_id'");
        $conexion->query("DELETE FROM usuarios WHERE id = '$target_id'");
        $respuesta = ['estado' => 'ok', 'mensaje' => 'Usuario eliminado.'];
        break;
    
    // --- NUEVAS ACCIONES PARA GESTIÓN DE CONTENIDO ---

    case 'obtener_categorias_admin': // NUEVO: Para popular el select del filtro y el formulario de añadir palabra
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $sql = "SELECT id, nombre FROM categorias ORDER BY nombre ASC";
        $res = $conexion->query($sql);
        $categorias = [];
        while ($fila = $res->fetch_assoc()) {
            $categorias[] = $fila;
        }
        $respuesta = ['estado' => 'ok', 'categorias' => $categorias];
        break;

    case 'agregar_categoria': // NUEVO: Añadir una nueva categoría
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $nombre_categoria = $conexion->real_escape_string(trim($_POST['nombre'] ?? ''));

        if (empty($nombre_categoria)) {
             $respuesta = ['estado' => 'error', 'mensaje' => 'El nombre de la categoría no puede estar vacío.'];
             break;
        }

        // Verificar si la categoría ya existe
        $sql_check = "SELECT id FROM categorias WHERE nombre = '$nombre_categoria'";
        $res_check = $conexion->query($sql_check);
        if ($res_check->num_rows > 0) {
            $respuesta = ['estado' => 'error', 'mensaje' => 'La categoría ya existe.'];
            break;
        }

        $sql = "INSERT INTO categorias (nombre) VALUES ('$nombre_categoria')";
        if ($conexion->query($sql)) {
            $respuesta = ['estado' => 'ok', 'mensaje' => "Categoría '{$nombre_categoria}' agregada con éxito."];
        } else {
            $respuesta = ['estado' => 'error', 'mensaje' => 'Error al agregar categoría: ' . $conexion->error];
        }
        break;
// --- Eliminar Categoría ---
    case 'eliminar_categoria':
        if (!$es_admin) { 
            $respuesta = ['estado' => 'error', 'mensaje' => 'Acceso denegado.']; 
            break; 
        }
        $categoria_id = $conexion->real_escape_string($_POST['id']);

        // 1. Verificar si hay palabras asociadas a esta categoría
        $sql_check = "SELECT COUNT(*) AS total FROM palabras WHERE categoria_id = '$categoria_id'";
        $res_check = $conexion->query($sql_check);
        $total_palabras = $res_check->fetch_assoc()['total'];

        if ($total_palabras > 0) {
            $respuesta = [
                'estado' => 'error', 
                'mensaje' => "No se puede eliminar la categoría. Primero debes eliminar las $total_palabras palabras asociadas a ella."
            ];
            break;
        }

        // 2. Eliminar la categoría
        $sql = "DELETE FROM categorias WHERE id = '$categoria_id'";
        if ($conexion->query($sql)) {
            $respuesta = ['estado' => 'ok', 'mensaje' => 'Categoría eliminada con éxito.'];
        } else {
            $respuesta = ['estado' => 'error', 'mensaje' => 'Error al eliminar categoría: ' . $conexion->error];
        }
        break;
    case 'agregar_palabra': // Agregar palabras
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $palabra = $conexion->real_escape_string(trim($_POST['palabra'] ?? ''));
        $categoria_id = $conexion->real_escape_string($_POST['categoria_id'] ?? '');

        if (empty($palabra) || empty($categoria_id) || !is_numeric($categoria_id)) {
             $respuesta = ['estado' => 'error', 'mensaje' => 'Datos incompletos o inválidos para agregar palabra.'];
             break;
        }

        $sql = "INSERT INTO palabras (palabra, categoria_id) VALUES ('$palabra', '$categoria_id')";
        if ($conexion->query($sql)) {
            $respuesta = ['estado' => 'ok', 'mensaje' => 'Palabra agregada con éxito.'];
        } else {
            $respuesta = ['estado' => 'error', 'mensaje' => 'Error al agregar palabra: ' . $conexion->error];
        }
        break;

    case 'obtener_palabras_admin':
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }

        // Implementación de Filtrado por Categoría
        $categoria_id_filtro = $_POST['categoria_id'] ?? '';
        $condicion_where = "";
        
        // Si se recibe un ID de categoría válido (no vacío, numérico, y no '0' que puede representar 'Todas')
        if (!empty($categoria_id_filtro) && is_numeric($categoria_id_filtro) && $categoria_id_filtro != '0') {
            $categoria_id_filtro = $conexion->real_escape_string($categoria_id_filtro);
            $condicion_where = " WHERE p.categoria_id = '$categoria_id_filtro' ";
        }

        // Consulta SQL con el filtro
        $sql_listado = "SELECT 
                            p.id, 
                            p.palabra, 
                            c.nombre AS categoria_nombre 
                        FROM 
                            palabras p 
                        JOIN 
                            categorias c 
                        ON 
                            p.categoria_id = c.id 
                        $condicion_where
                        ORDER BY 
                            p.id DESC";
                            
        $resultado = $conexion->query($sql_listado);

        $palabras = [];
        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $palabras[] = $fila;
            }
            $respuesta = [
                'estado' => 'ok', 
                'palabras' => $palabras,
                'mensaje' => 'Lista de palabras cargada con éxito.'
            ];
        } else {
            $respuesta = [
                'estado' => 'error', 
                'palabras' => [],
                'mensaje' => 'Error al cargar palabras: ' . $conexion->error
            ];
        }
        break;
        
    case 'eliminar_palabra':
        if (!$es_admin) { $respuesta['mensaje'] = 'Acceso denegado.'; break; }
        $palabra_id = $conexion->real_escape_string($_POST['id']);
        // NOTA IMPORTANTE: Para eliminar palabras, la columna 'palabra_id' en la tabla 'partidas' debe permitir NULL o
        // la restricción FOREIGN KEY debe ser ON DELETE CASCADE. Si hay error, revisa ahorcado.sql.
        // Por seguridad, la borramos directamente:
        $conexion->query("DELETE FROM palabras WHERE id = '$palabra_id'");
        $respuesta = ['estado' => 'ok', 'mensaje' => 'Palabra eliminada.'];
        break;
}

echo json_encode($respuesta);
?>