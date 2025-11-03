<?php
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrador de Incidentes - BDNEXUS</title>
    <link rel="stylesheet" href="incidentes.css"> 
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
            margin-left: 260px;
            padding: 20px;
            background: #ffffff;
            min-height: 100vh;
            width: calc(100% - 260px);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* ====== HEADER DE INCIDENTES ====== */
        .incidentes-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 25px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
        }

        .incidentes-header h1 {
            font-size: 28px;
            color: #1f2937;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .subtitle-inc {
            color: #6b7280;
            font-size: 14px;
            margin: 0;
        }

        .btn.report-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn.report-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        /* ====== TARJETAS DE RESUMEN ====== */
        .cards-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-item {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease;
        }

        .summary-item:hover {
            transform: translateY(-3px);
        }

        .icon-placeholder {
            font-size: 2em;
            margin-bottom: 10px;
            display: block;
        }

        .blue-text { color: #3b82f6; }
        .warning-text { color: #f59e0b; }
        .success-text { color: #10b981; }

        .summary-value {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .summary-number {
            font-size: 24px;
            font-weight: 700;
        }

        /* ====== PESTAÑAS ====== */
        .tabs-container {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            background: #fff;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e7eb;
        }

        .tab-button {
            padding: 10px 20px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .tab-button.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .tab-button:hover:not(.active) {
            background: #e5e7eb;
        }

        /* ====== LISTA DE INCIDENTES ====== */
        .incident-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .incident-item {
            background: #fff;
            border-left: 4px solid #3b82f6;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            display: flex;
            gap: 15px;
            border: 1px solid #e5e7eb;
        }

        .incident-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }

        .incident-item.alta { border-left-color: #ef4444; }
        .incident-item.media { border-left-color: #f59e0b; }
        .incident-item.baja { border-left-color: #3b82f6; }

        .incident-icon {
            width: 50px;
            height: 50px;
            background: #eff6ff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3b82f6;
            font-size: 1.2em;
            flex-shrink: 0;
        }

        .incident-details {
            flex: 1;
        }

        .incident-title {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tag {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .high-tag { background: #fee2e2; color: #991b1b; }
        .medium-tag { background: #fef3c7; color: #92400e; }
        .low-tag { background: #dbeafe; color: #1e40af; }

        .incident-desc {
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .incident-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #9ca3af;
            font-size: 13px;
        }

        .incident-update {
            font-size: 12px;
            color: #9ca3af;
        }

        .update-label {
            font-weight: 600;
        }

        .incident-status {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 200px;
        }

        .status-dropdown {
            position: relative;
        }

        .status-tag {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .open-tag { background: #d1fae5; color: #065f46; }
        .in-progress-tag { background: #dbeafe; color: #1e40af; }
        .pending-tag { background: #fef3c7; color: #92400e; }
        .closed-tag { background: #f3f4f6; color: #374151; }

        .assign-item {
            font-size: 13px;
            color: #6b7280;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .assign-btn, .view-details-btn {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #f9fafb;
            color: #374151;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .assign-btn:hover, .view-details-btn:hover {
            background: #e5e7eb;
        }

        /* ====== MODALES ====== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 90%;
            max-height: 90%;
            overflow: hidden;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            background: #f9fafb;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.2em;
            cursor: pointer;
            color: #6b7280;
            padding: 5px;
        }

        .close-btn:hover {
            color: #374151;
        }

        /* Estilos responsivos */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .menu span,
            .logout span {
                display: none;
            }
            
            .main-content {
                margin-left: 80px;
                width: calc(100% - 80px);
            }
            
            .menu a {
                justify-content: center;
                padding: 12px;
            }
            
            .menu a i {
                margin-right: 0;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                border-radius: 0;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            body {
                flex-direction: column;
            }
            
            .incidentes-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .incident-item {
                flex-direction: column;
            }
            
            .incident-status {
                min-width: auto;
            }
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
                <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
                <li><a href="incidentes.php" class="active"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
                <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            </ul>
        </div>
        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </aside>
    <!-- ====== CONTENIDO PRINCIPAL ====== -->
    <div class="main-content">
        <div class="container">

<div class="page active" id="incidentes">
    <header class="incidentes-header">
        <div>
            <h1>Reporte de Incidentes</h1>
            <p class="subtitle-inc">Reporta y da seguimiento a incidentes en el edificio...</p>
        </div>

        <!-- boton para reportar -->
        <button class="btn report-btn" onclick="showReportModal()">
            <i class="fas fa-plus"></i> Reporta Incidente
        </button>
    </header>
    
    <!-- barra de conteo -->
    <div class="cards-summary">
        <div class="summary-item">
            <span class="icon-placeholder fas fa-exclamation-circle blue-text"></span>
            <div class="summary-value">Total Reportados</div>
            <div class="summary-number blue-text">2</div>
        </div>
        <div class="summary-item">
            <span class="icon-placeholder far fa-clock blue-text"></span>
            <div class="summary-value">En Progreso</div>
            <div class="summary-number blue-text">1</div>
        </div>
        <div class="summary-item">
            <span class="icon-placeholder fas fa-exclamation-triangle warning-text"></span>
            <div class="summary-value">Pendientes</div>
            <div class="summary-number warning-text">1</div>
        </div>
        <div class="summary-item">
            <span class="icon-placeholder fas fa-check-circle success-text"></span>
            <div class="summary-value">Resueltos</div>
            <div class="summary-number success-text">0</div>
        </div>
    </div>

    <!-- barra de de busqueda -->
    <div class="tabs-container">
        <button class="tab-button active" onclick="filterIncidents('activos')">Incidentes Activos</button>
        <button class="tab-button" onclick="filterIncidents('resueltos')">Resueltos</button>
        <button class="tab-button" onclick="filterIncidents('todos')">Todo</button>
    </div>

    <div class="incident-list">
    </div>
</div>
 <!-- formulario no tocar -->
<div class="modal" id="incident-details-modal">
    <div class="modal-content modal-details">
        <header class="modal-header">
            <button type="button" class="close-btn" onclick="hideIncidentDetails()"><i class="fas fa-times"></i></button>
        </header>
        <div class="details-body">
            <h3 class="details-title" id="details-title">Ascensor fuera de servicio</h3>
            <div class="details-section">
                <label><i class="fas fa-align-left"></i> Descripción Completa</label>
                <p id="details-description">El ascensor principal no funciona desde ayer en la tarde.</p>
            </div>
            <div class="details-section" id="contact-section">
                <label><i class="fas fa-phone"></i> Información de Contacto</label>
                <p id="details-contact">Sin información de contacto</p>
            </div>
            <div class="details-section">
                <label><i class="fas fa-images"></i> Archivos Adjuntos</label>
                <div class="details-gallery" id="details-gallery">
                    <div class="gallery-empty">
                        <i class="fas fa-image"></i>
                        <p>No hay imágenes o videos adjuntos</p>
                    </div>
                </div>
            </div>
            <div class="details-actions">
                <button class="btn secondary-btn" onclick="hideIncidentDetails()">Cerrar</button>
            </div>
        </div>
    </div>
</div>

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
    width: 70px;              /* mismo tamaño que antes */
    height: 70px;
    margin: 0 auto 10px;      /* centrado y con margen inferior */
    border-radius: 50%;       /* mantiene forma redonda si tu logo lo necesita */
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
    border: none;             /* elimina el borde naranja */
    box-shadow: none;         /* sin sombras */
    background: none;         /* sin fondo */
}
.profile h2 {
    color: #fff;
    font-size: 22px;
    margin-top: 10px;
    margin-bottom: 5px;
}

.profile p {
    color: #b0b0b0;
    font-size: 14px;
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

/* ====== EFECTO DE PESTAÑA (SE ABRE HACIA EL CONTENIDO) ====== */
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

/* ====== ACTIVO (EXTENDIDO COMO EN LA IMAGEN) ====== */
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

    /*tamaño del formulario*/ 
    .modal-details {
        max-width: 700px;
        max-height: 80vh;
    }
    .details-body {
        padding: 10px;
        overflow-y: auto;
    }
    .details-title {
        font-size: 1.6em;
        font-weight: 700;
        color: var(--primary-text);
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #11a6ebff;
    }
    .details-section {
        margin-bottom: 25px;
        background: #fbf9f9ff;
        padding: 18px;
        border-radius: 10px;
    }
    .details-section label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        color: var(--primary-text);
        margin-bottom: 12px;
        font-size: 0.95em;
    }
    .details-section label i {
        color: var(--brand-1);
        font-size: 1.1em;
    }
    .details-section p {
        color: var(--muted);
        line-height: 1.7;
        margin: 0;
        font-size: 0.95em;
    }
    .details-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 12px;
    }
    .details-gallery img,
    .details-gallery video {
        width: 100%;
        height: 180px;
        object-fit: cover;
        border-radius: 10px;
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 2px solid #e5e7eb;
        background: white;
    }
    .details-gallery img:hover {
        transform: scale(1.05);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .details-gallery video {
        height: auto;
    }
    .gallery-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 40px;
        background: white;
        border-radius: 10px;
        color: #9ca3af;
        border: 2px dashed #e5e7eb;
    }
    .gallery-empty i {
        font-size: 3em;
        margin-bottom: 10px;
        display: block;
        opacity: 0.5;
    }
    .gallery-empty p {
        margin: 0;
        font-size: 0.9em;
    }
    .details-actions {
        display: flex;
        gap: 10px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 2px solid #e5e7eb;
    }
    .details-actions .btn {
        flex: 1;
    }
    .details-body::-webkit-scrollbar {
        width: 6px;
    }
    .details-body::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    .details-body::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }
    .details-body::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    .assign-btn {
        background: linear-gradient(135deg, #b91010ff 0%, #059669 100%);
        color: white;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 0.85em;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
        width: 100%;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(34, 104, 235, 0.46);
    }
    .assign-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 69, 185, 0.62);
    }
    .assign-btn i {
        font-size: 1em;
    }
    
    .incident-item.hidden {
        display: none;
    }
 

/* ====== CONTENIDO PRINCIPAL ====== */
.main-content {
    flex: 1;
    margin-left: 230px; /* Mismo ancho que el sidebar */
    padding: 20px;
    background: #ffffff; /* Fondo blanco */
    min-height: 100vh;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

/* Body sin gradiente */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #ebf1f3ff;
    min-height: 100vh;
    display: flex;
}
</style>

<!-- formulario asignar tecnico -->
<div class="modal" id="assign-modal">
    <div class="modal-content modal-assign">
        <header class="modal-header">
            <button type="button" class="close-btn" onclick="hideAssignModal()"><i class="fas fa-times"></i></button>
        </header>
        <div class="assign-body">
            <h3 class="assign-title">Selecciona un tecnico para este incidente</h3>
            <div class="technicians-list">
                <div class="technician-item" onclick="selectTechnician(this, 'Juan Pérez', 'Electricidad')">
                    <div class="tech-avatar">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="tech-info">
                        <h4>Juan Perez</h4>
                        <p>Especialista en Electricidad</p>
                        <span class="tech-status available">Disponible</span>
                    </div>
                    <!--seleccion -->
                    <div class="tech-select">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="technician-item" onclick="selectTechnician(this, 'María González', 'Plomería')">
                    <div class="tech-avatar">
                        <i class="fas fa-tint"></i>
                    </div>
                    <div class="tech-info">
                        <h4>Maria Gonzalez</h4>
                        <p>Especialista en Plomeria</p>
                        <span class="tech-status available">Disponible</span>
                    </div>
                    <div class="tech-select">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="technician-item" onclick="selectTechnician(this, 'Carlos Rodríguez', 'Mantenimiento General')">
                    <div class="tech-avatar">
                        <i class="fas fa-wrench"></i>
                    </div>
                    <div class="tech-info">
                        <h4>Carlos Rodriguez</h4>
                        <p>Tecnico de Mantenimiento General</p>
                        <span class="tech-status busy">En servicio</span>
                    </div>
                    <div class="tech-select">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="technician-item" onclick="selectTechnician(this, 'Ana Martínez', 'Seguridad')">
                    <div class="tech-avatar">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="tech-info">
                        <h4>Ana Martinez</h4>
                        <p>Especialista en Seguridad</p>
                        <span class="tech-status available">Disponible</span>
                    </div>
                    <div class="tech-select">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="technician-item" onclick="selectTechnician(this, 'Equipo de Mantenimiento', 'General')">
                    <div class="tech-avatar">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="tech-info">
                        <h4>Equipo de Mantenimiento</h4>
                        <p>Asignación General</p>
                        <span class="tech-status available">Disponible</span>
                    </div>
                    <div class="tech-select">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="assign-actions">
                <button class="btn secondary-btn" onclick="hideAssignModal()">Cancelar</button>
                <button class="btn primary-btn" onclick="confirmAssignment()">Confirmar Asignación</button>
            </div>
        </div>
    </div>
</div>

<style>
    /*tamaño*/ 
    .modal-assign {
        max-width: 600px;
        max-height: 80vh;
    }
    .assign-body {
        padding: 5px;
        overflow-y: auto;
    }
    .assign-title {
        font-size: 1.4em;
        font-weight: 700;
        color: var(--primary-text);
        margin-bottom: 10px;
    }
    .assign-subtitle {
        color: var(--muted);
        margin-bottom: 25px;
        font-size: 0.95em;
    }
    .technicians-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 25px;
    }
    .technician-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: #f9fafb;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    .technician-item:hover {
        background: #abcaf359;
        border-color: var(--brand-1);
        transform: translateX(5px);
    }
    .technician-item.selected {
        background: #dbeafe;
        border-color: var(--brand-1);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
    }
    .tech-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--brand-1) 0%, var(--brand-2) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.3em;
        flex-shrink: 0;
    }
    .tech-info {
        flex: 1;
    }
    .tech-info h4 {
        margin: 0 0 5px 0;
        font-size: 1.05em;
        font-weight: 600;
        color: var(--primary-text);
    }
    .tech-info p {
        margin: 0 0 8px 0;
        font-size: 0.85em;
        color: var(--muted);
    }
    .tech-status {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75em;
        font-weight: 600;
    }
    .tech-status.available {
        background: #d1fae5;
        color: #065f46;
    }
    .tech-status.busy {
        background: #fef3c7;
        color: #92400e;
    }
    .tech-select {
        color: #d1d5db;
        font-size: 1.5em;
        transition: all 0.3s ease;
    }
    .technician-item.selected .tech-select {
        color: var(--brand-1);
        transform: scale(1.2);
    }
    .assign-actions {
        display: flex;
        gap: 10px;
        padding-top: 20px;
        border-top: 2px solid #e5e7eb;
    }
    .assign-actions .btn {
        flex: 1;
    }
    .assign-body::-webkit-scrollbar {
        width: 6px;
    }
    .assign-body::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    .assign-body::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }
    .assign-body::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
</style>

<!-- formulario reportar incidente -->
<div class="modal" id="report-incident-modal">
    <div class="modal-content">
        <header >
            <button type="button" class="close-btn" onclick="hideReportModal()"><i class="fas fa-times"></i></button>
        </header>
        <h2 class="modal-title">Reportar Nuevo Incidente</h2>
        <p class="modal-subtitle">Describe el incidente para que podamos ayudarte rápidamente</p>
       
        <form id="incident-form" action="guardar_incidencia.php" method="POST" onsubmit="return enviarIncidente(event)">
        <div class="form-row">
            <div class="form-group">
                <label for="incident-type">Tipo de Incidente</label>
                <select id="incident-type" name="tipo" required onchange="toggleOtherType()">
                    <option value="">Seleccionar tipo</option>
                    <option value="Mantenimiento">Mantenimiento</option>
                    <option value="Seguridad">Seguridad</option>
                    <option value="Electricidad">Electricidad</option>
                    <option value="Plomeria">Plomería</option>
                    <option value="Otros">Otros...</option>
                </select>
                <input type="text" id="other-type-input" name="tipo_otro" placeholder="Especifica el tipo de incidente" style="display: none; margin-top: 10px;" class="other-input">
            </div>
            <div class="form-group">
                <label for="incident-priority">Prioridad</label>
                <select id="incident-priority" name="prioridad" required>
                    <option value="">Seleccionar prioridad</option>
                    <option value="Alta" class="high-tag">Alta</option>
                    <option value="Media" class="medium-tag">Media</option>
                    <option value="Baja" class="low-tag">Baja</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="incident-title">Titulo del Incidente</label>
            <input type="text" id="incident-title" name="titulo" placeholder="describe el problema" required>
        </div>
        <div class="form-group">
            <label for="incident-location">Ubicacion</label>
            <input type="text" id="incident-location" name="ubicacion" placeholder="Ej: Piso 1 Habitacion 101" required>
        </div>
        <div class="form-group">
            <label for="incident-description">Descripcion Detallada</label>
            <textarea id="incident-description" name="descripcion" rows="4" placeholder="Describe el incidente con el mayor detalle posible..." required></textarea>
        </div>
        <div class="form-group">
            <label>Fotos o Videos (Opcional)</label>
            <div class="file-upload-area" id="file-upload-area" onclick="document.getElementById('file-input').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <p><strong>Haz clic para subir</strong> o arrastra archivos aquí</p>
                <p class="file-types">Imágenes (JPG, PNG) o Videos (MP4, MOV) - Máx 10MB por archivo</p>
            </div>
            <input type="file" id="file-input" name="archivo" accept="image/*,video/*" onchange="handleFileSelect(event)" style="display: none;">
            <div class="file-preview" id="file-preview"></div>
        </div>
        <style>
            .file-upload-area {
                border: 2px dashed #d1d5db;
                border-radius: 8px;
                padding: 10px 20px;
                text-align: center;
                cursor: pointer;
                transition: all 0.3s ease;
                background: #f9fafb;
            }
            .file-upload-area:hover {
                border-color: var(--brand-1);
                background: #eff6ff;
            }
            .file-upload-area.dragover {
                border-color: var(--brand-1);
                background: #dbeafe;
                transform: scale(1.01);
            }
            .file-upload-area i {
                font-size: 2.2em;
                color: var(--brand-1);
                margin-bottom: 8px;
                display: block;
            }
            .file-upload-area p {
                color: var(--muted);
                font-size: 0.9em;
                margin: 5px 0;
            }
            .file-upload-area .file-types {
                font-size: 0.75em;
                color: #9ca3af;
                margin-top: 3px;
            }
            .other-input {
                width: 100%;
                padding: 12px;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                font-size: 1em;
                color: var(--primary-text);
                transition: border-color 0.2s, box-shadow 0.2s;
                box-sizing: border-box;
            }
            .other-input:focus {
                border-color: var(--brand-1);
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
                outline: none;
            }
            .other-input::placeholder {
                color: #9ca3af;
            }
            .modal .modal-content {
                max-height: 90vh;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .modal .modal-header {
                flex-shrink: 0;
                background: white;
                position: sticky;
                top: 0;
                z-index: 10;
                padding-bottom: 15px;
                border-bottom: 1px solid var(--border-color);
                margin-bottom: 0;
            }
            .modal-title-section {
                flex-shrink: 0;
                background: white;
                padding: 20px 0 15px 0;
                position: sticky;
                top: 60px;
                z-index: 9;
            }
            .modal form {
                flex: 1;
                overflow-y: auto;
                padding-right: 5px;
            }
            .file-preview {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
                gap: 12px;
                margin-top: 15px;
                max-height: 250px;
                overflow-y: auto;
                padding: 5px;
            }
            .file-item {
                position: relative;
                width: 100%;
                height: 100px;
                border-radius: 8px;
                overflow: hidden;
                border: 2px solid var(--border-color);
                background: #f3f4f6;
            }
            .file-item img,
            .file-item video {
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: center;
            }
            .file-item .remove-file {
                position: absolute;
                top: 4px;
                right: 4px;
                background: rgba(239, 68, 68, 0.95);
                color: white;
                border: none;
                border-radius: 50%;
                width: 24px;
                height: 24px;
                font-size: 0.75em;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: background 0.2s;
                z-index: 10;
                box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            }
            .file-item .remove-file:hover {
                background: rgba(220, 38, 38, 1);
                transform: scale(1.1);
            }
            .modal form::-webkit-scrollbar {
                width: 6px;
            }
            .modal form::-webkit-scrollbar-track {
                background: #f1f1f1;
                border-radius: 10px;
            }
            .modal form::-webkit-scrollbar-thumb {
                background: #888;
                border-radius: 10px;
            }
            .modal form::-webkit-scrollbar-thumb:hover {
                background: #555;
            }
            .file-preview::-webkit-scrollbar {
                width: 6px;
            }
            .file-preview::-webkit-scrollbar-track {
                background: #f1f1f1;
                border-radius: 10px;
            }
            .file-preview::-webkit-scrollbar-thumb {
                background: #888;
                border-radius: 10px;
            }
            .file-preview::-webkit-scrollbar-thumb:hover {
                background: #555;
            }
            .status-dropdown {
                position: relative;
                display: inline-block;
            }
            .status-tag {
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                transition: transform 0.2s, box-shadow 0.2s;
                user-select: none;
            }
            .status-tag:hover {
                transform: translateY(-1px);
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .status-tag i {
                font-size: 0.7em;
            }
            .status-options {
                display: none;
                position: absolute;
                right: 0;
                top: 100%;
                margin-top: 5px;
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                min-width: 160px;
                z-index: 100;
                overflow: hidden;
                border: 1px solid #e5e7eb;
            }
            .status-options.show {
                display: block;
                animation: dropdownFadeIn 0.2s ease;
            }
            @keyframes dropdownFadeIn {
                from {
                    opacity: 0;
                    transform: translateY(-5px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .status-option {
                padding: 12px 15px;
                cursor: pointer;
                transition: background 0.2s;
                font-size: 0.85em;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .status-option:hover {
                background: #f3f4f6;
            }
            .status-option i {
                font-size: 1em;
            }
            .status-option.open { color: #10b981; }
            .status-option.in-progress { color: #3b82f6; }
            .status-option.pending { color: #f59e0b; }
            .status-option.closed { color: #6b7280; }
        </style>

        <div class="form-group">
            <label for="incident-contact">Informacion de Contacto (Opcional)</label>
            <input type="text" id="incident-contact" name="contacto" placeholder="Teléfono o email para seguimiento">
        </div>

        <footer class="form-actions">
            <button type="button" class="btn secondary-btn" onclick="hideReportModal()">Cancelar</button>
            <button type="submit" class="btn primary-btn">Reportar Incidente</button>
        </footer>
    </form>



    </div>
</div>



<script>
    let selectedFiles = [];
    let incidentsData = [];
    let currentIncidentForAssignment = null;
    let selectedTechnicianName = null;
    let assignedTechnicians = {};
    let currentFilter = 'activos';

    // CARGAR INCIDENTES AL INICIAR LA PÁGINA
    document.addEventListener('DOMContentLoaded', function() {
        cargarIncidentesDesdeDB();
    });

    // FUNCIÓN PARA CARGAR INCIDENTES DESDE LA BASE DE DATOS
    function cargarIncidentesDesdeDB() {
        fetch('obtener_incidentes.php')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data.length > 0) {
                    console.log('Incidentes cargados:', data.data);
                    
                    // Limpiar lista actual (mantener solo los de ejemplo si quieres)
                    const incidentList = document.querySelector('.incident-list');
                    // incidentList.innerHTML = ''; // Descomentar para borrar los ejemplos
                    
                    // Agregar cada incidente de la BD
                    data.data.forEach(incidente => {
                        agregarIncidenteALista(incidente);
                    });
                    
                    // Actualizar contadores
                    actualizarContadoresDesdeDB(data.data);
                } else {
                    console.log('No hay incidentes en la base de datos');
                }
            })
            .catch(err => {
                console.error('Error al cargar incidentes:', err);
            });
    }

    // FUNCIÓN PARA ACTUALIZAR CONTADORES DESDE LA BD
    function actualizarContadoresDesdeDB(incidentes) {
        const total = incidentes.length;
        const enProgreso = incidentes.filter(i => i.estado === 'EN PROGRESO').length;
        const pendientes = incidentes.filter(i => i.estado === 'PENDIENTE').length;
        const resueltos = incidentes.filter(i => i.estado === 'CERRADO').length;
        
        document.querySelector('.cards-summary .summary-item:nth-child(1) .summary-number').textContent = total;
        document.querySelector('.cards-summary .summary-item:nth-child(2) .summary-number').textContent = enProgreso;
        document.querySelector('.cards-summary .summary-item:nth-child(3) .summary-number').textContent = pendientes;
        document.querySelector('.cards-summary .summary-item:nth-child(4) .summary-number').textContent = resueltos;
    }

    // FUNCIÓN MEJORADA PARA AGREGAR INCIDENTE A LA LISTA
    function agregarIncidenteALista(incidente) {
        const incidentList = document.querySelector('.incident-list');
        
        const iconMap = {
            'Mantenimiento': 'fa-wrench',
            'Seguridad': 'fa-shield-alt',
            'Electricidad': 'fa-bolt',
            'Plomeria': 'fa-tint',
            'Plomería': 'fa-tint'
        };
        
        const icon = iconMap[incidente.tipo] || 'fa-exclamation-circle';
        
        const priorityClass = incidente.prioridad === 'Alta' ? 'high-tag' : 
                             incidente.prioridad === 'Media' ? 'medium-tag' : 'low-tag';
        
        const borderColor = incidente.prioridad === 'Alta' ? '#ef4444' : 
                           incidente.prioridad === 'Media' ? '#f59e0b' : '#3b82f6';
        
        // Formatear fecha
        let fechaFormateada = 'Hoy';
        if (incidente.fecha_reporte) {
            const fecha = new Date(incidente.fecha_reporte);
            fechaFormateada = `${fecha.getDate()}/${fecha.getMonth() + 1}/${fecha.getFullYear()}`;
        }
        
        // Determinar estado y clase
        const estado = incidente.estado || 'PENDIENTE';
        let estadoClass = 'pending-tag';
        if (estado === 'EN PROGRESO') estadoClass = 'in-progress-tag';
        else if (estado === 'CERRADO') estadoClass = 'closed-tag';
        else if (estado === 'ABIERTO') estadoClass = 'open-tag';
        
        // Técnico asignado
        const tecnicoTexto = incidente.tecnico_asignado || 'Pendiente asignación';
        const tecnicoIcono = incidente.tecnico_asignado ? 'fa-user-check' : 'fa-user-tag';
        
        const incidentHTML = `
            <div class="incident-item" style="border-left-color: ${borderColor};" data-status="${estado}" data-id="${incidente.id || ''}">
                <div class="incident-icon">
                    <i class="fas ${icon}"></i>
                </div>
                <div class="incident-details">
                    <h3 class="incident-title">${incidente.titulo} <span class="tag ${priorityClass}">${incidente.prioridad}</span></h3>
                    <p class="incident-desc">${incidente.descripcion}</p>
                    <div class="incident-meta">
                        <span class="meta-item"><i class="far fa-calendar-alt"></i> Reportado: ${fechaFormateada}</span>
                        <span class="meta-item"><i class="fas fa-map-marker-alt"></i> ${incidente.ubicacion}</span>
                    </div>
                    <div class="incident-update">
                        <span class="update-label">Última actualización:</span>
                        Incidente reportado desde base de datos
                    </div>
                </div>
                <div class="incident-status">
                    <div class="status-dropdown">
                        <span class="status-tag ${estadoClass}" onclick="toggleStatusDropdown(this)">
                            ${estado} <i class="fas fa-chevron-down"></i>
                        </span>
                        <div class="status-options">
                            <div class="status-option open" onclick="changeStatus(this, 'ABIERTO', 'open-tag')">
                                <i class="fas fa-folder-open"></i> Abierto
                            </div>
                            <div class="status-option pending" onclick="changeStatus(this, 'PENDIENTE', 'pending-tag')">
                                <i class="fas fa-clock"></i> Pendiente
                            </div>
                            <div class="status-option in-progress" onclick="changeStatus(this, 'EN PROGRESO', 'in-progress-tag')">
                                <i class="fas fa-spinner"></i> En Progreso
                            </div>
                            <div class="status-option closed" onclick="changeStatus(this, 'CERRADO', 'closed-tag')">
                                <i class="fas fa-check-circle"></i> Cerrado
                            </div>
                        </div>
                    </div>
                    <span class="assign-item"><i class="fas ${tecnicoIcono}"></i> Asignado a: ${tecnicoTexto}</span>
                    <button class="assign-btn" onclick="showAssignModal(this)"><i class="fas fa-user-plus"></i> Asignar Técnico</button>
                    <button class="view-details-btn" onclick="showIncidentDetails(this)"><i class="fas fa-eye"></i> Ver Detalles</button>
                </div>
            </div>
        `;
        
        incidentList.insertAdjacentHTML('beforeend', incidentHTML);
        
        // Guardar en memoria
        incidentsData.push({
            title: incidente.titulo,
            type: incidente.tipo,
            priority: incidente.prioridad,
            location: incidente.ubicacion,
            description: incidente.descripcion,
            contact: incidente.contacto || '',
            archivo: incidente.archivo || null, 
            files: incidente.archivo ? [{
                type: incidente.archivo.match(/\.(jpg|jpeg|png|gif)$/i) ? 'image/jpeg' : 'video/mp4',
                url: incidente.archivo,
                name: incidente.archivo.split('/').pop()
            }] : [],
            date: new Date(incidente.fecha_reporte)
        });
    }

    // MODIFICAR LA FUNCIÓN enviarIncidente PARA RECARGAR DESPUÉS DE GUARDAR
    function enviarIncidente(event) {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        
        fetch('guardar_incidencia.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            console.log("Respuesta del servidor:", data);
            alert(data.message);
            if (data.success) {
                event.target.reset();
                hideReportModal();
                
                // RECARGAR INCIDENTES DESDE LA BD
                cargarIncidentesDesdeDB();
            }
        })
        .catch(err => {
            console.error("Error:", err);
            alert("Error al enviar: " + err);
        });

        return false;
    }

    // ========== FUNCIONES ORIGINALES (QUE FALTABAN) ==========

    function filterIncidents(filterType) {
        currentFilter = filterType;
        
        const tabButtons = document.querySelectorAll('.tab-button');
        tabButtons.forEach(btn => btn.classList.remove('active'));
        
        // Buscar el botón que fue clickeado de forma segura
        const clickedButton = event ? event.target : document.querySelector('.tab-button.active');
        if (clickedButton) {
            clickedButton.classList.add('active');
        }
        
        const allIncidents = document.querySelectorAll('.incident-item');
        
        allIncidents.forEach(incident => {
            const status = incident.getAttribute('data-status');
            
            if (filterType === 'todos') {
                incident.classList.remove('hidden');
            } else if (filterType === 'resueltos') {
                if (status === 'CERRADO') {
                    incident.classList.remove('hidden');
                } else {
                    incident.classList.add('hidden');
                }
            } else if (filterType === 'activos') {
                if (status !== 'CERRADO') {
                    incident.classList.remove('hidden');
                } else {
                    incident.classList.add('hidden');
                }
            }
        });
        
        console.log(`Filtro aplicado: ${filterType}`);
    }
    
    function showIncidentDetails(button) {
        const incidentItem = button.closest('.incident-item');
        const titleElement = incidentItem.querySelector('.incident-title');
        const titleText = titleElement.childNodes[0].textContent.trim();
        const description = incidentItem.querySelector('.incident-desc').textContent;
        
        // Buscar el incidente en el array local
        const incident = incidentsData.find(inc => inc.title === titleText);
        
        document.getElementById('details-title').textContent = titleText;
        document.getElementById('details-description').textContent = description;
        
        // Mostrar información de contacto
        const contactElement = document.getElementById('details-contact');
        const contactSection = document.getElementById('contact-section');
        if (incident && incident.contact && incident.contact.trim() !== '') {
            contactElement.textContent = incident.contact;
            contactSection.style.display = 'block';
        } else {
            contactSection.style.display = 'none';
        }
        
        // Mostrar archivos adjuntos
        const gallery = document.getElementById('details-gallery');
        gallery.innerHTML = '';
        
        let tieneArchivos = false;
        
        // Intentar obtener archivos desde el objeto local
        if (incident && incident.files && incident.files.length > 0) {
            incident.files.forEach(file => {
                tieneArchivos = true;
                if (file.type.match('image.*')) {
                    const img = document.createElement('img');
                    img.src = file.url;
                    img.alt = 'Imagen del incidente';
                    img.onclick = function() {
                        window.open(file.url, '_blank');
                    };
                    gallery.appendChild(img);
                } else if (file.type.match('video.*')) {
                    const video = document.createElement('video');
                    video.src = file.url;
                    video.controls = true;
                    gallery.appendChild(video);
                }
            });
        }
        
        // Si no hay archivos locales, intentar obtener desde la BD
        if (!tieneArchivos && incident && incident.archivo) {
            tieneArchivos = true;
            const extension = incident.archivo.split('.').pop().toLowerCase();
            
            if (['jpg', 'jpeg', 'png', 'gif'].includes(extension)) {
                const img = document.createElement('img');
                img.src = incident.archivo;
                img.alt = 'Imagen del incidente';
                img.onerror = function() {
                    this.parentElement.innerHTML = '<div class="gallery-empty"><i class="fas fa-image"></i><p>Error al cargar la imagen</p></div>';
                };
                img.onclick = function() {
                    window.open(incident.archivo, '_blank');
                };
                gallery.appendChild(img);
            } else if (['mp4', 'mov', 'avi'].includes(extension)) {
                const video = document.createElement('video');
                video.src = incident.archivo;
                video.controls = true;
                video.onerror = function() {
                    this.parentElement.innerHTML = '<div class="gallery-empty"><i class="fas fa-video"></i><p>Error al cargar el video</p></div>';
                };
                gallery.appendChild(video);
            }
        }
        
        // Si no hay archivos, mostrar mensaje vacío
        if (!tieneArchivos) {
            const emptyDiv = document.createElement('div');
            emptyDiv.className = 'gallery-empty';
            emptyDiv.innerHTML = '<i class="fas fa-image"></i><p>No hay imágenes o videos adjuntos</p>';
            gallery.appendChild(emptyDiv);
        }
        
        const modal = document.getElementById('incident-details-modal');
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function hideIncidentDetails() {
        const modal = document.getElementById('incident-details-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function toggleOtherType() {
        const typeSelect = document.getElementById('incident-type');
        const otherInput = document.getElementById('other-type-input');
        
        if (typeSelect.value === 'Otros') {
            otherInput.style.display = 'block';
            otherInput.required = true;
        } else {
            otherInput.style.display = 'none';
            otherInput.required = false;
            otherInput.value = '';
        }
    }

    function showReportModal() {
        const modal = document.getElementById('report-incident-modal');
        if (modal) {
            modal.style.display = 'flex'; 
        }
    }

    function hideReportModal() {
        const modal = document.getElementById('report-incident-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        const form = document.getElementById('incident-form');
        if (form) {
            form.reset();
        }
        selectedFiles = [];
        document.getElementById('file-preview').innerHTML = '';
        
        const otherInput = document.getElementById('other-type-input');
        if (otherInput) {
            otherInput.style.display = 'none';
            otherInput.required = false;
            otherInput.value = '';
        }
    }

    window.onclick = function(event) {
        const reportModal = document.getElementById('report-incident-modal');
        const detailsModal = document.getElementById('incident-details-modal');
        const assignModal = document.getElementById('assign-modal');
        
        if (reportModal && event.target == reportModal) {
            hideReportModal();
        }
        
        if (detailsModal && event.target == detailsModal) {
            hideIncidentDetails();
        }

        if (assignModal && event.target == assignModal) {
            hideAssignModal();
        }
        
        if (!event.target.closest('.status-dropdown')) {
            const dropdowns = document.querySelectorAll('.status-options.show');
            dropdowns.forEach(dropdown => {
                dropdown.classList.remove('show');
            });
        }
    }

    function updateTechnicianAvailability() {
        const allIncidents = document.querySelectorAll('.incident-item');
        assignedTechnicians = {};
        
        allIncidents.forEach(incident => {
            const assignItem = incident.querySelector('.assign-item');
            if (assignItem) {
                const assignText = assignItem.textContent;
                const technicianNames = [
                    'Juan Pérez',
                    'María González', 
                    'Carlos Rodríguez',
                    'Ana Martínez',
                    'Equipo de Mantenimiento'
                ];
                
                technicianNames.forEach(name => {
                    if (assignText.includes(name)) {
                        if (!assignedTechnicians[name]) {
                            assignedTechnicians[name] = 0;
                        }
                        assignedTechnicians[name]++;
                    }
                });
            }
        });
        
        const technicianItems = document.querySelectorAll('.technician-item');
        
        technicianItems.forEach(item => {
            const techName = item.querySelector('.tech-info h4').textContent;
            const statusBadge = item.querySelector('.tech-status');
            
            if (assignedTechnicians[techName] && assignedTechnicians[techName] > 0) {
                statusBadge.textContent = 'En servicio';
                statusBadge.classList.remove('available');
                statusBadge.classList.add('busy');
            } else {
                statusBadge.textContent = 'Disponible';
                statusBadge.classList.remove('busy');
                statusBadge.classList.add('available');
            }
        });
        
        console.log('Técnicos asignados:', assignedTechnicians);
    }

    function showAssignModal(button) {
        currentIncidentForAssignment = button.closest('.incident-item');
        selectedTechnicianName = null;
        
        document.querySelectorAll('.technician-item').forEach(item => {
            item.classList.remove('selected');
        });
        
        updateTechnicianAvailability();
        
        const modal = document.getElementById('assign-modal');
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function hideAssignModal() {
        const modal = document.getElementById('assign-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        currentIncidentForAssignment = null;
        selectedTechnicianName = null;
    }

    function selectTechnician(element, technicianName, specialty) {
        document.querySelectorAll('.technician-item').forEach(item => {
            item.classList.remove('selected');
        });
        
        element.classList.add('selected');
        selectedTechnicianName = technicianName;
        
        console.log('Técnico seleccionado:', technicianName, '- Especialidad:', specialty);
    }

    function confirmAssignment() {
        if (!selectedTechnicianName) {
            alert('Por favor, selecciona un técnico antes de confirmar');
            return;
        }
        
        if (!currentIncidentForAssignment) {
            alert('Error: No se encontró el incidente');
            return;
        }
        
        // Obtener datos del incidente
        const incidentId = currentIncidentForAssignment.getAttribute('data-id');
        
        // VALIDAR QUE TENGA ID
        if (!incidentId || incidentId === '' || incidentId === 'null') {
            alert('⚠️ Error: Este incidente no tiene ID.\n\nSolo se pueden asignar técnicos a incidentes guardados en la base de datos.\n\nCrea un nuevo incidente primero.');
            hideAssignModal();
            return;
        }
        
        const titulo = currentIncidentForAssignment.querySelector('.incident-title').childNodes[0].textContent.trim();
        const descripcion = currentIncidentForAssignment.querySelector('.incident-desc').textContent;
        const ubicacionElement = currentIncidentForAssignment.querySelector('.incident-meta .meta-item:nth-child(2)');
        const ubicacion = ubicacionElement ? ubicacionElement.textContent.replace(/📍|Ubicación:/gi, '').trim() : 'No especificada';
        const tagElement = currentIncidentForAssignment.querySelector('.tag');
        const prioridad = tagElement ? tagElement.textContent : 'Media';
        
        console.log('=== DATOS A ENVIAR ===');
        console.log('ID:', incidentId);
        console.log('Técnico:', selectedTechnicianName);
        console.log('Título:', titulo);
        console.log('Descripción:', descripcion);
        console.log('Ubicación:', ubicacion);
        console.log('Prioridad:', prioridad);
        
        // Enviar asignación al servidor
        const formData = new FormData();
        formData.append('incidente_id', incidentId);
        formData.append('tecnico_nombre', selectedTechnicianName);
        formData.append('titulo', titulo);
        formData.append('descripcion', descripcion);
        formData.append('ubicacion', ubicacion);
        formData.append('prioridad', prioridad);
        
        // Mostrar indicador de carga
        const confirmBtn = document.querySelector('.modal-assign .primary-btn');
        const originalText = confirmBtn.textContent;
        confirmBtn.textContent = '⏳ Enviando...';
        confirmBtn.disabled = true;
        
        console.log('Enviando petición a asignar_tecnico.php...');
        
        fetch('asignar_tecnico.php', {
            method: 'POST',
            body: formData
        })
        .then(res => {
            console.log('Respuesta recibida:', res);
            return res.json();
        })
        .then(data => {
            console.log('Datos de respuesta:', data);
            
            // Restaurar botón
            confirmBtn.textContent = originalText;
            confirmBtn.disabled = false;
            
            if (data.success) {
                // Actualizar interfaz
                const assignItem = currentIncidentForAssignment.querySelector('.assign-item');
                if (assignItem) {
                    assignItem.innerHTML = `<i class="fas fa-user-check"></i> Asignado a: ${selectedTechnicianName}`;
                    
                    assignItem.style.transform = 'scale(1.1)';
                    assignItem.style.color = '#10b981';
                    
                    setTimeout(() => {
                        assignItem.style.transition = 'all 0.3s ease';
                        assignItem.style.transform = 'scale(1)';
                        setTimeout(() => {
                            assignItem.style.color = '';
                        }, 300);
                    }, 200);
                }
                
                if (!assignedTechnicians[selectedTechnicianName]) {
                    assignedTechnicians[selectedTechnicianName] = 0;
                }
                assignedTechnicians[selectedTechnicianName]++;
                
                const emailMsg = data.email_enviado ? '\n📧 Se ha enviado un correo de notificación' : '\n⚠️ Asignado pero no se pudo enviar el correo';
                alert(`✅ Incidente asignado exitosamente a: ${selectedTechnicianName}${emailMsg}`);
                
                hideAssignModal();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(err => {
            // Restaurar botón
            confirmBtn.textContent = originalText;
            confirmBtn.disabled = false;
            
            console.error('Error completo:', err);
            alert(' Error al asignar técnico: ' + err.message);
        });
    }


    function toggleStatusDropdown(element) {
        event.stopPropagation();
        const dropdown = element.nextElementSibling;
        const allDropdowns = document.querySelectorAll('.status-options');
        
        allDropdowns.forEach(d => {
            if (d !== dropdown) {
                d.classList.remove('show');
            }
        });
        
        dropdown.classList.toggle('show');
    }

    function changeStatus(element, statusText, statusClass) {
        const dropdown = element.parentElement;
        const statusTag = dropdown.previousElementSibling;
        const incidentItem = element.closest('.incident-item');
        
        // Obtener ID del incidente
        const incidentId = incidentItem.getAttribute('data-id');
        
        // Validar que tenga ID (solo incidentes de la BD pueden cambiar estado)
        if (!incidentId || incidentId === '' || incidentId === 'null') {
            alert('Solo puedes cambiar el estado de incidentes guardados en la base de datos.');
            dropdown.classList.remove('show');
            return;
        }
        
        let oldStatus = '';
        if (statusTag.classList.contains('open-tag')) oldStatus = 'ABIERTO';
        else if (statusTag.classList.contains('in-progress-tag')) oldStatus = 'EN PROGRESO';
        else if (statusTag.classList.contains('pending-tag')) oldStatus = 'PENDIENTE';
        else if (statusTag.classList.contains('closed-tag')) oldStatus = 'CERRADO';
        
        // Enviar cambio al servidor
        const formData = new FormData();
        formData.append('incidente_id', incidentId);
        formData.append('estado', statusText);
        
        console.log('Actualizando estado:', { incidentId, oldStatus, statusText });
        
        fetch('actualizar_estado.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Actualizar visualmente
                statusTag.classList.remove('open-tag', 'in-progress-tag', 'pending-tag', 'closed-tag');
                statusTag.classList.add(statusClass);
                statusTag.innerHTML = `${statusText} <i class="fas fa-chevron-down"></i>`;
                dropdown.classList.remove('show');
                
                incidentItem.setAttribute('data-status', statusText);
                
                statusTag.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    statusTag.style.transition = 'transform 0.2s ease';
                    statusTag.style.transform = 'scale(1)';
                }, 100);
                
                updateStatusCounters(oldStatus, statusText);
                
                setTimeout(() => {
                    filterIncidents(currentFilter);
                }, 200);
                
                console.log(` Estado actualizado: ${oldStatus} → ${statusText}`);
                
                // Mostrar mensaje de éxito
                const msg = document.createElement('div');
                msg.style.cssText = 'position:fixed;top:20px;right:20px;background:#10b981;color:white;padding:12px 20px;border-radius:8px;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,0.2);';
                msg.textContent = ' Estado actualizado correctamente';
                document.body.appendChild(msg);
                setTimeout(() => msg.remove(), 3000);
                
            } else {
                alert(' Error al actualizar estado: ' + data.message);
                dropdown.classList.remove('show');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert(' Error al actualizar estado: ' + err);
            dropdown.classList.remove('show');
        });
    }
        
    function updateStatusCounters(oldStatus, newStatus) {
        const progressElement = document.querySelector('.cards-summary .summary-item:nth-child(2) .summary-number');
        const pendingElement = document.querySelector('.cards-summary .summary-item:nth-child(3) .summary-number');
        const resolvedElement = document.querySelector('.cards-summary .summary-item:nth-child(4) .summary-number');
        
        if (oldStatus === 'EN PROGRESO') {
            decrementCounter(progressElement);
        } else if (oldStatus === 'PENDIENTE') {
            decrementCounter(pendingElement);
        } else if (oldStatus === 'CERRADO') {
            decrementCounter(resolvedElement);
        }
        
        if (newStatus === 'EN PROGRESO') {
            incrementCounter(progressElement);
        } else if (newStatus === 'PENDIENTE') {
            incrementCounter(pendingElement);
        } else if (newStatus === 'CERRADO') {
            incrementCounter(resolvedElement);
        }
    }
    
    function incrementCounter(element) {
        const currentValue = parseInt(element.textContent);
        element.textContent = currentValue + 1;
        animateCounter(element);
    }
    
    function decrementCounter(element) {
        const currentValue = parseInt(element.textContent);
        if (currentValue > 0) {
            element.textContent = currentValue - 1;
            animateCounter(element);
        }
    }
    
    function animateCounter(element) {
        element.style.transform = 'scale(1.3)';
        element.style.transition = 'transform 0.3s ease';
        
        setTimeout(() => {
            element.style.transform = 'scale(1)';
        }, 300);
    }

    function handleFileSelect(event) {
        const files = Array.from(event.target.files);
        
        files.forEach(file => {
            if (file.size > 10 * 1024 * 1024) {
                alert(`El archivo ${file.name} es muy grande. El tamaño máximo es 10MB.`);
                return;
            }
            
            if (!file.type.match('image.*') && !file.type.match('video.*')) {
                alert(`El archivo ${file.name} no es una imagen o video válido.`);
                return;
            }
            
            selectedFiles.push(file);
            displayFilePreview(file);
        });
    }

    function displayFilePreview(file) {
        const preview = document.getElementById('file-preview');
        const fileItem = document.createElement('div');
        fileItem.className = 'file-item';
        
        const removeBtn = document.createElement('button');
        removeBtn.className = 'remove-file';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        removeBtn.onclick = function(e) {
            e.stopPropagation();
            const index = selectedFiles.indexOf(file);
            if (index > -1) {
                selectedFiles.splice(index, 1);
            }
            fileItem.remove();
        };
        
        if (file.type.match('image.*')) {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            fileItem.appendChild(img);
        } else if (file.type.match('video.*')) {
            const video = document.createElement('video');
            video.src = URL.createObjectURL(file);
            fileItem.appendChild(video);
        }
        
        fileItem.appendChild(removeBtn);
        preview.appendChild(fileItem);
    }

    const uploadArea = document.getElementById('file-upload-area');
    
    if (uploadArea) {
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.classList.remove('dragover');
            
            const files = Array.from(e.dataTransfer.files);
            
            files.forEach(file => {
                if (file.size > 10 * 1024 * 1024) {
                    alert(`El archivo ${file.name} es muy grande. Máximo 10MB.`);
                    return;
                }
                
                if (!file.type.match('image.*') && !file.type.match('video.*')) {
                    alert(`El archivo ${file.name} no es válido.`);
                    return;
                }
                
                selectedFiles.push(file);
                displayFilePreview(file);
            });
        });
    }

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