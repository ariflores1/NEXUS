<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"]) || $_SESSION["usuario_rol"] == 1) {
    header("Location: comunicacionInt.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_queja'])) {
    $usuario_id = $_SESSION["usuario_id"];
    $tipo = $_POST['tipo'];
    $asunto = trim($_POST['asunto']);
    $descripcion = trim($_POST['descripcion']);
    
    // Obtener residente_id
    $query_residente = "SELECT id_residente FROM bdnexus.residente WHERE usuario_id = $1";
    $result_residente = pg_query_params($conn, $query_residente, [$usuario_id]);
    $residente = pg_fetch_assoc($result_residente);
    $residente_id = $residente['id_residente'] ?? null;
    
    if (!empty($asunto) && !empty($descripcion) && $residente_id) {
        $query = "INSERT INTO bdnexus.buzon_digital (usuario_id, residente_id, tipo, asunto, descripcion) 
                  VALUES ($1, $2, $3, $4, $5)";
        $result = pg_query_params($conn, $query, [$usuario_id, $residente_id, $tipo, $asunto, $descripcion]);
        
        if ($result) {
            $_SESSION['success_buzon'] = "✅ Tu mensaje ha sido enviado al buzón digital. Recibirás una respuesta pronto.";
        } else {
            $_SESSION['error_buzon'] = "❌ Error al enviar el mensaje. Intenta nuevamente.";
        }
    } else {
        $_SESSION['error_buzon'] = "❌ Por favor, completa todos los campos requeridos.";
    }
}

header("Location: comunicacionInt.php");
exit();
?>