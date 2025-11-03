<?php
require_once 'config.php';
require_once 'enviar_correo.php';

echo "<h1>Prueba de Envío de Correo</h1>";

// Datos de prueba
$resultado = enviarCorreoAsignacion(
    'Juan Pérez',           // Técnico
    999,                    // ID de incidente (ficticio)
    'Prueba de correo',     // Título
    'Esta es una prueba del sistema de notificaciones', // Descripción
    'Oficina de pruebas',   // Ubicación
    'Alta'                  // Prioridad
);

if ($resultado) {
    echo "<p style='color: green; font-size: 20px;'>✅ ¡Correo enviado exitosamente!</p>";
    echo "<p>Revisa tu bandeja de entrada: <strong>karinarosales884@gmail.com</strong></p>";
} else {
    echo "<p style='color: red; font-size: 20px;'>❌ Error al enviar correo</p>";
    echo "<p>Revisa el archivo <code>errores_email.log</code></p>";
}

pg_close($conn);
?>

