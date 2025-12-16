<?php
include 'conexion.php';
check_login(); // Asegura que solo usuarios logeados accedan

// Obtener categorías para el SELECT
$sql_categorias = "SELECT id, nombre FROM categorias ORDER BY nombre";
$res_categorias = $conexion->query($sql_categorias);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>El Ahorcado - Jugando</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="juego-page">
    <div class="header">
        <h1>🎮 EL AHORCADO</h1>
        <nav>
            <a href="perfil.php">👤 Perfil</a>
            <?php if ($_SESSION['usuario_rol'] == 'admin'): ?>
                <a href="administracion.php">⚙️ Admin</a>
            <?php endif; ?>
            <a href="logout.php">🚪 Salir</a>
        </nav>
    </div>

    <div class="game-container">
        
        <div class="game-menu" id="game-menu">
            <h2>Iniciar Nueva Partida</h2>
            <div class="form-group">
                <label for="categoria-select">Seleccionar Categoría:</label>
                <select id="categoria-select" name="categoria" required>
                    <option value="">-- Elija una categoría --</option>
                    <?php while ($cat = $res_categorias->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo $cat['nombre']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button id="btn-iniciar" class="btn-start">Comenzar Partida</button>
        </div>

        <div class="game-board hidden" id="game-board">
            <div class="left-panel">
                <div class="ahorcado-drawing">
                    <pre id="ahorcado-figure">
   
   +---+
   |   |
       |
       |
       |
       |
  =========
                    </pre>
                </div>
                <p>Categoría: <span id="categoria-nombre"></span></p>
                <p>Aciertos: <span id="aciertos-letras">0</span></p>
                <p>Errores: <span id="errores-letras">0</span> / 6</p>
                <button id="btn-terminar" class="btn-end">Terminar Partida</button>
            </div>

            <div class="right-panel">
                <h2 id="palabra-progreso" class="palabra-secreta">_ _ _ _ _</h2>
                
                <div id="teclado-letras" class="teclado-letras">
                    </div>
                
                <div class="resolver-container" id="resolver-container">
                    <h3>¿Te la sabes? ¡Resuelve!</h3>
                    <input type="text" id="intento-palabra" placeholder="Escribe la palabra completa" maxlength="50" class="input-resolver">
                    <button id="btn-resolver" class="btn-resolver">Adivinar Palabra</button>
                    <p class="nota-resolver">Nota: Si fallas, la partida termina como perdida.</p>
                </div>
                <div id="resultado-partida" class="hidden">
                    <h3 id="mensaje-resultado"></h3>
                    <p>La palabra era: <span id="palabra-final"></span></p>
                    <p>Score obtenido: <span id="score-final"></span></p>
                    <button class="btn-start" onclick="location.reload()">Jugar de Nuevo</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    const MAX_FALLOS = 6;
    let estadoJuego = {
        progreso: '',
        fallos: 0,
        letrasJugadas: [],
    };

    // --- Dibujo del Ahorcado (6 estados) ---
    const AHORCADO_ESTADOS = [
        `
 +---+
     |
     |
     |
     |
     |
 =========`,
        `
 +---+
 |   |
     |
     |
     |
     |
 =========`,
        `
 +---+
 |   |
 O   |
     |
     |
     |
 =========`,
        `
 +---+
 |   |
 O   |
 |   |
     |
     |
 =========`,
        `
 +---+
 |   |
 O   |
/|\\  |
     |
     |
=========`,
        `
 +---+
 |   |
 O   |
/|\\  |
/ \\  |    
     |
=========`,
 `
 +---+
 |   |
 x   |
/|\\  |
/ \\  |    
     |
=========`

    ];

    function actualizarAhorcado(fallos) {
        $('#ahorcado-figure').text(AHORCADO_ESTADOS[Math.min(fallos, MAX_FALLOS)]);
    }
    function finalizarJuego(data) {
    const mensaje = data.estado_juego === 'ganada' ? 
                    '🎉 ¡Felicidades, has ganado!' : 
                    '😔 ¡Ahorcado! Has perdido.';
    
    $('#mensaje-resultado').text(mensaje);
    $('#palabra-final').text(data.palabra_secreta);
    $('#score-final').text(data.score_final);

    $('#resultado-partida').removeClass('hidden');
    $('#teclado-letras').addClass('hidden');
    $('#btn-terminar').prop('disabled', true).addClass('hidden');
    
    // OCULTAR NUEVOS ELEMENTOS AL FINALIZAR (Añade esta línea)
    $('#resolver-container').addClass('hidden'); 
    
    // Deshabilitar todas las teclas
    $('.tecla').prop('disabled', true);
}

    function generarTeclado() {
        const letras = 'abcdefghijklmnopqrstuvwxyz';
        let html = '';
        for (let i = 0; i < letras.length; i++) {
            const letra = letras[i];
            html += `<button class="tecla" data-letra="${letra}" id="tecla-${letra}">${letra}</button>`;
        }
        $('#teclado-letras').html(html);
    }

function actualizarInterfaz(data) {
    estadoJuego.progreso = data.progreso;
    estadoJuego.fallos = data.fallos_letra;
    estadoJuego.letrasJugadas = data.letras_jugadas;

    $('#palabra-progreso').text(data.progreso.split('').join(' '));
    $('#aciertos-letras').text(data.aciertos_letra);
    $('#errores-letras').text(data.fallos_letra);
    

    actualizarAhorcado(data.fallos_letra);

    // Actualizar el estado del teclado
    $('.tecla').removeClass('acertada fallada').prop('disabled', false);
    
    const letrasJugadas = data.letras_jugadas || [];

    letrasJugadas.forEach(letra => {
        const tecla = $(`#tecla-${letra}`);
        tecla.prop('disabled', true);
        if (data.progreso.includes(letra)) {
            tecla.addClass('acertada');
        } else {
            tecla.addClass('fallada');
        }
    });

    if (data.estado_juego !== 'continuar') {
        finalizarJuego(data);
    }
}

    function finalizarJuego(data) {
        const mensaje = data.estado_juego === 'ganada' ? 
                        '🎉 ¡Felicidades, has ganado!' : 
                        '😔 ¡Ahorcado! Has perdido.';
        
        $('#mensaje-resultado').text(mensaje);
        $('#palabra-final').text(data.palabra_secreta);
        $('#score-final').text(data.score_final);

        $('#resultado-partida').removeClass('hidden');
        $('#teclado-letras').addClass('hidden');
        $('#btn-terminar').prop('disabled', true).addClass('hidden');
        
        // Deshabilitar todas las teclas
        $('.tecla').prop('disabled', true);
    }

    // --- Eventos ---
    $(document).ready(function() {
        generarTeclado();
        $('#game-board').hide(); // Ocultar el tablero al inicio

        // 1. Iniciar Partida 
        $('#btn-iniciar').on('click', function() {
            const categoriaId = $('#categoria-select').val();
            const $this = $(this);
            
            if (!categoriaId) {
                alert('Por favor, selecciona una categoría.');
                return;
            }

            // Deshabilitar botón temporalmente
            $this.prop('disabled', true).text('Iniciando...'); 

            $.post('logica_ajax.php', { accion: 'iniciar_partida', categoria_id: categoriaId }, function(data) {
                
                if (data.estado === 'ok') {
                    $('#game-menu').hide();
                    $('#game-board').removeClass('hidden').show();
                    $('#categoria-nombre').text(data.categoria);
                    $('#btn-terminar').prop('disabled', false).removeClass('hidden');
                    $('#teclado-letras').removeClass('hidden');
                    $('#resultado-partida').addClass('hidden');
                    
                    actualizarInterfaz(data);
                    console.log('Partida iniciada. Palabra secreta tiene longitud:', data.longitud);
                    
                } else {
                    // Si el PHP devuelve un error (ej. No hay palabras)
                    alert('Error al iniciar partida: ' + (data.mensaje || 'Respuesta del servidor no válida.'));
                    console.error('Error del servidor:', data.mensaje);
                }
            }, 'json')
            .fail(function(jqXHR, textStatus, errorThrown) {
                // ESTO CAPTURA ERRORES DE RED O DEL SERVIDOR (404, 500, etc.)
                let errorMsg = `[AJAX ERROR] Error de red/servidor. Estado: ${textStatus}. `;
                if (jqXHR.status === 404) {
                    errorMsg += 'El archivo logica_ajax.php no fue encontrado. Revisa la ruta.';
                } else if (jqXHR.status === 500) {
                    errorMsg += 'Hubo un error fatal de PHP (código 500). Revisa el log de errores de tu servidor web (XAMPP/WAMP).';
                } else {
                    errorMsg += `Detalles: ${errorThrown}`;
                }
                alert(errorMsg);
                console.error('AJAX Fallido:', jqXHR.responseText);
            })
            .always(function() {
                // Re-habilitar el botón siempre
                $this.prop('disabled', false).text('Comenzar Partida');
            });
        });

        // 2. Jugar Letra (Delegación de evento para las teclas)
        $('#teclado-letras').on('click', '.tecla', function() {
            const letra = $(this).data('letra');
            $(this).prop('disabled', true);
            
            $.post('logica_ajax.php', { accion: 'jugar_letra', letra: letra }, function(data) {
                if (data.estado === 'ok' || data.estado === 'repetida') {
                    actualizarInterfaz(data);
                    
                    if (data.estado === 'repetida') {
                        // Re-habilitamos la tecla si se repite, aunque la lógica PHP ya la maneja para no contar error
                        $(`#tecla-${letra}`).prop('disabled', false); 
                        console.log(data.mensaje);
                    }
                } else {
                    alert('Error: ' + data.mensaje);
                }
            }, 'json');
        });

       // 3. Terminar Partida (Resolver / Rendirse)
        $('#btn-terminar').on('click', function() {
             if (confirm("¿Estás seguro que deseas terminar la partida y rendirte? Perderás 5 puntos por palabra fallada.")) {
                 $.post('logica_ajax.php', { accion: 'terminar_partida' }, function(data) {
                     if (data.estado === 'ok') {
                         finalizarJuego(data);
                         alert(data.mensaje);
                     } else {
                         alert('Error al terminar partida: ' + data.mensaje);
                     }
                 }, 'json');
             }
        });
        
        // 4. Intentar Resolver la Palabra Completa (NUEVO)
        $('#btn-resolver').on('click', function() {
            const intento = $('#intento-palabra').val().trim().toLowerCase();
            if (intento.length === 0) {
                alert('Por favor, escribe tu intento de palabra.');
                return;
            }

            if (!confirm(`¿Estás seguro de que quieres intentar resolver la palabra con "${intento}"? La partida terminará inmediatamente.`)) {
                return;
            }

            // Deshabilitar el botón y el campo mientras se espera la respuesta
            $(this).prop('disabled', true).text('Comprobando...');
            $('#intento-palabra').prop('disabled', true);
            
            $.post('logica_ajax.php', { accion: 'resolver_palabra', intento: intento }, function(data) {
                if (data.estado === 'ok') {
                    // La lógica para mostrar el resultado final ya está en finalizarJuego
                    actualizarInterfaz(data);
                } else {
                    alert('Error: ' + (data.mensaje || 'Respuesta del servidor no válida.'));
                    // Si el error no termina el juego (ej. palabra muy corta), re-habilitamos
                    if (data.estado_juego === 'continuar' || !data.estado_juego) {
                        $('#btn-resolver').prop('disabled', false).text('Adivinar Palabra');
                        $('#intento-palabra').prop('disabled', false);
                    }
                }
            }, 'json')
            .always(function() {
                // Si la partida terminó (ganada o perdida), no re-habilitamos
                if ($('#resultado-partida').is(':hidden')) { 
                    $('#btn-resolver').prop('disabled', false).text('Adivinar Palabra');
                    $('#intento-palabra').prop('disabled', false);
                }
            });
        });

    }); // Fin de $(document).ready
</script>