<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: iniciosesion.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["crear_anuncio"])) {
    $titulo = pg_escape_string($conn, $_POST["titulo"]);
    $contenido = pg_escape_string($conn, $_POST["contenido"]);
    $prioridad = pg_escape_string($conn, $_POST["prioridad"]);
    $usuario_id = $_SESSION["usuario_id"];
    
    $query = "INSERT INTO bdnexus.anuncio (titulo, contenido, prioridad, usuario_id, estado, fecha_publicacion) 
              VALUES ($1, $2, $3, $4, 'activo', CURRENT_TIMESTAMP)";
    
    $result = pg_query_params($conn, $query, [$titulo, $contenido, $prioridad, $usuario_id]);
    
    if ($result) {
        $_SESSION['success'] = "Anuncio creado exitosamente";
    } else {
        $_SESSION['error'] = "Error al crear el anuncio: " . pg_last_error($conn);
    }
    
    header("Location: comunicacionInt.php");
    exit();
}
?>