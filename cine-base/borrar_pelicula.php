<?php
session_start();
require "conexion.php";
require "funciones.php";

// Comprueba permisos de admin tanto al entrar (GET) como al borrar (POST)
exigirAdmin();

// 1. Si llega por POST, ejecutamos el borrado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';

    if (ctype_digit((string)$id)) {
        // Gracias a ON DELETE CASCADE, MySQL borra también sus reseñas
        $stmt = $conexion->prepare("DELETE FROM peliculas WHERE id = ?");
        $stmt->execute([(int)$id]);
    }

    header("Location: panel.php");
    exit;
}

// 2. Si llega por GET, cargamos la película para pedir confirmación
$id = $_GET['id'] ?? '';
$pelicula = null;

if (ctype_digit((string)$id)) {
    $stmt = $conexion->prepare("SELECT * FROM peliculas WHERE id = ?");
    $stmt->execute([(int)$id]);
    $pelicula = $stmt->fetch();
}

if (!$pelicula) {
    header("Location: panel.php");
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Borrar película · Cine Lumina</title>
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
    <h1>Confirmar borrado</h1>
    <section class="panel">
      <p>¿Seguro que quieres borrar la película <strong><?= htmlspecialchars($pelicula['titulo']) ?></strong>?</p>
      <p style="color: #ff8585;"><strong>Aviso:</strong> al borrar esta película se eliminarán también todas las reseñas asociadas.</p>

      <form action="borrar_pelicula.php" method="post">
        <input type="hidden" name="id" value="<?= $pelicula['id'] ?>">
        <button type="submit">Sí, borrar película</button>
        <a href="panel.php">Cancelar</a>
      </form>
    </section>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>