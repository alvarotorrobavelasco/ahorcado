# Juego del Ahorcado - DWEC

## Descripción

Este es un juego del ahorcado desarrollado para la asignatura Desarrollo Web en Entorno Cliente (DWEC). La aplicación está construida con tecnologías web estándar: HTML, CSS y JavaScript del lado del cliente, con un backend simple en PHP que maneja el estado del juego a través de sesiones.

## Estructura del Proyecto

```
/workspace/
├── index.html          # Página principal con la interfaz del juego
├── css/
│   └── estilos.css     # Estilos básicos para el juego
├── js/
│   └── juego.js        # Lógica del juego en JavaScript
└── php/
    └── ahorcado.php    # Backend simple que responde a peticiones AJAX
```

## Características

- **HTML simple**: Solo estructura del juego (palabra oculta, botones, mensajes)
- **CSS básico**: Estilos simples y claros
- **JavaScript completo**: Toda la lógica del juego del lado del cliente
- **Backend PHP**: Simple backend que responde a peticiones AJAX y devuelve JSON
- **AJAX con fetch**: Se utiliza fetch para las peticiones asíncronas
- **DOM manipulation**: Se utiliza document.getElementById y innerHTML
- **Funciones simples**: Una función por acción (nueva partida, comprobar letra, pintar palabra, etc.)

## Funcionalidades

- Selección de categorías (animales, frutas, deportes, países)
- Teclado virtual para seleccionar letras
- Sistema de puntuación
- Dibujo del ahorcado que se actualiza con cada error
- Contador de aciertos y errores
- Posibilidad de intentar resolver la palabra completa
- Mensajes de fin de juego (victoria/derrota)

## Requisitos

- Servidor web con soporte para PHP
- Navegador web moderno

## Cómo usar

1. Coloca todos los archivos en un directorio accesible por tu servidor web
2. Accede al archivo `index.html` a través del navegador
3. Selecciona una categoría y comienza a jugar

## Notas para la defensa

Este proyecto ha sido diseñado específicamente para ser simple y comprensible:

- Sin frameworks ni librerías externas (aparte de fetch que es estándar moderno)
- Código comentado y estructurado de forma clara
- Separación nítida entre vistas (HTML), estilos (CSS) y lógica (JavaScript/PHP)
- Funciones con responsabilidades únicas
- Código fácil de explicar en una defensa oral