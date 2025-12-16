<?php
include 'conexion.php';

// Redirigir si no está logeado o no es administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Obtener todas las categorías para los formularios (Solo para la carga inicial)
$categorias_sql = "SELECT id, nombre FROM categorias ORDER BY nombre";
$categorias_res = $conexion->query($categorias_sql);
$categorias = [];
while($cat = $categorias_res->fetch_assoc()) {
    $categorias[] = $cat;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>El Ahorcado - Administración</title>
    <link rel="stylesheet" href="estilos.css">
    </head>
<body class="admin-page">
    <div class="header">
        <h1>⚙️ Administración</h1>
        <nav>
            <a href="juego.php">🎮 Juego</a>
            <a href="perfil.php">👤 Perfil</a>
            <a href="logout.php">🚪 Salir</a>
        </nav>
    </div>

    <div class="admin-container">
        
        <div class="tabs">
            <button class="tab-button active" onclick="mostrarPestana('usuarios')">👤 Gestión de Jugadores</button>
            <button class="tab-button" onclick="mostrarPestana('contenido')">📚 Gestión de Contenido</button>
        </div>

        <div id="usuarios" class="tab-content active">
            <h2>Gestión de Jugadores</h2>
            <div id="lista-usuarios">
            </div>
        </div>

        <div id="contenido" class="tab-content hidden">
            
            <h2>➕ Agregar Nueva Categoría</h2>
            <form id="form-agregar-categoria" class="form-inline">
                <input type="text" id="nombre-categoria" placeholder="Nombre de la Categoría" required>
                <button type="submit" class="btn-secondary">Añadir Categoría</button>
            </form>
            <p id="msg-categoria" class="msg-alert hidden"></p>
            <br>
            <h2>📋 Listado de Categorías</h2>
            <div id="lista-categorias">
                </div>
            <br>
            
            <h2>➕ Agregar Nueva Palabra</h2>
            <form id="form-agregar-palabra" class="form-inline">
                <input type="text" id="nueva-palabra" placeholder="Palabra Secreta" required>
                <select id="categoria-palabra" required>
                    <option value="">Seleccionar Categoría</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo $cat['nombre']; ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-primary">Añadir Palabra</button>
            </form>
            <p id="msg-palabra" class="msg-alert hidden"></p>
            
            <br>
            
            <h2>📋 Listado de Palabras</h2>
            <div class="form-group form-inline">
                <label for="filtro-categoria">Filtrar por Categoría:</label>
                <select id="filtro-categoria" onchange="cargarPalabras(this.value)">
                    <option value="0">Todas las Palabras</option>
                    </select>
            </div>
            <div id="lista-palabras">
            </div>
        </div>
        
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // NUEVA FUNCIÓN: Carga la lista de categorías para la sección de administración
        function cargarCategorias() {
            $.post('logica_ajax.php', { accion: 'obtener_categorias_admin' }, function(data) {
                if (data.estado === 'ok') {
                    let html = '<table><thead><tr><th>ID</th><th>Nombre</th><th>Acciones</th></tr></thead><tbody>';
                    data.categorias.forEach(cat => {
                        html += `
                            <tr>
                                <td>${cat.id}</td>
                                <td>${cat.nombre}</td>
                                <td>
                                    <button class="btn-danger" onclick="eliminarCategoria(${cat.id}, '${cat.nombre}')">Eliminar</button>
                                </td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table>';
                    $('#lista-categorias').html(html);
                } else {
                    $('#lista-categorias').html('<p class="msg-alert error">Error al cargar categorías.</p>');
                }
            }, 'json');
        }
        // NUEVA FUNCIÓN: Eliminar Categoría
        function eliminarCategoria(id, nombre) {
            if (confirm(`¿Está seguro de eliminar la categoría "${nombre}"? Todas las palabras asociadas DEBEN ser eliminadas antes.`)) {
                $.post('logica_ajax.php', { accion: 'eliminar_categoria', id: id }, function(data) {
                    const msgBox = $('#msg-categoria');
                    msgBox.removeClass('hidden error success').text('');

                    if (data.estado === 'ok') {
                        msgBox.text(data.mensaje).addClass('success').removeClass('hidden');
                        // Recargar todas las listas afectadas
                        cargarCategorias();
                        cargarCategoriasSelects(); // Recarga los dropdowns de filtro/palabra
                        cargarPalabras('0'); // Recarga el listado de palabras completo
                    } else {
                        // Muestra el error de palabras asociadas
                        msgBox.text(data.mensaje).addClass('error').removeClass('hidden');
                    }
                }, 'json');
            }
        }
        // --- Funciones de Interfaz ---
        function mostrarPestana(pestanaId) {
            $('.tab-content').removeClass('active').addClass('hidden');
            $('#' + pestanaId).removeClass('hidden').addClass('active');
            $('.tab-button').removeClass('active');
            $(`button[onclick="mostrarPestana('${pestanaId}')"]`).addClass('active');
            
         if (pestanaId === 'usuarios') {
                cargarUsuarios();
            } else if (pestanaId === 'contenido') {
                cargarCategorias();          
                cargarCategoriasSelects(); 
                cargarPalabras();
            }
        }
        // --- Gestión de Usuarios (CRUD) ---
        function cargarUsuarios() {
            $.post('logica_ajax.php', { accion: 'obtener_usuarios_admin' }, function(data) {
                if (data.estado === 'ok') {
                    let html = '<table><thead><tr><th>ID</th><th>Usuario</th><th>Puntuación</th><th>Rol</th><th>Acciones</th></tr></thead><tbody>';
                    data.usuarios.forEach(user => {
                        html += `
                            <tr data-id="${user.id}">
                                <td>${user.id}</td>
                                <td>${user.usuario}</td>
                                <td><input type="number" class="input-score" value="${user.puntuacion}" data-id="${user.id}" id="score-${user.id}"></td>
                                <td>
                                    <select class="select-rol" data-id="${user.id}" id="rol-${user.id}">
                                        <option value="jugador" ${user.rol === 'jugador' ? 'selected' : ''}>Jugador</option>
                                        <option value="admin" ${user.rol === 'admin' ? 'selected' : ''}>Admin</option>
                                    </select>
                                </td>
                                <td>
                                    <button class="btn-success" onclick="actualizarUsuario(${user.id})">Guardar</button>
                                    <button class="btn-danger" onclick="eliminarUsuario(${user.id})">Eliminar</button>
                                </td>
                            </tr>
                        `;
                    });
                    html += '</tbody></table>';
                    $('#lista-usuarios').html(html);
                }
            }, 'json');
        }

        function actualizarUsuario(id) {
            const puntuacion = $(`#score-${id}`).val();
            const rol = $(`#rol-${id}`).val();
            
            $.post('logica_ajax.php', { accion: 'actualizar_usuario', id: id, puntuacion: puntuacion, rol: rol }, function(data) {
                alert(data.mensaje);
            }, 'json');
        }
        
        function eliminarUsuario(id) {
            if (confirm('¿Está seguro de eliminar este usuario y todas sus partidas?')) {
                $.post('logica_ajax.php', { accion: 'eliminar_usuario', id: id }, function(data) {
                    alert(data.mensaje);
                    cargarUsuarios();
                }, 'json');
            }
        }
        
        // --- Gestión de Contenido (CRUD) ---
        
        // NUEVA FUNCIÓN: Carga las categorías y actualiza los SELECTs
        function cargarCategoriasSelects(categoriaParaSeleccionar = null) {
            $.post('logica_ajax.php', { accion: 'obtener_categorias_admin' }, function(data) {
                if (data.estado === 'ok') {
                    // 1. Select de Agregar Palabra (Limpia la opción "Seleccionar Categoría" si es necesario)
                    let htmlOptions = '<option value="">Seleccionar Categoría</option>';
                    
                    // 2. Select de Filtrado
                    let htmlFilterOptions = '<option value="0">Todas las Palabras</option>';

                    data.categorias.forEach(cat => {
                        htmlOptions += `<option value="${cat.id}">${cat.nombre}</option>`;
                        
                        // Si se acaba de agregar una categoría, mantenemos el filtro en "Todas" (0)
                        let selected = (categoriaParaSeleccionar !== null && cat.id == categoriaParaSeleccionar) ? 'selected' : '';
                        htmlFilterOptions += `<option value="${cat.id}" ${selected}>${cat.nombre}</option>`;
                    });
                    
                    // Actualizar ambos selects
                    $('#categoria-palabra').html(htmlOptions);
                    $('#filtro-categoria').html(htmlFilterOptions);
                }
            }, 'json');
        }


        /**
         * Carga la lista de palabras, opcionalmente filtrada por categoría.
         */
       function cargarPalabras(categoriaId = $('#filtro-categoria').val() || '0') {
            $.post('logica_ajax.php', { accion: 'obtener_palabras_admin', categoria_id: categoriaId }, function(data) {
                 if (data.estado === 'ok') {
                     let html = '';
                     
                     if (data.palabras.length > 0) {
                        html += '<table><thead><tr><th>ID</th><th>Palabra</th><th>Categoría</th><th>Acciones</th></tr></thead><tbody>';
                         data.palabras.forEach(palabra => { 
                             html += `
                                 <tr>
                                     <td>${palabra.id}</td>
                                     <td>${palabra.palabra}</td>
                                     <td>${palabra.categoria_nombre}</td>
                                     <td>
                                         <button class="btn-danger" onclick="eliminarPalabra(${palabra.id})">Eliminar</button>
                                     </td>
                                 </tr>
                             `;
                         });
                         html += '</tbody></table>';
                     } else {
                         html = `<p class="msg-alert">No se encontraron palabras para esta categoría.</p>`;
                     }
                     
                     $('#lista-palabras').html(html);
                 } else {
                     $('#lista-palabras').html(`<p class="msg-alert error">${data.mensaje}</p>`);
                 }
            }, 'json');
        }

        // NUEVO EVENTO: Agregar Categoría
        $('#form-agregar-categoria').on('submit', function(e) {
            e.preventDefault();
            const nombre = $('#nombre-categoria').val();
            const msgBox = $('#msg-categoria');
            msgBox.removeClass('hidden error success').text('');

            if (!nombre) {
                msgBox.text('El nombre de la categoría no puede estar vacío.').addClass('error').removeClass('hidden');
                return;
            }

            $.post('logica_ajax.php', { accion: 'agregar_categoria', nombre: nombre }, function(data) {
                if (data.estado === 'ok') {
                    msgBox.text(data.mensaje).addClass('success').removeClass('hidden');
                    $('#nombre-categoria').val('');
                    // Recargar selects y lista de palabras (mostrando todas)
                    cargarCategoriasSelects('0'); 
                    cargarPalabras('0');
                } else {
                    msgBox.text(data.mensaje).addClass('error').removeClass('hidden');
                }
            }, 'json');
        });

        // Manejo de formulario para agregar palabra
        $('#form-agregar-palabra').on('submit', function(e) {
            e.preventDefault();
            const palabra = $('#nueva-palabra').val();
            const categoria_id = $('#categoria-palabra').val();
            const msgBox = $('#msg-palabra');
            msgBox.removeClass('hidden error success').text('');
            
            if (!palabra || !categoria_id) {
                msgBox.text('Debe rellenar la palabra y seleccionar una categoría.').addClass('error').removeClass('hidden');
                return;
            }

            $.post('logica_ajax.php', { accion: 'agregar_palabra', palabra: palabra, categoria_id: categoria_id }, function(data) {
                if (data.estado === 'ok') {
                    msgBox.text(data.mensaje).addClass('success').removeClass('hidden');
                    $('#nueva-palabra').val('');
                    // Recargar solo la lista de palabras, manteniendo el filtro actual
                    cargarPalabras(); 
                } else {
                    msgBox.text(data.mensaje).addClass('error').removeClass('hidden');
                }
            }, 'json');
        });
        
        function eliminarPalabra(id) {
             if (confirm('¿Está seguro de eliminar esta palabra?')) {
                 $.post('logica_ajax.php', { accion: 'eliminar_palabra', id: id }, function(data) {
                     alert(data.mensaje);
                     cargarPalabras();
                 }, 'json');
             }
        }

        // --- Inicialización ---
        $(document).ready(function() {
            mostrarPestana('usuarios'); // Cargar la pestaña de usuarios por defecto
        });
    </script>
</body>
</html>