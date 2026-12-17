<?php
// Archivo procedural: lee las cookies, consulta OpenTDB, traduce textos con MyMemory y pinta el HTML.

// Recibe un array de textos en inglés y devuelve un mapa [original => traducido].
// Si falla la traducción, conserva el texto original como respaldo.
function traducirTextos($textos)
{
    // Array asociativo donde se guardará cada traducción.
    $traducciones = [];

    // Elimina textos duplicados para no hacer peticiones repetidas a MyMemory.
    $textos = array_unique($textos);

    foreach ($textos as $texto) {
        // MyMemory admite como máximo 500 bytes por texto; si los supera, lo deja sin traducir.
        if (strlen($texto) > 500) {
            $traducciones[$texto] = $texto;
            continue;
        }

        // Construye la URL GET con el texto (q) y el par de idiomas inglés -> español.
        $parametros = http_build_query([
            'q' => $texto,
            'langpair' => 'en|es'
        ]);
        $url = 'https://api.mymemory.translated.net/get?' . $parametros;
        // Lanza la petición HTTP ocultando warnings con @ si falla la red.
        $respuesta = @file_get_contents($url);
        // Convierte el JSON a array asociativo si hubo respuesta, o null si falló.
        $datos = $respuesta === false ? null : json_decode($respuesta, true);

        // Si MyMemory responde OK (200), decodifica entidades HTML de la traducción; si no, usa el original.
        if (isset($datos['responseStatus']) && $datos['responseStatus'] === 200) {
            $traducciones[$texto] = html_entity_decode(
                $datos['responseData']['translatedText'],
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );
        } else {
            $traducciones[$texto] = $texto;
        }
    }

    return $traducciones;
}

// Lee las opciones guardadas por form.php en cookies o aplica valores por defecto.
$cantidad = isset($_COOKIE['cantidad']) ? (int) $_COOKIE['cantidad'] : 10;
$categoria = $_COOKIE['categoria'] ?? '';
$dificultad = $_COOKIE['dificultad'] ?? 'medium';
$tipo = $_COOKIE['tipo'] ?? 'multiple';

// Revalida las cookies por seguridad para evitar valores manipulados fuera de rango.
if ($cantidad < 1 || $cantidad > 50) {
    $cantidad = 10;
}
if ($categoria !== '' && ((int) $categoria < 9 || (int) $categoria > 32)) {
    $categoria = '';
}
if (!in_array($dificultad, ['easy', 'medium', 'hard'], true)) {
    $dificultad = 'medium';
}
if (!in_array($tipo, ['multiple', 'boolean'], true)) {
    $tipo = 'multiple';
}

// Prepara los parámetros GET de OpenTDB; solo añade category si el usuario eligió una.
$parametros = [
    'amount' => $cantidad,
    'difficulty' => $dificultad,
    'type' => $tipo
];

if ($categoria !== '') {
    $parametros['category'] = $categoria;
}

// Construye la URL de OpenTDB y descarga las preguntas en formato JSON.
$url = 'https://opentdb.com/api.php?' . http_build_query($parametros);
$respuesta = @file_get_contents($url);

