========================================================================
PROYECTO CINE LUMINA · IMPLANTACIÓN DE APLICACIONES WEB (2.º ASIR)
========================================================================

1. REQUISITOS Y PASOS DE INSTALACIÓN
------------------------------------------------------------------------
- Entorno: Apache2 + PHP 8 (con extensión pdo_mysql) + MariaDB/MySQL.
- Credenciales de base de datos configuradas en conexion.php e instalar.php:
    Servidor:   localhost
    Base datos: cine_lumina (UTF-8 / utf8mb4)
    Usuario:    alvarom_proyecto
    Contraseña: peque

Permisos necesarios en MySQL/MariaDB antes de instalar:
    CREATE USER IF NOT EXISTS 'alvarom_proyecto'@'localhost' IDENTIFIED BY 'peque';
    GRANT CREATE ON *.* TO 'alvarom_proyecto'@'localhost';
    GRANT ALL PRIVILEGES ON cine_lumina.* TO 'alvarom_proyecto'@'localhost';
    FLUSH PRIVILEGES;

Ejecución del instalador:
1. Copiar o enlazar la carpeta cine-base en el DocumentRoot de Apache
   (por ejemplo: /var/www/html/cine-base).
2. Abrir en el navegador local:
       http://localhost/cine-base/instalar.php
3. El script crea la base de datos cine_lumina, las tres tablas (usuarios,
   peliculas y resenas con ON DELETE CASCADE e índice idx_resenas_pelicula),
   inserta las 3 películas iniciales y crea las 3 cuentas de prueba con sus
   contraseñas cifradas mediante password_hash().

Restricción del instalador al entorno local:
Al inicio de instalar.php (y de rendimiento.php) se comprueba la IP de origen
mediante $_SERVER['REMOTE_ADDR']. Solo se permite la ejecución si la petición
procede de 127.0.0.1 o ::1 (localhost); cualquier acceso remoto recibe un
código HTTP 403 ("Acceso restringido al entorno local.").


2. URL INICIAL Y CREDENCIALES DE PRUEBA
------------------------------------------------------------------------
- URL inicial (cartelera):  http://localhost/cine-base/index.php
- Solo estrenos (< 2 sem):  http://localhost/cine-base/estrenos.php
- Compra de entradas:       http://localhost/cine-base/entradas.php
- Registro de usuarios:     http://localhost/cine-base/registro.php
- Acceso / Login:           http://localhost/cine-base/acceso.php
- Panel de administración:  http://localhost/cine-base/panel.php
- Medición de rendimiento:  http://localhost/cine-base/rendimiento.php
- Diagrama E/R (draw.io):   cine-base/diagrama_er.drawio

Credenciales ficticias creadas por instalar.php:
- Administrador:  alias: admin  |  contraseña: admin1234  |  rol: admin
- Público 1:      alias: alex   |  contraseña: alex1234   |  rol: publico
- Público 2:      alias: sam    |  contraseña: sam1234    |  rol: publico


3. RESULTADOS DE LAS PRUEBAS OBLIGATORIAS
------------------------------------------------------------------------
- Ampliación 2 · Registro público de usuarios (registro.php):
  Se añadió el enlace "Registrarse" junto a "Iniciar sesión" en la barra de
  navegación. Cualquier visitante puede crear una cuenta con rol 'publico',
  validando longitud del alias (2-40), contraseña (mín. 4 y coincidencia),
  alias único y cifrado con password_hash(). Tras registrarse inicia sesión
  automáticamente (session_regenerate_id(true)) y redirige a index.php.

- Ampliación 2 · Venta de entradas (entradas.php y tabla entradas):
  Los usuarios identificados pueden comprar entradas eligiendo película, sala
  (Sala 1, Sala 2, Sala 3 IMAX, Sala 4 VOSE), asiento (A1..E8), fecha y hora
  (16:30, 19:00, 21:30, 23:15). El servidor valida todos los campos, toma el
  usuario_id de la sesión, comprueba que el asiento no esté ocupado (índice
  UNIQUE (pelicula_id, sala, fecha, hora, asiento)) y muestra el historial en
  "Mis entradas". Las peticiones POST sin sesión devuelven HTTP 403.

- Sección Estrenos (< 2 semanas):
  La tabla peliculas incorpora la columna fecha_estreno (DATE, por defecto
  CURRENT_DATE). Tanto la sección "Estrenos" en index.php como la página
  dedicada estrenos.php filtran las películas con fecha menor a 2 semanas
  mediante: WHERE fecha_estreno >= DATE_SUB(CURDATE(), INTERVAL 14 DAY).
  Al pinchar en el título o enlace "Estrenos" se redirige a estrenos.php,
  donde se muestran únicamente los estrenos recientes. Desde panel.php se
  puede indicar o editar la fecha de estreno de cada película.

- Instalación desde cero:
  Se eliminó cine_lumina y se ejecutó instalar.php desde localhost. Se
  verificaron en MariaDB las 3 tablas (usuarios, peliculas, resenas), el
  índice idx_resenas_pelicula, las 3 películas iniciales y los 3 usuarios con
  hash generado por password_hash().

- Alta, edición y borrado en cascada:
  Como admin se añadió una nueva película desde panel.php, apareció
  automáticamente en index.php y abrió su ficha dinámica en pelicula.php?id=...
  Al editar su título se actualizó en ambas vistas. Tras probar reseñas sobre
  ella, se pulsó Borrar, se mostró el aviso de eliminación de reseñas
  asociadas, se confirmó por POST en borrar_pelicula.php y desaparecieron tanto
  la ficha (mostrando "Película no encontrada") como sus reseñas en la tabla
  resenas gracias a ON DELETE CASCADE.

