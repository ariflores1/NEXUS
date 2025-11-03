<?php
session_start();
include("config.php");

// Validar sesión
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

// Obtener ID del usuario logueado
$usuario_id = $_SESSION["usuario_id"];

// Buscar el id_residente asociado al usuario
$query_residente = "SELECT id_residente FROM bdnexus.residente WHERE usuario_id = $1";
$result_residente = pg_query_params($conn, $query_residente, [$usuario_id]);

// CRÍTICO: Verificar que existe el residente
if (!$result_residente || pg_num_rows($result_residente) === 0) {
    die("Error: Este usuario no está registrado como residente. Por favor contacte al administrador.");
}

$residente = pg_fetch_assoc($result_residente);
$residente_id = $residente["id_residente"];

// Validación adicional
if (empty($residente_id)) {
    die("Error: No se pudo obtener el ID del residente. Por favor contacte al administrador.");
}

// Obtener nombre del usuario para mostrar
$query_usuario = "SELECT nombre, email FROM bdnexus.usuario WHERE id_usuario = $1";
$result_usuario = pg_query_params($conn, $query_usuario, [$usuario_id]);
$usuario_data = pg_fetch_assoc($result_usuario);
$usuario_nombre = $usuario_data["nombre"] ?? "Usuario";
$usuario_iniciales = strtoupper(substr($usuario_nombre, 0, 2));

// Consultar todas las áreas
$query_areas = "
    SELECT 
        a.id_area, 
        a.nombre, 
        a.descripcion, 
        a.capacidad,
        s.costo as precio,
        s.nombre as nombre_servicio
    FROM bdnexus.area a
    LEFT JOIN bdnexus.servicio s ON a.servicio_id = s.id_servicio
    ORDER BY a.id_area ASC
";
$result_areas = pg_query($conn, $query_areas);
$areas = [];
while ($area = pg_fetch_assoc($result_areas)) {
    $areas[] = $area;
}

// Consultar bloqueos activos para pasar a JavaScript
$query_bloqueos = "
    SELECT id_bloqueo, area_id, fecha_inicio, fecha_fin, motivo 
    FROM bdnexus.bloqueo_area 
    WHERE fecha_fin >= CURRENT_DATE
    ORDER BY fecha_inicio ASC
";
$result_bloqueos = pg_query($conn, $query_bloqueos);
$bloqueos = [];
while ($bloqueo = pg_fetch_assoc($result_bloqueos)) {
    $bloqueos[] = $bloqueo;
}

// Consultar reservas del residente
$mis_reservas = [];
$query_reservas = "
    SELECT r.id_reserva, a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.estado_reserva, r.notas
    FROM bdnexus.reserva r
    JOIN bdnexus.area a ON r.area_id = a.id_area
    WHERE r.residente_id = $1
    ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC
    LIMIT 10
";
$result_reservas = pg_query_params($conn, $query_reservas, [$residente_id]);
while ($reserva = pg_fetch_assoc($result_reservas)) {
    $mis_reservas[] = $reserva;
}

