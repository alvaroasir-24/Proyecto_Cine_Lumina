<?php

session_start();

// El enunciado exige cerrar sesión solo mediante POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_unset();
    session_destroy();
}

header("Location: index.php");
exit;

?>