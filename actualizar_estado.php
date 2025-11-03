<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

// Capturar datos
$incidenteId = trim($_POST['incidente_id'] ?? '');
$nuevoEstado = trim($_POST['estado'] ?? '');

// Validar
if (empty($incidenteId) || empty($nuevoEstado)) {
    echo json_encode([
        "success" => false, 
        "message" => "Faltan datos requeridos"
    ]);
    exit;
}

// Actualizar estado en la base de datos
$query = "UPDATE bdnexus.incidente SET estado = $1 WHERE id = $2";
$result = pg_query_params($conn, $query, [$nuevoEstado, $incidenteId]);

if ($result) {
    echo json_encode([
        "success" => true,
        "message" => "Estado actualizado correctamente",
        "nuevo_estado" => $nuevoEstado
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error al actualizar estado: " . pg_last_error($conn)
    ]);
}

pg_close($conn);
?>