<?php
session_start();
// Nota: Este archivo asume que 'config.php' define $conn
include("config.php"); 

// Verificar permisos de administrador (rol 1)
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    $_SESSION['mensaje_error'] = "Acceso denegado. Solo administradores pueden eliminar reservas.";
    header("Location: reservas.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_reserva'])) {
    
    // Recoger y validar el ID
    $id_reserva = filter_var($_POST['id_reserva'], FILTER_VALIDATE_INT);

    if ($id_reserva === false) {
        $_SESSION['mensaje_error'] = "ID de reserva inválido.";
        header("Location: reservas.php");
        exit();
    }

    // 1. Usar DELETE con parámetros para prevenir inyección SQL
    $q_delete = "DELETE FROM bdnexus.reserva WHERE id_reserva = $1";
    
    // 2. Ejecutar la consulta
    $result = pg_query_params($conn, $q_delete, array($id_reserva));

    if ($result) {
        // 3. Verificar si se eliminó alguna fila
        if (pg_affected_rows($result) > 0) {
            $_SESSION['mensaje_exito'] = "La reserva R-" . str_pad($id_reserva, 4, '0', STR_PAD_LEFT) . " ha sido eliminada con éxito.";
        } else {
            $_SESSION['mensaje_error'] = "No se encontró la reserva con ID R-" . str_pad($id_reserva, 4, '0', STR_PAD_LEFT) . " para eliminar.";
        }
    } else {
        $_SESSION['mensaje_error'] = "Error de base de datos al eliminar la reserva: " . pg_last_error($conn);
    }
    
    // 4. Redirigir de vuelta al panel de reservas
    header("Location: reservas.php");
    exit();

} else {
    $_SESSION['mensaje_error'] = "Solicitud de eliminación inválida.";
    header("Location: reservas.php");
    exit();
}
?>