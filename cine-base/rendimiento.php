<?php
// Restricción al entorno local
if (isset($_SERVER['REMOTE_ADDR']) && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    http_response_code(403);
    die("Acceso restringido al entorno local.");
}

require "conexion.php";

$peliculaId = 1;
$sql = "SELECT AVG(nota) AS media, COUNT(*) AS total FROM resenas WHERE pelicula_id = ?";

// Número total de reseñas de prueba en la tabla
$totalResenas = $conexion->query("SELECT COUNT(*) FROM resenas")->fetchColumn();

echo "<h1>Medición de rendimiento · Cine Lumina</h1>";
echo "<p>Total de reseñas en la base de datos: <strong>$totalResenas</strong></p>";

// 3 repeticiones con la misma conexión abierta
$stmt = $conexion->prepare($sql);
echo "<h2>Tiempos de consulta (media y recuento de película ID $peliculaId)</h2><ul>";
for ($i = 1; $i <= 3; $i++) {
    $inicio = microtime(true);
    $stmt->execute([$peliculaId]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $fin = microtime(true);

    $ms = round(($fin - $inicio) * 1000, 3);
    echo "<li>Repetición $i: <strong>{$ms} ms</strong> (media: " . ($resultado['media'] ?? 'NULL') . ", votos: {$resultado['total']})</li>";
}
echo "</ul>";

// Plan de ejecución con EXPLAIN
$explain = $conexion->prepare("EXPLAIN " . $sql);
$explain->execute([$peliculaId]);
$plan = $explain->fetch(PDO::FETCH_ASSOC);

echo "<h2>Resultado de EXPLAIN</h2><pre>";
print_r($plan);
echo "</pre>";
?>