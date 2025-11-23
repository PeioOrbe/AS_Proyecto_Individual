<?php

session_start();

// Config DB / Redis (lo uso para guardar puntuaciones y mantenerlas entre cargas de página)
$DB_HOST = getenv('DB_HOST') ?: 'bd';
$DB_USER = getenv('DB_USER') ?: 'user1';
$DB_NAME = getenv('DB_NAME') ?: 'db_quotes';

$pw_file_env = getenv('DB_PASSWORD_FILE') ?: getenv('PMA_PASSWORD_FILE') ?: null;
$pw_file_default = '/run/secrets/db_user_pass';

if ($pw_file_env && is_readable($pw_file_env)) {
    $DB_PASS = trim(file_get_contents($pw_file_env));
} elseif (is_readable($pw_file_default)) {
    $DB_PASS = trim(file_get_contents($pw_file_default));
} else {
    $DB_PASS = getenv('DB_PASSWORD') ?: getenv('MYSQL_PASSWORD') ?: 'user';
}

// Conectar a MySQL/MariaDB
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    error_log("DB connection error: " . mysqli_connect_error() . " (host: $DB_HOST)");
    die("Error conexión BD. Revisa logs del servidor.");
}

// Intentar conectar a Redis (opcional)
$redis = null;
$redis_enabled = false;
$redis_host = getenv('REDIS_HOST') ?: 'redis';
$redis_port = intval(getenv('REDIS_PORT') ?: 6379);
$player_id = session_id() ?: ($_SERVER['REMOTE_ADDR'] ?? 'anon');
$score_key = "score:$player_id";
$score = 0;

if (class_exists('Redis')) {
    try {
        $redis = new Redis();
        if (@$redis->connect($redis_host, $redis_port, 2.0)) {
            $redis_enabled = true;
            $v = $redis->get($score_key);
            $score = ($v === false ? 0 : intval($v));
        } else {
            $redis = null;
        }
    } catch (Exception $e) {
        $redis = null;
        $redis_enabled = false;
    }
}

if (!isset($_SESSION['expected']) || !is_array($_SESSION['expected'])) {
    $_SESSION['expected'] = [];
}

// Manejo del POST: usuario envía la opción seleccionada
$mensajeResultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quote_id'], $_POST['selected_author'])) {
    $quote_id = (int) $_POST['quote_id'];
    $selected_raw = (string) $_POST['selected_author'];

    $selected_decoded = base64_decode($selected_raw, true);
    if ($selected_decoded === false) {
        error_log("DEBUG: base64_decode failed for selected_raw='$selected_raw'");
        $selected_decoded = '';
    }

    $selected = html_entity_decode(trim($selected_decoded), ENT_QUOTES, 'UTF-8');

    if (isset($_SESSION['expected'][$quote_id])) {
        $correct = (string) $_SESSION['expected'][$quote_id];
        $correct = trim($correct);
    } else {
        $stmt = $conn->prepare("SELECT author FROM quotes WHERE id = ?");
        $stmt->bind_param("i", $quote_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $correct = trim((string)$row['author']);
        } else {
            $correct = null;
        }
        if (isset($stmt)) $stmt->close();
    }

    if ($correct === null) {
        $mensajeResultado = ['tipo' => 'warning', 'texto' => 'Cita no encontrada (id inválido).'];
    } else {
        if ($selected !== $correct) {
            error_log("DEBUG compare: quote_id=$quote_id selected=" . bin2hex($selected) . " correct=" . bin2hex($correct));
        }

        if ($selected === $correct) {
            if ($redis_enabled && $redis) {
                try {
                    $redis->incr($score_key);
                    $score = intval($redis->get($score_key));
                } catch (Exception $e) {
                    error_log("Redis error on incr/get: " . $e->getMessage());
                }
            }
            // Mensaje sin emoticonos
            $mensajeResultado = ['tipo' => 'success', 'texto' => '¡Correcto!' . ($redis_enabled ? " — Puntuación actual: $score" : '')];
        } else {
            $mensajeResultado = ['tipo' => 'danger', 'texto' => 'Incorrecto. La respuesta correcta era: ' . $correct];
        }
    }
}

// Obtener una frase aleatoria y opciones
$q = "SELECT id, quote, author FROM quotes ORDER BY RAND() LIMIT 1";
$res = mysqli_query($conn, $q);
$frase = $res ? mysqli_fetch_assoc($res) : null;
$options = [];

if ($frase) {
    $quote_id = (int)$frase['id'];
    $correct_author = (string)$frase['author'];

    $_SESSION['expected'][$quote_id] = $correct_author;

    $stmt2 = $conn->prepare("SELECT DISTINCT author FROM quotes WHERE author <> ? ORDER BY RAND() LIMIT 2");
    $stmt2->bind_param("s", $correct_author);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    $distractors = [];
    while ($row = $res2->fetch_assoc()) $distractors[] = $row['author'];
    $stmt2->close();

    while (count($distractors) < 2) $distractors[] = 'Autor desconocido';

    $options = array_merge([$correct_author], $distractors);
    shuffle($options);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>¿Quién dijo esta frase?</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>body{background:#f7f7f8}.card{margin-top:40px}.option-btn{text-align:left}</style>
</head>
<body>
<div class="container">
  <div class="card p-4 shadow-sm">
    <h1 class="h4 mb-3 text-center">¿Quién dijo esta frase?</h1>

    <p class="text-center text-muted mb-3">Puntuación: <strong id="score"><?= htmlspecialchars($score) ?></strong>
      <?php if (!$redis_enabled): ?><small class="text-warning"> (Redis no disponible — puntuación desactivada)</small><?php endif; ?></p>

    <?php if ($mensajeResultado): ?>
      <div class="alert alert-<?= htmlspecialchars($mensajeResultado['tipo']) ?>"> <?= htmlspecialchars($mensajeResultado['texto']) ?> </div>
    <?php endif; ?>

    <?php if (!$frase): ?>
      <div class="alert alert-warning">No hay frases en la base de datos. Añade registros a la tabla <code>quotes</code>.</div>
    <?php else: ?>
      <div class="mb-3"><div class="fs-5 fst-italic">"<?php echo nl2br(htmlspecialchars($frase['quote'])); ?>"</div></div>

      <form method="post">
        <input type="hidden" name="quote_id" value="<?= (int)$frase['id'] ?>">
        <?php foreach ($options as $opt):
            $value_b64 = base64_encode($opt);
        ?>
          <button class="btn btn-outline-primary w-100 mb-2 option-btn"
                  type="submit" name="selected_author" value="<?= htmlspecialchars($value_b64, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($opt) ?>
          </button>
        <?php endforeach; ?>
      </form>

      <div class="mt-3 text-center"><a href="index.php" class="btn btn-secondary">Siguiente frase</a></div>
    <?php endif; ?>

    <hr>
  </div>
</div>
</body>
</html>
<?php
// Cerrar conexiones
if ($redis instanceof Redis) {
    try { $redis->close(); } catch (Exception $e) {}
}
mysqli_close($conn);

