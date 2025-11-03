<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
$usuario_id = $_SESSION["usuario_id"];
$usuario_rol = $_SESSION["usuario_rol"];
$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';

// Obtener datos para el panel
// Anuncios recientes
$query_anuncios = "
    SELECT a.*, u.nombre as autor_nombre 
    FROM bdnexus.anuncio a 
    LEFT JOIN bdnexus.usuario u ON a.usuario_id = u.id_usuario 
    WHERE a.estado = 'activo' 
    AND (a.fecha_expiracion IS NULL OR a.fecha_expiracion >= CURRENT_DATE)
    ORDER BY a.fecha_publicacion DESC 
    LIMIT 5
";
$anuncios = pg_fetch_all(pg_query($conn, $query_anuncios)) ?: [];

// Mensajes de chat recientes
$query_chat = "
    SELECT m.*, u.nombre as usuario_nombre, u.rol_id
    FROM bdnexus.mensaje_chat m
    LEFT JOIN bdnexus.usuario u ON m.usuario_id = u.id_usuario
    ORDER BY m.fecha_envio DESC
    LIMIT 20
";
$mensajes_chat = pg_fetch_all(pg_query($conn, $query_chat)) ?: [];
$mensajes_chat = array_reverse($mensajes_chat);

// Quejas pendientes (solo admin)
$quejas_pendientes = 0;
if ($usuario_rol == 1) {
    $query_quejas = "SELECT COUNT(*) as total FROM bdnexus.buzon_digital WHERE estado = 'pendiente'";
    $quejas_pendientes = pg_fetch_assoc(pg_query($conn, $query_quejas))['total'] ?? 0;
}

// Para residentes - mostrar sus quejas con respuestas
if ($usuario_rol != 1) {
    $query_mis_quejas = "
        SELECT b.*, u.nombre as admin_nombre
        FROM bdnexus.buzon_digital b
        LEFT JOIN bdnexus.usuario u ON b.admin_id = u.id_usuario
        WHERE b.usuario_id = $1 
        ORDER BY b.fecha_creacion DESC 
        LIMIT 3
    ";
    $mis_quejas = pg_fetch_all(pg_query_params($conn, $query_mis_quejas, [$usuario_id])) ?: [];
}
// Obtener votaciones activas - CORREGIR ESTA CONSULTA:
// Obtener votaciones activas - CORREGIR ESTA CONSULTA:
$query_votaciones = "
    SELECT v.*, u.nombre as creador_nombre,
           COUNT(DISTINCT vo.id_voto) as total_votos,
           EXISTS(SELECT 1 FROM bdnexus.voto WHERE votacion_id = v.id_votacion AND usuario_id = $1) as ya_voto
    FROM bdnexus.votacion v
    LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario
    LEFT JOIN bdnexus.voto vo ON v.id_votacion = vo.votacion_id
    WHERE v.estado = 'activa' AND v.fecha_cierre >= CURRENT_TIMESTAMP  -- CAMBIAR: fecha_limite → fecha_cierre
    GROUP BY v.id_votacion, u.nombre
    ORDER BY v.fecha_creacion DESC
    LIMIT 3
";
$result_votaciones = pg_query_params($conn, $query_votaciones, [$usuario_id]);

// Verificar si la consulta fue exitosa antes de usar pg_fetch_all
if ($result_votaciones) {
    $votaciones = pg_fetch_all($result_votaciones) ?: [];
} else {
    $votaciones = [];
    error_log("Error en consulta de votaciones: " . pg_last_error($conn));
}

// Para cada votación, obtener sus opciones y conteo de votos
foreach ($votaciones as &$votacion) {
    $votacion_id = $votacion['id_votacion'];
    
    $query_opciones = "
        SELECT o.*, COUNT(v.id_voto) as votos
        FROM bdnexus.opcion_votacion o  -- CAMBIAR: opciones_votacion → opcion_votacion
        LEFT JOIN bdnexus.voto v ON o.id_opcion = v.opcion_id
        WHERE o.votacion_id = $1
        GROUP BY o.id_opcion
        ORDER BY o.id_opcion
    ";
    $result_opciones = pg_query_params($conn, $query_opciones, [$votacion_id]);
    
    if ($result_opciones) {
        $opciones = pg_fetch_all($result_opciones) ?: [];
    } else {
        $opciones = [];
    }
    $votacion['opciones'] = $opciones;
}
unset($votacion); // Romper la referencia
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunicación Interna - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
 /* Estilos generales */
body {
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #f1f1f3ff 0%, #fcfcfcff 50%, #c7a5d6ff 100%);
    min-height: 100vh;
    color: #000000; /* Texto negro por defecto */
}

/* CONTENEDOR PRINCIPAL - ARREGLADO */
.dark-container {
    background: transparent;
    color: #000000; /* Texto negro */
    padding: 20px;
    min-height: 100vh;
    width: calc(100% - 260px);
    margin-left: 260px;
    box-sizing: border-box;
}

/* Top bar */
.top-bar {
    background: rgba(255, 255, 255, 0.9);
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #000000; /* Texto negro */
    font-weight: 500;
}

.comunicacion-panel {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 20px 0;
}

