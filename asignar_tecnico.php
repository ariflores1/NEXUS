<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'debug_asignacion.log');

require_once 'config.php';
require_once 'enviar_correo.php';

header('Content-Type: application/json; charset=utf-8');

// 🆕 DEBUG: Mostrar TODO lo que llega
error_log("========== INICIO ASIGNACIÓN ==========");
error_log("POST recibido: " . print_r($_POST, true));

// Capturar datos
$incidenteId = trim($_POST['incidente_id'] ?? '');
$tecnicoNombre = trim($_POST['tecnico_nombre'] ?? '');
$titulo = trim($_POST['titulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$ubicacion = trim($_POST['ubicacion'] ?? '');
$prioridad = trim($_POST['prioridad'] ?? '');

error_log("Datos procesados:");
error_log("  - Incidente ID: $incidenteId");
error_log("  - Técnico: $tecnicoNombre");
error_log("  - Título: $titulo");

// Validar
if (empty($incidenteId) || empty($tecnicoNombre)) {
    error_log("ERROR: Faltan datos requeridos");
    echo json_encode([
        "success" => false, 
        "message" => "Faltan datos requeridos",
        "debug" => [
            "incidente_id" => $incidenteId,
            "tecnico_nombre" => $tecnicoNombre
        ]
    ]);
    exit;
}

// Actualizar en la base de datos
error_log("Actualizando BD...");
$query = "UPDATE bdnexus.incidente SET tecnico_asignado = $1 WHERE id = $2";
$result = pg_query_params($conn, $query, [$tecnicoNombre, $incidenteId]);

if ($result) {
    error_log("BD actualizada correctamente");
    
    // Enviar correo al técnico
    error_log("Intentando enviar correo...");
    $emailEnviado = enviarCorreoAsignacion(
        $tecnicoNombre,
        $incidenteId,
        $titulo,
        $descripcion,
        $ubicacion,
        $prioridad
    );
    
    error_log("Email enviado: " . ($emailEnviado ? 'SÍ' : 'NO'));
    
    echo json_encode([
        "success" => true,
        "message" => "Técnico asignado correctamente",
        "email_enviado" => $emailEnviado,
        "debug" => [
            "incidente_id" => $incidenteId,
            "tecnico" => $tecnicoNombre,
            "email_status" => $emailEnviado ? 'enviado' : 'error'
        ]
    ]);
} else {
    error_log("ERROR en BD: " . pg_last_error($conn));
    echo json_encode([
        "success" => false,
        "message" => "Error al asignar técnico: " . pg_last_error($conn)
    ]);
}

error_log("========== FIN ASIGNACIÓN ==========");
pg_close($conn);
?>