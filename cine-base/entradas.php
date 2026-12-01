<?php
session_start();
require "conexion.php";

$salasPermitidas = ['Sala 1', 'Sala 2', 'Sala 3 (IMAX)', 'Sala 4 (VOSE)'];
$horasPermitidas = ['16:30', '19:00', '21:30', '23:15'];

// Generamos los asientos disponibles (filas A-E, puestos 1-8)
$asientosPermitidos = [];
foreach (['A', 'B', 'C', 'D', 'E'] as $fila) {
    for ($num = 1; $num <= 8; $num++) {
        $asientosPermitidos[] = $fila . $num;
    }
}

// Cargamos todas las películas para el desplegable
$peliculas = $conexion->query("SELECT id, titulo FROM peliculas ORDER BY id ASC")->fetchAll();

// Procesar compra de entrada por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['usuario_id'])) {
        http_response_code(403);
        die("Acceso denegado: debes iniciar sesión para comprar una entrada.");
    }

    $usuarioId  = (int)$_SESSION['usuario_id'];
    $peliculaId = filter_var($_POST['pelicula_id'] ?? '', FILTER_VALIDATE_INT);
    $sala       = trim($_POST['sala'] ?? '');
    $asiento    = trim($_POST['asiento'] ?? '');
    $fecha      = trim($_POST['fecha'] ?? '');
    $hora       = trim($_POST['hora'] ?? '');

    $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);

    if ($peliculaId === false || $peliculaId < 1) {
        $_SESSION['error_entrada'] = "Selecciona una película válida.";
    } elseif (!in_array($sala, $salasPermitidas, true)) {
        $_SESSION['error_entrada'] = "Selecciona una sala válida.";
    } elseif (!in_array($asiento, $asientosPermitidos, true)) {
        $_SESSION['error_entrada'] = "Selecciona un asiento válido.";
    } elseif (!$fechaObj || $fechaObj->format('Y-m-d') !== $fecha) {
        $_SESSION['error_entrada'] = "La fecha de la entrada no es válida.";
    } elseif (!in_array($hora, $horasPermitidas, true)) {
        $_SESSION['error_entrada'] = "Selecciona una hora de sesión válida.";
    } else {
        // Comprobamos que la película existe
        $stmtPeli = $conexion->prepare("SELECT id FROM peliculas WHERE id = ?");
        $stmtPeli->execute([$peliculaId]);
        if (!$stmtPeli->fetch()) {
            $_SESSION['error_entrada'] = "La película seleccionada no existe.";
        } else {
            // Comprobamos si ese asiento ya está reservado para esa sesión
            $horaSql = $hora . ':00';
            $stmtOcupado = $conexion->prepare(
                "SELECT id FROM entradas
                 WHERE pelicula_id = ? AND sala = ? AND fecha = ? AND hora = ? AND asiento = ?"
            );
            $stmtOcupado->execute([$peliculaId, $sala, $fecha, $horaSql, $asiento]);

            if ($stmtOcupado->fetch()) {
                $_SESSION['error_entrada'] = "El asiento $asiento ya está ocupado en $sala para el $fecha a las $hora.";
            } else {
                $stmtInsert = $conexion->prepare(
                    "INSERT INTO entradas (usuario_id, pelicula_id, sala, asiento, fecha, hora)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmtInsert->execute([$usuarioId, $peliculaId, $sala, $asiento, $fecha, $horaSql]);

                header("Location: entradas.php?ok=1");
                exit;
            }
        }
    }

    header("Location: entradas.php");
    exit;
}

$error = $_SESSION['error_entrada'] ?? '';
unset($_SESSION['error_entrada']);
$compraOk = isset($_GET['ok']);

$peliculaPreseleccionada = $_GET['pelicula_id'] ?? '';

