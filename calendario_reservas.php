<?php
session_start();

// Verificar login y rol
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Incluir configuración y conexión a PostgreSQL
include("config.php");

if (!isset($conn)) {
    die("Error: la conexión a la base de datos (\$conn) no está definida en config.php");
}

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

/* =========================
    CONSULTA DE RESERVAS PARA CALENDARIO
    ========================= */

// Obtener reservas Confirmadas o Pendientes como eventos
$q_eventos = "
  SELECT 
    r.id_reserva,
    a.nombre AS area,
    r.fecha_reserva,
    r.hora_inicio,
    r.hora_fin,
    res.nombre AS residente,
    r.estado_reserva
  FROM bdnexus.reserva r
  LEFT JOIN bdnexus.area a ON r.area_id = a.id_area
  LEFT JOIN bdnexus.residente res ON r.residente_id = res.id_residente
  WHERE r.estado_reserva IN ('Confirmada', 'Pendiente')
";
$res_eventos = pg_query($conn, $q_eventos);
if (!$res_eventos) { die("Error consulta eventos: " . pg_last_error($conn)); }

$eventos_fullcalendar = [];
while ($r = pg_fetch_assoc($res_eventos)) {
    // Generar un título descriptivo
    $title = $r['area'] . " (" . substr($r['hora_inicio'], 0, 5) . " - " . substr($r['hora_fin'], 0, 5) . ")";
    
    // Determinar color basado en el estado
    $color = '#3256a8'; // Azul por defecto (Confirmada)
    if ($r['estado_reserva'] === 'Pendiente') {
        $color = '#ffb800'; // Amarillo para pendiente
    }
    
    // Formatear el evento para FullCalendar
    $eventos_fullcalendar[] = [
        'id' => 'R-' . str_pad($r['id_reserva'], 4, '0', STR_PAD_LEFT),
        'title' => $title,
        // FullCalendar maneja bien las zonas horarias y fechas con 'T'
        'start' => $r['fecha_reserva'] . 'T' . $r['hora_inicio'],
        'end' => $r['fecha_reserva'] . 'T' . $r['hora_fin'],
        'backgroundColor' => $color,
        'borderColor' => $color,
        'extendedProps' => [
            'residente' => $r['residente'],
            'estado' => $r['estado_reserva'],
        ]
    ];
}

