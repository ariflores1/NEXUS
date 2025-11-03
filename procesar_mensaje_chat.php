<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_mensaje'])) {
    $usuario_id = $_SESSION["usuario_id"];
    $mensaje = trim($_POST['mensaje']);
    
    if (!empty($mensaje)) {
        $query = "INSERT INTO bdnexus.mensaje_chat (usuario_id, mensaje) VALUES ($1, $2)";
        $result = pg_query_params($conn, $query, [$usuario_id, $mensaje]);
        
        if ($result) {
            $_SESSION['success'] = "Mensaje enviado";
        } else {
            $_SESSION['error'] = "Error al enviar el mensaje";
        }
    }
}

header("Location: chat_comunitario.php");
exit();
?>