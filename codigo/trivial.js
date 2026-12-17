// Referencias al DOM y contadores globales de la partida.
const preguntas = document.querySelectorAll('.pregunta');
const botonSiguiente = document.querySelector('#siguiente');
let preguntaActual = 0;
let acertadas = 0;
let incorrectas = 0;

// Se ejecuta al elegir una respuesta: compara con data-correcta, actualiza marcador y bloquea radios.
function comprobarRespuesta(evento) {
    let pregunta = evento.currentTarget;
    let respuestaElegida = evento.target;

    // Ignora eventos que no vengan de un botón radio.
    if (respuestaElegida.type !== 'radio') {
        return;
    }

    let esCorrecta = respuestaElegida.value === pregunta.dataset.correcta;
    let resultado = pregunta.querySelector('.resultado');
    let opciones = pregunta.querySelectorAll('input[type="radio"]');

    // Suma al marcador y aplica la clase visual de acierto o fallo.
    if (esCorrecta) {
        acertadas++;
        resultado.textContent = '¡Correcto!';
        resultado.className = 'resultado bien';
        respuestaElegida.closest('.opcion').classList.add('correcta');
    } else {
        incorrectas++;
        resultado.textContent = 'Incorrecto. La respuesta correcta es: ' + pregunta.dataset.correcta;
        resultado.className = 'resultado mal';
        respuestaElegida.closest('.opcion').classList.add('incorrecta');
    }

    // Bloquea las opciones de esta pregunta y habilita el botón Siguiente.
    pregunta.classList.add('respondida');
    for (let i = 0; i < opciones.length; i++) {
        opciones[i].disabled = true;
    }

    document.querySelector('#acertadas').textContent = acertadas;
    document.querySelector('#incorrectas').textContent = incorrectas;
    botonSiguiente.disabled = false;
}

// Calcula la nota sobre 10 en formato español, muestra #fin y oculta progreso y botón.
function terminarTrivial() {
    let nota = acertadas / preguntas.length * 10;

    document.querySelector('#resumen-acertadas').textContent = acertadas;
    document.querySelector('#resumen-incorrectas').textContent = incorrectas;
    document.querySelector('#nota').textContent = nota.toLocaleString('es-ES', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
    document.querySelector('#fin').hidden = false;
    document.querySelector('.progreso').hidden = true;
    botonSiguiente.hidden = true;
}

// Anima la salida de la pregunta actual y muestra la siguiente (o finaliza la partida).
function avanzarPregunta() {
    botonSiguiente.disabled = true;
    let preguntaAnterior = preguntas[preguntaActual];
    preguntaAnterior.classList.add('salir-izquierda');

    // Espera una sola vez a que termine la animación de salida.
    preguntaAnterior.addEventListener('animationend', function () {
        preguntaAnterior.classList.remove('salir-izquierda');
        preguntaAnterior.hidden = true;
        preguntaActual++;

        // Si ya no quedan preguntas, muestra el resumen final.
        if (preguntaActual === preguntas.length) {
            terminarTrivial();
            return;
        }

        // Muestra la siguiente pregunta animándola desde la derecha.
        let nuevaPregunta = preguntas[preguntaActual];
        nuevaPregunta.hidden = false;
        nuevaPregunta.classList.add('entrar-derecha');
        nuevaPregunta.addEventListener('animationend', function () {
            nuevaPregunta.classList.remove('entrar-derecha');
        }, { once: true });

        // Actualiza el progreso y cambia el texto a "Terminar" en la última pregunta.
        document.querySelector('.progreso').textContent =
            'Pregunta ' + (preguntaActual + 1) + ' de ' + preguntas.length;
        botonSiguiente.textContent = preguntaActual === preguntas.length - 1 ? 'Terminar' : 'Siguiente';
    }, { once: true });
}

// Conecta los eventos solo si hay preguntas cargadas y existe el botón Siguiente.
if (preguntas.length > 0 && botonSiguiente) {
    for (let i = 0; i < preguntas.length; i++) {
        preguntas[i].addEventListener('change', comprobarRespuesta);
    }
    botonSiguiente.addEventListener('click', avanzarPregunta);
}