.panel-section {
    background: rgba(255, 255, 255, 0.08);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.panel-full {
    grid-column: 1 / -1;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(255, 255, 255, 0.1);
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #000000; /* Texto negro */
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-action {
    background: rgba(255, 255, 255, 0.15);
    color: #000000; /* Texto negro */
    border: none;
    padding: 8px 16px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.btn-action:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateY(-2px);
}

/* Chat styles */
.chat-layout {
    display: grid;
    grid-template-columns: 260px 1fr 300px;
    gap: 20px;
    height: 520px;
}

.chat-list {
    background: rgba(255, 255, 255, 0.08);
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    padding: 12px;
    overflow-y: auto;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.chat-contact {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 10px;
    border-radius: 10px;
    cursor: pointer;
    transition: background .15s;
}

.chat-contact:hover { 
    background: rgba(255, 255, 255, 0.1); 
}

.chat-contact img { 
    width: 44px; 
    height: 44px; 
    border-radius: 50%; 
    object-fit: cover; 
}

.chat-contact .meta { 
    font-size: 13px; 
    color: #000000; /* Texto negro */
}

.chat-contact .meta small { 
    display: block; 
    color: rgba(0, 0, 0, 0.7); /* Texto negro con opacidad */
    font-size: 12px; 
}

.chat-panel {
    background: rgba(202, 225, 228, 0.9);
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(172, 238, 243, 0.7);
}

.chat-panel .chat-header {
    padding: 14px 18px;
    border-bottom: 1px solid rgba(170, 207, 212, 0.87);
    display: flex;
    align-items: center;
    gap: 12px;
}

.chat-panel .chat-header h4 { 
    margin: 0; 
    font-size: 15px; 
    color: #000000; /* Texto negro */
}

.chat-panel .chat-body {
    padding: 18px;
    overflow-y: auto;
    flex: 1 1 auto;
    background: rgba(211, 226, 226, 1);
}

.bubble {
    display: inline-block;
    padding: 10px 14px;
    border-radius: 16px;
    max-width: 68%;
    margin-bottom: 12px;
    word-break: break-word;
    box-shadow: 0 4px 12px rgba(207, 197, 197, 0.52);
    font-size: 14px;
    line-height: 1.3;
    color: #000000; /* Texto negro */
}

.bubble.other {
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-bottom-left-radius: 6px;
    color: #000000; /* Texto negro */
    margin-right: auto;
}

.bubble.own {
    background: rgba(255, 255, 255, 0.25);
    color: #000000; /* Texto negro */
    margin-left: auto;
    border-bottom-right-radius: 6px;
}

.bubble.admin {
    background: rgba(78, 80, 187, 0.2);
    border-left: 4px solid #3b5692ff;
    color: #000000; /* Texto negro */
}

.msg-attachments { 
    margin-top: 8px; 
    display: flex; 
    flex-direction: column; 
    gap: 8px; 
}

.attachment { 
    padding: 8px; 
    border-radius: 8px; 
    background: rgba(255, 255, 255, 0.1); 
    font-size: 13px; 
    border: 1px solid rgba(155, 182, 190, 0.81); 
    display: flex; 
    gap: 8px; 
    align-items: center; 
    color: #000000; /* Texto negro */
}

.attachment img.preview { 
    max-width: 200px; 
    border-radius: 6px; 
}

.chat-footer {
    padding: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    gap: 10px;
    align-items: center;
    background: rgba(0, 0, 0, 0.2);
}

.input-wrap {
    flex: 1;
    display: flex;
    gap: 8px;
    align-items: center;
}

.input-text {
    flex: 1;
    padding: 10px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    outline: none;
    font-size: 14px;
    background: rgba(255, 255, 255, 0.1);
    color: #000000; /* Texto negro */
}

.input-text::placeholder {
    color: rgba(0, 0, 0, 0.5); /* Placeholder negro */
}

.btn-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #000000; /* Texto negro */
    transition: all 0.3s ease;
}

.btn-icon:hover {
    background: rgba(255, 255, 255, 0.2);
}

.recording {
    background: rgba(245, 101, 101, 0.3) !important;
    color: #000000; /* Texto negro */
}

/* Estilos para anuncios y votaciones */
.item-list {
    max-height: 300px;
    overflow-y: auto;
}

.list-item {
    padding: 15px;
    margin-bottom: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    border-left: 4px solid rgba(255, 255, 255, 0.3);
    color: #000000; /* Texto negro */
}

.list-item.urgente {
    border-left-color: #e53e3e;
    background: rgba(245, 101, 101, 0.15);
}

.item-title {
    font-weight: 600;
    margin-bottom: 5px;
    color: #000000; /* Texto negro */
}

.item-meta {
    font-size: 11px;
    color: rgba(0, 0, 0, 0.7); /* Texto negro con opacidad */
    display: flex;
    gap: 10px;
    margin-bottom: 5px;
}

/* Estilos para modales */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
    backdrop-filter: blur(5px);
}

.modal-content {
    background: rgba(45, 55, 72, 0.95);
    margin: 10% auto;
    padding: 30px;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    animation: modalSlideIn 0.3s ease-out;
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #000000; /* Texto negro */
    backdrop-filter: blur(10px);
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #000000; /* Texto negro */
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
    transition: border-color 0.3s;
    background: rgba(255, 255, 255, 0.1);
    color: #000000; /* Texto negro */
}

.form-control:focus {
    outline: none;
    border-color: rgba(255, 255, 255, 0.4);
    box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
}

.btn-primary {
    background: rgba(255, 255, 255, 0.2);
    color: #000000; /* Texto negro */
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: transform 0.2s;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.3);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.1);
    color: #000000; /* Texto negro */
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.3s;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.15);
}

.modal-buttons {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 25px;
}

/* Estilos para votaciones */
.votacion-item {
    padding: 15px;
    margin-bottom: 15px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    border-left: 4px solid #48bb78;
    transition: all 0.3s ease;
    color: #000000; /* Texto negro */
}

.votacion-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.3);
}

.votacion-header {
    margin-bottom: 10px;
}

.votacion-descripcion {
    font-size: 13px;
    color: rgba(0, 0, 0, 0.8); /* Texto negro con opacidad */
    margin-bottom: 15px;
    line-height: 1.4;
}

.opciones-votacion {
    margin: 15px 0;
}

.opcion-radio {
    display: flex;
    align-items: center;
    padding: 8px 12px;
    margin-bottom: 8px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    cursor: pointer;
    transition: all 0.2s ease;
    color: #000000; /* Texto negro */
}

.opcion-radio:hover {
    border-color: rgba(255, 255, 255, 0.4);
    background: rgba(255, 255, 255, 0.15);
    transform: translateX(5px);
}

.opcion-radio input {
    margin-right: 10px;
}

.btn-votar {
    background: rgba(255, 255, 255, 0.2);
    color: #000000; /* Texto negro */
    border: none;
    padding: 10px 20px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.btn-votar:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.3);
}

.btn-votar:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* Resultados de votación */
.resultados-votacion {
    margin-top: 15px;
}

.resultado-item {
    margin-bottom: 12px;
}

.resultado-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    font-size: 13px;
}

.opcion-texto {
    font-weight: 500;
    color: #000000; /* Texto negro */
}

.opcion-stats {
    color: rgba(0, 0, 0, 0.7); /* Texto negro con opacidad */
    font-size: 12px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: rgba(255, 255, 255, 0.4);
    border-radius: 4px;
    transition: width 0.5s ease;
}

.btn-danger {
    background: #e53e3e;
    color: #000000; /* Texto negro */
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 11px;
}

.btn-danger:hover {
    background: #c53030;
}

.alert {
    padding: 12px 15px;
    border-radius: 8px;
    margin: 10px 0;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #000000; /* Texto negro */
}

.alert-success {
    background: rgba(72, 187, 120, 0.2);
    border-left: 4px solid #48bb78;
    color: #000000; /* Texto negro */
}

.alert-error {
    background: rgba(245, 101, 101, 0.2);
    border-left: 4px solid #e53e3e;
    color: #000000; /* Texto negro */
}

.alert-warning {
    background: rgba(237, 137, 54, 0.2);
    border-left: 4px solid #ed8936;
    color: #000000; /* Texto negro */
}

/* Estados de la votación */
.votacion-expirada {
    border-left-color: #e53e3e;
    opacity: 0.8;
}

.votacion-activa {
    border-left-color: #48bb78;
}

/* Animaciones */
@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.progress-glow {
    animation: shimmer 2s infinite;
}


