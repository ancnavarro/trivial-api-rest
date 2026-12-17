<?php
// Valores iniciales del formulario: conserva lo enviado por POST o usa valores por defecto.
$cantidad = $_POST['cantidad'] ?? '';
$categoria = $_POST['categoria'] ?? '';
$dificultad = $_POST['dificultad'] ?? 'medium';
$tipo = $_POST['tipo'] ?? 'multiple';
$error = '';

// Solo valida cuando el usuario envía el formulario mediante POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errores = [];
    // Comprueba que la cantidad sea un entero válido entre 1 y 50 (límite de OpenTDB).
    $numero = filter_var($cantidad, FILTER_VALIDATE_INT);

    if ($numero === false || $numero < 1 || $numero > 50) {
        $errores[] = 'La cantidad debe estar entre 1 y 50.';
    }

    // La categoría es opcional; si no viene vacía, debe ser un ID válido (9 a 32).
    if ($categoria !== '') {
        $numeroCategoria = filter_var($categoria, FILTER_VALIDATE_INT);
        if ($numeroCategoria === false || $numeroCategoria < 9 || $numeroCategoria > 32) {
            $errores[] = 'La categoría no es válida.';
        }
    }

    // Comprueba que dificultad y tipo coincidan con las opciones permitidas por OpenTDB.
    if (!in_array($dificultad, ['easy', 'medium', 'hard'], true)) {
        $errores[] = 'La dificultad no es válida.';
    }

    if (!in_array($tipo, ['multiple', 'boolean'], true)) {
        $errores[] = 'El tipo de respuestas no es válido.';
    }

    // Si no hay errores, guarda la configuración en cookies (1 hora) y redirige a trivial.php.
    if (count($errores) === 0) {
        setcookie('cantidad', (string) $numero, time() + 3600, '/');
        setcookie('categoria', $categoria, time() + 3600, '/');
        setcookie('dificultad', $dificultad, time() + 3600, '/');
        setcookie('tipo', $tipo, time() + 3600, '/');
        header('Location: trivial.php');
        exit;
    }

    // Une todos los mensajes de error en una sola cadena para mostrarla en el formulario.
    $error = implode(' ', $errores);
}

