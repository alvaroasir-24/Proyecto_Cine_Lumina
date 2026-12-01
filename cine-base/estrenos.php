<?php
session_start();
require "conexion.php";

// Películas añadidas con fecha menor a 2 semanas (14 días)
$consultaEstrenos = $conexion->query(
    "SELECT * FROM peliculas
     WHERE fecha_estreno >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
     ORDER BY fecha_estreno DESC, id DESC"
);
$estrenos = $consultaEstrenos->fetchAll();

// Clases y símbolos de los carteles de la maqueta (con respaldo genérico para películas nuevas)
$carteles = [
    1 => ['clase' => 'orbita',     'simbolo' => '✦'],
    2 => ['clase' => 'faro',       'simbolo' => '◈'],
    3 => ['clase' => 'medianoche', 'simbolo' => '▰'],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Estrenos · Cine Lumina</title>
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
    <p><a href="index.php">← Volver a toda la cartelera</a></p>
    <p class="etiqueta">Últimas 2 semanas</p>
    <h1>Estrenos</h1>
    <p>Películas añadidas con fecha menor a dos semanas.</p>

    <?php if (empty($estrenos)): ?>
      <p class="meta">No hay estrenos publicados en las últimas dos semanas.</p>
    <?php else: ?>
      <section class="cartelera" aria-label="Estrenos recientes">
        <?php foreach ($estrenos as $peli): ?>
          <?php $cartel = $carteles[$peli['id']] ?? ['clase' => 'orbita', 'simbolo' => '★']; ?>
          <article class="tarjeta">
            <div class="cartel <?= $cartel['clase'] ?>" aria-hidden="true"><?= $cartel['simbolo'] ?></div>
            <div class="contenido">
              <h2><?= htmlspecialchars($peli['titulo']) ?></h2>
              <p class="meta"><?= htmlspecialchars($peli['genero']) ?> · <?= $peli['duracion'] ?> min · <?= htmlspecialchars($peli['fecha_estreno']) ?></p>
              <a class="boton" href="pelicula.php?id=<?= $peli['id'] ?>" aria-label="Ver ficha de <?= htmlspecialchars($peli['titulo']) ?>">Ver ficha</a>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>
