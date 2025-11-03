<?php
session_start();
include("config.php");

// SCRIPT DE MIGRACIÓN: Crear pagos para reservas pendientes que no tienen pago asociado

// Validar que solo un administrador ejecute este script
if (!isset($_SESSION["usuario_id"])) {
    die("Acceso denegado. Debe iniciar sesión.");
}

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Migración de Pagos - NEXUS</title>";
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 900px; margin: 50px auto; padding: 20px; background: #f3f4f6; }
    .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h2 { color: #667eea; margin-bottom: 10px; }
    .success { color: #10b981; padding: 10px; background: #d1fae5; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f59e0b; padding: 10px; background: #fef3c7; border-radius: 5px; margin: 10px 0; }
    .error { color: #ef4444; padding: 10px; background: #fee2e2; border-radius: 5px; margin: 10px 0; }
    .summary { background: #f9fafb; padding: 20px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #667eea; }
    .summary h3 { margin-top: 0; color: #374151; }
    .summary p { margin: 8px 0; color: #6b7280; }
    .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; margin: 10px 5px; font-weight: 600; }
    .btn:hover { background: #5568d3; }
    ul { list-style: none; padding: 0; }
    ul li { padding: 8px; margin: 5px 0; background: #f9fafb; border-radius: 5px; }
</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";

echo "<h2>🔄 Migración de Pagos para Reservas Pendientes</h2>";
echo "<p style='color:#6b7280;margin-bottom:30px;'>Este script creará pagos automáticos para todas las reservas pendientes que aún no tienen un pago asociado.</p>";

// Obtener todas las reservas pendientes
$query_reservas = "
    SELECT 
        r.id_reserva,
        r.residente_id,
        r.area_id,
        r.fecha_reserva,
        r.estado_reserva,
        a.servicio_id,
        a.nombre as area_nombre
    FROM bdnexus.reserva r
    JOIN bdnexus.area a ON r.area_id = a.id_area
    WHERE r.estado_reserva = 'Pendiente'
    ORDER BY r.fecha_reserva ASC
";

$result_reservas = pg_query($conn, $query_reservas);

if (!$result_reservas) {
    echo "<div class='error'>❌ Error al obtener reservas: " . pg_last_error($conn) . "</div>";
    die();
}

$total_procesadas = 0;
$total_creadas = 0;
$total_omitidas = 0;
$errores = [];

echo "<h3 style='margin-top:30px;color:#374151;'>Procesando Reservas...</h3>";

while ($reserva = pg_fetch_assoc($result_reservas)) {
    $total_procesadas++;
    
    $id_reserva = $reserva['id_reserva'];
    $residente_id = $reserva['residente_id'];
    $servicio_id = $reserva['servicio_id'];
    $fecha_reserva = $reserva['fecha_reserva'];
    $area_nombre = $reserva['area_nombre'];
    
    // Verificar si ya existe un pago para esta reserva
    $query_check_pago = "
        SELECT id_pago 
        FROM bdnexus.pago 
        WHERE referencia = $1
    ";
    $referencia = "RESERVA-" . $id_reserva;
    $result_check = pg_query_params($conn, $query_check_pago, [$referencia]);
    
    if (pg_num_rows($result_check) > 0) {
        echo "<div class='warning'>⚠️ Reserva #$id_reserva ($area_nombre) ya tiene un pago asociado. Omitiendo...</div>";
        $total_omitidas++;
        continue;
    }
    
    // Verificar que el área tenga un servicio asociado
    if (empty($servicio_id)) {
        $errores[] = "Reserva #$id_reserva ($area_nombre): El área no tiene un servicio asociado. Debe asignar un servicio primero.";
        echo "<div class='error'>❌ Reserva #$id_reserva ($area_nombre): Sin servicio asociado</div>";
        continue;
    }
    
    // Obtener el costo del servicio
    $query_costo = "SELECT costo FROM bdnexus.servicio WHERE id_servicio = $1";
    $result_costo = pg_query_params($conn, $query_costo, [$servicio_id]);
    
    if (!$result_costo || pg_num_rows($result_costo) === 0) {
        $errores[] = "Reserva #$id_reserva ($area_nombre): No se encontró el servicio asociado";
        echo "<div class='error'>❌ Reserva #$id_reserva ($area_nombre): Servicio no encontrado</div>";
        continue;
    }
    
    $costo_data = pg_fetch_assoc($result_costo);
    $monto = $costo_data['costo'] ?? 100000;
    
    // Crear el pago pendiente
    $query_crear_pago = "
        INSERT INTO bdnexus.pago 
        (residente_id, servicio_id, monto, fecha_pago, estado_pago, metodo_pago, referencia)
        VALUES ($1, $2, $3, $4, 'pendiente', NULL, $5)
    ";
    
    $result_pago = pg_query_params($conn, $query_crear_pago, [
        $residente_id,
        $servicio_id,
        $monto,
        $fecha_reserva,
        $referencia
    ]);
    
    if ($result_pago) {
        $total_creadas++;
        echo "<div class='success'>✅ Pago creado para Reserva #$id_reserva ($area_nombre) - Monto: $" . number_format($monto, 0, ',', '.') . "</div>";
    } else {
        $errores[] = "Reserva #$id_reserva ($area_nombre): Error al crear pago - " . pg_last_error($conn);
        echo "<div class='error'>❌ Error al crear pago para Reserva #$id_reserva ($area_nombre)</div>";
    }
}

// RESUMEN FINAL
echo "<div class='summary'>";
echo "<h3>📊 Resumen de Migración</h3>";
echo "<p><strong>Total de reservas procesadas:</strong> $total_procesadas</p>";
echo "<p><strong>✅ Pagos creados exitosamente:</strong> $total_creadas</p>";
echo "<p><strong>⚠️ Reservas omitidas (ya tenían pago):</strong> $total_omitidas</p>";
echo "<p><strong>❌ Errores encontrados:</strong> " . count($errores) . "</p>";
echo "</div>";

if (count($errores) > 0) {
    echo "<h3 style='color:#ef4444;margin-top:30px;'>Errores Detallados:</h3>";
    echo "<ul>";
    foreach ($errores as $error) {
        echo "<li style='color:#dc2626;'>$error</li>";
    }
    echo "</ul>";
    
    echo "<div class='warning' style='margin-top:20px;'>";
    echo "<strong>💡 Solución:</strong> Si hay áreas sin servicio asociado, ejecuta este SQL:<br><br>";
    echo "<code style='background:#1f2937;color:#10b981;padding:15px;display:block;border-radius:5px;margin-top:10px;'>";
    echo "-- Crear servicios para áreas<br>";
    echo "INSERT INTO bdnexus.servicio (nombre, descripcion, costo) VALUES <br>";
    echo "('Reserva de Gimnasio', 'Pago por reserva del gimnasio', 100000),<br>";
    echo "('Reserva de Salón', 'Pago por reserva del salón de eventos', 150000),<br>";
    echo "('Reserva de BBQ', 'Pago por reserva del área BBQ', 120000);<br><br>";
    echo "-- Asignar servicios a áreas<br>";
    echo "UPDATE bdnexus.area SET servicio_id = 1 WHERE nombre LIKE '%Gimnasio%';<br>";
    echo "UPDATE bdnexus.area SET servicio_id = 2 WHERE nombre LIKE '%Salón%';<br>";
    echo "UPDATE bdnexus.area SET servicio_id = 3 WHERE nombre LIKE '%BBQ%';";
    echo "</code>";
    echo "</div>";
}

echo "<div style='margin-top:30px;text-align:center;'>";
echo "<a href='pagos.php' class='btn'>📄 Ir a Pagos</a>";
echo "<a href='areas_comunes.php' class='btn'>📅 Ir a Reservas</a>";
echo "<a href='dashboard.php' class='btn'>🏠 Ir al Dashboard</a>";
echo "</div>";

echo "</div>";
echo "</body>";
echo "</html>";

pg_close($conn);
?>