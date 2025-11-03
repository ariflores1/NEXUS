<?php
$host = "localhost";
$port = "5432";
$dbname = "bdnexus";
$user = "postgres";
$pass = "12345";

$conn_string = "host=$host port=$port dbname=$dbname user=$user password=$pass";
$conn = pg_connect($conn_string);

// No usar die() para no romper JSON
if (!$conn) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Error al conectar con la base de datos.']);
    exit;
}

// Configuración específica de votaciones
pg_query($conn, "SET search_path TO bdnexus, public");
pg_set_client_encoding($conn, "UTF8");
?>
