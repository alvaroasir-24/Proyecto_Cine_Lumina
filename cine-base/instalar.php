<?php

// Restricción al entorno local (requisito 1 del PDF)
if (isset($_SERVER['REMOTE_ADDR']) && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    http_response_code(403);
    die("Acceso restringido al entorno local.");
}

$servidor = "localhost";
$usuario  = "alvarom_proyecto";
$clave    = "peque";

try {
    // 1. Conexión a MySQL
    $conexion = new PDO("mysql:host=$servidor;charset=utf8mb4", $usuario, $clave);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Crear base de datos
    $conexion->exec("CREATE DATABASE IF NOT EXISTS cine_lumina CHARACTER SET utf8mb4");
    $conexion->exec("USE cine_lumina");

    // 3. Crear las 3 tablas (siguiendo esquema.sql)
    $conexion->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        alias VARCHAR(40) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        rol ENUM('publico', 'admin') NOT NULL DEFAULT 'publico'
    ) ENGINE=InnoDB");

    $conexion->exec("CREATE TABLE IF NOT EXISTS peliculas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        titulo VARCHAR(120) NOT NULL,
        genero VARCHAR(60) NOT NULL,
        duracion SMALLINT UNSIGNED NOT NULL,
        sinopsis TEXT NOT NULL,
        fecha_estreno DATE NOT NULL DEFAULT (CURRENT_DATE)
    ) ENGINE=InnoDB");

    // Por si la tabla ya existía sin la columna fecha_estreno
    $conexion->exec("ALTER TABLE peliculas ADD COLUMN IF NOT EXISTS fecha_estreno DATE NOT NULL DEFAULT (CURRENT_DATE)");

    $conexion->exec("CREATE TABLE IF NOT EXISTS resenas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT UNSIGNED NOT NULL,
        pelicula_id INT UNSIGNED NOT NULL,
        nota TINYINT UNSIGNED NOT NULL,
        comentario VARCHAR(500) NOT NULL,
        CHECK (nota BETWEEN 1 AND 5),
        UNIQUE (usuario_id, pelicula_id),
        INDEX idx_resenas_pelicula (pelicula_id),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    $conexion->exec("CREATE TABLE IF NOT EXISTS entradas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT UNSIGNED NOT NULL,
        pelicula_id INT UNSIGNED NOT NULL,
        sala VARCHAR(30) NOT NULL,
        asiento VARCHAR(10) NOT NULL,
        fecha DATE NOT NULL,
        hora TIME NOT NULL,
        UNIQUE (pelicula_id, sala, fecha, hora, asiento),
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 4. Insertar las 3 películas iniciales (con fechas variadas para probar Estrenos < 2 semanas)
    $conexion->exec("INSERT IGNORE INTO peliculas (id, titulo, genero, duracion, sinopsis, fecha_estreno) VALUES
        (1, 'Órbita 9', 'Ciencia ficción', 108, 'Una técnica de comunicaciones recibe una señal procedente de una estación que lleva años deshabitada.', DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
        (2, 'El último faro', 'Misterio', 96, 'Una tormenta aísla a una pequeña comunidad costera. La farera descubre que alguien utiliza su luz para enviar mensajes.', DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
        (3, 'Tren de medianoche', 'Aventura', 113, 'Dos viajeros suben al último tren de la noche y descubren que deben resolver un enigma antes de la siguiente parada.', DATE_SUB(CURDATE(), INTERVAL 5 DAY))");

    // 5. Insertar usuarios de prueba con contraseñas cifradas
    $passAdmin = password_hash('admin1234', PASSWORD_DEFAULT);
    $passAlex  = password_hash('alex1234', PASSWORD_DEFAULT);
    $passSam   = password_hash('sam1234', PASSWORD_DEFAULT);

    $conexion->exec("INSERT IGNORE INTO usuarios (alias, password_hash, rol) VALUES
        ('admin', '$passAdmin', 'admin'),
        ('alex', '$passAlex', 'publico'),
        ('sam', '$passSam', 'publico')");

    echo "Base de datos, tablas, películas y usuarios creados correctamente.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>