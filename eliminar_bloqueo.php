<?php
session_start();

// Verificar login y rol de administrador
if (!isset($_SESSION["usuario_id"]) || !isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    $_SESSION['mensaje_error'] = "No tiene permisos para realizar esta acción";
    header("Location: reservas.php");
    exit();
}

include("config.php");

if (!isset($conn)) {
    die("Error: la conexión a la base de datos no está definida");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_bloqueo'])) {
    $id_bloqueo = $_POST['id_bloqueo'];
    
    // Validar que el ID sea numérico
    if (!is_numeric($id_bloqueo)) {
        $_SESSION['mensaje_error'] = "ID de bloqueo inválido";
        header("Location: reservas.php");
        exit();
    }
    
    // Preparar y ejecutar la consulta de eliminación
    $query = "DELETE FROM bdnexus.bloqueo_area WHERE id_bloqueo = $1";
    $result = pg_prepare($conn, "eliminar_bloqueo", $query);
    $result = pg_execute($conn, "eliminar_bloqueo", array($id_bloqueo));
    
    if ($result) {
        // Verificar si se eliminó alguna fila
        $rows_affected = pg_affected_rows($result);
        if ($rows_affected > 0) {
            $_SESSION['mensaje_exito'] = "Bloqueo eliminado correctamente. Las fechas ahora están disponibles para reservas.";
        } else {
            $_SESSION['mensaje_error'] = "No se encontró el bloqueo especificado o ya fue eliminado.";
        }
    } else {
        $error = pg_last_error($conn);
        $_SESSION['mensaje_error'] = "Error al eliminar el bloqueo: " . $error;
    }
    
} else {
    $_SESSION['mensaje_error'] = "Solicitud inválida";
}

header("Location: reservas.php");
exit();
?>