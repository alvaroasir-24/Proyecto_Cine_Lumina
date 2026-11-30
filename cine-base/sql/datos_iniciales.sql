USE cine_lumina;

INSERT INTO peliculas (titulo, genero, duracion, sinopsis, fecha_estreno) VALUES
('Órbita 9', 'Ciencia ficción', 108, 'Una técnica de comunicaciones recibe una señal procedente de una estación que lleva años deshabitada.', DATE_SUB(CURDATE(), INTERVAL 30 DAY)),
('El último faro', 'Misterio', 96, 'Una tormenta aísla a una pequeña comunidad costera. La farera descubre que alguien utiliza su luz para enviar mensajes.', DATE_SUB(CURDATE(), INTERVAL 20 DAY)),
('Tren de medianoche', 'Aventura', 113, 'Dos viajeros suben al último tren de la noche y descubren que deben resolver un enigma antes de la siguiente parada.', DATE_SUB(CURDATE(), INTERVAL 5 DAY));
