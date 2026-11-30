<?php

try {

    $conexion = new PDO(
        "mysql:host=localhost;dbname=cine_lumina;charset=utf8mb4",
        "alvarom_proyecto",
        "peque"
    );

    $conexion->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die("Error de conexión con la base de datos.");

}
?>