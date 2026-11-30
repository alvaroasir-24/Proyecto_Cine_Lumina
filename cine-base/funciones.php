<?php

function exigirAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 1. Si no hay sesión iniciada
    if (!isset($_SESSION['usuario_id'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            http_response_code(403);
            die("Acceso denegado.");
        }
        header("Location: acceso.php");
        exit;
    }

    // 2. Si hay sesión, pero el usuario es 'publico' (no 'admin')
    if (($_SESSION['rol'] ?? '') !== 'admin') {
        http_response_code(403);
        die("Acceso denegado: solo el administrador puede entrar aquí.");
    }
}
?>