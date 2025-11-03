<?php
session_start();
// Nota: Este archivo asume que 'config.php' define $conn
include("config.php"); 

// Verificar permisos
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    $_SESSION['mensaje_error'] = "Acceso denegado.";
    header("Location: reservas.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // 1. Recoger y sanitizar datos
    $area_id = $_POST['area_id_bloqueo'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $motivo = pg_escape_string($conn, $_POST['motivo']);

    // Si area_id es '0', significa TODAS las áreas, que en la DB sería NULL.
    $area_id_db = ($area_id === '0' || empty($area_id)) ? 'NULL' : pg_escape_string($conn, $area_id);
    
    // 2. Validación
    if (empty($fecha_inicio) || empty($fecha_fin) || empty($motivo) || empty($area_id)) {
        $_SESSION['mensaje_error'] = "Por favor, complete todos los campos requeridos para el bloqueo.";
        header("Location: reservas.php");
        exit();
    }
    
    if ($fecha_inicio > $fecha_fin) {
         $_SESSION['mensaje_error'] = "La fecha de fin del bloqueo no puede ser anterior a la fecha de inicio.";
         header("Location: reservas.php");
         exit();
    }
    
    // 3. Insertar el bloqueo
    // Usamos pg_query_params para seguridad (protege fechas y motivo)
    
    // Construimos la consulta para manejar el campo NULL/ID
    if ($area_id_db === 'NULL') {
        $q_insert = "
            INSERT INTO bdnexus.bloqueo_area (area_id, fecha_inicio, fecha_fin, motivo)
            VALUES (NULL, $1, $2, $3)
        ";
        $params = array($fecha_inicio, $fecha_fin, $motivo);
    } else {
        $q_insert = "
            INSERT INTO bdnexus.bloqueo_area (area_id, fecha_inicio, fecha_fin, motivo)
            VALUES ($1, $2, $3, $4)
        ";
        $params = array($area_id_db, $fecha_inicio, $fecha_fin, $motivo);
    }
    
    $result = pg_query_params($conn, $q_insert, $params);

    if ($result) {
        $_SESSION['mensaje_exito'] = "Fechas bloqueadas con éxito desde $fecha_inicio hasta $fecha_fin.";
    } else {
        $_SESSION['mensaje_error'] = "Error al guardar el bloqueo: " . pg_last_error($conn);
    }
    
    // Redirigir de vuelta
    header("Location: reservas.php");
    exit();

} else {
    header("Location: reservas.php");
    exit();
}
?>