// Escapa caracteres especiales HTML en UTF-8 para evitar inyección XSS.
function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personaliza tu trivial</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="configuracion">
        <!-- Cabecera con el nombre multicolor del juego. -->
        <header>
            <h1 class="titulo-trivial" aria-label="TRIVIAL">
                <span class="letra-roja" aria-hidden="true">T</span><span class="letra-naranja" aria-hidden="true">R</span><span class="letra-amarilla" aria-hidden="true">I</span><span class="letra-verde" aria-hidden="true">V</span><span class="letra-azul" aria-hidden="true">I</span><span class="letra-violeta" aria-hidden="true">A</span><span class="letra-rosa" aria-hidden="true">L</span>
            </h1>
        </header>

        <!-- El formulario envía las opciones a este mismo archivo usando POST. -->
        <form action="form.php" method="post">
            <h2 class="titulo-configuracion">Personaliza tu trivial</h2>
            <p class="form-ayuda">Elige cuántas preguntas quieres y personaliza la partida.</p>

            <!-- Muestra el aviso de validación si el formulario tuvo algún error. -->
            <?php if ($error !== ''): ?>
                <p class="form-error" role="alert"><?= escapar($error) ?></p>
            <?php endif; ?>

            <!-- Campos del formulario: conservan la última selección del usuario tras validar. -->
            <p>
                <label for="cantidad">Número de preguntas (máximo 50)</label>
                <input type="number" name="cantidad" id="cantidad" min="1" max="50" value="<?= escapar((string) $cantidad) ?>" required>
            </p>
            <p>
                <label for="categoria">Categoría</label>
                <select name="categoria" id="categoria">
                    <option value="">Cualquier categoría</option>
                    <option value="9" <?= $categoria == '9' ? 'selected' : '' ?>>Cultura general</option>
                    <option value="10" <?= $categoria == '10' ? 'selected' : '' ?>>Entretenimiento: Libros</option>
                    <option value="11" <?= $categoria == '11' ? 'selected' : '' ?>>Entretenimiento: Cine</option>
                    <option value="12" <?= $categoria == '12' ? 'selected' : '' ?>>Entretenimiento: Música</option>
                    <option value="13" <?= $categoria == '13' ? 'selected' : '' ?>>Entretenimiento: Musicales y teatro</option>
                    <option value="14" <?= $categoria == '14' ? 'selected' : '' ?>>Entretenimiento: Televisión</option>
                    <option value="15" <?= $categoria == '15' ? 'selected' : '' ?>>Entretenimiento: Videojuegos</option>
                    <option value="16" <?= $categoria == '16' ? 'selected' : '' ?>>Entretenimiento: Juegos de mesa</option>
                    <option value="17" <?= $categoria == '17' ? 'selected' : '' ?>>Ciencia y naturaleza</option>
                    <option value="18" <?= $categoria == '18' ? 'selected' : '' ?>>Ciencia: Informática</option>
                    <option value="19" <?= $categoria == '19' ? 'selected' : '' ?>>Ciencia: Matemáticas</option>
                    <option value="20" <?= $categoria == '20' ? 'selected' : '' ?>>Mitología</option>
                    <option value="21" <?= $categoria == '21' ? 'selected' : '' ?>>Deportes</option>
                    <option value="22" <?= $categoria == '22' ? 'selected' : '' ?>>Geografía</option>
                    <option value="23" <?= $categoria == '23' ? 'selected' : '' ?>>Historia</option>
                    <option value="24" <?= $categoria == '24' ? 'selected' : '' ?>>Política</option>
                    <option value="25" <?= $categoria == '25' ? 'selected' : '' ?>>Arte</option>
                    <option value="26" <?= $categoria == '26' ? 'selected' : '' ?>>Personajes famosos</option>
                    <option value="27" <?= $categoria == '27' ? 'selected' : '' ?>>Animales</option>
                    <option value="28" <?= $categoria == '28' ? 'selected' : '' ?>>Vehículos</option>
                    <option value="29" <?= $categoria == '29' ? 'selected' : '' ?>>Entretenimiento: Cómics</option>
                    <option value="30" <?= $categoria == '30' ? 'selected' : '' ?>>Ciencia: Tecnología</option>
                    <option value="31" <?= $categoria == '31' ? 'selected' : '' ?>>Entretenimiento: Anime y manga japonés</option>
                    <option value="32" <?= $categoria == '32' ? 'selected' : '' ?>>Entretenimiento: Dibujos animados y animación</option>
                </select>
            </p>
            <p>
                <label for="dificultad">Dificultad</label>
                <select name="dificultad" id="dificultad">
                    <option value="easy" <?= $dificultad === 'easy' ? 'selected' : '' ?>>Fácil</option>
                    <option value="medium" <?= $dificultad === 'medium' ? 'selected' : '' ?>>Media</option>
                    <option value="hard" <?= $dificultad === 'hard' ? 'selected' : '' ?>>Difícil</option>
                </select>
            </p>
            <p>
                <label for="tipo">Tipo de respuestas</label>
                <select name="tipo" id="tipo">
                    <option value="multiple" <?= $tipo === 'multiple' ? 'selected' : '' ?>>Opción múltiple</option>
                    <option value="boolean" <?= $tipo === 'boolean' ? 'selected' : '' ?>>Verdadero o falso</option>
                </select>
            </p>
            <p><input type="submit" value="Empezar"></p>
        </form>
    </main>
    <!-- Carga la animación de entrada cuando el HTML termina de analizarse (defer). -->
    <script src="animacion.js" defer></script>
</body>
</html>
