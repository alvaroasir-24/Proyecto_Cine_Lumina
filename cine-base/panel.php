<?php
session_start();
require "conexion.php";
require "funciones.php";

// Bloquea el acceso si no es administrador
exigirAdmin();

// Recogemos un posible error de validación y lo limpiamos de la sesión
$error = $_SESSION['error_panel'] ?? '';
unset($_SESSION['error_panel']);

// Listamos todas las películas de la base de datos
$consulta = $conexion->query("SELECT * FROM peliculas ORDER BY id ASC");
$peliculas = $consulta->fetchAll();

// Si el admin ha pulsado "Editar", cargamos esa película para rellenar el formulario
$peliculaEditar = null;
if (isset($_GET['editar']) && ctype_digit($_GET['editar'])) {
    $stmt = $conexion->prepare("SELECT * FROM peliculas WHERE id = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $peliculaEditar = $stmt->fetch() ?: null;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel de películas · Cine Lumina</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <nav class="wrap" aria-label="Navegación principal">
      <a class="marca" href="index.php">Cine Lumina</a>
      <a href="index.php">Cartelera</a>
      <a href="estrenos.php">Estrenos</a>
      <a href="entradas.php">Entradas</a>
      <span>Hola, <strong><?= htmlspecialchars($_SESSION['alias']) ?></strong></span>
      <a href="panel.php">Panel</a>
      <form action="logout.php" method="post" style="display: inline; width: auto;">
        <button type="submit">Cerrar sesión</button>
      </form>
    </nav>
  </header>
  <main class="wrap">
    <h1>Administrar películas</h1>

    <section class="panel">
      <h2>Películas registradas</h2>
      <ul>
        <?php foreach ($peliculas as $peli): ?>
          <li style="margin-bottom: .75rem;">
            <strong><?= htmlspecialchars($peli['titulo']) ?></strong>
            (<?= htmlspecialchars($peli['genero']) ?> · <?= $peli['duracion'] ?> min · Estreno: <?= htmlspecialchars($peli['fecha_estreno']) ?>)
            <a class="boton" href="panel.php?editar=<?= $peli['id'] ?>">Editar</a>
            <a class="boton" href="borrar_pelicula.php?id=<?= $peli['id'] ?>">Borrar</a>
          </li>
          <?php endforeach; ?>
      </ul>
    </section>

    <section>
      <h2><?= $peliculaEditar ? 'Editar película' : 'Añadir película' ?></h2>

      <?php if ($error !== ''): ?>
        <p style="color: #ff8585; font-weight: bold;"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <form action="guardar_pelicula.php" method="post">
        <?php if ($peliculaEditar): ?>
          <input type="hidden" name="id" value="<?= $peliculaEditar['id'] ?>">
        <?php endif; ?>

        <label for="titulo">Título</label>
        <input id="titulo" name="titulo" maxlength="120" required
               value="<?= htmlspecialchars($peliculaEditar['titulo'] ?? '') ?>">

        <label for="genero">Género</label>
        <input id="genero" name="genero" maxlength="60" required
               value="<?= htmlspecialchars($peliculaEditar['genero'] ?? '') ?>">

        <label for="duracion">Duración en minutos</label>
        <input id="duracion" name="duracion" type="number" min="1" max="600" required
               value="<?= htmlspecialchars($peliculaEditar['duracion'] ?? '') ?>">

        <label for="fecha_estreno">Fecha de estreno / alta</label>
        <input id="fecha_estreno" name="fecha_estreno" type="date" required
               value="<?= htmlspecialchars($peliculaEditar['fecha_estreno'] ?? date('Y-m-d')) ?>">

        <label for="sinopsis">Sinopsis</label>
        <textarea id="sinopsis" name="sinopsis" rows="4" maxlength="2000" required><?= htmlspecialchars($peliculaEditar['sinopsis'] ?? '') ?></textarea>

        <button type="submit"><?= $peliculaEditar ? 'Actualizar película' : 'Guardar película' ?></button>

        <?php if ($peliculaEditar): ?>
          <a href="panel.php">Cancelar edición</a>
        <?php endif; ?>
      </form>
    </section>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>