// Procesar eliminación de reserva
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['eliminar_reserva'])) {
    $reserva_id = intval($_POST["reserva_id"]);
    
    // Verificar que la reserva pertenece al residente
    $query_check = "SELECT 1 FROM bdnexus.reserva WHERE id_reserva = $1 AND residente_id = $2";
    $result_check = pg_query_params($conn, $query_check, [$reserva_id, $residente_id]);
    
    if (pg_num_rows($result_check) > 0) {
        $query_delete = "DELETE FROM bdnexus.reserva WHERE id_reserva = $1";
        $result = pg_query_params($conn, $query_delete, [$reserva_id]);
        
        if ($result) {
            echo "<script>alert('Reserva eliminada exitosamente.'); window.location='areas_comunes.php';</script>";
        } else {
            echo "<script>alert('Error al eliminar la reserva.'); window.location='areas_comunes.php';</script>";
        }
    } else {
        echo "<script>alert('No tienes permiso para eliminar esta reserva.'); window.location='areas_comunes.php';</script>";
    }
    exit();
}
// Procesar creación/edición de reserva
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['crear_reserva'])) {
    $area_id = intval($_POST["area_id"]);
    $fecha_reserva = $_POST["fecha_reserva"] ?? null;
    $hora_inicio = $_POST["hora_inicio"] ?? null;
    $hora_fin = $_POST["hora_fin"] ?? null;
    $notas = $_POST["notas"] ?? null;
    $reserva_id_editar = isset($_POST["reserva_id"]) && !empty($_POST["reserva_id"]) ? intval($_POST["reserva_id"]) : null;

    // Validar que todos los campos estén presentes
    if (!$area_id || !$fecha_reserva || !$hora_inicio || !$hora_fin) {
        echo "<script>alert('Error: Todos los campos son obligatorios.'); window.history.back();</script>";
        exit();
    }

    // Validar que la hora de fin sea posterior a la hora de inicio
    $hora_inicio_obj = strtotime($hora_inicio);
    $hora_fin_obj = strtotime($hora_fin);
    
    if ($hora_inicio_obj >= $hora_fin_obj) {
        echo "<script>alert('Error: La hora de fin debe ser posterior a la hora de inicio.'); window.history.back();</script>";
        exit();
    }
    
    // Validar duración mínima de 1 hora
    $diferencia_horas = ($hora_fin_obj - $hora_inicio_obj) / 3600;
    if ($diferencia_horas < 1) {
        echo "<script>alert('Error: La reserva debe tener una duración mínima de 1 hora.'); window.history.back();</script>";
        exit();
    }

    // Verificar bloqueos
    $query_bloqueo = "
        SELECT motivo 
        FROM bdnexus.bloqueo_area 
        WHERE (area_id = $1 OR area_id IS NULL)
        AND $2 BETWEEN fecha_inicio AND fecha_fin
        LIMIT 1
    ";
    $result_bloqueo = pg_query_params($conn, $query_bloqueo, [$area_id, $fecha_reserva]);
    if (pg_num_rows($result_bloqueo) > 0) {
        $bloqueo_data = pg_fetch_assoc($result_bloqueo);
        $motivo = $bloqueo_data['motivo'];
        echo "<script>alert('No se puede reservar en esta fecha.\\nMotivo: " . addslashes($motivo) . "'); window.history.back();</script>";
        exit();
    }

    // Verificar si ya tiene una reserva ese día en esa área
    if ($reserva_id_editar) {
        $query_check = "
            SELECT COUNT(*) AS total 
            FROM bdnexus.reserva 
            WHERE residente_id = $1 AND area_id = $2 AND fecha_reserva = $3 AND id_reserva != $4
        ";
        $res_check = pg_query_params($conn, $query_check, [$residente_id, $area_id, $fecha_reserva, $reserva_id_editar]);
    } else {
        $query_check = "
            SELECT COUNT(*) AS total 
            FROM bdnexus.reserva 
            WHERE residente_id = $1 AND area_id = $2 AND fecha_reserva = $3
        ";
        $res_check = pg_query_params($conn, $query_check, [$residente_id, $area_id, $fecha_reserva]);
    }
    $row = pg_fetch_assoc($res_check);
    $exists = intval($row['total'] ?? 0);
    if ($exists > 0) {
        echo "<script>alert('Ya tienes una reserva para esta área en esa fecha.'); window.location='areas_comunes.php';</script>";
        exit();
    }

    // Si está editando la reserva
    if ($reserva_id_editar) {
        $query_update = "
            UPDATE bdnexus.reserva 
            SET area_id = $1, fecha_reserva = $2, hora_inicio = $3, hora_fin = $4, notas = $5
            WHERE id_reserva = $6 AND residente_id = $7
        ";
        $result = pg_query_params($conn, $query_update, [$area_id, $fecha_reserva, $hora_inicio, $hora_fin, $notas, $reserva_id_editar, $residente_id]);

        if ($result) {
            echo "<script>alert('Reserva actualizada exitosamente.'); window.location='areas_comunes.php';</script>";
        } else {
            echo "<script>alert('Error al actualizar la reserva.'); window.location='areas_comunes.php';</script>";
        }
        exit();
    } 
   else {
    // =============================
    // CREAR NUEVA RESERVA Y PAGO
    // =============================
    $query_insert = "
        INSERT INTO bdnexus.reserva (residente_id, area_id, fecha_reserva, hora_inicio, hora_fin, estado_reserva, notas)
        VALUES ($1, $2, $3, $4, $5, 'Pendiente', $6)
        RETURNING id_reserva
    ";
    $result = pg_query_params($conn, $query_insert, [$residente_id, $area_id, $fecha_reserva, $hora_inicio, $hora_fin, $notas]);

    if ($result) {
        $reserva_row = pg_fetch_assoc($result);
        $nueva_reserva_id = $reserva_row['id_reserva'];

        // OBTENER servicio y costo del área reservada
        $query_servicio = "
            SELECT s.id_servicio, s.costo
            FROM bdnexus.area a
            LEFT JOIN bdnexus.servicio s ON a.servicio_id = s.id_servicio
            WHERE a.id_area = $1
        ";
        $result_servicio = pg_query_params($conn, $query_servicio, [$area_id]);
        $servicio_data = pg_fetch_assoc($result_servicio);
        $servicio_id = $servicio_data['id_servicio'];
        $monto = $servicio_data['costo'];

        // DEBUG: Verificar datos antes de crear el pago
        error_log("Creando pago - Servicio ID: $servicio_id, Monto: $monto, Reserva ID: $nueva_reserva_id");

        // CREAR REGISTRO DE PAGO (por defecto pendiente)
        $query_pago = "
            INSERT INTO bdnexus.pago (
                residente_id, 
                servicio_id, 
                reserva_id, 
                monto, 
                estado_pago, 
                estado,
                fecha_pago,
                created_at
            ) VALUES ($1, $2, $3, $4, 'pendiente', 'Pendiente', CURRENT_DATE, NOW())
            RETURNING id_pago
        ";
        $result_pago = pg_query_params($conn, $query_pago, [$residente_id, $servicio_id, $nueva_reserva_id, $monto]);

        if ($result_pago) {
            $pago_row = pg_fetch_assoc($result_pago);
            $nuevo_pago_id = $pago_row['id_pago'];
            error_log("Pago creado exitosamente - ID: $nuevo_pago_id");
            echo "<script>alert('Reserva creada exitosamente. Se generó un pago pendiente.'); window.location='areas_comunes.php';</script>";
        } else {
            $error = pg_last_error($conn);
            error_log("Error al crear pago: $error");
            echo "<script>alert('Reserva creada pero hubo un error al generar el pago. Contacte al administrador.'); window.location='areas_comunes.php';</script>";
        }
    } else {
        echo "<script>alert('Error al guardar la reserva.'); window.location='areas_comunes.php';</script>";
    }
    exit();
}
}   

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reservas - BDNEXUS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="areas_comunes.css">
</head>
<body>
<div class="container">
    <!-- SIDEBAR IZQUIERDO -->
    <!-- SIDEBAR IZQUIERDO -->
