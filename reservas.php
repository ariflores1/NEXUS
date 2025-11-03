<?php
session_start();

// Verificar login y rol
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
// ASUMIMOS que rol=1 es Administrador.
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: dashboard.php");
    exit();
}

include("config.php"); 

if (!isset($conn)) {
    die("Error: la conexión a la base de datos (\$conn) no está definida en config.php. Verifique el archivo config.php.");
}

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

/* =========================
    CONSULTAS DE DATOS
    ========================= */

// Obtener todas las áreas
$q_areas = "SELECT id_area, nombre FROM bdnexus.area ORDER BY nombre";
$res_areas = pg_query($conn, $q_areas);
if (!$res_areas) { die("Error consulta áreas: " . pg_last_error($conn)); }
$areas = [];
while ($r = pg_fetch_assoc($res_areas)) { $areas[] = $r; }

// Obtener todas las reservas
$q_reservas = "
  SELECT 
    r.id_reserva,
    a.nombre AS area,
    r.fecha_reserva,
    r.hora_inicio,
    r.hora_fin,
    res.nombre AS residente,
    r.estado_reserva,
    r.area_id
  FROM bdnexus.reserva r
  LEFT JOIN bdnexus.area a ON r.area_id = a.id_area
  LEFT JOIN bdnexus.residente res ON r.residente_id = res.id_residente
  ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC
";
$res_reservas = pg_query($conn, $q_reservas);
if (!$res_reservas) { die("Error consulta reservas: " . pg_last_error($conn)); }
$reservas = [];
while ($r = pg_fetch_assoc($res_reservas)) { $reservas[] = $r; }

// Obtener bloqueos de fechas (solo activos y futuros)
$q_bloqueos = "
  SELECT 
    ba.id_bloqueo,
    ba.fecha_inicio,
    ba.fecha_fin,
    ba.motivo,
    a.nombre AS area_nombre
  FROM bdnexus.bloqueo_area ba
  LEFT JOIN bdnexus.area a ON ba.area_id = a.id_area
  WHERE ba.fecha_fin >= CURRENT_DATE 
  ORDER BY ba.fecha_inicio ASC
";
$res_bloqueos = pg_query($conn, $q_bloqueos);
if (!$res_bloqueos) { die("Error consulta bloqueos: " . pg_last_error($conn)); }
$bloqueos = [];
while ($r = pg_fetch_assoc($res_bloqueos)) { $bloqueos[] = $r; }


// Obtener residentes (para el formulario de Nueva Reserva)
$q_residentes = "
  SELECT id_residente, nombre 
  FROM bdnexus.residente
  WHERE estado = 'activo'
  ORDER BY nombre
";
$res_residentes = pg_query($conn, $q_residentes);
if (!$res_residentes) { die("Error consulta residentes: " . pg_last_error($conn)); }
$residentes = [];
while ($r = pg_fetch_assoc($res_residentes)) { $residentes[] = $r; }


/* =========================
    COMBINAR Y ORDENAR
    ========================= */
$lista_combinada = [];

// Agregar reservas
foreach ($reservas as $reserva) {
    $lista_combinada[] = [
        'tipo' => 'reserva',
        'fecha_sort' => $reserva['fecha_reserva'] . ' ' . $reserva['hora_inicio'],
        'data' => $reserva
    ];
}

// Agregar bloqueos
foreach ($bloqueos as $bloqueo) {
    // Usamos la fecha de inicio del bloqueo y hora 00:00:00 para la ordenación
    $lista_combinada[] = [
        'tipo' => 'bloqueo',
        'fecha_sort' => $bloqueo['fecha_inicio'] . ' 00:00:00', 
        'data' => $bloqueo
    ];
}

// Ordenar la lista combinada por fecha_sort (ascendente)
usort($lista_combinada, function($a, $b) {
    return strcmp($a['fecha_sort'], $b['fecha_sort']);
});


