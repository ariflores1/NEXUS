<?php
session_start();

// Verificar login y rol
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Incluir configuración
include("config.php");

if (!isset($conn)) {
    die("Error: la conexión a la base de datos no está definida.");
}

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensaje_error'] = "Método no permitido";
    header("Location: reservas.php");
    exit();
}

// Obtener datos del formulario
$area_id = $_POST['area_id'] ?? null;
$fecha_reserva = $_POST['fecha_reserva'] ?? null;
$hora_inicio = $_POST['hora_inicio'] ?? null;
$hora_fin = $_POST['hora_fin'] ?? null;
$residente_id = $_POST['residente_id'] ?? null;

// Validar campos requeridos
if (!$area_id || !$fecha_reserva || !$hora_inicio || !$hora_fin || !$residente_id) {
    $_SESSION['mensaje_error'] = "Todos los campos son obligatorios.";
    header("Location: reservas.php");
    exit();
}

// VALIDACIÓN CRÍTICA: Hora fin debe ser mayor que hora inicio
if ($hora_fin <= $hora_inicio) {
    $_SESSION['mensaje_error'] = "Error: La hora de fin debe ser posterior a la hora de inicio";
    header("Location: reservas.php");
    exit();
}

// Validar que la fecha no sea anterior a hoy
$fecha_actual = date('Y-m-d');
if ($fecha_reserva < $fecha_actual) {
    $_SESSION['mensaje_error'] = "No se pueden hacer reservas para fechas pasadas";
    header("Location: reservas.php");
    exit();
}

// Validar duración máxima (4 horas)
$inicio_timestamp = strtotime($hora_inicio);
$fin_timestamp = strtotime($hora_fin);
$duracion_horas = ($fin_timestamp - $inicio_timestamp) / 3600;

if ($duracion_horas > 4) {
    $_SESSION['mensaje_error'] = "Error: La reserva no puede exceder las 4 horas";
    header("Location: reservas.php");
    exit();
}

// Verificar si el área está bloqueada para esa fecha
$query_bloqueo = "
    SELECT COUNT(*) as count_bloqueos 
    FROM bdnexus.bloqueo_area 
    WHERE (area_id = $1 OR area_id = 0)
    AND fecha_inicio <= $2 
    AND fecha_fin >= $2
";

$result_bloqueo = pg_query_params($conn, $query_bloqueo, [$area_id, $fecha_reserva]);

if ($result_bloqueo) {
    $row = pg_fetch_assoc($result_bloqueo);
    if ($row['count_bloqueos'] > 0) {
        $_SESSION['mensaje_error'] = "El área está bloqueada para la fecha seleccionada";
        header("Location: reservas.php");
        exit();
    }
} else {
    $_SESSION['mensaje_error'] = "Error al verificar disponibilidad: " . pg_last_error($conn);
    header("Location: reservas.php");
    exit();
}

// Verificar superposición de horarios
$query_solapamiento = "
    SELECT COUNT(*) as count_solapamientos 
    FROM bdnexus.reserva 
    WHERE area_id = $1 
    AND fecha_reserva = $2 
    AND (
        (hora_inicio <= $3 AND hora_fin > $3) OR
        (hora_inicio < $4 AND hora_fin >= $4) OR
        (hora_inicio >= $3 AND hora_fin <= $4)
    )
    AND estado_reserva != 'Cancelada'
";

$result_solapamiento = pg_query_params($conn, $query_solapamiento, [
    $area_id, 
    $fecha_reserva, 
    $hora_inicio, 
    $hora_fin
]);

if ($result_solapamiento) {
    $row = pg_fetch_assoc($result_solapamiento);
    if ($row['count_solapamientos'] > 0) {
        $_SESSION['mensaje_error'] = "Ya existe una reserva en el horario seleccionado";
        header("Location: reservas.php");
        exit();
    }
} else {
    $_SESSION['mensaje_error'] = "Error al verificar disponibilidad de horario: " . pg_last_error($conn);
    header("Location: reservas.php");
    exit();
}

// Insertar reserva
$query_insert = "
    INSERT INTO bdnexus.reserva 
    (residente_id, area_id, fecha_reserva, hora_inicio, hora_fin, estado_reserva)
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

if ($result_insert && pg_num_rows($result_insert) > 0) {
    $_SESSION['mensaje_exito'] = "Reserva creada exitosamente";
} else {
    $error = pg_last_error($conn);
    $_SESSION['mensaje_error'] = "Error al crear la reserva: " . $error;
}

header("Location: reservas.php");
exit();
?>