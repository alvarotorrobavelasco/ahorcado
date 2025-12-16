// Constantes del juego
const MAX_FALLOS = 6;

// Estados del dibujo del ahorcado
const ESTADOS_AHORCADO = [
    `
   +---+
       |
       |
       |
       |
       |
  =========
    `,
    `
   +---+
   |   |
       |
       |
       |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
       |
       |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
   |   |
       |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
  /|   |
       |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
  /|\\  |
       |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
  /|\\  |
  /    |
       |
  =========
    `,
    `
   +---+
   |   |
   O   |
  /|\\  |
  / \\  |
       |
  =========
    `
];

// Variables del estado del juego
let estadoJuego = {
    palabraSecreta: '',
    progreso: '',
    fallos: 0,
    aciertos: 0,
    letrasJugadas: [],
    categoria: '',
    juegoActivo: false
};

// Referencias a elementos del DOM
const menuInicio = document.getElementById('menu-inicio');
const tableroJuego = document.getElementById('tablero-juego');
const btnIniciar = document.getElementById('btn-iniciar');
const btnReiniciar = document.getElementById('btn-reiniciar');
const btnResolver = document.getElementById('btn-resolver');
const btnJugarNueva = document.getElementById('btn-jugar-nueva');
const categoriaSelect = document.getElementById('categoria-select');
const dibujoAhorcado = document.getElementById('dibujo-ahorcado');
const categoriaMostrar = document.getElementById('categoria-mostrar');
const contadorAciertos = document.getElementById('contador-aciertos');
const contadorErrores = document.getElementById('contador-errores');
const palabraProgreso = document.getElementById('palabra-progreso');
const tecladoVirtual = document.getElementById('teclado-virtual');
const inputResolver = document.getElementById('input-resolver');
const mensajeFin = document.getElementById('mensaje-fin');
const tituloMensaje = document.getElementById('titulo-mensaje');
const palabraCompleta = document.getElementById('palabra-completa');
const puntuacionObtenida = document.getElementById('puntuacion-obtenida');

// Inicializar el juego cuando se cargue la página
document.addEventListener('DOMContentLoaded', function() {
    inicializarEventos();
    generarTeclado();
});

// Función para inicializar todos los eventos
function inicializarEventos() {
    // Evento para iniciar nueva partida
    btnIniciar.addEventListener('click', iniciarPartida);
    
    // Evento para reiniciar partida
    btnReiniciar.addEventListener('click', reiniciarPartida);
    
    // Evento para resolver palabra
    btnResolver.addEventListener('click', resolverPalabra);
    
    // Evento para jugar nueva partida después de terminar
    btnJugarNueva.addEventListener('click', reiniciarPartida);
}

// Función para generar el teclado virtual
function generarTeclado() {
    const letras = 'abcdefghijklmnopqrstuvwxyz';
    tecladoVirtual.innerHTML = '';
    
    for (let i = 0; i < letras.length; i++) {
        const letra = letras[i];
        const boton = document.createElement('button');
        boton.className = 'tecla';
        boton.textContent = letra.toUpperCase();
        boton.dataset.letra = letra;
        boton.addEventListener('click', () => jugarLetra(letra));
        tecladoVirtual.appendChild(boton);
    }
}

