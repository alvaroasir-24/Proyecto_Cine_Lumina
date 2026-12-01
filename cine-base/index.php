<?php
session_start();
require "conexion.php";

// Obtenemos todas las películas de la base de datos
$consulta = $conexion->query("SELECT * FROM peliculas ORDER BY id ASC");
$peliculas = $consulta->fetchAll();

// Obtenemos solo los estrenos (películas con fecha menor a 2 semanas / 14 días)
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
  <title>Cartelera · Cine Lumina</title>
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
    <p class="etiqueta">Cine Lumina</p>
    <h1>En cartelera</h1>
    <p>Descubre las películas de la semana y las opiniones del público.</p>

    <section aria-label="Estrenos recientes" style="margin-top: 2rem; margin-bottom: 3rem;">
      <h2><a href="estrenos.php">Estrenos</a></h2>
      <p class="meta">Novedades añadidas en las últimas dos semanas. Pincha en <strong>Estrenos</strong> para ver solo esta sección.</p>

      <?php if (empty($estrenos)): ?>
        <p class="meta">No hay estrenos recientes en las últimas dos semanas.</p>
      <?php else: ?>
        <div class="cartelera">
          <?php foreach ($estrenos as $estreno): ?>
            <?php $cartel = $carteles[$estreno['id']] ?? ['clase' => 'orbita', 'simbolo' => '★']; ?>
            <article class="tarjeta">
              <div class="cartel <?= $cartel['clase'] ?>" aria-hidden="true"><?= $cartel['simbolo'] ?></div>
              <div class="contenido">
                <h2><?= htmlspecialchars($estreno['titulo']) ?></h2>
                <p class="meta"><?= htmlspecialchars($estreno['genero']) ?> · <?= $estreno['duracion'] ?> min · <?= htmlspecialchars($estreno['fecha_estreno']) ?></p>
                <a class="boton" href="pelicula.php?id=<?= $estreno['id'] ?>" aria-label="Ver ficha de <?= htmlspecialchars($estreno['titulo']) ?>">Ver ficha</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <h2>Todas las películas</h2>
    <section class="cartelera" aria-label="Películas en cartelera">
      
      <?php foreach ($peliculas as $peli): ?>
        <?php $cartel = $carteles[$peli['id']] ?? ['clase' => 'orbita', 'simbolo' => '★']; ?>
        <article class="tarjeta">
          <div class="cartel <?= $cartel['clase'] ?>" aria-hidden="true"><?= $cartel['simbolo'] ?></div>
          <div class="contenido">
            <h2><?= htmlspecialchars($peli['titulo']) ?></h2>
            <p class="meta"><?= htmlspecialchars($peli['genero']) ?> · <?= $peli['duracion'] ?> min</p>
            <a class="boton" href="pelicula.php?id=<?= $peli['id'] ?>" aria-label="Ver ficha de <?= htmlspecialchars($peli['titulo']) ?>">Ver ficha</a>
          </div>
        </article>
      <?php endforeach; ?>

    </section>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Maqueta del proyecto de IAW</div></footer>
</body>
</html>