$json_eventos = json_encode($eventos_fullcalendar);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Calendario de Reservas - BDNEXUS</title>
<link rel="stylesheet" href="reservas.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core/locales/es.global.min.js'></script>
</head>
<body>
<div class="admin-wrapper">
    <aside class="sidebar" id="sidebar">
        <div>
            <div class="sidebar-header">
                <div class="logo-img" style="background-color: white; border: 1px solid #3256a8; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px;">
                    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADIAAAAyCAYAAAAeP4ixAAAACXBIWXMAAAsTAAALEwEAmpwYAAACvklEQVR4nO2aTWsTQRiA3w7G40G8iEde/A/gC4iHh4rXoIgeFBRB28u7/jBv5i9w0s2iB7Hgp+JF8SJYp40pU9M8/3R2012mP/W3m81kkpWbQW0eY4IkmCQQ3sF0E7y/x2w2m+b7/i6iW8Hn84nBwQGBR+L/k0j3I83/QpI8f4Y2NjaO+r7/P20P+0iXy+Xn1+/g/8fXm0i9oM/nf4b2O2i9rNfrdTx/nE/gH0m9tN/v7zS6iBvB/eFw+D7O56dG9oP/z1H03+jK8t9Pz16I1D/cQ4X3/f/0n6/w/tL/64p+P3V8R6R+o83/b+j1y/K+j2Qyx9e8W832N2j9xH3+31+k+k/38/n8w/39A5L9tP4w3j7eI/T8g0D9gS8T+4i+D1A/H7/4VvF+y5p/d3S/7cQ+fB/wT78yUv5+5lQ/bL/sL1fXz+D4P/Q/139nK2vH/t3Nf5Wc/5gX3f2+y91/rK693T/7r2s3n93T90/bL/sL0LpC9y52dG6l+313H8nBf7S6P/d+v4iW0X2i9xP6C+l9i/v9h/W/6N/c+YfQ/73zf8v0XqjY3t6/1/fN4i9n/b29kH/N9N+yY+9vT2Q/830v+XfH5j+f32H5S//nFf+f/g9b6h/3H9X+w5z/j2n9XgK9Yd//482/j8W/d+77P+f/QfM/47x9vG2/4fL5fLh+fv7T/7h+v6vG4r+4/v/e474/e7m8Xz9fX9f8z/C7/a7z/H9lT8l+2bC78fvn47f/yXkC0h+J9F72/t9i9L9z7i73S8R9p0c/Y0o/O0/8vNlFf/v+z/8/p+K/fF0vV6vH4l+I9l/8Wz/P6X+8XQfH7fL5fLz9fX9f+t7X/6h8f39fcP2183m84fFf6vQ+3Oq4/srr3ff/tO1n83nc4biv1Wo/TnV8f3V1/vv/2rb5g/zI8sXl7sO8Xv5r5G0z2v+oP3PqY4P/Y3q/e2Hn3+f7a/v//p+L/Z/xXg/7j/f9/f1/xX/F+L/oPr1821/A+L/h//+j3eQf30y/o8AAAAASUVORK5CYII=" style="width: 25px; height: 25px; object-fit: cover;">
                </div>
                <h2>NEXUS</h2>
                <p>Panel de administración</p>
            </div>

            <ul class="sidebar-menu">
                <li><a href="admin.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
                <li><a href="#"><i class="fas fa-hand-holding-usd"></i> <span>Gestión financiera</span></a></li>
                <li><a href="reservas.php" class="active"><i class="fas fa-calendar-alt"></i> <span>Reservas</span></a></li>
                <li><a href="#"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
                <li><a href="#"><i class="fas fa-ticket-alt"></i> <span>Tickets</span></a></li>
                <li><a href="#"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
                <li><a href="#"><i class="fas fa-cog"></i> <span>Configuración</span></a></li>
            </ul>
        </div>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>
    <main class="content">
        <div class="top-bar">
            <input class="search-bar" type="text" placeholder="Buscar..." style="width: 100%; max-width: 600px; margin-right: 20px;">
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" style="width:40px;border-radius:50%;">
                <span style="margin-left:8px;font-weight:600;"><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <h2 class="reservas-titulo-seccion">Calendario de Reservas</h2>

        <div id='calendar'></div>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    
    // Convertir los datos PHP a un objeto JavaScript
    const eventosReservas = <?php echo $json_eventos; ?>;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        
        // Definición de botones personalizados
        customButtons: {
            volverButton: {
                text: ' Volver a Reservas',
                icon: 'arrow-left', // Icono de FullCalendar para la flecha izquierda
                click: function() {
                    window.location.href = 'reservas.php';
                }
            }
        },
        
        // Configuración de la barra de herramientas del encabezado
        headerToolbar: {
            left: 'volverButton prev,next today', // Añade el botón aquí
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        
        height: 'auto',
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            meridiem: false,
            hour12: false
        },
        slotMinTime: '08:00:00',
        slotMaxTime: '22:00:00',
        events: eventosReservas,
        
        eventClick: function(info) {
            const residente = info.event.extendedProps.residente || 'N/A';
            const estado = info.event.extendedProps.estado;

            alert(
                'Detalle de la Reserva:\n' +
                'ID: ' + info.event.id + '\n' +
                'Área: ' + info.event.title.split(' (')[0] + '\n' +
                'Residente: ' + residente + '\n' +
                'Hora: ' + info.event.start.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit', hour12: false }) + ' - ' + info.event.end.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit', hour12: false }) + '\n' +
                'Estado: ' + estado
            );
        },
    });

    calendar.render();
});
</script>
</body>
</html>