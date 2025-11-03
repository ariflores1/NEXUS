<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$qUser = "SELECT nombre FROM bdnexus.usuario WHERE id_usuario = $1";
$rUser = pg_query_params($conn, $qUser, [$usuario_id]);
$rowUser = $rUser ? pg_fetch_assoc($rUser) : null;
$usuario_nombre = $rowUser["nombre"] ?? "Usuario";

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

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunicación - BDNEXUS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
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
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f6f8fa;
            min-height: 100vh;
            display: flex;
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
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
        }

        /* ====== PERFIL / LOGO ====== */
        .sidebar-header {
            text-align: center;
            margin-bottom: 25px;
            padding: 0 20px;
        }

        .profile {
            width: 70px;
            height: 70px;
            margin: 0 auto 10px;
            border-radius: 50%;
            overflow: hidden;
            background: rgba(255,255,255,0.1);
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
            font-weight: 600;
        }

        .sidebar-header p {
            font-size: 13px;
            opacity: 0.7;
            color: var(--sidebar-text);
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
            flex: 1;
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
            color: var(--sidebar-text);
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

        .menu a.active i {
            color: var(--sidebar-accent);
        }

        /* ====== BOTÓN LOGOUT ====== */
        .logout {
            text-align: center;
            color: #fff;
            padding: 15px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 0 20px;
            border-radius: 8px;
        }

        .logout:hover {
            color: var(--sidebar-accent);
            background: rgba(255,255,255,0.05);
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
.main-content {
flex: 1;
padding: 20px;
margin-left: 260px;
width: calc(100% - 260px);
min-height: 100vh;
background-color: #ffffff;
}
body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            color: #333;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #555;
        }
        .avisos-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .avisos-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        .avisos-header h2 {
            color: #333;
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .contador-avisos {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        .avisos-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .aviso-card {
            background: white;
            border-left: 4px solid #667eea;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease;
        }
        .aviso-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }
        .aviso-card.alta { border-left-color: #ef4444; }
        .aviso-card.media { border-left-color: #f59e0b; }
        .aviso-card.baja { border-left-color: #3b82f6; }
        .aviso-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        .aviso-titulo {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }
        .aviso-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge.alta { background: #fee2e2; color: #991b1b; }
        .badge.media { background: #fef3c7; color: #92400e; }
        .badge.baja { background: #dbeafe; color: #1e40af; }
        .badge.estado { background: #f3f4f6; color: #374151; }
        .aviso-descripcion {
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        .aviso-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #f3f4f6;
            font-size: 13px;
            color: #9ca3af;
        }
        .aviso-meta {
            display: flex;
            gap: 15px;
        }
        .aviso-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .btn-volver {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }
        .btn-volver:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <!-- ====== SIDEBAR ====== -->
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
                <li><a href="#"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
                <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
                <li><a href="comunicacion.php" class="active"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
                <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
                <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            </ul>
        </div>
        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </aside>
    
    <!-- ====== CONTENIDO PRINCIPAL ====== -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>
                    <i class="fas fa-bullhorn"></i>
                    Comunicación y Avisos
                </h1>
                <div class="user-info">
                    <i class="fas fa-user-circle" style="font-size: 24px;"></i>
                    <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
                </div>
            </div>

            <div class="avisos-container">
                <div class="avisos-header">
                    <h2>
                        <i class="fas fa-bell"></i>
                        Avisos Activos
                    </h2>
                    <div>
                        <span class="contador-avisos" id="contador-avisos">0 avisos</span>
                        <a href="dashboard.php" class="btn-volver" style="margin-left: 15px;">
                            <i class="fas fa-arrow-left"></i>
                            Volver al Dashboard
                        </a>
                    </div>
                </div>

                <div class="avisos-list" id="avisos-list">
                    <div class="loading">
                        <i class="fas fa-spinner fa-spin" style="font-size: 32px;"></i>
                        <p>Cargando avisos...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function cargarAvisos() {
            fetch('obtener_avisos.php')
                .then(res => res.json())
                .then(data => {
                    const lista = document.getElementById('avisos-list');
                    const contador = document.getElementById('contador-avisos');
                    
                    if (data.success && data.data.length > 0) {
                        contador.textContent = `${data.total} aviso${data.total > 1 ? 's' : ''}`;
                        
                        lista.innerHTML = data.data.map(aviso => {
                            const prioridad = (aviso.prioridad || 'Media').toLowerCase();
                            const fecha = new Date(aviso.fecha_creacion);
                            const fechaFormato = fecha.toLocaleDateString('es-ES', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric'
                            });
                            
                            return `
                                <div class="aviso-card ${prioridad}">
                                    <div class="aviso-header">
                                        <div>
                                            <div class="aviso-titulo">${aviso.titulo}</div>
                                            <div class="aviso-badges">
                                                <span class="badge ${prioridad}">${aviso.prioridad}</span>
                                                <span class="badge estado">${aviso.estado_incidente || 'Activo'}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="aviso-descripcion">
                                        ${aviso.descripcion.replace(/\n/g, '<br>')}
                                    </div>
                                    <div class="aviso-footer">
                                        <div class="aviso-meta">
                                            <span>
                                                <i class="fas fa-calendar-alt"></i>
                                                ${fechaFormato}
                                            </span>
                                            ${aviso.ubicacion ? `
                                                <span>
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    ${aviso.ubicacion}
                                                </span>
                                            ` : ''}
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    } else {
                        contador.textContent = '0 avisos';
                        lista.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>No hay avisos activos</h3>
                                <p>No hay incidencias pendientes o en progreso en este momento.</p>
                            </div>
                        `;
                    }
                })
                .catch(err => {
                    console.error('Error al cargar avisos:', err);
                    document.getElementById('avisos-list').innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>Error al cargar avisos</h3>
                            <p>Por favor, intenta recargar la página.</p>
                        </div>
                    `;
                });
        }

        // Cargar avisos al inicio
        cargarAvisos();
        
        // Actualizar cada 5 segundos
        setInterval(cargarAvisos, 5000);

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