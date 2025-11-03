<?php
session_start();
header('Content-Type: application/json');

// Simular datos de sesión para testing
$_SESSION["usuario_id"] = 1;
$_SESSION["usuario_rol"] = 1;

echo json_encode([
    'success' => true,
    'message' => 'Conexión exitosa - Servidor funcionando',
    'session' => [
        'usuario_id' => $_SESSION["usuario_id"],
        'usuario_rol' => $_SESSION["usuario_rol"]
    ]
]);
?>