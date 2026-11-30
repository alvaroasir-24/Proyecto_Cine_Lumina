<?php
session_start();
require "conexion.php";

// 1. Solo aceptamos POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// 2. Comprobar que el usuario ha iniciado sesión (requisito del PDF)
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(403);
    die("Acceso denegado: debes iniciar sesión para publicar una reseña.");
}

// 3. El autor SIEMPRE se toma de la sesión (nunca de $_POST, evita suplantación)
$usuarioId  = (int)$_SESSION['usuario_id'];
$peliculaId = filter_var($_POST['pelicula_id'] ?? '', FILTER_VALIDATE_INT);
$nota       = filter_var($_POST['nota'] ?? '', FILTER_VALIDATE_INT);
$comentario = trim($_POST['comentario'] ?? '');

if ($peliculaId === false || $peliculaId < 1) {
    header("Location: index.php");
    exit;
}

// 4. Validaciones en PHP (nota 1-5 y comentario 5-500 caracteres)
if ($nota === false || $nota < 1 || $nota > 5) {
    $_SESSION['error_resena'] = "La valoración debe ser un número entero entre 1 y 5.";
    header("Location: pelicula.php?id=" . $peliculaId);
    exit;
}

if (strlen($comentario) < 5 || strlen($comentario) > 500) {
    $_SESSION['error_resena'] = "El comentario debe tener entre 5 y 500 caracteres.";
    header("Location: pelicula.php?id=" . $peliculaId);
    exit;
}

// 5. Comprobar que la película existe
$stmtPeli = $conexion->prepare("SELECT id FROM peliculas WHERE id = ?");
$stmtPeli->execute([$peliculaId]);
if (!$stmtPeli->fetch()) {
    header("Location: index.php");
    exit;
}

// 6. Comprobar si este usuario ya reseñó esta película (evitar duplicados)
$stmtDup = $conexion->prepare(
    "SELECT id FROM resenas WHERE usuario_id = ? AND pelicula_id = ?"
);
$stmtDup->execute([$usuarioId, $peliculaId]);

if ($stmtDup->fetch()) {
    $_SESSION['error_resena'] = "Ya has publicado una reseña para esta película.";
    header("Location: pelicula.php?id=" . $peliculaId);
    exit;
}

// 7. Insertar la reseña con consulta preparada
$stmtInsert = $conexion->prepare(
    "INSERT INTO resenas (usuario_id, pelicula_id, nota, comentario) VALUES (?, ?, ?, ?)"
);
$stmtInsert->execute([$usuarioId, $peliculaId, $nota, $comentario]);

// 8. Redirigir tras POST correcto (PRG)
header("Location: pelicula.php?id=" . $peliculaId);
exit;
?>