<aside class="sidebar-left">
    <div class="sidebar-header">
        <div class="logo-container">
            <i class="fas fa-building"></i>
        </div>
        <h2>NEXUS</h2>
        <p>Portal del residente</p>
    </div>

    <div class="user-badge">
        <div class="user-avatar"><?php echo $usuario_iniciales; ?></div>
        <div class="user-info">
            <h3><?php echo htmlspecialchars($usuario_nombre); ?></h3>
            <p>Bloque 201 - Dpto. A</p>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="menu-item"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
        <li><a href="pagos.php" class="menu-item"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
        <li><a href="areas_comunes.php" class="menu-item active"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
        <li><a href="comunicacionInt.php" class="menu-item"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
    </ul>

    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</aside>
    <!-- CONTENIDO PRINCIPAL -->
    <main class="main-content">
        <header class="top-header">
            <div>
                <h1>Reservas de Áreas Comunes</h1>
                <p>Gestiona tus reservas y espacios disponibles</p>
            </div>
            <button class="btn-nueva-reserva" onclick="abrirModal()">
                <i class="fas fa-plus"></i>
                Nueva Reserva
            </button>
        </header>

        <div class="content-wrapper">
            <div class="content-main">
                <!-- SECCIÓN SUPERIOR: CALENDARIO + ÁREAS DISPONIBLES -->
                <div class="top-section">
                    <!-- CALENDARIO -->
                    <div class="calendar-container">
                        <section class="calendar-section">
                            <div class="calendar-header">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <i class="fas fa-calendar" style="color:#667eea;font-size:16px;"></i>
                                    <h2>Calendario</h2>
                                </div>
                                <div style="display:flex;align-items:center;gap:12px;">
                                    <span id="mesActual" style="font-weight:600;color:#1f2937;font-size:14px;"></span>
                                    <div class="calendar-nav">
                                        <button class="btn-nav" onclick="cambiarMes(-1)"><i class="fas fa-chevron-left"></i></button>
                                        <button class="btn-nav" onclick="cambiarMes(1)"><i class="fas fa-chevron-right"></i></button>
                                    </div>
                                </div>
                            </div>

                            <div class="calendar-grid" id="calendarGrid">
                                <div class="calendar-day-header">L</div>
                                <div class="calendar-day-header">M</div>
                                <div class="calendar-day-header">M</div>
                                <div class="calendar-day-header">J</div>
                                <div class="calendar-day-header">V</div>
                                <div class="calendar-day-header">S</div>
                                <div class="calendar-day-header">D</div>
                                <!-- Los días se generarán con JavaScript -->
                            </div>
                        </section>
                    </div>

                    <!-- ÁREAS DISPONIBLES -->
                    <div class="areas-container">
                        <section class="areas-disponibles-section">
                            <h3>Áreas Disponibles</h3>

                            <?php foreach ($areas as $area): 
                                // Verificar si ya tiene una reserva para esta área
                                $q_check = "
                                    SELECT 1 FROM bdnexus.reserva
                                    WHERE residente_id = $1 AND area_id = $2 AND fecha_reserva >= CURRENT_DATE
                                    LIMIT 1
                                ";
                                $res_check = pg_query_params($conn, $q_check, [$residente_id, $area['id_area']]);
                                $tiene_reserva = pg_num_rows($res_check) > 0;
                                $disponible = !$tiene_reserva;
                            ?>
                            <div class="area-card">
                                <div class="area-card-header">
                                    <h4><?php echo htmlspecialchars($area['nombre']); ?></h4>
                                    <span class="badge <?php echo $disponible ? 'badge-disponible' : 'badge-no-disponible'; ?>">
                                        <?php echo $disponible ? 'Disponible' : 'No Disponible'; ?>
                                    </span>
                                </div>
                                
                            <div class="area-info-item">
                                <i class="fas fa-dollar-sign"></i>
                                <span>
                                    <?php 
                                        if (!empty($area['precio'])) {
                                            echo 'Bs. ' . number_format($area['precio'], 2);
                                        } else {
                                            echo 'Sin costo';
                                        }
                                    ?>
                                </span>
                            </div>

                                <button 
                                    class="btn-reservar-area" 
                                    onclick="abrirModalConArea(<?php echo $area['id_area']; ?>, '<?php echo htmlspecialchars($area['nombre'], ENT_QUOTES); ?>')"
                                    <?php echo !$disponible ? 'disabled' : ''; ?>
                                >
                                    <?php echo $disponible ? 'Reservar' : 'Ya reservada'; ?>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </section>
                    </div>
                </div>

                <!-- MIS RESERVAS - ABAJO -->
                <section class="mis-reservas-section">
                    <h2>Mis Reservas</h2>
                    
                    <?php if (count($mis_reservas) > 0): ?>
                        <?php foreach ($mis_reservas as $reserva): 
                            $icon_class = 'icon-gimnasio';
                            $icon = 'fa-dumbbell';
                            $area_lower = strtolower($reserva['area']);
                            
                            if (strpos($area_lower, 'salon') !== false || strpos($area_lower, 'salón') !== false) {
                                $icon_class = 'icon-salon';
                                $icon = 'fa-users';
                            } elseif (strpos($area_lower, 'bbq') !== false || strpos($area_lower, 'parrilla') !== false) {
                                $icon_class = 'icon-bbq';
                                $icon = 'fa-fire';
                            }
                        ?>
                        <div class="reserva-list-item">
                            <div class="reserva-icon <?php echo $icon_class; ?>">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="reserva-details">
                                <h4><?php echo htmlspecialchars($reserva['area']); ?></h4>
                                <div class="reserva-meta">
                                    <span>
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('Y-m-d', strtotime($reserva['fecha_reserva'])); ?>
                                    </span>
                                    <span>
                                        <i class="fas fa-clock"></i>
                                        <?php echo substr($reserva['hora_inicio'], 0, 5); ?> - <?php echo substr($reserva['hora_fin'], 0, 5); ?>
                                    </span>
                                    <?php if (!empty($reserva['notas'])): ?>
                                    <span>
                                        <i class="fas fa-sticky-note"></i>
                                        <?php echo htmlspecialchars(substr($reserva['notas'], 0, 30)); ?><?php echo strlen($reserva['notas']) > 30 ? '...' : ''; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="reserva-actions">
                                <?php 
                                    $estado = $reserva['estado_reserva'];
                                    $badgeClass = 'badge-pendiente';
                                    if ($estado === 'Confirmada') $badgeClass = 'badge-confirmada';
                                    if ($estado === 'Cancelada') $badgeClass = 'badge-cancelada';
                                ?>
                                <span class="badge-estado <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($estado); ?>
                                </span>
                                <?php if ($estado === 'Pendiente'): ?>
                                    <button class="btn-icon btn-pagar" onclick="window.location.href='pagos.php?reserva_id=<?php echo $reserva['id_reserva']; ?>'" title="Pagar Reserva">
                                        <i class="fas fa-credit-card"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if ($estado === 'Confirmada'): ?>
                                    <button class="btn-icon" onclick="verQR(<?php echo $reserva['id_reserva']; ?>)" title="Ver QR">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                <?php endif; ?>
                                <button class="btn-icon" onclick="editarReserva(<?php echo $reserva['id_reserva']; ?>, '<?php echo htmlspecialchars($reserva['area'], ENT_QUOTES); ?>', '<?php echo $reserva['fecha_reserva']; ?>', '<?php echo substr($reserva['hora_inicio'], 0, 5); ?>', '<?php echo substr($reserva['hora_fin'], 0, 5); ?>', '<?php echo htmlspecialchars($reserva['notas'] ?? '', ENT_QUOTES); ?>')" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon" onclick="eliminarReserva(<?php echo $reserva['id_reserva']; ?>, '<?php echo htmlspecialchars($reserva['area'], ENT_QUOTES); ?>')" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align:center;color:#6b7280;padding:20px;">No tienes reservas aún</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>