/* Badges */
.contador-incidentes {
    background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
    color: #000000; /* Texto negro */
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
}

.badge-pendiente {
    background: rgba(245, 101, 101, 0.3);
    color: #000000; /* Texto negro */
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}

.badge-en_proceso {
    background: rgba(237, 137, 54, 0.3);
    color: #000000; /* Texto negro */
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}

.badge-resuelto {
    background: rgba(72, 187, 120, 0.3);
    color: #000000; /* Texto negro */
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}

.badge-abierto {
    background: rgba(96, 165, 250, 0.3);
    color: #000000; /* Texto negro */
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 600;
}





        /*---------------------------- MENU LATERAL ---------------------*/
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

        /* ======................... PANEL LATERAL ..................====== */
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

        /* TOP BAR */
        .top-bar {
            background: rgba(255, 255, 255, 0.9);
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #2d3748;
            font-weight: 500;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 20px 0;
            }
            
            .sidebar-header h2,
            .sidebar-header p,
            .menu a span,
            .logout span {
                display: none;
            }
            
            .dark-container {
                width: calc(100% - 70px);
                margin-left: 70px;
                padding: 15px;
            }
            
            .profile {
                width: 40px;
                height: 40px;
            }
            
            .menu a {
                justify-content: center;
                padding: 15px;
            }
            
            .menu a i {
                font-size: 20px;
            }
            
            .comunicacion-panel {
                grid-template-columns: 1fr;
            }
            
            .chat-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
<!-- ====== MENÚ LATERAL DINÁMICO SEGÚN ROL ====== -->
    <aside class="sidebar">
        <div>
            <div class="sidebar-header">
                <div class="profile">
                    <img src="logo.png" alt="NEXUS" class="logo-img">
                </div>
                <h2>NEXUS</h2>
                <p><?php echo $usuario_rol == 1 ? 'Panel de administración' : 'Portal del residente'; ?></p>
            </div>
            
            <ul class="menu">
                <?php if ($usuario_rol == 1): ?>
                    <!-- MENÚ PARA ADMINISTRADOR -->
                    <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                    <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
                    <li><a href="gestion_financiera.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
                    <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
                    <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
                    <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
                    <li><a href="comunicacionInt.php" class="active"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
                <?php else: ?>
                    <!-- MENÚ PARA RESIDENTE -->
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
                    <li><a href="pagos.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
                    <li><a href="areas_comunes.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
                    <li><a href="comunicacionInt.php" class="active"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
                <?php endif; ?>
            </ul>
        </div>
        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </aside>
    <div class="dark-container">
    <div class="top-bar">
        <h1 style="color: #2d3748;">Comunicación Interna</h1>
        <div class="user-info">
            <img src="https://a.storyblok.com/f/191576/1200x800/215e59568f/round_profil_picture_after_.webp" alt="avatar" width="40" style="border-radius:50%;">
            <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
        </div>
    </div>

    <div class="comunicacion-panel">
            <!-- CHAT COMUNITARIO -->
<div class="panel-section panel-full" style="padding:0;">
    <div class="chat-layout" style="padding:20px;">
        <!-- Left: contacts -->
        <div class="chat-list" id="chatList">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong>Conversaciones</strong>
                <small style="color:#718096;font-size:12px;">Grupo</small>
            </div>
            <div class="chat-contact">
                <img src="https://a.storyblok.com/f/191576/1200x800/215e59568f/round_profil_picture_after_.webp" alt="">
                <div class="meta">
                    <strong><?php echo htmlspecialchars($usuario_nombre); ?> (Tú)</strong>
                    <small>En línea</small>
                </div>
            </div>

            <div class="chat-contact">
                <img src="https://i.pravatar.cc/150?img=1" alt="Usuario">
                <div class="meta">
                    <div>Ana Rodríguez</div>
                    <small>Últ. mensaje: Hace 5 min</small>
                </div>
            </div>
            <div class="chat-contact">
                <img src="https://i.pravatar.cc/150?img=2" alt="Usuario">
                <div class="meta">
                    <div>Carlos Méndez</div>
                    <small>Últ. mensaje: Hace 12 min</small>
                </div>
            </div>
            <div class="chat-contact">
                <img src="https://i.pravatar.cc/150?img=3" alt="Usuario">
                <div class="meta">
                    <div>Soporte Técnico</div>
                    <small>Últ. mensaje: Hace 1 h</small>
                </div>
            </div>
            <div class="chat-contact">
                <img src="https://i.pravatar.cc/150?img=4" alt="Usuario">
                <div class="meta">
                    <div>Laura Fernández</div>
                    <small>Últ. mensaje: Ayer</small>
                </div>
            </div>
        </div>
                                    
        <!-- Center: chat (expandido) -->
        <div class="chat-panel" style="grid-column: span 2;">
            <div class="chat-header">
                <img src="https://images.squarespace-cdn.com/content/v1/58e167a8414fb5c0b2b8c13e/1503561540900-K0FXVM3QNP4843AJGQCD/Circle+Profile.jpg" style="width:36px;height:36px;border-radius:8px;object-fit:cover;">
                <div>
                    <h4 style="margin:0;">Chat Comunitario</h4>
                    <small style="color:#718096;font-size:12px;">Conversa con tu comunidad</small>
                </div>
            </div>

            <div class="chat-body" id="chatMessages" aria-live="polite">
                <?php if (empty($mensajes_chat)): ?>
                    <div style="text-align:center;color:#718096;padding:30px;">
                        <i class="fas fa-comments" style="font-size:28px;margin-bottom:8px;"></i>
                        <div>No hay mensajes aún. ¡Sé el primero en saludar!</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($mensajes_chat as $mensaje):
                        $esPropio = $mensaje['usuario_id'] == $usuario_id;
                        $claseMensaje = $esPropio ? 'own' : 'other';
                        if ($mensaje['rol_id'] == 1) $claseMensaje = 'admin';
                    ?>
                    <div style="display:flex;flex-direction:column;align-items:<?php echo $esPropio ? 'flex-end' : 'flex-start'; ?>;">
                        <div class="bubble <?php echo $claseMensaje; ?>" data-message-id="<?php echo $mensaje['id_mensaje']; ?>">
                            <div style="font-size:12px;margin-bottom:6px;opacity:0.85;">
                                <strong><?php echo htmlspecialchars($mensaje['usuario_nombre']); ?></strong>
                                <span style="margin-left:8px;color:#718096;font-weight:400;"><?php echo date('H:i', strtotime($mensaje['fecha_envio'])); ?></span>
                            </div>
                            <div><?php echo nl2br(htmlspecialchars($mensaje['mensaje'])); ?></div>

                            <!-- Attachments -->
                            <?php
                            $q_files = "SELECT id_archivo, nombre_original, ruta, mime, tipo_general FROM bdnexus.mensaje_archivo WHERE mensaje_id = $1 ORDER BY id_archivo ASC";
                            $files = pg_fetch_all(pg_query_params($conn, $q_files, [$mensaje['id_mensaje']])) ?: [];
                            ?>
                            <?php if (!empty($files)): ?>
                                <div class="msg-attachments">
                                    <?php foreach ($files as $f): ?>
                                        <div class="attachment">
                                            <?php if ($f['tipo_general'] === 'image'): ?>
                                                <img src="<?php echo htmlspecialchars($f['ruta']); ?>" class="preview" alt="<?php echo htmlspecialchars($f['nombre_original']); ?>">
                                            <?php elseif ($f['tipo_general'] === 'audio'): ?>
                                                <audio controls src="<?php echo htmlspecialchars($f['ruta']); ?>"></audio>
                                            <?php else: ?>
                                                <i class="fas fa-file"></i>
                                                <a href="<?php echo htmlspecialchars($f['ruta']); ?>" target="_blank" style="margin-left:8px;"><?php echo htmlspecialchars($f['nombre_original']); ?></a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="chat-footer">
                <div class="input-wrap">
                    <input id="chatInput" class="input-text" placeholder="Escribe un mensaje..." maxlength="1000" aria-label="Mensaje">
                </div>

                <input type="file" id="fileInput" style="display:none;" accept="image/*,audio/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain,application/zip" />

                <button class="btn-icon" id="btnAttach" title="Adjuntar archivo"><i class="fas fa-paperclip"></i></button>
                <button class="btn-icon" id="btnRecord" title="Grabar audio"><i class="fas fa-microphone"></i></button>
                <button class="btn-icon" id="btnSend" title="Enviar"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>