// Si hay sesión, cargamos las entradas del usuario
$misEntradas = [];
if (isset($_SESSION['usuario_id'])) {
    $stmtMis = $conexion->prepare(
        "SELECT e.id, e.sala, e.asiento, e.fecha, e.hora, p.titulo, p.id AS pelicula_id
         FROM entradas e
         JOIN peliculas p ON e.pelicula_id = p.id
         WHERE e.usuario_id = ?
         ORDER BY e.fecha DESC, e.hora DESC, e.id DESC"
    );
    $stmtMis->execute([(int)$_SESSION['usuario_id']]);
    $misEntradas = $stmtMis->fetchAll();
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entradas · Cine Lumina</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <nav class="wrap" aria-label="Navegación principal">
      <a class="marca" href="index.php">Cine Lumina</a>
      <a href="index.php">Cartelera</a>
      <a href="estrenos.php">Estrenos</a>
      <a href="entradas.php">Entradas</a>

      <?php if (isset($_SESSION['alias'])): ?>
        <span>Hola, <strong><?= htmlspecialchars($_SESSION['alias']) ?></strong></span>

        <?php if ($_SESSION['rol'] === 'admin'): ?>
          <a href="panel.php">Panel</a>
        <?php endif; ?>

        <form action="logout.php" method="post" style="display: inline; width: auto;">
          <button type="submit">Cerrar sesión</button>
        </form>
      <?php else: ?>
        <a href="acceso.php">Iniciar sesión</a>
        <a href="registro.php">Registrarse</a>
      <?php endif; ?>
    </nav>
  </header>
  <main class="wrap">
    <p class="etiqueta">Taquilla online</p>
    <h1>Compra de entradas</h1>
    <p>Elige película, sala, asiento, fecha y hora para tu sesión.</p>

    <?php if (!isset($_SESSION['usuario_id'])): ?>
      <section class="panel">
        <p>Debes <a href="acceso.php">iniciar sesión</a> o <a href="registro.php">registrarte</a> para poder comprar entradas.</p>
      </section>
    <?php else: ?>

      <?php if ($compraOk): ?>
        <p style="color: #9effa9; font-weight: bold;">Entrada reservada correctamente.</p>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <p style="color: #ff8585; font-weight: bold;"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <section class="panel" style="margin-bottom: 2rem;">
        <h2>Nueva entrada</h2>
        <form action="entradas.php" method="post">
          <label for="pelicula_id">Película</label>
          <select id="pelicula_id" name="pelicula_id" required>
            <option value="">Selecciona una película</option>
            <?php foreach ($peliculas as $p): ?>
              <option value="<?= $p['id'] ?>" <?= ((string)$p['id'] === (string)$peliculaPreseleccionada) ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['titulo']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label for="sala">Sala</label>
          <select id="sala" name="sala" required>
            <?php foreach ($salasPermitidas as $s): ?>
              <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
            <?php endforeach; ?>
          </select>

          <label for="asiento">Asiento</label>
          <select id="asiento" name="asiento" required>
            <?php foreach ($asientosPermitidos as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>"><?= htmlspecialchars($a) ?></option>
            <?php endforeach; ?>
          </select>

          <label for="fecha">Fecha</label>
          <input id="fecha" name="fecha" type="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>

          <label for="hora">Hora</label>
          <select id="hora" name="hora" required>
            <?php foreach ($horasPermitidas as $h): ?>
              <option value="<?= htmlspecialchars($h) ?>"><?= htmlspecialchars($h) ?></option>
            <?php endforeach; ?>
          </select>

          <button type="submit">Comprar entrada</button>
        </form>
      </section>

      <section>
        <h2>Mis entradas</h2>
        <?php if (empty($misEntradas)): ?>
          <p class="meta">Todavía no has comprado ninguna entrada.</p>
        <?php else: ?>
          <?php foreach ($misEntradas as $ent): ?>
            <article class="panel" style="margin-bottom: 1rem;">
              <h3><?= htmlspecialchars($ent['titulo']) ?></h3>
              <p class="meta">
                <?= htmlspecialchars($ent['sala']) ?> · Asiento <strong><?= htmlspecialchars($ent['asiento']) ?></strong>
                · <?= htmlspecialchars($ent['fecha']) ?> a las <?= htmlspecialchars(substr($ent['hora'], 0, 5)) ?>
              </p>
              <a href="pelicula.php?id=<?= $ent['pelicula_id'] ?>">Ver ficha de la película</a>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

    <?php endif; ?>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>