// Función para iniciar una nueva partida
function iniciarPartida() {
    const categoria = categoriaSelect.value;
    
    if (!categoria) {
        alert('Por favor, selecciona una categoría.');
        return;
    }
    
    // Hacer la petición al backend para iniciar la partida
    fetch('php/ahorcado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=iniciar_partida&categoria=${encodeURIComponent(categoria)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.estado === 'ok') {
            // Actualizar estado del juego
            estadoJuego.palabraSecreta = data.palabra_secreta.toLowerCase();
            estadoJuego.progreso = data.progreso;
            estadoJuego.fallos = data.fallos_letra;
            estadoJuego.aciertos = data.aciertos_letra;
            estadoJuego.letrasJugadas = data.letras_jugadas || [];
            estadoJuego.categoria = data.categoria;
            estadoJuego.juegoActivo = true;
            
            // Mostrar el tablero y ocultar el menú
            menuInicio.classList.add('hidden');
            tableroJuego.classList.remove('hidden');
            
            // Actualizar interfaz
            actualizarInterfaz();
        } else {
            alert('Error al iniciar partida: ' + (data.mensaje || 'No se pudo iniciar la partida'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al servidor');
    });
}

// Función para jugar una letra
function jugarLetra(letra) {
    if (!estadoJuego.juegoActivo) {
        return;
    }
    
    // Verificar si la letra ya fue jugada
    if (estadoJuego.letrasJugadas.includes(letra)) {
        alert(`La letra "${letra}" ya ha sido utilizada.`);
        return;
    }
    
    // Hacer la petición al backend para comprobar la letra
    fetch('php/ahorcado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=jugar_letra&letra=${encodeURIComponent(letra)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.estado === 'ok' || data.estado === 'repetida') {
            // Actualizar estado del juego
            estadoJuego.progreso = data.progreso;
            estadoJuego.fallos = data.fallos_letra;
            estadoJuego.aciertos = data.aciertos_letra;
            estadoJuego.letrasJugadas = data.letras_jugadas || [];
            
            // Actualizar interfaz
            actualizarInterfaz();
            
            // Manejar el estado final del juego si es necesario
            if (data.estado_juego !== 'continuar') {
                finalizarPartida(data);
            }
        } else {
            alert('Error: ' + (data.mensaje || 'No se pudo procesar la letra'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al servidor');
    });
}

// Función para resolver la palabra completa
function resolverPalabra() {
    if (!estadoJuego.juegoActivo) {
        return;
    }
    
    const intento = inputResolver.value.trim().toLowerCase();
    
    if (!intento) {
        alert('Por favor, escribe una palabra para intentar resolver.');
        return;
    }
    
    // Confirmar antes de resolver
    if (!confirm(`¿Estás seguro que quieres intentar resolver con "${intento}"?`)) {
        return;
    }
    
    // Hacer la petición al backend para resolver la palabra
    fetch('php/ahorcado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=resolver_palabra&intento=${encodeURIComponent(intento)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.estado === 'ok') {
            // Actualizar estado del juego
            estadoJuego.progreso = data.progreso;
            estadoJuego.fallos = data.fallos_letra;
            estadoJuego.aciertos = data.aciertos_letra;
            estadoJuego.letrasJugadas = data.letras_jugadas || [];
            
            // Actualizar interfaz
            actualizarInterfaz();
            
            // Finalizar partida
            finalizarPartida(data);
        } else {
            alert('Error: ' + (data.mensaje || 'No se pudo procesar el intento'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al servidor');
    });
}

// Función para actualizar la interfaz del juego
function actualizarInterfaz() {
    // Actualizar el dibujo del ahorcado
    dibujoAhorcado.textContent = ESTADOS_AHORCADO[estadoJuego.fallos];
    
    // Actualizar la palabra en progreso
    palabraProgreso.textContent = estadoJuego.progreso.split('').join(' ');
    
    // Actualizar contadores
    contadorAciertos.textContent = estadoJuego.aciertos;
    contadorErrores.textContent = estadoJuego.fallos;
    
    // Actualizar categoría
    categoriaMostrar.textContent = estadoJuego.categoria;
    
    // Actualizar estado de las teclas
    const teclas = document.querySelectorAll('.tecla');
    teclas.forEach(tecla => {
        const letra = tecla.dataset.letra;
        tecla.classList.remove('desactivada', 'acertada', 'fallada');
        tecla.disabled = false;
        
        if (estadoJuego.letrasJugadas.includes(letra)) {
            tecla.classList.add('desactivada');
            tecla.disabled = true;
            
            if (estadoJuego.palabraSecreta.includes(letra)) {
                tecla.classList.add('acertada');
            } else {
                tecla.classList.add('fallada');
            }
        }
    });
}

// Función para finalizar la partida
function finalizarPartida(datos) {
    estadoJuego.juegoActivo = false;
    
    // Mostrar mensaje final
    if (datos.estado_juego === 'ganada') {
        tituloMensaje.textContent = '🎉 ¡Felicidades! ¡Has ganado!';
        tituloMensaje.className = 'ganador';
    } else {
        tituloMensaje.textContent = '💀 ¡Oh no! ¡Has perdido!';
        tituloMensaje.className = 'perdedor';
    }
    
    palabraCompleta.textContent = datos.palabra_secreta;
    puntuacionObtenida.textContent = datos.score_final || 0;
    
    // Mostrar mensaje de fin
    mensajeFin.classList.remove('hidden');
    
    // Deshabilitar teclado
    const teclas = document.querySelectorAll('.tecla');
    teclas.forEach(tecla => {
        tecla.disabled = true;
        tecla.classList.add('desactivada');
    });
    
    // Deshabilitar input de resolver
    inputResolver.disabled = true;
    btnResolver.disabled = true;
}

// Función para reiniciar la partida
function reiniciarPartida() {
    // Hacer la petición al backend para terminar la partida actual
    fetch('php/ahorcado.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `accion=terminar_partida`
    })
    .then(response => response.json())
    .then(data => {
        // Reiniciar estado del juego
        estadoJuego = {
            palabraSecreta: '',
            progreso: '',
            fallos: 0,
            aciertos: 0,
            letrasJugadas: [],
            categoria: '',
            juegoActivo: false
        };
        
        // Resetear interfaz
        dibujoAhorcado.textContent = ESTADOS_AHORCADO[0];
        palabraProgreso.textContent = '';
        contadorAciertos.textContent = '0';
        contadorErrores.textContent = '0';
        categoriaMostrar.textContent = '';
        inputResolver.value = '';
        
        // Habilitar teclas
        const teclas = document.querySelectorAll('.tecla');
        teclas.forEach(tecla => {
            tecla.disabled = false;
            tecla.classList.remove('desactivada', 'acertada', 'fallada');
        });
        
        // Habilitar input de resolver
        inputResolver.disabled = false;
        btnResolver.disabled = false;
        
        // Ocultar mensaje de fin
        mensajeFin.classList.add('hidden');
        
        // Mostrar menú de inicio y ocultar tablero
        menuInicio.classList.remove('hidden');
        tableroJuego.classList.add('hidden');
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al servidor');
    });
}