</div>

            <!-- MURO DE ANUNCIOS -->
            <div class="panel-section">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-bullhorn"></i> Muro de Anuncios</h3>
                    <?php if ($usuario_rol == 1): ?>
                        <button class="btn-action" onclick="abrirModalAnuncio()">
                            <i class="fas fa-plus"></i> Nuevo
                        </button>
                    <?php endif; ?>
                </div>
                
                <div class="item-list">
                    <?php if (empty($anuncios)): ?>
                        <p style="text-align: center; color: #0f0f0fff; padding: 20px;">No hay anuncios</p>
                    <?php else: ?>
                        <?php foreach ($anuncios as $anuncio): 
                            $clase = $anuncio['prioridad'] == 'urgente' ? 'urgente' : '';
                        ?>
                        <div class="list-item <?php echo $clase; ?>">
                            <div class="item-title"><?php echo htmlspecialchars($anuncio['titulo']); ?></div>
                            <div class="item-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($anuncio['autor_nombre']); ?></span>
                                <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($anuncio['fecha_publicacion'])); ?></span>
                            </div>
                            <div class="item-content">
                                <?php echo substr(htmlspecialchars($anuncio['contenido']), 0, 100); ?>...
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
            </div>
                 <!-- PANEL DE INCIDENTES (NUEVO) -->
<div class="panel-section">
    <div class="section-header">
        <h3 class="section-title"><i class="fas fa-exclamation-triangle"></i> Incidentes Reportados</h3>
        <span class="contador-incidentes" id="contador-incidentes">0 incidentes</span>
    </div>
    
    <div class="item-list" id="incidentes-container">
        <div class="loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Cargando incidentes...</p>
        </div>
    </div>
