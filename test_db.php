<?php
require_once "config.php"; // usa tu conexión existente

echo "<h2>✅ Conexión exitosa a la base de datos bdnexus</h2>";
echo "<h3>🔍 Probando conexión a PostgreSQL...</h3>";

// Ejecutar una consulta de prueba
$query = "SELECT table_name FROM information_schema.tables WHERE table_schema = 'bdnexus'";
$result = pg_query($conn, $query);

if (!$result) {
    die("<p style='color:red;'>❌ Error en la consulta: " . pg_last_error($conn) . "</p>");
}

echo "<p style='color:green;'>✅ Conexión exitosa. Tablas encontradas:</p><ul>";

while ($row = pg_fetch_assoc($result)) {
    echo "<li>" . htmlspecialchars($row['table_name']) . "</li>";
}

echo "</ul>";

// Prueba de inserción (opcional, para tabla existente)
echo "<hr><h3>🧪 Prueba de inserción en tabla log_actividad</h3>";
$insert = "INSERT INTO bdnexus.log_actividad (usuario_id, accion) VALUES (1, 'Prueba de conexión desde PHP')";
if (pg_query($conn, $insert)) {
    echo "<p style='color:green;'>✅ Inserción de prueba realizada correctamente.</p>";
} else {
    echo "<p style='color:red;'>❌ Error al insertar: " . pg_last_error($conn) . "</p>";
}
?>
