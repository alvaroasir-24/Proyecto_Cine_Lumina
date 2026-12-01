<?php
session_start();
require "conexion.php";

$error = "";

// Comprobamos si el usuario ha pulsado el botón "Entrar" (envío por POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alias    = trim($_POST['alias'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($alias !== '' && $password !== '') {
        // 1. Buscamos el usuario por su alias
        $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE alias = ?");
        $stmt->execute([$alias]);
        $usuario = $stmt->fetch();

        // 2. Comprobamos la contraseña cifrada con password_verify
        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            // Regeneramos el ID de sesión por seguridad (requisito del PDF)
            session_regenerate_id(true);

            // Guardamos los datos clave en la sesión
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['alias']      = $usuario['alias'];
            $_SESSION['rol']        = $usuario['rol'];

            // Redirigimos a la cartelera
            header("Location: index.php");
            exit;
        } else {
            $error = "El alias o la contraseña son incorrectos.";
        }
    } else {
        $error = "Por favor, completa todos los campos.";
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · Cine Lumina</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <nav class="wrap" aria-label="Navegación principal">
      <a class="marca" href="index.php">Cine Lumina</a>
      <a href="index.php">Cartelera</a>
      <a href="estrenos.php">Estrenos</a>
      <a href="entradas.php">Entradas</a>
      <a href="acceso.php">Iniciar sesión</a>
      <a href="registro.php">Registrarse</a>
    </nav>
  </header>
  <main class="wrap">
    <h1>Iniciar sesión</h1>

    <?php if ($error !== ""): ?>
      <p style="color: #ff8585; font-weight: bold;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="acceso.php">
      <label for="alias">Alias</label>
      <input id="alias" name="alias" autocomplete="username" required>

      <label for="password">Contraseña</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>

      <!-- Le quitamos el "disabled" que venía en la maqueta para que se pueda enviar -->
      <button type="submit">Entrar</button>
    </form>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Maqueta del proyecto de IAW</div></footer>
</body>
</html>