</div>
<!-- PANEL DE VOTACIONES -->
<div class="panel-section">
    <div class="section-header">
        <h3 class="section-title"><i class="fas fa-vote-yea"></i> Votaciones Activas</h3>
        <?php if ($usuario_rol == 1): ?>
            <button class="btn-action" onclick="abrirModalVotacion()">
                <i class="fas fa-plus"></i> Nueva Votación
            </button>
        <?php endif; ?>
    </div>
    
    <div class="item-list" id="votaciones-container">
        <?php if (empty($votaciones)): ?>
            <p style="text-align: center; color: #1c1d1fff; padding: 20px;">No hay votaciones activas</p>
        <?php else: ?>
            <?php foreach ($votaciones as $votacion): 
                $expirada = strtotime($votacion['fecha_cierre']) < time();
                $clase_votacion = $expirada ? 'votacion-expirada' : 'votacion-activa';
                $ya_voto = $votacion['ya_voto'] == 't';
            ?>
            <div class="votacion-item <?php echo $clase_votacion; ?>" id="votacion-<?php echo $votacion['id_votacion']; ?>">
                <div class="votacion-header">
                    <div class="item-title"><?php echo htmlspecialchars($votacion['titulo']); ?></div>
                    <div class="item-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($votacion['creador_nombre']); ?></span>
                        <span><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($votacion['fecha_cierre'])); ?></span>
                        <span><i class="fas fa-users"></i> <?php echo $votacion['total_votos']; ?> votos</span>
                    </div>
                </div>
                
                <div class="votacion-descripcion">
                    <?php echo nl2br(htmlspecialchars($votacion['descripcion'])); ?>
                </div>
                
                <?php if (!$expirada && !$ya_voto && $usuario_rol != 1): ?>
                    <!-- Formulario para votar (SOLO RESIDENTES) -->
                    <form method="POST" class="form-votacion">
                        <input type="hidden" name="votacion_id" value="<?php echo $votacion['id_votacion']; ?>">
                        <div class="opciones-votacion">
                            <?php foreach ($votacion['opciones'] as $opcion): ?>
                                <label class="opcion-radio">
                                    <input type="radio" name="opcion_id" value="<?php echo $opcion['id_opcion']; ?>" required>
                                    <span><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn-votar">
                            <i class="fas fa-check"></i> Votar
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Mostrar resultados (PARA TODOS) -->
                    <div class="resultados-votacion">
                        <?php 
                        $total_votos = max(1, $votacion['total_votos']);
                        foreach ($votacion['opciones'] as $opcion): 
                            $porcentaje = ($opcion['votos'] / $total_votos) * 100;
                        ?>
                            <div class="resultado-item">
                                <div class="resultado-header">
                                    <span class="opcion-texto"><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                    <span class="opcion-stats"><?php echo $opcion['votos']; ?> (<?php echo round($porcentaje, 1); ?>%)</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $porcentaje; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if ($expirada): ?>
                            <div class="alert alert-warning" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-exclamation-triangle"></i> Esta votación ha expirado
                            </div>
                        <?php elseif ($ya_voto && $usuario_rol != 1): ?>
                            <div class="alert alert-success" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-check-circle"></i> Ya has votado en esta encuesta
                            </div>
                        <?php elseif ($usuario_rol == 1): ?>
                            <div class="alert alert-info" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-eye"></i> Vista de administrador - Solo monitoreo
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($usuario_rol == 1): ?>
                    <div style="margin-top: 15px; text-align: right;">
                        <button type="button" class="btn-danger" onclick="eliminarVotacion(<?php echo $votacion['id_votacion']; ?>)">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
            
            <!-- BUZÓN DIGITAL -->
            <div class="panel-section">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-envelope"></i> Buzón Digital</h3>
                    <?php if ($usuario_rol == 1): ?>
                        <span class="user-badge" style="background: #e53e3e;"><?php echo $quejas_pendientes; ?> pendientes</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($usuario_rol != 1): ?>
                    <!-- Formulario para residentes -->
                    <div class="buzon-form">
                        <?php if (isset($_SESSION['success_buzon'])): ?>
                            <div class="alert alert-success" style="margin-bottom: 15px; padding: 10px; font-size: 12px;">
                                <?php echo $_SESSION['success_buzon']; unset($_SESSION['success_buzon']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error_buzon'])): ?>
                            <div class="alert alert-error" style="margin-bottom: 15px; padding: 10px; font-size: 12px;">
                                <?php echo $_SESSION['error_buzon']; unset($_SESSION['error_buzon']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="procesar_buzon.php" class="form-compact" id="formBuzon">
                            <input type="hidden" name="enviar_queja" value="1">
                            
                            <div class="form-group">
                                <label>Tipo *</label>
                                <select name="tipo" class="form-control" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="queja">Queja</option>
                                    <option value="sugerencia">Sugerencia</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Asunto *</label>
                                <input type="text" name="asunto" class="form-control" required placeholder="Breve descripción del asunto">
                            </div>
                            
                            <div class="form-group">
                                <label>Descripción *</label>
                                <textarea name="descripcion" class="form-control" rows="3" required placeholder="Describe detalladamente tu queja o sugerencia..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn-action" style="width: 100%;">
                                <i class="fas fa-paper-plane"></i> Enviar al Buzón
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Vista admin -->
                    <div class="item-list">
                        <p style="text-align: center; color: #060707ff; padding: 10px; font-size: 12px;">
                            <?php echo $quejas_pendientes > 0 ? 
                                "Tienes <strong>$quejas_pendientes</strong> quejas/sugerencias pendientes de revisar" : 
                                "No hay quejas pendientes"; ?>
                        </p>
                        <button class="btn-action" onclick="window.location.href='buzon_admin.php'" style="width: 100%;">
                            <i class="fas fa-inbox"></i> Ver Buzón Completo
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- MIS QUEJAS Y RESPUESTAS (para residentes) -->
            <?php if ($usuario_rol != 1 && !empty($mis_quejas)): ?>
            <div class="panel-section">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-history"></i> Mis Quejas Recientes</h3>
                </div>
                
                <div class="item-list">
                    <?php foreach ($mis_quejas as $queja): ?>
                    <div class="list-item <?php echo $queja['estado'] == 'respondido' ? 'respondido' : ''; ?>">
                        <div class="item-title"><?php echo htmlspecialchars($queja['asunto']); ?></div>
                        <div class="item-meta">
                            <span class="badge-<?php echo $queja['tipo']; ?>"><?php echo ucfirst($queja['tipo']); ?></span>
                            <span class="badge-<?php echo $queja['estado']; ?>"><?php echo ucfirst($queja['estado']); ?></span>
                            <span><?php echo date('d/m/Y', strtotime($queja['fecha_creacion'])); ?></span>
                        </div>
                        
                        <?php if ($queja['estado'] == 'respondido' && !empty($queja['respuesta_admin'])): ?>
                            <div style="margin-top: 10px; padding: 10px; background: #f0fff4; border-radius: 5px; border-left: 3px solid #38a169;">
                                <strong>Respuesta del administrador:</strong><br>
                                <?php echo nl2br(htmlspecialchars($queja['respuesta_admin'])); ?>
                                <?php if ($queja['admin_nombre']): ?>
                                    <div style="font-size: 11px; color: #718096; margin-top: 5px;">
                                        Por: <?php echo htmlspecialchars($queja['admin_nombre']); ?> 
                                        el <?php echo date('d/m/Y H:i', strtotime($queja['fecha_respuesta'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($queja['estado'] == 'pendiente'): ?>
                            <div style="margin-top: 10px; padding: 8px; background: #dad3c7ff; border-radius: 5px; font-size: 12px;">
                                <i class="fas fa-clock"></i> Pendiente de respuesta
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Modal para crear anuncio (solo admin) -->
        <?php if ($usuario_rol == 1): ?>
        <div id="modalAnuncio" class="modal">
            <div class="modal-content">
                <div class="section-header">
                    <h3 class="section-title"><i class="fas fa-bullhorn"></i> Nuevo Anuncio</h3>
                    <button type="button" onclick="cerrarModalAnuncio()" style="background: none; border: none; font-size: 18px; cursor: pointer;">×</button>
                </div>
                <form action="procesar_anuncio.php" method="POST">
                    <div class="form-group">
                        <label>Título:</label>
                        <input type="text" name="titulo" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Contenido:</label>
                        <textarea name="contenido" class="form-control" rows="4" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Prioridad:</label>
                        <select name="prioridad" class="form-control" required>
                            <option value="normal">Normal</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>

                    <div class="modal-buttons">
                        <button type="button" class="btn-secondary" onclick="cerrarModalAnuncio()">Cancelar</button>
                        <button type="submit" name="crear_anuncio" class="btn-primary">Publicar</button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php endif; ?>
        <!-- Modal para crear votación (solo admin) -->
<?php if ($usuario_rol == 1): ?>
<div id="modalVotacion" class="modal">
    <div class="modal-content">
        <div class="section-header">
            <h3 class="section-title"><i class="fas fa-vote-yea"></i> Nueva Votación</h3>
            <button type="button" onclick="cerrarModalVotacion()" style="background: none; border: none; font-size: 18px; cursor: pointer;">×</button>
        </div>
        <form id="formCrearVotacion" method="POST">
            <input type="hidden" name="crear_votacion" value="1">
            
            <div class="form-group">
                <label>Título:</label>
                <input type="text" name="titulo" class="form-control" required placeholder="Título de la votación">
            </div>

            <div class="form-group">
                <label>Descripción:</label>
                <textarea name="descripcion" class="form-control" rows="3" required placeholder="Describe el propósito de esta votación..."></textarea>
            </div>

            <div class="form-group">
                <label>Fecha y hora límite:</label>
                <input type="datetime-local" name="fecha_limite" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Opciones de votación (mínimo 2):</label>
                <div id="opciones-container">
                    <div class="opcion-input" style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <input type="text" name="opciones[]" class="form-control" placeholder="Opción 1" required>
                        <button type="button" class="btn-danger" onclick="eliminarOpcion(this)" style="padding: 8px 12px;">×</button>
                    </div>
                    <div class="opcion-input" style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <input type="text" name="opciones[]" class="form-control" placeholder="Opción 2" required>
                        <button type="button" class="btn-danger" onclick="eliminarOpcion(this)" style="padding: 8px 12px;">×</button>
                    </div>
                </div>
                <button type="button" class="btn-secondary" onclick="agregarOpcion()" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Agregar Opción
                </button>
            </div>

            <div class="modal-buttons">
                <button type="button" class="btn-secondary" onclick="cerrarModalVotacion()">Cancelar</button>
                <button type="submit" class="btn-primary">Crear Votación</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

        <script>
        // Variables globales
        let lastMessageId = <?php echo empty($mensajes_chat) ? 0 : end($mensajes_chat)['id_mensaje']; ?>;
        const usuarioId = <?php echo intval($usuario_id); ?>;
        const usuarioRol = <?php echo intval($usuario_rol); ?>;
        const ajaxUrl = 'ajax_chat.php';

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // CHAT FUNCTIONALITY
        function cargarNuevosMensajes() {
            fetch(`${ajaxUrl}?action=get_new&last_id=${lastMessageId}`)
                .then(r => r.json())
                .then(mensajes => {
                    if (!Array.isArray(mensajes) || mensajes.length === 0) return;
                    const chatBody = document.getElementById('chatMessages');
                    mensajes.forEach(m => {
                        const esPropio = parseInt(m.usuario_id) === usuarioId;
                        const clase = esPropio ? 'own' : (m.rol_id == 1 ? 'admin' : 'other');

                        const wrapper = document.createElement('div');
                        wrapper.style.display = 'flex';
                        wrapper.style.flexDirection = 'column';
                        wrapper.style.alignItems = esPropio ? 'flex-end' : 'flex-start';

                        const bubble = document.createElement('div');
                        bubble.className = 'bubble ' + clase;
                        bubble.setAttribute('data-message-id', m.id_mensaje);

                        const header = document.createElement('div');
                        header.style.fontSize = '12px';
                        header.style.marginBottom = '6px';
                        header.style.opacity = '0.85';
                        header.innerHTML = `<strong>${escapeHtml(m.usuario_nombre)}</strong> <span style="margin-left:8px;color:#718096;font-weight:400;">${escapeHtml(m.hora)}</span>`;

                        const body = document.createElement('div');
                        body.innerHTML = escapeHtml(m.mensaje).replace(/\n/g, '<br>');

                        bubble.appendChild(header);
                        bubble.appendChild(body);

                        if (m.archivos && m.archivos.length) {
                            const attWrap = document.createElement('div');
                            attWrap.className = 'msg-attachments';
                            m.archivos.forEach(a => {
                                const att = document.createElement('div');
                                att.className = 'attachment';

                                if (a.tipo_general === 'image') {
                                    const img = document.createElement('img');
                                    img.className = 'preview';
                                    img.src = a.ruta;
                                    img.alt = a.nombre_original;
                                    att.appendChild(img);
                                } else if (a.tipo_general === 'audio') {
                                    const audio = document.createElement('audio');
                                    audio.controls = true;
                                    audio.src = a.ruta;
                                    att.appendChild(audio);
                                } else {
                                    const link = document.createElement('a');
                                    link.href = a.ruta;
                                    link.target = '_blank';
                                    link.textContent = a.nombre_original;
                                    att.appendChild(link);
                                }
                                attWrap.appendChild(att);
                            });
                            bubble.appendChild(attWrap);
                        }

                        wrapper.appendChild(bubble);
                        chatBody.appendChild(wrapper);

                        lastMessageId = m.id_mensaje;
                    });

                    scrollToBottom();
                })
                .catch(e => console.error('Error get_new:', e));
        }

        function enviarMensaje(file = null) {
            const input = document.getElementById('chatInput');
            const mensaje = input.value.trim();
            if (!mensaje && !file) return;

            const fd = new FormData();
            fd.append('action', 'send');
            fd.append('mensaje', mensaje);
            if (file) fd.append('file', file);

            fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(r => r.json())
                .then(resp => {
                    if (resp.success) {
                        input.value = '';
                        cargarNuevosMensajes();
                    } else {
                        alert(resp.message || 'Error al enviar mensaje');
                    }
                })
                .catch(err => { console.error('Error send:', err); alert('Error de conexión'); });
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // VOTING FUNCTIONALITY
        function mostrarMensaje(mensaje, tipo) {
            const mensajeDiv = document.createElement('div');
            mensajeDiv.className = `alert alert-${tipo}`;
            mensajeDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                animation: slideIn 0.3s ease-out;
                min-width: 300px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            `;
            
            if (tipo === 'success') {
                mensajeDiv.style.background = 'linear-gradient(135deg, #48bb78 0%, #38a169 100%)';
            } else if (tipo === 'error') {
                mensajeDiv.style.background = 'linear-gradient(135deg, #e53e3e 0%, #c53030 100%)';
            } else if (tipo === 'warning') {
                mensajeDiv.style.background = 'linear-gradient(135deg, #ed8936 0%, #dd6b20 100%)';
            } else {
                mensajeDiv.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            }
            
            mensajeDiv.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-${tipo === 'success' ? 'check' : (tipo === 'error' ? 'exclamation-triangle' : 'info')}-circle"></i>
                    <span>${mensaje}</span>
                </div>
            `;
            
            document.body.appendChild(mensajeDiv);
            
            setTimeout(() => {
                mensajeDiv.style.animation = 'slideIn 0.3s ease-out reverse';
                setTimeout(() => {
                    if (mensajeDiv.parentNode) {
                        mensajeDiv.parentNode.removeChild(mensajeDiv);
                    }
                }, 300);
            }, 5000);
        }

        // MODAL FUNCTIONS
        function abrirModalAnuncio() {
            document.getElementById('modalAnuncio').style.display = 'block';
        }

        function cerrarModalAnuncio() {
            document.getElementById('modalAnuncio').style.display = 'none';
        }

        // EVENT LISTENERS
        document.addEventListener('DOMContentLoaded', function() {
            // Chat events
            document.getElementById('btnSend').addEventListener('click', () => enviarMensaje());
            document.getElementById('chatInput').addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    enviarMensaje();
                }
            });

            // File attachment
            document.getElementById('btnAttach').addEventListener('click', () => {
                document.getElementById('fileInput').click();
            });
            document.getElementById('fileInput').addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    enviarMensaje(this.files[0]);
                }
            });

            // Audio recording
            let mediaRecorder = null;
            let chunks = [];
            const btnRecord = document.getElementById('btnRecord');
            btnRecord.addEventListener('click', async function() {
                if (mediaRecorder && mediaRecorder.state === 'recording') {
                    mediaRecorder.stop();
                    btnRecord.classList.remove('recording');
                    btnRecord.innerHTML = '<i class="fas fa-microphone"></i>';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    mediaRecorder = new MediaRecorder(stream);
                    chunks = [];
                    mediaRecorder.ondataavailable = e => chunks.push(e.data);
                    mediaRecorder.onstop = async () => {
                        const blob = new Blob(chunks, { type: 'audio/webm' });
                        const file = new File([blob], `audio_${Date.now()}.webm`, { type: blob.type });
                        enviarMensaje(file);
                        stream.getTracks().forEach(t => t.stop());
                    };
                    mediaRecorder.start();
                    btnRecord.classList.add('recording');
                    btnRecord.innerHTML = '<i class="fas fa-stop"></i>';
                } catch (err) {
                    console.error('No access to microphone', err);
                    alert('No se pudo acceder al micrófono.');
                }
            });

            
            // Initialize chat
            scrollToBottom();
        });

        // Poll for new messages
        setInterval(cargarNuevosMensajes, 2000);

        // FUNCIONES PARA VOTACIONES
