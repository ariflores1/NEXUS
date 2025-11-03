<?php
include("config.php");

echo "<h3>VERIFICACIÓN DE ESTRUCTURA DE TABLAS</h3>";

$tablas = ['votacion', 'opcion_votacion', 'voto_usuario'];

foreach ($tablas as $tabla) {
    echo "<h4>Tabla: bdnexus.{$tabla}</h4>";
    $query = "SELECT column_name, data_type, is_nullable 
              FROM information_schema.columns 
              WHERE table_schema = 'bdnexus' AND table_name = '{$tabla}' 
              ORDER BY ordinal_position";
    $result = pg_query($conn, $query);
    $columnas = pg_fetch_all($result) ?: [];
    
    if (empty($columnas)) {
        echo "<p style='color: red;'>❌ La tabla no existe o no tiene columnas</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Columna</th><th>Tipo</th><th>Nulo</th></tr>";
        foreach ($columnas as $col) {
            echo "<tr>";
            echo "<td>{$col['column_name']}</td>";
            echo "<td>{$col['data_type']}</td>";
            echo "<td>{$col['is_nullable']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
?>