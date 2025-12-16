<?php
include 'conexion.php';
check_login();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>El Ahorcado - Perfil</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body class="perfil-page">
    <div class="header">
        <h1>👤 Perfil de Usuario</h1>
        <nav>
            <a href="juego.php">🎮 Juego</a>
            <a href="logout.php">🚪 Salir</a>
        </nav>
    </div>

    <div class="profile-container">
        
        <h2>Bienvenido, <span id="nombre-usuario">...</span> (Puntuación Total: <span id="puntuacion-total">0</span>)</h2>
        
        <div class="profile-sections">
            
            <div class="section-box">
                <h3>🔒 Cambiar Contraseña</h3>
                <form id="form-cambiar-password">
                    <div class="form-group">
                        <label for="nueva-pass">Nueva Contraseña:</label>
                        <input type="password" id="nueva-pass" required>
                    </div>
                    <div class="form-group">
                        <label for="confirmar-pass">Confirmar Contraseña:</label>
                        <input type="password" id="confirmar-pass" required>
                    </div>
                    <button type="submit" class="btn-primary">Actualizar Contraseña</button>
                    <p id="msg-password" class="msg-alert hidden"></p>
                </form>
            </div>
            
            <div class="section-box full-width">
                <h3>📜 Historial de Partidas Jugadas</h3>
                <div id="historial-partidas">
                    </div>
            </div>
            
        </div>
        
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // --- Funciones de Carga de Datos ---
        function cargarDatosPerfil() {
            $.post('logica_ajax.php', { accion: 'datos_usuario' }, function(data) {
                if (data.estado === 'ok') {
                    $('#nombre-usuario').text(data.usuario);
                    $('#puntuacion-total').text(data.puntuacion_total);
                    
                    let html = '<table><thead><tr><th>ID Partida</th><th>Categoría</th><th>Palabra</th><th>Resultado</th><th>Aciertos Letra</th><th>Fallos Letra</th><th>Score Obtenido</th></tr></thead><tbody>';
                    
                    if (data.partidas_jugadas.length === 0) {
                        html += '<tr><td colspan="7">Aún no has jugado ninguna partida.</td></tr>';
                    } else {
                        data.partidas_jugadas.forEach(partida => {
                            const resultado = partida.palabra_acertada == 1 ? '<span class="success">Ganada</span>' : '<span class="error">Perdida/Rendida</span>';
                            const scoreClass = partida.score_obtenido >= 0 ? 'success' : 'error';
                            html += `
                                <tr>
                                    <td>${partida.id}</td>
                                    <td>${partida.categoria}</td>
                                    <td>${partida.palabra}</td>
                                    <td>${resultado}</td>
                                    <td>+${partida.aciertos}</td>
                                    <td>-${partida.fallos}</td>
                                    <td class="${scoreClass}">${partida.score_obtenido}</td>
                                </tr>
                            `;
                        });
                    }
                    
                    html += '</tbody></table>';
                    $('#historial-partidas').html(html);
                }
            }, 'json');
        }

        // --- Eventos ---
        $(document).ready(function() {
            cargarDatosPerfil();

            // Evento para cambiar la contraseña
            $('#form-cambiar-password').on('submit', function(e) {
                e.preventDefault();
                const nueva_pass = $('#nueva-pass').val();
                const confirmar_pass = $('#confirmar-pass').val();
                const msgBox = $('#msg-password');
                
                msgBox.removeClass('hidden error success');

                if (nueva_pass !== confirmar_pass) {
                    msgBox.text('Las contraseñas no coinciden.').addClass('error').removeClass('hidden');
                    return;
                }
                
                $.post('logica_ajax.php', { accion: 'cambiar_contraseña', nueva_contraseña: nueva_pass, confirmar_contraseña: confirmar_pass }, function(data) {
                    if (data.estado === 'ok') {
                        msgBox.text(data.mensaje).addClass('success').removeClass('hidden');
                        $('#nueva-pass').val('');
                        $('#confirmar-pass').val('');
                    } else {
                        msgBox.text(data.mensaje).addClass('error').removeClass('hidden');
                    }
                }, 'json');
            });
        });
    </script>
</body>
</html>