function abrirModalVotacion() {
    document.getElementById('modalVotacion').style.display = 'block';
}

function cerrarModalVotacion() {
    document.getElementById('modalVotacion').style.display = 'none';
    // Limpiar el formulario
    document.getElementById('formCrearVotacion').reset();
    // Restaurar 2 opciones
    const container = document.getElementById('opciones-container');
    container.innerHTML = `
        <div class="opcion-input" style="display: flex; gap: 10px; margin-bottom: 10px;">
            <input type="text" name="opciones[]" class="form-control" placeholder="Opción 1" required>
            <button type="button" class="btn-danger" onclick="eliminarOpcion(this)" style="padding: 8px 12px;">×</button>
        </div>
        <div class="opcion-input" style="display: flex; gap: 10px; margin-bottom: 10px;">
            <input type="text" name="opciones[]" class="form-control" placeholder="Opción 2" required>
            <button type="button" class="btn-danger" onclick="eliminarOpcion(this)" style="padding: 8px 12px;">×</button>
        </div>
    `;
}

function agregarOpcion() {
    const container = document.getElementById('opciones-container');
    const count = container.children.length + 1;
    
    const div = document.createElement('div');
    div.className = 'opcion-input';
    div.style.cssText = 'display: flex; gap: 10px; margin-bottom: 10px;';
    
    div.innerHTML = `
        <input type="text" name="opciones[]" class="form-control" placeholder="Opción ${count}" required>
        <button type="button" class="btn-danger" onclick="eliminarOpcion(this)" style="padding: 8px 12px;">×</button>
    `;
    
    container.appendChild(div);
}

