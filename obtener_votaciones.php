<?php
session_start();
include("config.php");

header('Content-Type: application/json');

if (!isset($_SESSION["usuario_id"])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$usuario_rol = $_SESSION["usuario_rol"];

try {
    // Obtener votaciones activas y futuras
    $query = "
        SELECT 
            v.id_votacion,
            v.titulo,
            v.descripcion,
            v.fecha_creacion,
            v.fecha_fin,
            v.estado,
            CASE 
                WHEN CURRENT_DATE > v.fecha_fin THEN 'finalizada'
                WHEN CURRENT_DATE <= v.fecha_fin THEN 'activa'
            END as estado_actual,
            EXISTS (
                SELECT 1 FROM bdnexus.voto_usuario vu 
                WHERE vu.votacion_id = v.id_votacion AND vu.usuario_id = $1
            ) as ya_voto
        FROM bdnexus.votacion v
        WHERE v.estado = 'activa'
        ORDER BY v.fecha_fin ASC, v.fecha_creacion DESC
    ";
    
    $result = pg_query_params($conn, $query, [$usuario_id]);
    
    $votaciones = [];
    while ($row = pg_fetch_assoc($result)) {
        // Obtener opciones para cada votación
        $query_opciones = "
            SELECT 
                ov.id_opcion,
                ov.texto_opcion,
                ov.votos
            FROM bdnexus.opcion_votacion ov
            WHERE ov.votacion_id = $1
            ORDER BY ov.id_opcion
        ";
        
        $result_opciones = pg_query_params($conn, $query_opciones, [$row['id_votacion']]);
        $opciones = [];
        
        while ($opcion = pg_fetch_assoc($result_opciones)) {
            $opciones[] = $opcion;
        }
        
        $row['opciones'] = $opciones;
        $votaciones[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'votaciones' => $votaciones
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar votaciones: ' . $e->getMessage()
    ]);
}
?>