</div>

<!-- MODAL NUEVA RESERVA -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitulo">Nueva Reserva</h2>
            <button class="btn-close" onclick="cerrarModal()">&times;</button>
        </div>
        <div class="modal-body">
            <!-- ALERTA DE BLOQUEO -->
            <div class="alerta-bloqueo" id="alertaBloqueo">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="alerta-bloqueo-content">
                    <strong>Fecha Bloqueada</strong>
                    <p id="motivoBloqueo"></p>
                </div>
            </div>

            <form method="POST" action="areas_comunes.php" id="formNuevaReserva">
                <input type="hidden" name="crear_reserva" value="1">
                <input type="hidden" name="reserva_id" id="reservaId" value="">
                
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Área Común</label>
                    <select name="area_id" id="areaSelect" class="form-control" required onchange="verificarBloqueoArea()">
                        <option value="">Seleccionar área</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?php echo $area['id_area']; ?>">
                                <?php echo htmlspecialchars($area['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Fecha de reserva</label>
                    <input 
                        type="date" 
                        name="fecha_reserva" 
                        id="fechaReserva" 
                        class="form-control" 
                        required 
                        min="<?php echo date('Y-m-d'); ?>"
                        onchange="verificarBloqueoFecha()"
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Hora de Inicio</label>
                        <input 
                            type="time" 
                            name="hora_inicio" 
                            id="horaInicio" 
                            class="form-control" 
                            required 
                            value="10:00"
                            onchange="validarHoras()"
                        >
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Hora de Fin</label>
                        <input 
                            type="time" 
                            name="hora_fin" 
                            id="horaFin" 
                            class="form-control" 
                            required 
                            value="12:00"
                            onchange="validarHoras()"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-file-alt"></i> Notas Adicionales (Opcional)</label>
                    <textarea 
                        name="notas" 
                        id="notas" 
                        class="form-control" 
                        placeholder="Describe el tipo de evento o necesidades especiales..."
                    ></textarea>
                </div>

                <button type="submit" class="btn-submit" id="btnSubmit">
                    <i class="fas fa-check"></i> Crear Reserva
                </button>
            </form>
        </div>
    </div>
</div>

<!-- MODAL CONFIRMACIÓN ELIMINAR -->
<div class="modal-overlay" id="modalEliminar">
    <div class="modal" style="max-width: 450px;">
        <div class="modal-header">
            <h2>Confirmar Eliminación</h2>
            <button class="btn-close" onclick="cerrarModalEliminar()">&times;</button>
        </div>
        <div class="modal-body">
            <p style="color:#6b7280;margin-bottom:20px;">¿Estás seguro de que deseas eliminar la reserva de <strong id="areaNombreEliminar"></strong>?</p>
            <p style="color:#dc2626;font-size:13px;margin-bottom:25px;">
                <i class="fas fa-exclamation-triangle"></i> Esta acción no se puede deshacer.
            </p>
            
            <form method="POST" action="areas_comunes.php" id="formEliminar">
                <input type="hidden" name="eliminar_reserva" value="1">
                <input type="hidden" name="reserva_id" id="reservaIdEliminar">
                
                <div style="display:flex;gap:10px;">
                    <button type="button" onclick="cerrarModalEliminar()" style="flex:1;padding:12px;border-radius:10px;border:1px solid #d1d5db;background:white;cursor:pointer;font-weight:600;">
                        Cancelar
                    </button>
                    <button type="submit" style="flex:1;padding:12px;border-radius:10px;border:none;background:#dc2626;color:white;cursor:pointer;font-weight:600;">
                        Eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TOOLTIP BLOQUEO -->
<div class="bloqueo-tooltip" id="bloqueoTooltip"></div>

<script>
// Constante con el ID del residente desde PHP
const RESIDENTE_ID = <?php echo json_encode($residente_id); ?>;

// Obtener fechas de reservas desde PHP para el calendario
const reservasFechas = <?php 
    $fechas_reservas = [];
    foreach ($mis_reservas as $r) {
        $fechas_reservas[] = $r['fecha_reserva'];
    }
    echo json_encode($fechas_reservas);
?>;

// Obtener bloqueos desde PHP
const bloqueos = <?php echo json_encode($bloqueos); ?>;

// Variables del calendario
let mesActual = new Date().getMonth();
let anioActual = new Date().getFullYear();
const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

// Verificar si una fecha está bloqueada
function estaFechaBloqueada(fecha, areaId = null) {
    for (let bloqueo of bloqueos) {
        if (bloqueo.area_id === null || bloqueo.area_id == areaId) {
            const fechaInicio = new Date(bloqueo.fecha_inicio);
            const fechaFin = new Date(bloqueo.fecha_fin);
            const fechaCheck = new Date(fecha);
            
            if (fechaCheck >= fechaInicio && fechaCheck <= fechaFin) {
                return bloqueo;
            }
        }
    }
    return null;
}

// Verificar bloqueo en el formulario
function verificarBloqueoFecha() {
    const fecha = document.getElementById('fechaReserva').value;
    const areaId = document.getElementById('areaSelect').value;
    const alertaDiv = document.getElementById('alertaBloqueo');
    const btnSubmit = document.getElementById('btnSubmit');
    
    if (!fecha) {
        alertaDiv.style.display = 'none';
        btnSubmit.disabled = false;
        return;
    }
    
    const bloqueo = estaFechaBloqueada(fecha, areaId);
    
    if (bloqueo) {
        document.getElementById('motivoBloqueo').textContent = bloqueo.motivo;
        alertaDiv.style.display = 'flex';
        btnSubmit.disabled = true;
    } else {
        alertaDiv.style.display = 'none';
        btnSubmit.disabled = false;
    }
}

// Verificar bloqueo al cambiar área
function verificarBloqueoArea() {
    verificarBloqueoFecha();
}

// Validar horas en tiempo real
function validarHoras() {
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    const btnSubmit = document.getElementById('btnSubmit');
    
    if (!horaInicio || !horaFin) return;
    
    const [horaInicioH, horaInicioM] = horaInicio.split(':').map(Number);
    const [horaFinH, horaFinM] = horaFin.split(':').map(Number);
    
    const minutosInicio = horaInicioH * 60 + horaInicioM;
    const minutosFin = horaFinH * 60 + horaFinM;
    
    if (minutosInicio >= minutosFin) {
        alert('⚠️ La hora de fin debe ser posterior a la hora de inicio.\n\nHora Inicio: ' + horaInicio + '\nHora Fin: ' + horaFin);
        document.getElementById('horaFin').value = '';
        btnSubmit.disabled = true;
        return;
    }
    
    const diferenciaMinutos = minutosFin - minutosInicio;
    if (diferenciaMinutos < 60) {
        alert('⚠️ La reserva debe tener una duración mínima de 1 hora.');
        document.getElementById('horaFin').value = '';
        btnSubmit.disabled = true;
        return;
    }
    
    btnSubmit.disabled = false;
}

// Inicializar calendario
function renderizarCalendario() {
    const primerDia = new Date(anioActual, mesActual, 1);
    const ultimoDia = new Date(anioActual, mesActual + 1, 0);
    const diasEnMes = ultimoDia.getDate();
    const diaSemanaInicio = primerDia.getDay();
    
    const ajusteDia = diaSemanaInicio === 0 ? 6 : diaSemanaInicio - 1;
    
    document.getElementById('mesActual').textContent = `${meses[mesActual]} ${anioActual}`;
    
    const grid = document.getElementById('calendarGrid');
    
    const headers = grid.querySelectorAll('.calendar-day-header');
    grid.innerHTML = '';
    headers.forEach(h => grid.appendChild(h));
    
    for (let i = 0; i < ajusteDia; i++) {
        const diaVacio = document.createElement('div');
        diaVacio.className = 'calendar-day disabled';
        grid.appendChild(diaVacio);
    }
    
    const hoy = new Date();
    const esHoy = (dia) => {
        return dia === hoy.getDate() && 
               mesActual === hoy.getMonth() && 
               anioActual === hoy.getFullYear();
    };
    
    const tieneReserva = (dia) => {
        const fechaBuscar = `${anioActual}-${String(mesActual + 1).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
        return reservasFechas.includes(fechaBuscar);
    };
    
    const estaBloqueado = (dia) => {
        const fecha = `${anioActual}-${String(mesActual + 1).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
        return estaFechaBloqueada(fecha);
    };
    
    for (let dia = 1; dia <= diasEnMes; dia++) {
        const diaDiv = document.createElement('div');
        diaDiv.className = 'calendar-day';
        diaDiv.textContent = dia;
        
        const bloqueo = estaBloqueado(dia);
        
        if (esHoy(dia)) {
            diaDiv.classList.add('today');
        }
        
        if (tieneReserva(dia)) {
            diaDiv.classList.add('has-reservation');
        }
        
        if (bloqueo) {
            diaDiv.classList.add('blocked');
            
            diaDiv.addEventListener('mouseenter', function(e) {
                const tooltip = document.getElementById('bloqueoTooltip');
                tooltip.innerHTML = `<strong>🚫 Fecha Bloqueada</strong>${bloqueo.motivo}`;
                tooltip.classList.add('show');
                
                const rect = this.getBoundingClientRect();
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
                tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
            });
            
            diaDiv.addEventListener('mouseleave', function() {
                document.getElementById('bloqueoTooltip').classList.remove('show');
            });
        } else {
            diaDiv.addEventListener('click', function() {
                const fecha = `${anioActual}-${String(mesActual + 1).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
                document.getElementById('fechaReserva').value = fecha;
                
                document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
                this.classList.add('selected');
                
                verificarBloqueoFecha();
            });
        }
        
        grid.appendChild(diaDiv);
    }
}

// Cambiar mes
function cambiarMes(direccion) {
    mesActual += direccion;
    
    if (mesActual > 11) {
        mesActual = 0;
        anioActual++;
    } else if (mesActual < 0) {
        mesActual = 11;
        anioActual--;
    }
    
    renderizarCalendario();
}

// Inicializar calendario al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    renderizarCalendario();
});

// FUNCIONES DE MODAL
function abrirModal() {
    document.getElementById('formNuevaReserva').reset();
    document.getElementById('modalTitulo').textContent = 'Nueva Reserva';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-check"></i> Crear Reserva';
    document.getElementById('reservaId').value = '';
    document.getElementById('alertaBloqueo').style.display = 'none';
    document.getElementById('btnSubmit').disabled = false;
    
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function abrirModalConArea(areaId, areaNombre) {
    abrirModal();
    document.getElementById('areaSelect').value = areaId;
}

function cerrarModal() {
    document.getElementById('modalOverlay').classList.remove('active');
    document.body.style.overflow = '';
}

document.getElementById('modalOverlay').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});

// FUNCIÓN EDITAR RESERVA - CORREGIDA PARA INCLUIR NOTAS
function editarReserva(reservaId, area, fecha, horaInicio, horaFin, notas) {
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
    
    document.getElementById('modalTitulo').textContent = 'Editar Reserva';
    document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save"></i> Guardar Cambios';
    
    document.getElementById('reservaId').value = reservaId;
    
    const selectArea = document.getElementById('areaSelect');
    for (let i = 0; i < selectArea.options.length; i++) {
        if (selectArea.options[i].text === area) {
            selectArea.value = selectArea.options[i].value;
            break;
        }
    }
    
    document.getElementById('fechaReserva').value = fecha;
    document.getElementById('horaInicio').value = horaInicio;
    document.getElementById('horaFin').value = horaFin;
    document.getElementById('notas').value = notas || '';
    
    verificarBloqueoFecha();
}

// FUNCIONES ELIMINAR RESERVA
function eliminarReserva(reservaId, areaNombre) {
    document.getElementById('reservaIdEliminar').value = reservaId;
    document.getElementById('areaNombreEliminar').textContent = areaNombre;
    document.getElementById('modalEliminar').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function cerrarModalEliminar() {
    document.getElementById('modalEliminar').classList.remove('active');
    document.body.style.overflow = '';
}

document.getElementById('modalEliminar').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModalEliminar();
    }
});

// Validar formulario antes de enviar
document.getElementById('formNuevaReserva').addEventListener('submit', function(e) {
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    
    const [horaInicioH, horaInicioM] = horaInicio.split(':').map(Number);
    const [horaFinH, horaFinM] = horaFin.split(':').map(Number);
    
    const minutosInicio = horaInicioH * 60 + horaInicioM;
    const minutosFin = horaFinH * 60 + horaFinM;
    
    if (minutosInicio >= minutosFin) {
        e.preventDefault();
        alert('Error: La hora de fin debe ser posterior a la hora de inicio.\n\nHora Inicio: ' + horaInicio + '\nHora Fin: ' + horaFin);
        return;
    }
    
    const diferenciaMinutos = minutosFin - minutosInicio;
    if (diferenciaMinutos < 60) {
        e.preventDefault();
        alert('Error: La reserva debe tener una duración mínima de 1 hora.');
        return;
    }
    
    const fecha = document.getElementById('fechaReserva').value;
    const areaId = document.getElementById('areaSelect').value;
    const bloqueo = estaFechaBloqueada(fecha, areaId);
    
    if (bloqueo) {
        e.preventDefault();
        alert('No se puede reservar en esta fecha.\n\nMotivo: ' + bloqueo.motivo);
        return;
    }
});

function verQR(reservaId) {
    window.location.href = `ver_qr_reserva.php?id=${reservaId}`;
}

function irAPagar(reservaId) {
    window.location.href = `pagos.php?reserva_id=${reservaId}`;
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModal();
        cerrarModalEliminar();
    }
});
</script>
<?php include("agente.php"); ?>
</body>
</html> 