function eliminarOpcion(button) {
    const container = document.getElementById('opciones-container');
    if (container.children.length > 2) {
        button.parentElement.remove();
    } else {
        alert('Debe haber al menos 2 opciones');
    }
}

// Función para recargar solo las votaciones
function cargarVotaciones() {
    fetch('ajax_votaciones.php?action=get_votaciones')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('votaciones-container').innerHTML = data.html;
                // Re-inicializar los event listeners
                inicializarEventListenersVotaciones();
            }
        })
        .catch(e => console.error('Error cargando votaciones:', e));
}

function eliminarVotacion(votacionId) {
    if (!confirm('¿Estás seguro de eliminar esta votación?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('eliminar_votacion', '1');
    formData.append('votacion_id', votacionId);
    
    fetch('procesar_votacion.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            mostrarMensaje(data.message, 'success');
            // Recargar solo las votaciones
            cargarVotaciones();
        } else {
            mostrarMensaje(data.message, 'error');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        mostrarMensaje('Error de conexión', 'error');
    });
}

// Función para inicializar event listeners después de cargar votaciones
function inicializarEventListenersVotaciones() {
    // Manejar envío de votos por AJAX (solo residentes)
    document.querySelectorAll('.form-votacion').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('votar', '1');
            
            fetch('procesar_votacion.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    mostrarMensaje(data.message, 'success');
                    // Recargar solo las votaciones después de votar
                    cargarVotaciones();
                } else {
                    mostrarMensaje(data.message, 'error');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                mostrarMensaje('Error de conexión', 'error');
            });
        });
    });
}

// Manejar creación de votaciones por AJAX
document.addEventListener('DOMContentLoaded', function() {
    const formCrearVotacion = document.getElementById('formCrearVotacion');
    if (formCrearVotacion) {
        formCrearVotacion.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('procesar_votacion.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    mostrarMensaje(data.message, 'success');
                    cerrarModalVotacion();
                    // Recargar solo la sección de votaciones
                    cargarVotaciones();
                } else {
                    mostrarMensaje(data.message, 'error');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                mostrarMensaje('Error de conexión', 'error');
            });
        });
    }

    // Inicializar event listeners al cargar la página
    inicializarEventListenersVotaciones();
});

// Actualizar resultados en tiempo real cada 5 segundos
setInterval(function() {
    // Solo actualizar si hay votaciones
    if (document.querySelectorAll('.votacion-item').length > 0) {
        cargarVotaciones();
    }
}, 5000);

