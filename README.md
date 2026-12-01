<div align="center">

# 🎬 Cine Lumina

**Aplicación web dinámica de cartelera, estrenos y reseñas de cine en PHP, PDO y MariaDB/MySQL**

*Proyecto de Implantación de Aplicaciones Web (IAW) · 2.º ASIR*

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-MySQL-003545?style=for-the-badge&logo=mariadb&logoColor=white)
![PDO](https://img.shields.io/badge/Acceso_BD-PDO_utf8mb4-4479A1?style=for-the-badge)
![Apache](https://img.shields.io/badge/Servidor-Apache2-D22128?style=for-the-badge&logo=apache&logoColor=white)

</div>

---

## ✨ Funcionalidades principales

- 🎞️ **Cartelera dinámica (`index.php`):** listado automático desde la base de datos con enlaces a cada ficha (`pelicula.php?id=...`).
- 🆕 **Sección de Estrenos (`estrenos.php`):** muestra las películas añadidas con fecha de estreno menor a **2 semanas** (`fecha_estreno >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)`). Al pulsar en **Estrenos**, redirige a la vista exclusiva de novedades.
- 📄 **Ficha única de película (`pelicula.php`):** título, género, duración, fecha de estreno, sinopsis, media de valoraciones con 1 decimal y listado de reseñas. Gestiona identificadores inexistentes mostrando *«Película no encontrada»*.
- 🔐 **Sesiones y roles (`acceso.php` / `logout.php`):**
  - Contraseñas cifradas con `password_hash()` y verificadas con `password_verify()`.
  - Regeneración de identificador con `session_regenerate_id(true)`.
  - Cierre de sesión seguro exclusivamente mediante `POST`.
  - Control de acceso en servidor (`exigirAdmin()` en `funciones.php`) con aislamiento entre sesiones.
- 🛠️ **Panel de administración (`panel.php`):** alta, edición y borrado de películas con validación en servidor, patrón PRG (*Post/Redirect/Get*), aviso previo al borrado y eliminación en cascada (`ON DELETE CASCADE`) de reseñas asociadas.
- ⭐ **Reseñas y anti-suplantación (`guardar_resena.php`):** 1 reseña por usuario y película, nota entera de `1` a `5`, comentario de `5` a `500` caracteres, autor obtenido de `$_SESSION['usuario_id']` y escape XSS con `htmlspecialchars()`.
- 🪪 **Registro público de usuarios (`registro.php`):** accesible desde el botón **Registrarse** junto a **Iniciar sesión**, valida alias único y contraseñas, cifra con `password_hash()` e inicia sesión automáticamente con rol `publico`.
- 🎟️ **Taquilla de entradas (`entradas.php`):** permite a los usuarios identificados comprar entradas eligiendo **película, sala, asiento (`A1`–`E8`), fecha y hora**, evitando asientos duplicados por sesión y mostrando el historial en *Mis entradas*.
- ⚡ **Medición de rendimiento (`rendimiento.php`):** tiempos con `microtime(true)` y análisis del plan de ejecución con `EXPLAIN` sobre el índice `idx_resenas_pelicula`.

---

## 📁 Estructura del proyecto

```text
Proyecto_Cine_Lumina/
├── Enunciado_Proyecto_Cine_Lumina.pdf   # Enunciado oficial de la actividad
├── Proyecto_Cine_Lumina_Entrega.zip     # Paquete comprimido listo para entrega
└── cine-base/                           # Aplicación web PHP
    ├── css/
    │   └── estilos.css                  # Hoja de estilos (tema oscuro)
    ├── sql/
    │   ├── esquema.sql                  # Definición de BD, tablas e índices
    │   └── datos_iniciales.sql          # 3 películas de ejemplo
    ├── conexion.php                     # Conexión centralizada PDO (utf8mb4)
    ├── instalar.php                     # Instalador local (BD, tablas, datos y usuarios)
    ├── funciones.php                    # Control de permisos (exigirAdmin)
    ├── index.php                        # Cartelera principal + sección Estrenos
    ├── estrenos.php                     # Vista exclusiva de estrenos (< 2 semanas)
    ├── pelicula.php                     # Ficha dinámica y reseñas
    ├── acceso.php                       # Inicio de sesión
    ├── registro.php                     # Registro público de nuevos usuarios
    ├── entradas.php                     # Taquilla (sala, película, asiento, fecha y hora)
    ├── logout.php                       # Cierre de sesión por POST
    ├── panel.php                        # Panel de administración
    ├── guardar_pelicula.php             # Alta y edición de películas (POST)
    ├── borrar_pelicula.php              # Confirmación y borrado en cascada (POST)
    ├── guardar_resena.php               # Publicación de reseñas (POST)
    ├── rendimiento.php                  # Pruebas de rendimiento (microtime + EXPLAIN)
    ├── prueba_conexion.php              # Test rápido de conexión PDO
    ├── diagrama_er.drawio               # Diagrama Entidad-Relación en draw.io
    └── README.txt                       # Memoria de pruebas y ficha técnica
```

---

## 🚀 Instalación y puesta en marcha

### 1. Arrancar servicios y preparar permisos en MariaDB
```bash
sudo systemctl start apache2 mariadb
sudo mysql
```

```sql
CREATE USER IF NOT EXISTS 'alvarom_proyecto'@'localhost' IDENTIFIED BY 'peque';
GRANT CREATE ON *.* TO 'alvarom_proyecto'@'localhost';
GRANT ALL PRIVILEGES ON cine_lumina.* TO 'alvarom_proyecto'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```
*(En `conexion.php` e `instalar.php` el usuario configurado es `alvarom_proyecto` con contraseña `peque`).*

### 2. Ejecutar el instalador local
1. Enlazar o copiar `cine-base/` dentro del `DocumentRoot` de Apache (`/var/www/html/cine-base`).
2. Abrir en el navegador local: **`http://localhost/cine-base/instalar.php`**
   > 🔒 Por seguridad, `instalar.php` y `rendimiento.php` comprueban `$_SERVER['REMOTE_ADDR']` y devuelven `HTTP 403` si la petición no procede de `127.0.0.1` o `::1`.

### 3. URLs principales
| Sección | URL |
| :--- | :--- |
| 🎞️ Cartelera | `http://localhost/cine-base/index.php` |
| 🆕 Estrenos (< 2 semanas) | `http://localhost/cine-base/estrenos.php` |
| 🎟️ Entradas | `http://localhost/cine-base/entradas.php` |
| 🪪 Registro | `http://localhost/cine-base/registro.php` |
| 🔐 Iniciar sesión | `http://localhost/cine-base/acceso.php` |
| 🛠️ Panel de administración | `http://localhost/cine-base/panel.php` |
| ⚡ Rendimiento y `EXPLAIN` | `http://localhost/cine-base/rendimiento.php` |
| 🗺️ Diagrama E/R | [`cine-base/diagrama_er.drawio`](cine-base/diagrama_er.drawio) |

---

## 🔑 Cuentas de prueba

| Alias | Contraseña | Rol | Permisos |
| :--- | :--- | :--- | :--- |
| `admin` | `admin1234` | `admin` | Acceso completo al panel (alta, edición, borrado) y reseñas |
| `alex` | `alex1234` | `publico` | Navegación y publicación de reseñas (sin acceso al panel) |
| `sam` | `sam1234` | `publico` | Navegación y publicación de reseñas (sin acceso al panel) |

---

## 📊 Rendimiento y pruebas (`microtime` + `EXPLAIN`)

Consulta evaluada en `rendimiento.php`:
```sql
SELECT AVG(nota) AS media, COUNT(*) AS total FROM resenas WHERE pelicula_id = ?
```

| Repetición | Tiempo | Resultado |
| :---: | :---: | :--- |
| 1 | `0,226 ms` | media `4.0000` · 2 votos |
| 2 | `0,159 ms` | media `4.0000` · 2 votos |
| 3 | `0,197 ms` | media `4.0000` · 2 votos |

- **Plan `EXPLAIN`:** `select_type: SIMPLE` · `table: resenas` · `type: ref` · `possible_keys: idx_resenas_pelicula` · `key: idx_resenas_pelicula` · `key_len: 4` · `rows: 2`.
- **Conclusión:** El optimizador utiliza el índice `idx_resenas_pelicula` (`type: ref`) evitando recorrer la tabla completa, manteniendo tiempos por debajo de `0,25 ms`.

---

<details>
<summary>📘 <strong>Ficha técnica del proyecto (respuestas teóricas)</strong></summary>

1. **Tres lenguajes de servidor y su framework/entorno:**
   - **PHP:** Laravel / Symfony
   - **Python:** Django / Flask
   - **JavaScript (Node.js):** Express
2. **Tres gestores de bases de datos web, gestor usado y papel de PDO:**
   - **Gestores:** MariaDB/MySQL, PostgreSQL y SQLite.
   - **Usado:** MariaDB (`cine_lumina`, `utf8mb4`).
   - **PDO:** Proporciona una interfaz unificada en PHP para centralizar la conexión, ejecutar consultas preparadas contra inyecciones SQL y gestionar errores mediante excepciones (`PDO::ERRMODE_EXCEPTION`).
3. **Generación de HTML en servidor vs. navegador (`index.php`):**
   - **Servidor (Apache + PHP):** inicia sesión, conecta por PDO, consulta las películas/estrenos y ejecuta los bucles `foreach` escapando salidas con `htmlspecialchars()`.
   - **Navegador:** recibe únicamente el HTML ya renderizado y el CSS, sin código PHP, SQL ni credenciales.

</details>

---

## 🗺️ Diagrama Entidad-Relación (E/R)

El diagrama único de la base de datos `cine_lumina` (`usuarios`, `peliculas`, `resenas` y `entradas`) está guardado en formato **draw.io** en [`cine-base/diagrama_er.drawio`](cine-base/diagrama_er.drawio).