// Comprueba si falló la conexión o si OpenTDB devolvió un código de error o resultados vacíos.
if ($respuesta === false) {
    $error = 'No se pudo conectar con el servicio de preguntas. Inténtalo más tarde.';
} else {
    $datos = json_decode($respuesta, true);

    if (!isset($datos['response_code']) || $datos['response_code'] !== 0 || empty($datos['results'])) {
        $error = 'No se encontraron preguntas. Vuelve a personalizar el trivial.';
    } else {
        $preguntasOriginales = [];
        $textos = [];

        // Decodifica las entidades HTML de cada pregunta y agrupa todos los textos para traducirlos juntos.
        foreach ($datos['results'] as $preguntaApi) {
            $pregunta = [
                'enunciado' => html_entity_decode($preguntaApi['question'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'correcta' => html_entity_decode($preguntaApi['correct_answer'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'incorrectas' => []
            ];

            foreach ($preguntaApi['incorrect_answers'] as $respuestaIncorrecta) {
                $pregunta['incorrectas'][] = html_entity_decode($respuestaIncorrecta, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            $preguntasOriginales[] = $pregunta;
            $textos[] = $pregunta['enunciado'];
            $textos[] = $pregunta['correcta'];

            foreach ($pregunta['incorrectas'] as $respuestaIncorrecta) {
                $textos[] = $respuestaIncorrecta;
            }
        }

        // Traduce todos los textos de una vez y mezcla el orden de las respuestas con shuffle().
        $traducciones = traducirTextos($textos);

        foreach ($preguntasOriginales as $pregunta) {
            $correcta = $traducciones[$pregunta['correcta']];
            $respuestas = [];

            foreach ($pregunta['incorrectas'] as $respuestaIncorrecta) {
                $respuestas[] = $traducciones[$respuestaIncorrecta];
            }

            $respuestas[] = $correcta;
            shuffle($respuestas);

            // Construye cada pregunta lista para pintar en el HTML.
            $preguntas[] = [
                'enunciado' => $traducciones[$pregunta['enunciado']],
                'correcta' => $correcta,
                'respuestas' => $respuestas
            ];
        }
    }
}

// Escapa comillas y caracteres HTML en UTF-8 para prevenir ataques XSS al imprimir en pantalla.
function escapar($texto)
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trivial</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- El título del juego usa una clase de color distinta para cada letra. -->
    <header>
        <h1 class="titulo-trivial" aria-label="TRIVIAL">
            <span class="letra-roja" aria-hidden="true">T</span>
            <span class="letra-naranja" aria-hidden="true">R</span>
            <span class="letra-amarilla" aria-hidden="true">I</span>
            <span class="letra-verde" aria-hidden="true">V</span>
            <span class="letra-azul" aria-hidden="true">I</span>
            <span class="letra-violeta" aria-hidden="true">A</span>
            <span class="letra-rosa" aria-hidden="true">L</span>
        </h1>
    </header>

    <main>
        <!-- Si hubo error en la API, muestra el aviso y un enlace para volver al formulario. -->
        <?php if ($error !== ''): ?>
            <section class="aviso" role="status">
                <p><?= escapar($error) ?></p>
                <a href="form.php">Volver a personalizar</a>
            </section>
        <?php else: ?>
            <p>Selecciona una respuesta para comprobar al instante si es correcta.</p>

            <!-- Cada sección es una pregunta; data-correcta guarda la solución y se ocultan las siguientes (hidden). -->
            <?php foreach ($preguntas as $indice => $pregunta): ?>
                <section class="pregunta" data-correcta="<?= escapar($pregunta['correcta']) ?>" <?= $indice > 0 ? 'hidden' : '' ?>>
                    <h2><?= $indice + 1 ?>. <?= escapar($pregunta['enunciado']) ?></h2>
                    <div class="respuestas">
                        <?php foreach ($pregunta['respuestas'] as $respuesta): ?>
                            <label class="opcion">
                                <input type="radio" name="pregunta-<?= $indice ?>" value="<?= escapar($respuesta) ?>">
                                <span><?= escapar($respuesta) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="resultado" aria-live="polite"></p>
                </section>
            <?php endforeach; ?>

            <!-- Marcador en vivo, botón Siguiente (deshabilitado hasta responder) y resumen final oculto (#fin). -->
            <p class="progreso" aria-live="polite">Pregunta 1 de <?= count($preguntas) ?></p>
            <p class="marcador" aria-live="polite">Acertadas: <span id="acertadas">0</span> · Incorrectas: <span id="incorrectas">0</span></p>
            <button type="button" id="siguiente" disabled>Siguiente</button>
            <section id="fin" class="aviso" aria-live="polite" hidden>
                <h2>¡Has terminado el trivial!</h2>
                <p>Resultado: <span id="resumen-acertadas">0</span> acertadas y <span id="resumen-incorrectas">0</span> incorrectas.</p>
                <p class="nota-final">Tu nota: <strong id="nota">0</strong> / 10</p>
            </section>
            <p><a href="form.php">Configurar otro trivial</a></p>
        <?php endif; ?>
    </main>
    <!-- Carga los scripts con defer para ejecutarlos tras analizar el DOM. -->
    <script src="trivial.js" defer></script>
    <script src="animacion.js" defer></script>
</body>
</html>