// Lógica para mostrar mensajes (éxito o error)
$mensaje_exito = $_SESSION['mensaje_exito'] ?? null;
$mensaje_error = $_SESSION['mensaje_error'] ?? null;
unset($_SESSION['mensaje_exito']);
unset($_SESSION['mensaje_error']);

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestión de Reservas - BDNEXUS</title>
<link rel="stylesheet" href="reservas.css"> 
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ESTILOS DEL MENÚ LATERAL (incluidos directamente) */
:root {
    --sidebar-bg: #1e2f3f;
    --sidebar-hover: #22364b;
    --sidebar-accent: #f3b23d;
    --sidebar-light: #ffffff;
    --sidebar-text: #cfd8e3;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: "Segoe UI", sans-serif;
}

body {
    display: flex;
    background: #f6f8fa;
    min-height: 100vh;
}

/* ====== PANEL LATERAL ====== */
.sidebar {
    width: 260px;
    background: var(--sidebar-bg);
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 25px 0;
    border-radius: 0 25px 25px 0;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

/* ====== PERFIL / LOGO ====== */
.sidebar-header {
    text-align: center;
    margin-bottom: 25px;
}

.profile {
    width: 70px;
    height: 70px;
    margin: 0 auto 10px;
    border-radius: 50%;
    overflow: hidden;
}

.profile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sidebar-header h2 {
    font-size: 18px;
    color: #fff;
    margin: 5px 0 2px;
}

.sidebar-header p {
    font-size: 13px;
    opacity: 0.7;
}

.logo-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border: none;
    box-shadow: none;
    background: none;
}

/* ====== MENÚ ====== */
.menu {
    list-style: none;
    padding: 15px 0;
    margin: 0;
}

.menu li {
    position: relative;
    margin: 5px 20px;
    overflow: hidden;
}

/* ====== ENLACES ====== */
.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--sidebar-text);
    text-decoration: none;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    position: relative;
    transition: all 0.4s ease;
}

/* ====== ICONOS ====== */
.menu a i {
    font-size: 16px;
    width: 20px;
    text-align: center;
    transition: transform 0.3s ease, color 0.3s ease;
}

/* ====== EFECTO DE PESTAÑA ====== */
.menu a::before {
    content: "";
    position: absolute;
    inset: 0;
    background: var(--sidebar-light);
    border-radius: 0 25px 25px 0;
    transform: translateX(-100%);
    transition: transform 0.4s ease;
    z-index: -1;
}

/* ====== HOVER ====== */
.menu a:hover::before {
    transform: translateX(0);
}

.menu a:hover {
    color: var(--sidebar-accent);
}

.menu a:hover i {
    color: var(--sidebar-accent);
    transform: scale(1.1);
}

/* ====== ACTIVO ====== */
.menu a.active {
    color: var(--sidebar-accent);
    background: transparent;
}

.menu a.active::before {
    transform: translateX(0);
}

/* ====== BOTÓN LOGOUT ====== */
.logout {
    text-align: center;
    color: #fff;
    padding: 15px 0;
    border-top: 1px solid rgba(255,255,255,0.1);
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s ease;
}

.logout:hover {
    color: var(--sidebar-accent);
    background: rgba(255,255,255,0.05);
}

.logout i {
    margin-right: 8px;
}

/* ====== ANIMACIÓN DE ENTRADA ====== */
@keyframes fadeInLeft {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 1; transform: translateX(0); }
}

.menu li {
    animation: fadeInLeft 0.4s ease forwards;
}

.menu li:nth-child(1) { animation-delay: 0.1s; }
.menu li:nth-child(2) { animation-delay: 0.15s; }
.menu li:nth-child(3) { animation-delay: 0.2s; }
.menu li:nth-child(4) { animation-delay: 0.25s; }
.menu li:nth-child(5) { animation-delay: 0.3s; }
.menu li:nth-child(6) { animation-delay: 0.35s; }
.menu li:nth-child(7) { animation-delay: 0.4s; }

/* ====== CONTENIDO PRINCIPAL ====== */
.content {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 15px 0;
}

.search-bar {
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 14px;
    width: 100%;
    max-width: 400px;
}

