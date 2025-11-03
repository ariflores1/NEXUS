<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
header('Content-Type: application/json; charset=utf-8');

// Obtener avisos activos relacionados con incidencias abiertas
$query = "
    SELECT 
        a.id_aviso,
        a.tipo_aviso,
        a.titulo,
        a.descripcion,
        a.prioridad,
        a.estado,
        a.fecha_creacion,
        a.ubicacion,
        i.estado as estado_incidente,
        i.tipo as tipo_incidente
    FROM bdnexus.avisos a
    LEFT JOIN bdnexus.incidente i ON a.id_incidente = i.id
    WHERE a.estado = 'activo'
      AND (i.estado IN ('PENDIENTE', 'EN PROGRESO', 'ABIERTO') OR i.estado IS NULL)
    ORDER BY a.fecha_creacion DESC
";

$result = pg_query($conn, $query);

if (!$result) {
    echo json_encode([
        "success" => false, 
        "message" => "Error al obtener avisos: " . pg_last_error($conn)
    ]);
    pg_close($conn);
    exit;
}

$avisos = [];
while ($row = pg_fetch_assoc($result)) {
    $avisos[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $avisos,
    "total" => count($avisos)
]);

pg_close($conn);
?>