- Autenticación, persistencia y aislamiento:
  * Contraseña incorrecta rechazada en acceso.php con mensaje de error.
  * Sesiones simultáneas (alex en ventana normal y sam en ventana privada):
    cada ventana conserva su alias al navegar y cerrar sesión mediante POST en
    logout.php en una no cierra la otra; las peticiones GET a logout.php no
    cierran la sesión.
  * Un visitante sin sesión que abre panel.php es redirigido a acceso.php
    (HTTP 302) y una cuenta de público (sam o alex) recibe HTTP 403.
  * Peticiones POST directas sin sesión o sin rol admin a guardar_pelicula.php,
    borrar_pelicula.php y guardar_resena.php devuelven HTTP 403.
  * Enviar otro usuario_id por POST en guardar_resena.php no permite suplantar
    cuentas, ya que el autor se obtiene siempre de $_SESSION['usuario_id'].

- Reseñas, validaciones y protección XSS:
  * En una película sin votos se muestra "Sin valoraciones".
  * Con alex (nota 5) y sam (nota 2) en la misma película el resultado es
    "3,5 de 5 · 2 valoraciones".
  * Al intentar publicar una segunda reseña en la misma película se impide y
    se muestra el aviso correspondiente.
  * Notas fuera de rango (ej. 6) y comentarios vacíos o menores de 5
    caracteres tras trim() son rechazados por la validación PHP.
  * El texto "<b>Hola</b>" se escapa con htmlspecialchars() y se muestra
    literalmente como texto plano, sin renderizar etiquetas HTML.

- Medición de rendimiento (rendimiento.php):
  Consulta medida: SELECT AVG(nota) AS media, COUNT(*) AS total
                   FROM resenas WHERE pelicula_id = ?
  Número de reseñas de prueba en la tabla: 2
  Tiempos en 3 repeticiones con la misma conexión PDO abierta (película ID 1):
    * Repetición 1: 0,226 ms (media: 4.0000, votos: 2)
    * Repetición 2: 0,159 ms (media: 4.0000, votos: 2)
    * Repetición 3: 0,197 ms (media: 4.0000, votos: 2)
  Plan de ejecución (EXPLAIN):
    id:            1
    select_type:   SIMPLE
    table:         resenas
    type:          ref
    possible_keys: idx_resenas_pelicula
    key:           idx_resenas_pelicula
    key_len:       4
    ref:           const
    rows:          2
    Extra:         (vacío)
  Conclusión:
    El tiempo de ejecución es inferior a 0,25 ms en las tres repeticiones.
    EXPLAIN confirma que el índice idx_resenas_pelicula aparece como candidato
    y es utilizado por el optimizador (type: ref), evitando recorrer toda la
    tabla y garantizando un acceso rápido conforme crezcan las reseñas.


4. FICHA TÉCNICA
------------------------------------------------------------------------
1) Tres lenguajes utilizados para generar respuestas en el servidor y un
   entorno o framework web de cada uno:
   - PHP: Laravel (o Symfony).
   - Python: Django (o Flask).
   - JavaScript (Node.js): Express.

2) Tres gestores de bases de datos de uso web, cuál usamos y papel de PDO:
   - Gestores: MariaDB/MySQL, PostgreSQL y SQLite.
   - En esta aplicación utilizamos MariaDB (compatible con MySQL).
   - Papel de PDO (PHP Data Objects): ofrece una capa unificada de acceso a
     bases de datos desde PHP. Permite centralizar la conexión con utf8mb4,
     ejecutar consultas preparadas con parámetros para prevenir inyecciones SQL
     y gestionar errores de forma segura mediante excepciones
     (PDO::ERRMODE_EXCEPTION).

3) Fichero donde PHP genera HTML (qué se ejecuta en el servidor y qué recibe
   el navegador):
   - Ejemplo: index.php (o pelicula.php).
   - En el servidor (Apache + PHP): se inicia la sesión, se conecta con
     MariaDB mediante PDO, se consultan las películas de la base de datos, se
     evalúan las condiciones de sesión/rol y se ejecuta el bucle foreach que
     genera las tarjetas escapando los textos con htmlspecialchars().
   - Lo que recibe el navegador: únicamente el código HTML ya renderizado y
     la hoja de estilos CSS enlazada, sin rastro del código PHP, las consultas
     SQL ni las credenciales de acceso a la base de datos.


5. DIAGRAMA E/R DE LA BASE DE DATOS (cine_lumina)
------------------------------------------------------------------------
El diagrama Entidad-Relación se encuentra en: cine-base/diagrama_er.drawio
(abrir con draw.io / app.diagrams.net).

Cardinalidades y reglas de integridad:
- usuarios (1) --- (N) resenas: un usuario puede escribir muchas reseñas, pero
  solo una por película (UNIQUE (usuario_id, pelicula_id)).
- peliculas (1) --- (N) resenas: una película recibe muchas reseñas; al borrar
  la película se borran en cascada (ON DELETE CASCADE).
- usuarios (1) --- (N) entradas: un usuario puede comprar muchas entradas.
- peliculas (1) --- (N) entradas: una película emite muchas entradas con
  unicidad de asiento por sesión (UNIQUE (pelicula_id, sala, fecha, hora,
  asiento)) y borrado en cascada (ON DELETE CASCADE).
