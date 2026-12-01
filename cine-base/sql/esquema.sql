CREATE DATABASE IF NOT EXISTS cine_lumina CHARACTER SET utf8mb4;
USE cine_lumina;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alias VARCHAR(40) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('publico', 'admin') NOT NULL DEFAULT 'publico'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peliculas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(120) NOT NULL,
    genero VARCHAR(60) NOT NULL,
    duracion SMALLINT UNSIGNED NOT NULL,
    sinopsis TEXT NOT NULL,
    fecha_estreno DATE NOT NULL DEFAULT (CURRENT_DATE)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resenas (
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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entradas (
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
) ENGINE=InnoDB;
