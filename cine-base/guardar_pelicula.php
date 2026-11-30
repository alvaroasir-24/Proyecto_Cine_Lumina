<?php
session_start();
require "conexion.php";
require "funciones.php";

// 1. El servidor siempre comprueba permisos antes de procesar cambios
exigirAdmin();

// Solo aceptamos peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: panel.php");
    exit;
}

// 2. Recogemos y limpiamos los datos del formulario
$id           = $_POST['id'] ?? '';
$titulo       = trim($_POST['titulo'] ?? '');
$genero       = trim($_POST['genero'] ?? '');
$duracion     = filter_var($_POST['duracion'] ?? '', FILTER_VALIDATE_INT);
$fechaEstreno = trim($_POST['fecha_estreno'] ?? date('Y-m-d'));
$sinopsis     = trim($_POST['sinopsis'] ?? '');

// 3. Validación en PHP (requisito del PDF)
if ($titulo === '' || strlen($titulo) > 120) {
    $_SESSION['error_panel'] = "El título es obligatorio (máximo 120 caracteres).";
    header("Location: panel.php" . ($id !== '' ? "?editar=" . (int)$id : ""));
    exit;
}

if ($genero === '' || strlen($genero) > 60) {
    $_SESSION['error_panel'] = "El género es obligatorio (máximo 60 caracteres).";
    header("Location: panel.php" . ($id !== '' ? "?editar=" . (int)$id : ""));
    exit;
}

if ($duracion === false || $duracion < 1 || $duracion > 600) {
    $_SESSION['error_panel'] = "La duración debe ser un número entero entre 1 y 600 minutos.";
    header("Location: panel.php" . ($id !== '' ? "?editar=" . (int)$id : ""));
    exit;
}

$fechaObj = DateTime::createFromFormat('Y-m-d', $fechaEstreno);
if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fechaEstreno) {
    $_SESSION['error_panel'] = "La fecha de estreno no es válida (formato YYYY-MM-DD).";
    header("Location: panel.php" . ($id !== '' ? "?editar=" . (int)$id : ""));
    exit;
}

if ($sinopsis === '' || strlen($sinopsis) > 2000) {
    $_SESSION['error_panel'] = "La sinopsis es obligatoria (máximo 2000 caracteres).";
    header("Location: panel.php" . ($id !== '' ? "?editar=" . (int)$id : ""));
    exit;
}

// 4. Si no hay id -> INSERT (nueva película). Si hay id -> UPDATE (editar)
if ($id === '') {
    $stmt = $conexion->prepare(
        "INSERT INTO peliculas (titulo, genero, duracion, sinopsis, fecha_estreno) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$titulo, $genero, $duracion, $sinopsis, $fechaEstreno]);
} else {
    $stmt = $conexion->prepare(
        "UPDATE peliculas SET titulo = ?, genero = ?, duracion = ?, sinopsis = ?, fecha_estreno = ? WHERE id = ?"
    );
    $stmt->execute([$titulo, $genero, $duracion, $sinopsis, $fechaEstreno, (int)$id]);
}

// 5. Redirección tras POST correcto (evita duplicados al recargar con F5)
header("Location: panel.php");
exit;
?>