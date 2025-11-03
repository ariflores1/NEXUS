<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
header('Content-Type: application/json; charset=utf-8');

try {
    // Consulta específica para la estructura de tu tabla
    $query = "
        SELECT 
            id,
            tipo,
            prioridad,
            titulo,
            descripcion,
            ubicacion,
            contacto,
            archivo,
            fecha_reporte,
            estado,
            tecnico_asignado
        FROM bdnexus.incidente 
        ORDER BY fecha_reporte DESC
    ";
    
    $result = pg_query($conn, $query);
    
    if (!$result) {
        throw new Exception("Error en la consulta: " . pg_last_error($conn));
    }
    
    $incidentes = [];
    while ($row = pg_fetch_assoc($result)) {
        $incidentes[] = $row;
    }
    
    echo json_encode([
        "success" => true,
        "data" => $incidentes,
        "total" => count($incidentes),
        "message" => "Incidentes obtenidos correctamente"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage(),
        "data" => []
    ]);
}

pg_close($conn);
?>