<?php
session_start();
require "conexion.php";

// Si ya hay sesión iniciada, redirigimos a la cartelera
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alias     = trim($_POST['alias'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($alias === '' || strlen($alias) < 2 || strlen($alias) > 40) {
        $error = "El alias debe tener entre 2 y 40 caracteres.";
    } elseif (strlen($password) < 4) {
        $error = "La contraseña debe tener al menos 4 caracteres.";
    } elseif ($password !== $password2) {
        $error = "Las contraseñas no coinciden.";
    } else {
        // Comprobamos si el alias ya está registrado
        $stmtCheck = $conexion->prepare("SELECT id FROM usuarios WHERE alias = ?");
        $stmtCheck->execute([$alias]);

        if ($stmtCheck->fetch()) {
            $error = "Ese alias ya está en uso. Elige otro.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtInsert = $conexion->prepare(
                "INSERT INTO usuarios (alias, password_hash, rol) VALUES (?, ?, 'publico')"
            );
            $stmtInsert->execute([$alias, $hash]);

            // Iniciamos sesión automáticamente tras el registro
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int)$conexion->lastInsertId();
            $_SESSION['alias']      = $alias;
            $_SESSION['rol']        = 'publico';

            header("Location: index.php");
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro de usuario · Cine Lumina</title>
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
    <h1>Crear cuenta</h1>
    <p>Regístrate para poder publicar reseñas y comprar tus entradas.</p>

    <?php if ($error !== ""): ?>
      <p style="color: #ff8585; font-weight: bold;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="registro.php">
      <label for="alias">Alias</label>
      <input id="alias" name="alias" minlength="2" maxlength="40" autocomplete="username" required
             value="<?= htmlspecialchars($_POST['alias'] ?? '') ?>">

      <label for="password">Contraseña</label>
      <input id="password" name="password" type="password" minlength="4" autocomplete="new-password" required>

      <label for="password2">Repite la contraseña</label>
      <input id="password2" name="password2" type="password" minlength="4" autocomplete="new-password" required>

      <button type="submit">Registrarse</button>
    </form>

    <p class="meta">¿Ya tienes cuenta? <a href="acceso.php">Inicia sesión aquí</a>.</p>
  </main>
  <footer><div class="wrap meta">Cine Lumina · Proyecto de IAW</div></footer>
</body>
</html>