// FUNCIONES PARA CARGAR INCIDENTES EN COMUNICACIONINT.PHP
function cargarIncidentesEnComunicacionInt() {
    fetch('obtener_incidentes.php')
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('incidentes-container');
            const contador = document.getElementById('contador-incidentes');
            
            if (data.success && data.data.length > 0) {
                contador.textContent = `${data.total} incidente${data.total > 1 ? 's' : ''}`;
                
                container.innerHTML = data.data.map(incidente => {
                    // Determinar clase según prioridad
                    let clasePrioridad = '';
                    let textoPrioridad = 'Normal';
                    let colorPrioridad = '#3b82f6';
                    
                    if (incidente.prioridad === 'Alta' || incidente.prioridad === 'alta') {
                        clasePrioridad = 'urgente';
                        textoPrioridad = 'Alta';
                        colorPrioridad = '#e53e3e';
                    } else if (incidente.prioridad === 'Media' || incidente.prioridad === 'media') {
                        clasePrioridad = '';
                        textoPrioridad = 'Media';
                        colorPrioridad = '#ed8936';
                    }
                    
                    const fecha = new Date(incidente.fecha_reporte);
                    const fechaFormato = fecha.toLocaleDateString('es-ES', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric'
                    });
                    
                    // Determinar estado y badge
                    const estado = incidente.estado || 'PENDIENTE';
                    let badgeEstado = '';
                    let textoEstado = estado;
                    
                    if (estado === 'PENDIENTE') {
                        badgeEstado = 'badge-pendiente';
                    } else if (estado === 'EN PROGRESO') {
                        badgeEstado = 'badge-en_proceso';
                    } else if (estado === 'CERRADO') {
                        badgeEstado = 'badge-resuelto';
                    } else if (estado === 'ABIERTO') {
                        badgeEstado = 'badge-pendiente';
                    }
                    
                    return `
                        <div class="list-item ${clasePrioridad}" style="border-left-color: ${colorPrioridad};">
                            <div class="item-title">${escapeHtml(incidente.titulo)}</div>
                            <div class="item-meta">
                                <span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(incidente.ubicacion || 'Sin ubicación')}</span>
                                <span><i class="fas fa-calendar"></i> ${fechaFormato}</span>
                                <span style="color: ${colorPrioridad};">
                                    <i class="fas fa-${incidente.prioridad === 'Alta' ? 'exclamation-triangle' : 'info-circle'}"></i> 
                                    ${textoPrioridad}
                                </span>
                                <span class="${badgeEstado}">${textoEstado}</span>
                            </div>
                            <div class="item-content">
                                ${escapeHtml(incidente.descripcion.substring(0, 120))}${incidente.descripcion.length > 120 ? '...' : ''}
                            </div>
                            <div class="item-meta">
                                <span><i class="fas fa-user"></i> Reportado por: ${escapeHtml(incidente.nombre_reportero || 'Anónimo')}</span>
                                ${incidente.tecnico_asignado ? `<span><i class="fas fa-user-check"></i> Técnico: ${escapeHtml(incidente.tecnico_asignado)}</span>` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                contador.textContent = '0 incidentes';
                container.innerHTML = '<p style="text-align: center; color: #718096; padding: 20px;">No hay incidentes reportados</p>';
            }
        })
        .catch(error => {
            console.error('Error cargando incidentes:', error);
            document.getElementById('incidentes-container').innerHTML = '<p style="text-align: center; color: #e53e3e; padding: 20px;">Error al cargar incidentes</p>';
        });
}

// Cargar incidentes al iniciar la página
document.addEventListener('DOMContentLoaded', function() {
    cargarIncidentesEnComunicacionInt();
    // Actualizar incidentes cada 5 segundos
    setInterval(cargarIncidentesEnComunicacionInt, 5000);
});
// FUNCIONES PARA CARGAR INCIDENTES EN COMUNICACIONINT.PHP
function cargarIncidentesEnComunicacionInt() {
    fetch('obtener_incidentes.php')
        .then(r => {
            if (!r.ok) {
                throw new Error(`Error HTTP: ${r.status}`);
            }
            return r.json();
        })
        .then(data => {
            console.log('Datos recibidos:', data); // Para debug
            const container = document.getElementById('incidentes-container');
            const contador = document.getElementById('contador-incidentes');
            
            if (data.success && data.data && data.data.length > 0) {
                contador.textContent = `${data.total} incidente${data.total > 1 ? 's' : ''}`;
                
                container.innerHTML = data.data.map(incidente => {
                    // Determinar clase según prioridad
                    let clasePrioridad = '';
                    let textoPrioridad = 'Normal';
                    let colorPrioridad = '#3b82f6';
                    
                    const prioridad = incidente.prioridad || 'Media';
                    if (prioridad === 'Alta' || prioridad === 'alta') {
                        clasePrioridad = 'urgente';
                        textoPrioridad = 'Alta';
                        colorPrioridad = '#e53e3e';
                    } else if (prioridad === 'Media' || prioridad === 'media') {
                        clasePrioridad = '';
                        textoPrioridad = 'Media';
                        colorPrioridad = '#ed8936';
                    } else if (prioridad === 'Baja' || prioridad === 'baja') {
                        clasePrioridad = '';
                        textoPrioridad = 'Baja';
                        colorPrioridad = '#3b82f6';
                    }
                    
                    // Formatear fecha
                    let fechaFormato = 'Fecha no disponible';
                    if (incidente.fecha_reporte) {
                        const fecha = new Date(incidente.fecha_reporte);
                        if (!isNaN(fecha.getTime())) {
                            fechaFormato = fecha.toLocaleDateString('es-ES', {
                                day: '2-digit',
                                month: '2-digit',
                                year: 'numeric'
                            });
                        }
                    }
                    
                    // Determinar estado y badge
                    const estado = incidente.estado || 'PENDIENTE';
                    let badgeEstado = 'badge-pendiente';
                    let textoEstado = estado;
                    
                    if (estado === 'PENDIENTE' || estado === 'ABIERTO') {
                        badgeEstado = 'badge-pendiente';
                    } else if (estado === 'EN PROGRESO') {
                        badgeEstado = 'badge-en_proceso';
                    } else if (estado === 'CERRADO' || estado === 'RESUELTO') {
                        badgeEstado = 'badge-resuelto';
                    }
                    
                    // Descripción segura
                    const descripcion = incidente.descripcion || 'Sin descripción';
                    const descripcionCorta = descripcion.length > 120 ? 
                        descripcion.substring(0, 120) + '...' : descripcion;
                    
                    return `
                        <div class="list-item ${clasePrioridad}" style="border-left-color: ${colorPrioridad};">
                            <div class="item-title">${escapeHtml(incidente.titulo || 'Sin título')}</div>
                            <div class="item-meta">
                                <span><i class="fas fa-tag"></i> ${escapeHtml(incidente.tipo || 'Sin tipo')}</span>
                                <span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(incidente.ubicacion || 'Sin ubicación')}</span>
                                <span><i class="fas fa-calendar"></i> ${fechaFormato}</span>
                                <span style="color: ${colorPrioridad};">
                                    <i class="fas fa-${prioridad === 'Alta' ? 'exclamation-triangle' : 'info-circle'}"></i> 
                                    ${textoPrioridad}
                                </span>
                                <span class="${badgeEstado}">${textoEstado}</span>
                            </div>
                            <div class="item-content">
                                ${escapeHtml(descripcionCorta)}
                            </div>
                            <div class="item-meta">
                                ${incidente.contacto ? `<span><i class="fas fa-phone"></i> Contacto: ${escapeHtml(incidente.contacto)}</span>` : ''}
                                ${incidente.tecnico_asignado ? `<span><i class="fas fa-user-check"></i> Técnico: ${escapeHtml(incidente.tecnico_asignado)}</span>` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                contador.textContent = '0 incidentes';
                container.innerHTML = '<p style="text-align: center; color: #718096; padding: 20px;">No hay incidentes reportados</p>';
            }
        })
        .catch(error => {
            console.error('Error cargando incidentes:', error);
            const container = document.getElementById('incidentes-container');
            const contador = document.getElementById('contador-incidentes');
            
            contador.textContent = '0 incidentes';
            container.innerHTML = `
                <div style="text-align: center; color: #e53e3e; padding: 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 24px; margin-bottom: 10px;"></i>
                    <p>Error al cargar incidentes</p>
                    <small style="color: #718096;">${error.message}</small>
                </div>
            `;
        });
}

// Cargar incidentes al iniciar la página
document.addEventListener('DOMContentLoaded', function() {
    cargarIncidentesEnComunicacionInt();
    // Actualizar incidentes cada 5 segundos
    setInterval(cargarIncidentesEnComunicacionInt, 5000);
});


//MENU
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
        </script>
    </main>
</div>
<?php include("agente.php"); ?>
</body>
</html>