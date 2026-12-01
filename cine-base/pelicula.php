<?php
session_start();
require "conexion.php";

// Recoger posible mensaje de error de reseña y limpiarlo
$errorResena = $_SESSION['error_resena'] ?? '';
unset($_SESSION['error_resena']);

// 1. Recogemos el id de la URL (ejemplo: pelicula.php?id=2)
$id = $_GET['id'] ?? null;
$pelicula = null;

// Estilos de cartel (igual que en index.php)
$carteles = [
    1 => ['clase' => 'orbita',     'simbolo' => '✦'],
    2 => ['clase' => 'faro',       'simbolo' => '◈'],
    3 => ['clase' => 'medianoche', 'simbolo' => '▰'],
];

$resumen  = ['media' => null, 'total' => 0];
$resenas  = [];
$yaReseno = false;

if ($id && ctype_digit((string)$id)) {
    $idInt = (int)$id;

    // Datos de la película
    $stmt = $conexion->prepare("SELECT * FROM peliculas WHERE id = ?");
    $stmt->execute([$idInt]);
    $pelicula = $stmt->fetch();

    if ($pelicula) {
        // 2. Consulta de media y número de votos
        $stmtMedia = $conexion->prepare(
            "SELECT AVG(nota) AS media, COUNT(*) AS total FROM resenas WHERE pelicula_id = ?"
        );
        $stmtMedia->execute([$idInt]);
        $resumen = $stmtMedia->fetch();

        // 3. Listado de reseñas con el alias del autor (JOIN)
        $stmtResenas = $conexion->prepare(
            "SELECT r.nota, r.comentario, u.alias
             FROM resenas r
             JOIN usuarios u ON r.usuario_id = u.id
             WHERE r.pelicula_id = ?
             ORDER BY r.id DESC"
        );
        $stmtResenas->execute([$idInt]);
        $resenas = $stmtResenas->fetchAll();

        // 4. Comprobar si el usuario conectado ya ha reseñado esta película
        if (isset($_SESSION['usuario_id'])) {
            $stmtMia = $conexion->prepare(
                "SELECT id FROM resenas WHERE usuario_id = ? AND pelicula_id = ?"
            );
            $stmtMia->execute([(int)$_SESSION['usuario_id'], $idInt]);
            $yaReseno = (bool)$stmtMia->fetch();
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $pelicula ? htmlspecialchars($pelicula['titulo']) . ' · Cine Lumina' : 'Película no encontrada' ?></title>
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

    <?php if (!$pelicula): ?>
      <h1>Película no encontrada</h1>
      <p>La película que buscas no existe o el identificador es incorrecto.</p>
      <p><a class="boton" href="index.php">Volver a la cartelera</a></p>

    <?php else: ?>
      <?php $cartel = $carteles[$pelicula['id']] ?? ['clase' => 'orbita', 'simbolo' => '★']; ?>
      <p><a href="index.php">← Volver a la cartelera</a></p>

      <div class="ficha">
        <div class="cartel <?= $cartel['clase'] ?>" aria-hidden="true"><?= $cartel['simbolo'] ?></div>
        <section>
          <p class="etiqueta"><?= htmlspecialchars($pelicula['genero']) ?> · <?= $pelicula['duracion'] ?> min · Estreno: <?= htmlspecialchars($pelicula['fecha_estreno']) ?></p>
          <h1><?= htmlspecialchars($pelicula['titulo']) ?></h1>
          <p><?= htmlspecialchars($pelicula['sinopsis']) ?></p>

          <?php if ((int)$resumen['total'] === 0): ?>
            <p><strong>Sin valoraciones</strong></p>
          <?php else: ?>
            <?php
              $mediaFormateada = number_format((float)$resumen['media'], 1, ',', '');
              $etiquetaVotos = ((int)$resumen['total'] === 1) ? 'valoración' : 'valoraciones';
            ?>
            <p><strong><?= $mediaFormateada ?> de 5 · <?= (int)$resumen['total'] ?> <?= $etiquetaVotos ?></strong></p>
          <?php endif; ?>
          <p><a class="boton" href="entradas.php?pelicula_id=<?= $pelicula['id'] ?>">Comprar entrada</a></p>
        </section>
      </div>

      <section class="resenas">
        <h2>Reseñas del público</h2>

        <?php if ($errorResena !== ''): ?>
          <p style="color: #ff8585; font-weight: bold;"><?= htmlspecialchars($errorResena) ?></p>
        <?php endif; ?>

        <?php if (empty($resenas)): ?>
          <p class="meta">Todavía no hay reseñas para esta película.</p>
        <?php else: ?>
          <?php foreach ($resenas as $resena): ?>
            <article class="panel">
              <h3><?= htmlspecialchars($resena['alias']) ?> · <?= (int)$resena['nota'] ?> de 5</h3>
              <p><?= htmlspecialchars($resena['comentario']) ?></p>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!isset($_SESSION['usuario_id'])): ?>
          <p><a href="acceso.php">Inicia sesión</a> para publicar tu reseña.</p>
        <?php elseif ($yaReseno): ?>
          <p><strong>Ya has publicado una reseña para esta película.</strong></p>
        <?php else: ?>
          <h3>Publicar tu reseña</h3>
          <form action="guardar_resena.php" method="post">
            <input type="hidden" name="pelicula_id" value="<?= $pelicula['id'] ?>">

            <label for="nota">Valoración</label>
            <select name="nota" id="nota" required>
              <option value="">Selecciona una nota</option>
              <option value="1">1 de 5</option>
              <option value="2">2 de 5</option>
              <option value="3">3 de 5</option>
              <option value="4">4 de 5</option>
              <option value="5">5 de 5</option>
            </select>

            <label for="comentario">Comentario</label>
            <textarea name="comentario" id="comentario" rows="4" minlength="5" maxlength="500" required></textarea>

            <button type="submit">Publicar reseña</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>

  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>