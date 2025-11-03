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
$usuario_rol = $_SESSION["usuario_rol"] ?? 2; // Asumimos 2 para residente

// Obtener nombre del usuario para mostrar
$query_usuario = "SELECT nombre FROM bdnexus.usuario WHERE id_usuario = $1";
$result_usuario = pg_query_params($conn, $query_usuario, [$usuario_id]);
$usuario_data = pg_fetch_assoc($result_usuario);
$usuario_nombre = $usuario_data["nombre"] ?? "Usuario";
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Presentación - NEXUS</title>
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ------------------------------------- */
/* ESTILOS GLOBALES UNIFICADOS */
/* ------------------------------------- */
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

/* ====== CONTENIDO PRINCIPAL ====== */
.admin-wrapper {
    display: flex;
    width: 100%;
}

.content {
    flex: 1;
    padding: 0;
    margin-left: 260px;
    width: calc(100% - 260px);
    min-height: 100vh;
    background: #ffffff;
}

.top-bar {
    background-color: #fff;
    border-bottom: 1px solid #e0e0e0;
    padding: 20px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.search-bar {
    width: 400px;
    padding: 10px 20px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    color: #333;
    font-size: 14px;
    transition: border 0.3s;
}

.search-bar:focus {
    outline: none;
    border-color: #003247;
}

.search-bar::placeholder {
    color: #999;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-info img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #003247;
}

.user-info span {
    color: #333;
    font-weight: 600;
    font-size: 15px;
}

/* ====== EL RESTO DE TUS ESTILOS EXISTENTES SE MANTIENEN ====== */

/* ------------------------------------- */
/* 1. BANNER PRINCIPAL CON IMAGEN */
/* ------------------------------------- */
.main-banner {
  background-color: #e8e8e8;
  display: flex;
  justify-content: space-between;
  height: 400px;
  position: relative;
  overflow: hidden;
}

.banner-content {
  background: rgba(0, 0, 0, 0.75);
  width: 350px;
  padding: 50px 40px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  position: relative;
  z-index: 2;
}

.banner-content h1 {
  color: #fff;
  font-size: 32px;
  margin-bottom: 15px;
  font-weight: 300;
  text-transform: uppercase;
  letter-spacing: 1px;
  line-height: 1.2;
}

.banner-content p {
  color: #e0e0e0;
  font-size: 14px;
  line-height: 1.8;
  margin-bottom: 25px;
}

.banner-image-placeholder {
  flex-grow: 1;
  background: url('https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200&h=400&fit=crop') no-repeat center center;
  background-size: cover;
  position: relative;
}

.more-info-btn {
  background-color: #003247;
  color: #fff;
  padding: 12px 25px;
  text-decoration: none;
  text-align: center;
  font-weight: 600;
  display: inline-block;
  border-radius: 0;
  transition: all 0.3s;
  text-transform: uppercase;
  font-size: 13px;
  letter-spacing: 0.5px;
  border: none;
}

.more-info-btn:hover {
  background-color: #00547a;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 50, 71, 0.3);
}

/* ------------------------------------- */
/* 2. TÍTULO DE SECCIÓN */
/* ------------------------------------- */
.section-heading {
  text-align: center;
  padding: 50px 40px 30px;
  font-size: 28px;
  font-weight: 300;
  text-transform: uppercase;
  color: #333;
  letter-spacing: 3px;
  background-color: #fff;
}

/* ------------------------------------- */
/* 3. TARJETAS ESTILO BENNET (4 BLOQUES) */
/* ------------------------------------- */
.apartment-styles {
  padding: 0 40px 50px;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 30px;
  background-color: #fff;
}

.style-card {
  background-color: #fff;
  border: none;
  overflow: hidden;
  transition: all 0.4s ease;
  box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

.style-card:hover {
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
  transform: translateY(-8px);
}

.style-card-image {
  width: 100%;
  height: 200px;
  background: #555;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  position: relative;
  overflow: hidden;
}

.style-card-image i {
  font-size: 60px;
  opacity: 0.9;
}

.style-card h4 {
  color: #fff;
  padding: 15px 20px;
  margin: 0;
  text-align: center;
  font-size: 16px;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.style-card:nth-child(1) h4 {
  background-color: #003247;
}

.style-card:nth-child(2) h4 {
  background-color: #004d66;
}

.style-card:nth-child(3) h4 {
  background-color: #003d52;
}

.style-card:nth-child(4) h4 {
  background-color: #002633;
}

.style-card .detail {
  padding: 25px 20px;
  text-align: center;
  background-color: #fafafa;
  border-top: 3px solid #003247;
}

.style-card:nth-child(2) .detail {
  border-top-color: #004d66;
}

.style-card:nth-child(3) .detail {
  border-top-color: #003d52;
}

.style-card:nth-child(4) .detail {
  border-top-color: #002633;
}

.style-card .detail p {
  color: #666;
  font-size: 13px;
  margin-bottom: 18px;
  line-height: 1.6;
}

.style-card .detail a {
  background-color: #333;
  color: #fff;
  padding: 10px 25px;
  text-decoration: none;
  font-size: 12px;
  display: inline-block;
  transition: all 0.3s;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.style-card:nth-child(1) .detail a {
  background-color: #003247;
}

.style-card:nth-child(1) .detail a:hover {
  background-color: #00547a;
}

.style-card:nth-child(2) .detail a {
  background-color: #004d66;
}

.style-card:nth-child(2) .detail a:hover {
  background-color: #006b8f;
}

.style-card:nth-child(3) .detail a {
  background-color: #003d52;
}

.style-card:nth-child(3) .detail a:hover {
  background-color: #005a7a;
}

.style-card:nth-child(4) .detail a {
  background-color: #002633;
}

.style-card:nth-child(4) .detail a:hover {
  background-color: #003d52;
}

/* ------------------------------------- */
/* 4. SECCIÓN INFERIOR */
/* ------------------------------------- */
.bottom-section {
  display: flex;
  padding: 50px 40px;
  gap: 40px;
  background-color: #f9f9f9;
}

.welcome-block {
  flex: 2;
}

.welcome-block h2 {
  color: #222;
  font-size: 26px;
  font-weight: 300;
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.welcome-block h3 {
  color: #666;
  font-size: 16px;
  font-weight: 400;
  margin-bottom: 25px;
  font-style: italic;
}

.welcome-block p {
  color: #555;
  line-height: 1.8;
  margin-bottom: 25px;
  font-size: 14px;
}

.welcome-image-text {
  display: flex;
  gap: 25px;
  margin-top: 30px;
  background: #fff;
  padding: 30px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.welcome-image-placeholder {
  width: 160px;
  height: 160px;
  background: url('https://images.unsplash.com/photo-1560250097-0b93528c311a?w=160&h=160&fit=crop') no-repeat center center;
  background-size: cover;
  flex-shrink: 0;
}

.welcome-image-text > div {
  flex: 1;
}

.welcome-image-text h4 {
  font-size: 18px;
  color: #333;
  margin-bottom: 10px;
  font-weight: 400;
}

.welcome-image-text p {
  font-size: 14px;
  color: #666;
  line-height: 1.6;
  margin-bottom: 15px;
}

.welcome-image-text .more-info-btn {
  background-color: #333;
  padding: 10px 20px;
  font-size: 12px;
}

.welcome-image-text .more-info-btn:hover {
  background-color: #000;
}

.news-block {
  flex: 1;
  background-color: #fff;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.news-block h3 {
  background-color: #003247;
  color: #fff;
  padding: 15px 20px;
  margin: 0;
  font-size: 16px;
  text-align: center;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 1px;
}

.news-tabs {
  display: flex;
  background-color: #f5f5f5;
  border-bottom: 1px solid #ddd;
}

.news-tab {
  flex: 1;
  padding: 12px;
  text-align: center;
  background-color: #e8e8e8;
  border: none;
  color: #666;
  font-size: 12px;
  text-transform: uppercase;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.news-tab.active {
  background-color: #fff;
  color: #003247;
}

.news-item {
  padding: 20px;
  border-bottom: 1px solid #f0f0f0;
  display: flex;
  gap: 15px;
}

.news-item:last-child {
  border-bottom: none;
}

.news-item-image {
  width: 80px;
  height: 60px;
  background: #ddd;
  flex-shrink: 0;
}

.news-item-content {
  flex: 1;
}

.news-item small {
  display: block;
  font-size: 11px;
  color: #999;
  margin-bottom: 5px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.news-item h4 {
  font-size: 14px;
  color: #333;
  margin-bottom: 5px;
  font-weight: 600;
}

.news-item p {
  font-size: 12px;
  color: #666;
  line-height: 1.5;
  margin: 0;
}

.news-item a {
  color: #003247;
  text-decoration: none;
  font-weight: 600;
}

.news-item a:hover {
  color: #00547a;
  text-decoration: underline;
}

.news-block .more-info-btn {
  width: 100%;
  background-color: #003247;
  margin: 20px 0 0;
  border-radius: 0;
  padding: 15px;
}

.news-block .more-info-btn:hover {
  background-color: #00547a;
}

/* ------------------------------------- */
/* SECCIÓN PILARES - ESTILO CIRCULAR */
/* ------------------------------------- */
.core-values {
  background-color: #fff;
  padding: 60px 40px 80px;
  text-align: center;
}

.values-container {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 40px;
  justify-content: center;
  align-items: center;
  margin-top: 40px;
}

.value-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  transition: transform 0.4s ease;
  animation: floatAnimation 6s ease-in-out infinite;
}

.value-card:hover {
  transform: translateY(-8px);
}

.circle {
  width: 180px;
  height: 180px;
  border-radius: 50%;
  background-size: cover;
  background-position: center;
  position: relative;
  overflow: hidden;
  box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
  transition: all 0.5s ease;
}

.circle::before {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0,50,71,0.1), rgba(0,50,71,0.6));
  opacity: 0;
  transition: opacity 0.5s ease;
}

.circle:hover::before {
  opacity: 1;
}

.overlay {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 48px;
  background: rgba(0, 50, 71, 0.4);
  opacity: 0;
  transition: opacity 0.5s ease, transform 0.5s ease;
}

.circle:hover .overlay {
  opacity: 1;
  transform: scale(1.1);
}

.value-card h4 {
  margin-top: 20px;
  font-size: 18px;
  color: #003247;
  text-transform: uppercase;
  font-weight: 700;
  letter-spacing: 0.5px;
}

.value-card p {
  font-size: 14px;
  color: #555;
  margin: 12px 0 20px;
  line-height: 1.6;
  padding: 0 10px;
}

.value-btn {
  background-color: #003247;
  color: #fff;
  padding: 10px 25px;
  text-decoration: none;
  font-size: 12px;
  text-transform: uppercase;
  border-radius: 25px;
  transition: all 0.3s ease;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.value-btn:hover {
  background-color: #00547a;
  box-shadow: 0 4px 10px rgba(0, 50, 71, 0.3);
}

/* Animación flotante suave */
@keyframes floatAnimation {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

/* ====== ESTILOS RESPONSIVOS ====== */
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
  
  .content {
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
  
  .values-container {
      grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .sidebar {
      width: 100%;
      height: auto;
      position: relative;
      border-radius: 0;
  }
  
  .content {
      margin-left: 0;
      width: 100%;
      padding: 0;
  }
  
  .admin-wrapper {
      flex-direction: column;
  }
  
  .search-bar {
      width: 200px;
  }
  
  .main-banner {
      flex-direction: column;
      height: auto;
  }
  
  .banner-content {
      width: 100%;
  }
  
  .apartment-styles {
      grid-template-columns: 1fr;
      gap: 20px;
  }
  
  .bottom-section {
      flex-direction: column;
  }
  
  .values-container {
      grid-template-columns: 1fr;
  }
  
  .circle {
      width: 160px;
      height: 160px;
  }
}

@media (max-width: 600px) {
  .values-container {
      grid-template-columns: 1fr;
  }
  .circle {
      width: 140px;
      height: 140px;
  }
}

</style>
</head>
<body>
<div class="admin-wrapper">

  <!-- ====== SIDEBAR DINÁMICO ====== -->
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
                <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <?php else: ?>
                <!-- MENÚ PARA RESIDENTE -->
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
                <li><a href="pagos.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
                <li><a href="areas_comunes.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
                <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <?php endif; ?>
        </ul>
    </div>
    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
  </aside>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="content">
    <div class="top-bar">
      <input class="search-bar" type="text" placeholder="Explora NEXUS...">
      <div class="user-info">
        <img src="https://cdn-icons-png.flaticon.com/512/4140/4140048.png" alt="avatar">
        <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
      </div>
    </div>
    
    <!-- BANNER PRINCIPAL -->
    <div class="main-banner">
      <div class="banner-content">
        <h1>Bienvenido a NEXUS</h1>
        <p>Una plataforma creada para conectar a las comunidades residenciales con eficiencia, tecnología y confianza.</p>
        <a href="#" class="more-info-btn">DESCUBRIR MÁS</a>
      </div>
      <!-- Cambia esta imagen por la de tu sistema -->
      <div class="banner-image-placeholder" style="background-image: url('https://img.freepik.com/foto-gratis/toma-aerea-hotel-aria-vegas_181624-42881.jpg?semt=ais_hybrid&w=740&q=80');"></div>
    </div>
    <!-- SECCIÓN PILARES (CÍRCULOS ANIMADOS) -->
<section class="core-values">
  <h3 class="section-heading">Nuestros Pilares</h3>
  <div class="values-container">
    
    <div class="value-card">
      <div class="circle" style="background-image: url('https://png.pngtree.com/png-clipart/20230927/original/pngtree-digital-data-protection-illustration-with-cyber-security-cartoon-character-cloud-computing-png-image_13146710.png');">
        <div class="overlay">
          <i class="fas fa-shield-alt"></i>
        </div>
      </div>
      <h4>Confiabilidad</h4>
      <p>Transparencia y seguridad en cada gestión. Tu comunidad está protegida con NEXUS.</p>
      <a href="#" class="value-btn">Ver más</a>
    </div>

    <div class="value-card">
      <div class="circle" style="background-image: url('https://www.atriumformacion.com/wp-content/uploads/2023/02/innovacion.png');">
        <div class="overlay">
          <i class="fas fa-rocket"></i>
        </div>
      </div>
      <h4>Innovación</h4>
      <p>Transformamos la gestión tradicional en una experiencia digital moderna y eficiente.</p>
      <a href="#" class="value-btn">Ver más</a>
    </div>

    <div class="value-card">
      <div class="circle" style="background-image: url('https://www.fynkus.es/wp-content/uploads/2020/12/Ilustracion_fynkus3-1.png');">
        <div class="overlay">
          <i class="fas fa-people-group"></i>
        </div>
      </div>
      <h4>Comunidad</h4>
      <p>Fomentamos la conexión y el respeto mutuo entre vecinos con herramientas colaborativas.</p>
      <a href="#" class="value-btn">Ver más</a>
    </div>

    <div class="value-card">
      <div class="circle" style="background-image: url('data:image/jpeg;base64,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');">
        <div class="overlay">
          <i class="fas fa-bolt"></i>
        </div>
      </div>
      <h4>Eficiencia</h4>
      <p>Optimizamos los procesos para ahorrar tiempo, recursos y energía en tu comunidad.</p>
      <a href="#" class="value-btn">Ver más</a>
    </div>

  </div>
</section>

    <!-- SECCIÓN INFERIOR -->
    <div class="bottom-section">
      <div class="welcome-block">
        <h2>Nuestro Compromiso</h2>
        <h3>Más que un sistema, una experiencia</h3>
        <p>NEXUS nace con la misión de ofrecer una gestión integral para condominios, residencias y comunidades.  
        Nos enfocamos en brindar un entorno digital confiable, adaptable y centrado en las personas.</p>
        <p>Creemos que la tecnología puede mejorar la convivencia, la organización y la comunicación en cada comunidad.</p>
        
        <div class="welcome-image-text">
          <div class="welcome-image-placeholder" style="background-image: url('https://st.depositphotos.com/1594308/2118/i/450/depositphotos_21186915-stock-photo-business-partners-discussing-documents.jpg'); background-size: cover;"></div>
          <div>
            <h4>Visión & Valores</h4>
            <p>Ser el aliado tecnológico preferido de las comunidades residenciales, impulsando la eficiencia y la armonía a través de soluciones inteligentes.</p>
            <a href="#" class="more-info-btn">CONOCER MÁS</a>
          </div>
        </div>
      </div>
      
      <div class="news-block">
        <h3>Actualidad NEXUS</h3>
        
        <div class="news-tabs">
          <button class="news-tab active">Noticias</button>
          <button class="news-tab">Eventos</button>
          <button class="news-tab">Destacados</button>
        </div>
        
        <div class="news-item">
          <div class="news-item-image" style="background-image: url('https://cdn-icons-png.flaticon.com/128/6810/6810461.png'); background-size: cover;"></div>
          <div class="news-item-content">
            <small>Octubre 2025</small>
            <h4>Nuevo Panel Inteligente</h4>
            <p>Descubre las nuevas funciones interactivas y diseño optimizado de la plataforma.</p>
          </div>
        </div>
        
        <div class="news-item">
          <div class="news-item-image" style="background-image: url('https://cdn-icons-png.flaticon.com/128/1646/1646613.png'); background-size: cover;"></div>
          <div class="news-item-content">
            <small>Septiembre 2025</small>
            <h4>Jornada de Innovación</h4>
            <p>Evento con administradores y residentes sobre el futuro digital de las comunidades.</p>
          </div>
        </div>
        
        <div class="news-item">
          <div class="news-item-image" style="background-image: url('https://cdn-icons-png.flaticon.com/128/5596/5596842.png'); background-size: cover;"></div>
          <div class="news-item-content">
            <small>Agosto 2025</small>
            <h4>Reconocimiento Nacional</h4>
            <p>NEXUS fue galardonado por su compromiso con la gestión responsable y sostenible.</p>
          </div>
        </div>
        
        <a href="#" class="more-info-btn">
          <i class="fas fa-arrow-right"></i> MÁS NOVEDADES
        </a>
      </div>
    </div>
  </main>
</div>
<script>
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
<?php include("agente.php"); ?>
</body>
</html>