<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

include("config.php");

if (!isset($conn)) {
    die("Error: conexión no establecida");
}

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: areas_comunes.php");
    exit();
}

// Obtener datos del formulario
$area_id = $_POST['area_id'] ?? null;
$fecha_reserva = $_POST['fecha_reserva'] ?? null;
$hora_inicio = $_POST['hora_inicio'] ?? null;
$hora_fin = $_POST['hora_fin'] ?? null;
$residente_id = $_POST['residente_id'] ?? null;

// Validación 1: Campos obligatorios
if (!$area_id || !$fecha_reserva || !$hora_inicio || !$hora_fin || !$residente_id) {
    $_SESSION['error'] = "Todos los campos son obligatorios.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 2: Verificar que el residente pertenece al usuario logueado
$query_verificar = "
    SELECT r.id_residente 
    FROM bdnexus.residente r 
    WHERE r.id_residente = $1 
    AND r.usuario_id = $2
";
$result_verificar = pg_query_params($conn, $query_verificar, [$residente_id, $_SESSION['usuario_id']]);

if (!$result_verificar || pg_num_rows($result_verificar) === 0) {
    $_SESSION['error'] = "No tienes permiso para crear reservas con este residente.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 3: Fecha no puede ser pasada
$fecha_actual = date('Y-m-d');
if ($fecha_reserva < $fecha_actual) {
    $_SESSION['error'] = "No puedes reservar fechas pasadas.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 4: Hora fin debe ser mayor que hora inicio
if (strtotime($hora_fin) <= strtotime($hora_inicio)) {
    $_SESSION['error'] = "La hora de fin debe ser posterior a la hora de inicio.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 5: Duración mínima y máxima (ej: mínimo 30 min, máximo 4 horas)
$duracion_minutos = (strtotime($hora_fin) - strtotime($hora_inicio)) / 60;
if ($duracion_minutos < 30) {
    $_SESSION['error'] = "La reserva debe tener una duración mínima de 30 minutos.";
    header("Location: areas_comunes.php");
    exit();
}
if ($duracion_minutos > 240) {
    $_SESSION['error'] = "La reserva no puede exceder las 4 horas.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 6: Verificar si la fecha está bloqueada
$query_bloqueada = "
    SELECT COUNT(*) as bloqueada
    FROM bdnexus.fecha_bloqueada
    WHERE area_id = $1
    AND $2 BETWEEN fecha_inicio AND fecha_fin
";
$result_bloqueada = pg_query_params($conn, $query_bloqueada, [$area_id, $fecha_reserva]);

if ($result_bloqueada) {
    $row_bloqueada = pg_fetch_assoc($result_bloqueada);
    if ($row_bloqueada['bloqueada'] > 0) {
        $_SESSION['error'] = "Esta fecha está bloqueada para el área seleccionada. Por favor, elige otra fecha.";
        header("Location: areas_comunes.php");
        exit();
    }
}

// Validación 7: Verificar disponibilidad (no solapamiento de horarios)
$query_disponibilidad = "
    SELECT COUNT(*) as existe
    FROM bdnexus.reserva
    WHERE area_id = $1
    AND fecha_reserva = $2
    AND estado_reserva != 'Cancelada'
    AND (
        (hora_inicio <= $3 AND hora_fin > $3) OR
        (hora_inicio < $4 AND hora_fin >= $4) OR
        (hora_inicio >= $3 AND hora_fin <= $4)
    )
";
$result_disponibilidad = pg_query_params($conn, $query_disponibilidad, [$area_id, $fecha_reserva, $hora_inicio, $hora_fin]);
$row_disponibilidad = pg_fetch_assoc($result_disponibilidad);

if ($row_disponibilidad['existe'] > 0) {
    $_SESSION['error'] = "Ya existe una reserva para esta área en el horario seleccionado. Por favor, elige otro horario.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 8: Límite de reservas activas por usuario (máximo 3 reservas futuras)
$query_limite = "
    SELECT COUNT(*) as total_activas
    FROM bdnexus.reserva r
    WHERE r.residente_id = $1
    AND r.fecha_reserva >= CURRENT_DATE
    AND r.estado_reserva IN ('Confirmada', 'Pendiente')
";
$result_limite = pg_query_params($conn, $query_limite, [$residente_id]);
$row_limite = pg_fetch_assoc($result_limite);

if ($row_limite['total_activas'] >= 3) {
    $_SESSION['error'] = "Has alcanzado el límite de 3 reservas activas. Cancela o espera a que se completen tus reservas actuales.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 9: No permitir más de una reserva por día para el mismo usuario
$query_misma_fecha = "
    SELECT COUNT(*) as reservas_dia
    FROM bdnexus.reserva r
    WHERE r.residente_id = $1
    AND r.fecha_reserva = $2
    AND r.estado_reserva != 'Cancelada'
";
$result_misma_fecha = pg_query_params($conn, $query_misma_fecha, [$residente_id, $fecha_reserva]);
$row_misma_fecha = pg_fetch_assoc($result_misma_fecha);

if ($row_misma_fecha['reservas_dia'] > 0) {
    $_SESSION['error'] = "Ya tienes una reserva para esta fecha. Solo se permite una reserva por día.";
    header("Location: areas_comunes.php");
    exit();
}

// Validación 10: Verificar horario de operación del área (ej: 6:00 AM - 10:00 PM)
$hora_apertura = '06:00:00';
$hora_cierre = '22:00:00';

if ($hora_inicio < $hora_apertura || $hora_fin > $hora_cierre) {
    $_SESSION['error'] = "El horario de reserva debe estar entre las 06:00 AM y las 10:00 PM.";
    header("Location: areas_comunes.php");
    exit();
}

// TODAS LAS VALIDACIONES PASARON - Crear la reserva
$query_insert = "
    INSERT INTO bdnexus.reserva (
        residente_id, 
        area_id, 
        fecha_reserva, 
        hora_inicio, 
        hora_fin, 
        estado_reserva
    )
    VALUES ($1, $2, $3, $4, $5, 'Confirmada')
    RETURNING id_reserva
";

$result_insert = pg_query_params($conn, $query_insert, [
    $residente_id, 
    $area_id, 
    $fecha_reserva, 
    $hora_inicio, 
    $hora_fin
]);

if ($result_insert) {
    $reserva = pg_fetch_assoc($result_insert);
    $id_reserva = $reserva['id_reserva'];
    
    // Registrar en log de actividad
    $query_log = "
        INSERT INTO bdnexus.log_actividad (usuario_id, accion, fecha)
        VALUES ($1, $2, CURRENT_TIMESTAMP)
    ";
    pg_query_params($conn, $query_log, [
        $_SESSION['usuario_id'],
        "Creó nueva reserva ID: R-" . str_pad($id_reserva, 4, '0', STR_PAD_LEFT)
    ]);
    
    // Crear notificación para el usuario
    $query_notif = "
        INSERT INTO bdnexus.notificacion (usuario_id, mensaje, leido, fecha)
        VALUES ($1, $2, false, CURRENT_TIMESTAMP)
    ";
    
    $mensaje_notif = "Tu reserva R-" . str_pad($id_reserva, 4, '0', STR_PAD_LEFT) . " ha sido confirmada para el " . date('d/m/Y', strtotime($fecha_reserva));
    pg_query_params($conn, $query_notif, [$_SESSION['usuario_id'], $mensaje_notif]);
    
    // Obtener información del área para el mensaje de éxito
    $query_area = "SELECT nombre FROM bdnexus.area WHERE id_area = $1";
    $result_area = pg_query_params($conn, $query_area, [$area_id]);
    $area_info = pg_fetch_assoc($result_area);
    $area_nombre = $area_info['nombre'] ?? 'Área';
    
    $_SESSION['success'] = "¡Reserva creada exitosamente! 🎉<br>
        <strong>ID:</strong> R-" . str_pad($id_reserva, 4, '0', STR_PAD_LEFT) . "<br>
        <strong>Área:</strong> " . htmlspecialchars($area_nombre) . "<br>
        <strong>Fecha:</strong> " . date('d/m/Y', strtotime($fecha_reserva)) . "<br>
        <strong>Horario:</strong> " . substr($hora_inicio, 0, 5) . " - " . substr($hora_fin, 0, 5) . "<br>
        <a href='ver_qr_reserva.php?id=" . $id_reserva . "' style='color: #667eea; text-decoration: underline;'>Ver código QR</a>";
    
    header("Location: areas_comunes.php");
    exit();
    
} else {
    // Error al insertar
    $error_detalle = pg_last_error($conn);
    error_log("Error al crear reserva: " . $error_detalle);
    
    $_SESSION['error'] = "Error al crear la reserva. Por favor, intenta nuevamente o contacta al administrador.";
    header("Location: areas_comunes.php");
    exit();
}
?>  