.user-info {
    display: flex;
    align-items: center;
}

.user-info img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-right: 10px;
}
</style>
</head>

<body>
<!-- MENÚ LATERAL -->
<aside class="sidebar">
    <div>
        <div class="sidebar-header">
            <div class="profile">
                <img src="logo.png" alt="NEXUS" class="logo-img">
            </div>
            <h2>NEXUS</h2>
            <p>Panel de administración</p>
        </div>
        <ul class="menu">
            <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
            <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
            <li><a href="gestion_financiera.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
            <li><a href="reservas.php" class="active"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
            <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
            <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
            <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
        </ul>
    </div>
    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
</aside>

    <main class="content">
        <div class="top-bar">
            <input class="search-bar" type="text" placeholder="Buscar..." id="searchReservas" style="width: 100%; max-width: 600px; margin-right: 20px;">
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" style="width:40px;border-radius:50%;">
                <span style="margin-left:8px;font-weight:600;"><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <?php if ($mensaje_exito): ?>
            <div style="background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje_exito); ?>
            </div>
        <?php endif; ?>
        <?php if ($mensaje_error): ?>
            <div style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($mensaje_error); ?>
            </div>
        <?php endif; ?>
        
        <div class="reservas-container">
            <div class="reservas-main">
                <h2 class="reservas-titulo-seccion">Gestión de Reservas de áreas comunes</h2>
                <p class="reservas-descripcion">
                    Administre y supervise todas las solicitudes de áreas comunes. Use el calendario para ver la disponibilidad o bloquee fechas por mantenimiento. **Las fechas bloqueadas se muestran en rojo claro.**
                </p>

                <div class="filtros-reservas">
                    <input type="text" placeholder="Buscar por ID/residente o depto" id="searchReservas" style="max-width: 300px;">
                    
                    <div class="select-wrapper">
                        <div class="select-button" id="selectAreaBtn">
                            <span id="selectedAreaText">Todos</span>
                        </div>
                        <div class="select-dropdown" id="selectAreaDropdown">
                            <div class="select-option selected" data-value="">
                                <i class="fas fa-check"></i>
                                <span>Todos</span>
                            </div>
                            <?php foreach ($areas as $area): ?>
                                <div class="select-option" data-value="<?php echo htmlspecialchars($area['nombre']); ?>">
                                    <i class="fas fa-check" style="visibility: hidden;"></i>
                                    <span><?php echo htmlspecialchars($area['nombre']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button class="btn-calendario" onclick="window.location.href='calendario_reservas.php'">
                            <i class="fas fa-calendar"></i> Calendario
                        </button>
                        <button class="btn-nueva-reserva" id="btnNuevaReserva">
                            <i class="fas fa-plus"></i> Nueva reserva
                        </button>
                        <button class="btn-bloquear-fechas" id="btnBloquearFechas">
                            <i class="fas fa-lock"></i> Bloquear fechas
                        </button>
                    </div>
                </div>

                <div class="card" style="background: transparent; padding: 0;">
                    <table class="tabla-reservas" id="tablaReservas">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Área</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Residente/Motivo</th>
                                <th>Estado</th>
                                <th>Acción</th> </tr>
                        </thead>
                        <tbody>
                            <?php if (count($lista_combinada) === 0): ?>
                                <tr><td colspan="7" style="text-align: center; padding: 40px;">No hay eventos registrados (reservas o bloqueos).</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista_combinada as $item): ?>
                                    <?php if ($item['tipo'] === 'reserva'): 
                                        $reserva = $item['data'];
                                        $estado = $reserva['estado_reserva'];
                                        $badgeClass = 'badge-pendiente';
                                        if ($estado === 'Confirmada') $badgeClass = 'badge-confirmada';
                                        if ($estado === 'Cancelada') $badgeClass = 'badge-cancelada';
                                    ?>
                                        <tr>
                                            <td><strong>R-<?php echo str_pad($reserva['id_reserva'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                            <td><?php echo htmlspecialchars($reserva['area'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($reserva['fecha_reserva']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($reserva['hora_inicio'], 0, 5) . ' - ' . substr($reserva['hora_fin'], 0, 5)); ?></td>
                                            <td><?php echo htmlspecialchars($reserva['residente'] ?? 'N/A'); ?></td>
                                            <td>
                                                <span class="badge-estado <?php echo $badgeClass; ?>">
                                                    <?php echo htmlspecialchars($estado); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" action="eliminar_reserva.php" onsubmit="return confirm('¿Está seguro de que desea ELIMINAR la reserva R-<?php echo str_pad($reserva['id_reserva'], 4, '0', STR_PAD_LEFT); ?>?\n\nEsta acción es permanente.');" style="display:inline;">
                                                    <input type="hidden" name="id_reserva" value="<?php echo $reserva['id_reserva']; ?>">
                                                    <button type="submit" class="btn-action" title="Eliminar Reserva">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php elseif ($item['tipo'] === 'bloqueo'): 
                                        $bloqueo = $item['data'];
                                        $area_nombre = htmlspecialchars($bloqueo['area_nombre'] ?? 'TODAS las áreas');
                                        $fecha_inicio = htmlspecialchars($bloqueo['fecha_inicio']);
                                        $fecha_fin = htmlspecialchars($bloqueo['fecha_fin']);
                                    ?>
                                        <tr class="row-bloqueo">
                                            <td><strong>B-<?php echo str_pad($bloqueo['id_bloqueo'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                            <td><?php echo $area_nombre; ?></td>
                                            <td><?php echo $fecha_inicio; ?></td>
                                            <td><?php echo $fecha_fin; ?></td>
                                            <td><?php echo htmlspecialchars($bloqueo['motivo']); ?></td>
                                            <td>
                                                <span class="badge-estado badge-bloqueo">BLOQUEADO</span>
                                            </td>
                                            <td>
                                                <form method="POST" action="eliminar_bloqueo.php" onsubmit="return confirm('¿Está seguro de que desea ELIMINAR este bloqueo?\n\nÁrea: <?php echo addslashes($area_nombre); ?>\nFecha: <?php echo $fecha_inicio . ' al ' . $fecha_fin; ?>\nMotivo: <?php echo addslashes($bloqueo['motivo']); ?>');" style="display:inline;">
                                                    <input type="hidden" name="id_bloqueo" value="<?php echo $bloqueo['id_bloqueo']; ?>">
                                                    <button type="submit" class="btn-desbloquear" title="Desbloquear Fechas">
                                                        <i class="fas fa-unlock"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="reservas-sidebar-right" id="formReservaPanel">
                <form class="form-reserva" method="POST" action="guardar_reserva.php" id="formReserva">
                    <h2>
                        Nueva reserva
                        <button type="button" class="btn-close" id="btnCerrarForm">&times;</button>
                    </h2>

                    <div class="form-group">
                        <label>Área *</label>
                        <select name="area_id" id="areaSelectForm" required>
                            <option value="">Seleccionar área</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['id_area']; ?>">
                                    <?php echo htmlspecialchars($area['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Fecha *</label>
                        <input type="date" name="fecha_reserva" id="fechaReserva" required 
                                min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label>Hora Inicio *</label>
                        <input type="time" name="hora_inicio" id="horaInicio" required value="10:00">
                    </div>
                    
                    <div class="form-group">
                        <label>Hora Fin *</label>
                        <input type="time" name="hora_fin" id="horaFin" required value="11:00">
                    </div>

                    <div class="form-group">
                        <label>Residente *</label>
                        <select name="residente_id" required>
                            <option value="">Seleccionar residente</option>
                            <?php foreach ($residentes as $residente): ?>
                                <option value="<?php echo $residente['id_residente']; ?>">
                                    <?php echo htmlspecialchars($residente['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-guardar" style="margin-top: 20px;">
                        Guardar Reserva
                    </button>
                </form>
            </div>
            
            <div class="reservas-sidebar-right" id="formBloqueoPanel">
                <form class="form-bloqueo" method="POST" action="guardar_bloqueo.php" id="formBloqueo">
                    <h2>
                        Bloquear fechas
                        <button type="button" class="btn-close" id="btnCerrarBloqueoForm">&times;</button>
                    </h2>

                    <div class="form-group">
                        <label>Área a bloquear *</label>
                        <select name="area_id_bloqueo" required>
                            <option value="">Seleccionar área</option>
                            <option value="0">TODAS las áreas</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['id_area']; ?>">
                                    <?php echo htmlspecialchars($area['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Fecha de inicio del bloqueo *</label>
                        <input type="date" name="fecha_inicio" id="fechaInicioBloqueo" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label>Fecha de fin del bloqueo *</label>
                        <input type="date" name="fecha_fin" id="fechaFinBloqueo" required min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label>Motivo / Razón *</label>
                        <textarea name="motivo" rows="4" placeholder="Ej: Mantenimiento anual de la piscina" required></textarea>
                    </div>

                    <button type="submit" class="btn-guardar" style="margin-top: 20px;">
                        <i class="fas fa-lock"></i>
                        Confirmar Bloqueo
                    </button>
                </form>
            </div>
            
        </div>
    </main>
</div>

<script>
// =========================================================
// Lógica de los Paneles Laterales (Nueva Reserva y Bloqueo)
// =========================================================

const sidebarOverlay = document.getElementById('sidebarOverlay');
const formReservaPanel = document.getElementById('formReservaPanel');
const formBloqueoPanel = document.getElementById('formBloqueoPanel');
const btnNuevaReserva = document.getElementById('btnNuevaReserva');
const btnCerrarForm = document.getElementById('btnCerrarForm');
const btnBloquearFechas = document.getElementById('btnBloquearFechas');
const btnCerrarBloqueoForm = document.getElementById('btnCerrarBloqueoForm');

function cerrarPaneles() {
    formReservaPanel.classList.remove('open');
    formBloqueoPanel.classList.remove('open');
    sidebarOverlay.classList.remove('active');
}

function abrirPanel(panelElement) {
    // Cerrar cualquier panel que esté abierto
    cerrarPaneles(); 
    // Abrir el panel deseado
    panelElement.classList.add('open');
    sidebarOverlay.classList.add('active');
}

// Eventos para el panel de Nueva Reserva
btnNuevaReserva.addEventListener('click', (e) => {
    e.preventDefault();
    abrirPanel(formReservaPanel);
});
btnCerrarForm.addEventListener('click', cerrarPaneles);

// Eventos para el nuevo panel de Bloqueo de Fechas
btnBloquearFechas.addEventListener('click', (e) => {
    e.preventDefault();
    abrirPanel(formBloqueoPanel);
});
btnCerrarBloqueoForm.addEventListener('click', cerrarPaneles);

// Evento para cerrar cualquier panel al hacer clic en el overlay
sidebarOverlay.addEventListener('click', cerrarPaneles);


// =========================================================
// Lógica de Filtrado de Tabla (Búsqueda y Select de Área)
// =========================================================

const selectAreaBtn = document.getElementById('selectAreaBtn');
const selectAreaDropdown = document.getElementById('selectAreaDropdown');
const selectedAreaText = document.getElementById('selectedAreaText');
const selectOptions = selectAreaDropdown.querySelectorAll('.select-option');
const searchReservas = document.getElementById('searchReservas');
const tablaReservas = document.getElementById('tablaReservas');

// Manejo del Select Personalizado
selectAreaBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    selectAreaDropdown.classList.toggle('active');
});

selectOptions.forEach(option => {
    option.addEventListener('click', () => {
        const text = option.querySelector('span').textContent;
        selectedAreaText.textContent = text;
        
        selectOptions.forEach(opt => {
            opt.classList.remove('selected');
            opt.querySelector('i').style.visibility = 'hidden';
        });
        option.classList.add('selected');
        option.querySelector('i').style.visibility = 'visible';
        
        selectAreaDropdown.classList.remove('active');
        filtrarReservas();
    });
});

document.addEventListener('click', () => {
    selectAreaDropdown.classList.remove('active');
});


function filtrarReservas() {
    const searchTerm = searchReservas.value.toLowerCase();
    const areaSeleccionada = selectedAreaText.textContent.toLowerCase();
    
    // El filtro ahora debe buscar en el <td> de residente/motivo (índice 4)
    const rows = tablaReservas.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const cells = row.getElementsByTagName('td');
        if (cells.length < 5) return; // Ignorar filas sin datos suficientes
        
        const id = cells[0].textContent.toLowerCase();
        const area = cells[1].textContent.toLowerCase();
        const residenteMotivo = cells[4].textContent.toLowerCase(); // Residente o Motivo
        
        const matchSearch = id.includes(searchTerm) || 
                            area.includes(searchTerm) || 
                            residenteMotivo.includes(searchTerm);
        const matchArea = areaSeleccionada === 'todos' || area.includes(areaSeleccionada);
        
        if (matchSearch && matchArea) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

searchReservas.addEventListener('input', filtrarReservas);

// =========================================================
// Lógica de validación de fechas de bloqueo
// =========================================================

const fechaInicioBloqueo = document.getElementById('fechaInicioBloqueo');
const fechaFinBloqueo = document.getElementById('fechaFinBloqueo');

// Asegura que la fecha de fin sea posterior o igual a la de inicio
fechaInicioBloqueo.addEventListener('change', function() {
    fechaFinBloqueo.min = this.value;
    if (fechaFinBloqueo.value < this.value) {
        fechaFinBloqueo.value = this.value;
    }
});
fechaFinBloqueo.addEventListener('change', function() {
     if (this.value < fechaInicioBloqueo.value) {
        alert('La fecha de fin no puede ser anterior a la fecha de inicio.');
        this.value = fechaInicioBloqueo.value; // Restablecer al valor de inicio
    }
});

// =========================================================
// Validación de horas en el formulario de reserva
// =========================================================

const formReserva = document.getElementById('formReserva');
const horaInicioInput = document.getElementById('horaInicio');
const horaFinInput = document.getElementById('horaFin');

formReserva.addEventListener('submit', function(e) {
    const horaInicio = horaInicioInput.value;
    const horaFin = horaFinInput.value;
    
    if (horaFin <= horaInicio) {
        e.preventDefault();
        alert('Error: La hora de fin debe ser posterior a la hora de inicio');
        horaFinInput.focus();
        horaFinInput.classList.add('input-error');
        return false;
    }
    
    // Validación adicional: máximo 4 horas por reserva
    const inicio = new Date('2000-01-01T' + horaInicio + ':00');
    const fin = new Date('2000-01-01T' + horaFin + ':00');
    const diferenciaHoras = (fin - inicio) / (1000 * 60 * 60);
    
    if (diferenciaHoras > 4) {
        e.preventDefault();
        alert('Error: La reserva no puede exceder las 4 horas');
        return false;
    }
    
    return true;
});

// Validación en tiempo real mientras el usuario escribe
horaFinInput.addEventListener('change', function() {
    const horaInicio = horaInicioInput.value;
    const horaFin = this.value;
    
    if (horaFin && horaInicio && horaFin <= horaInicio) {
        this.classList.add('input-error');
        // Sugerir una hora automáticamente (1 hora después)
        const [horas, minutos] = horaInicio.split(':');
        const horaSugerida = (parseInt(horas) + 1) % 24;
        const horaSugeridaStr = horaSugerida.toString().padStart(2, '0') + ':' + minutos;
        this.value = horaSugeridaStr;
        this.classList.remove('input-error');
    } else {
        this.classList.remove('input-error');
    }
});

// Efecto de selección activa según la página actual
document.addEventListener('DOMContentLoaded', () => {
    const current = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.menu a');
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
        link.addEventListener('click', function() {
            links.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const current = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.menu a');
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
        link.addEventListener('click', function() {
            links.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});

</script>
<?php include("agente.php"); ?>
</body>
</html>