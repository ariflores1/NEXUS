<?php
session_start();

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
            <li><a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
            <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
            <li><a href="#"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
            <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
            <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
            <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
            <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
        </ul>
    </div>
    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
</aside>


<script>
// Script para el menú activo
document.addEventListener('DOMContentLoaded', () => {
    const current = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.menu a');
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
    });
});

</script>
</body>
</html>