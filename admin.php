<?php
// dashboard.php (con sidebar integrado)
session_start();
require_once "config.php";

// Verificación de sesión
if (!isset($_SESSION["usuario_id"])) {
  header("Location: iniciosesion.php");
  exit();
}

// Datos de usuario visibles
$usuario_id = $_SESSION["usuario_id"];
$qUser = "SELECT nombre FROM bdnexus.usuario WHERE id_usuario = $1";
$rUser = pg_query_params($conn, $qUser, [$usuario_id]);
$rowUser = $rUser ? pg_fetch_assoc($rUser) : null;
$usuario_nombre = $rowUser["nombre"] ?? ($_SESSION["usuario_nombre"] ?? "Administrador");

// ====== KPIs (placeholder; conecta a tu BD si quieres) ======
$ingresos     = 25000.00;
$gastos       = 18500.00;
$morosidadPct = 8;
$trendIngresos   = "+12%";
$trendGastos     = "-5%";
$trendMorosidad  = "Estable";

// Ejemplo para traer ingresos reales:
// $q = "SELECT COALESCE(SUM(monto),0) AS total FROM bdnexus.pago WHERE LOWER(estado)=LOWER('Pagado')";
// $r = pg_query($conn, $q);
// if ($r && pg_num_rows($r)>0) $ingresos = (float)pg_fetch_result($r,0,'total');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard - BDNEXUS</title>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root{
      --sidebar-bg: #1e2f3f;
      --sidebar-hover: #22364b;
      --sidebar-accent: #f3b23d;
      --sidebar-light: #ffffff;
      --sidebar-text: #cfd8e3;
      --bg-grad-1:#eef2ff;
      --bg-grad-2:#e0e7ff;
      --ink-1:#0f172a;
      --ink-2:#334155;
      --ink-3:#64748b;
      --card:#ffffff;
      --border:#e5e7eb;
      --muted:#f8fafc;
      --primary:#2563eb;
      --primary-600:#1d4ed8;
      --primary-200:#bfdbfe;
      --shadow:0 4px 12px rgba(15,23,42,.08);
    }
    
    *{
      margin:0; 
      padding:0; 
      box-sizing:border-box;
      font-family:"Segoe UI", sans-serif;
    }
    
    body{
      display: flex;
      background: #f6f8fa;
      min-height: 100vh;
    }

    /* ====== LAYOUT CON SIDEBAR ====== */
    .admin-wrapper{
      display:flex; 
      width: 100%;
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
    .content {
      flex: 1;
      padding: 28px;
      margin-left: 260px;
      width: calc(100% - 260px);
      min-height: 100vh;
      background: linear-gradient(135deg,var(--bg-grad-1),var(--bg-grad-2));
    }

    /* ====== TOP BAR ====== */
    .top-bar{
      display:flex; 
      justify-content:space-between; 
      align-items:center; 
      margin-bottom:20px;
      padding: 20px;
      background: #fff;
      border-radius: 16px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
    }
    
    .top-search{
      display:flex; 
      align-items:center; 
      background:var(--muted); 
      border:1px solid var(--border); 
      border-radius:12px; 
      overflow:hidden;
    }
    
    .top-search input{ 
      border:none; 
      outline:none; 
      background:transparent; 
      padding:.6rem 1rem; 
      width:260px; 
      color:var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }
    
    .top-search button{ 
      border:none; 
      background: var(--primary); 
      color:#fff; 
      padding:.6rem 1rem; 
      cursor:pointer;
      transition: background 0.3s;
    }
    
    .top-search button:hover{ 
      background: var(--primary-600);
    }
    
    .user-info{
      display:flex; 
      align-items:center; 
      gap:10px;
    }
    
    .user-info img{ 
      width:40px; 
      height:40px; 
      border-radius:50%;
      border: 2px solid var(--border);
    }

    /* ====== TITULO Y HEADER ====== */
    .dashboard-title{ 
      text-align:center; 
      font-size:2rem; 
      margin:0 0 16px; 
      font-weight:700;
      color: var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }
    
    .dashboard-header{
      display:flex; 
      justify-content:space-between; 
      align-items:center;
      background:#ffffff; 
      border:1px solid var(--border); 
      border-radius:16px; 
      padding:1rem 1.5rem; 
      margin:0 0 22px; 
      box-shadow:var(--shadow);
    }
    
    .admin-info{
      display:flex; 
      align-items:center; 
      gap:12px;
    }
    
    .admin-avatar{
      width:56px; 
      height:56px; 
      border-radius:50%; 
      border:3px solid var(--primary);
    }
    
    .admin-info h2{
      margin:0; 
      font-size:1.05rem; 
      color:var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }
    
    .admin-info span{
      color:var(--primary);
    }
    
    .role{
      margin:.15rem 0 0; 
      font-size:.9rem; 
      color:var(--ink-3);
      font-family: 'Montserrat', sans-serif;
    }

    /* ====== KPI CARDS ====== */
    .dashboard-stats{
      display:grid; 
      grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); 
      gap:1.25rem; 
      margin:0 0 22px;
    }
    
    .card{
      background:var(--card); 
      border:1px solid var(--border); 
      border-radius:16px; 
      padding:1.1rem; 
      text-align:center; 
      box-shadow:var(--shadow);
      transition:transform .18s ease;
      font-family: 'Montserrat', sans-serif;
    }
    
    .card:hover{ 
      transform:translateY(-4px);
    }
    
    .card h3{ 
      margin:0 0 .35rem; 
      font-weight:600; 
      color:var(--ink-2);
      font-family: 'Montserrat', sans-serif;
    }
    
    .value{ 
      font-size:1.7rem; 
      font-weight:700; 
      margin:.25rem 0; 
      color:var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }
    
    .change{ 
      font-size:.9rem; 
      font-weight:700;
      font-family: 'Montserrat', sans-serif;
    }
    
    .change.positive{ 
      color:#16a34a;
    }
    
    .change.negative{ 
      color:#b91c1c;
    }
    
    .change.neutral{ 
      color:var(--ink-3);
    }

    /* ====== FILTROS Y GRAFICOS ====== */
    .filters{
      display:flex; 
      flex-wrap:wrap; 
      justify-content:center; 
      gap:12px; 
      margin:0 0 22px;
    }
    
    .filters label{
      font-weight:600; 
      color:var(--ink-2);
      font-family: 'Montserrat', sans-serif;
    }
    
    .filters input,
    .filters select{
      padding:.55rem .75rem; 
      border-radius:10px; 
      border:1px solid var(--primary-200);
      background:#fff; 
      color:var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }
    
    .filters button{
      background:var(--primary); 
      color:#fff; 
      border:none; 
      border-radius:10px; 
      padding:.6rem 1.15rem; 
      cursor:pointer; 
      font-weight:700;
      font-family: 'Montserrat', sans-serif;
      transition: background 0.3s;
    }
    
    .filters button:hover{ 
      background:var(--primary-600);
    }

    .charts{ 
      display:grid; 
      grid-template-columns:repeat(auto-fit,minmax(340px,1fr)); 
      gap:1.25rem; 
    }
    
    .chart-card{ 
      background:var(--card); 
      border:1px solid var(--border); 
      border-radius:16px; 
      padding:1.1rem; 
      box-shadow:var(--shadow);
      font-family: 'Montserrat', sans-serif;
    }
    
    .chart-card h3{ 
      text-align:center; 
      margin:0 0 1rem; 
      color:var(--ink-1);
      font-family: 'Montserrat', sans-serif;
    }

    /* === RF2: modal embebido === */
    .btn-usuarios{
      background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
      color:#fff;
      border:none;
      border-radius:10px;
      padding:.7rem 1rem;
      font-weight:700;
      cursor:pointer;
      font-family: 'Montserrat', sans-serif;
      transition: opacity 0.3s;
    }
    
    .btn-usuarios:hover{
      opacity:.95;
    }
    
    .modal-usuarios{
      position:fixed; 
      inset:0; 
      background:rgba(0,0,0,.45);
      display:none; 
      align-items:center; 
      justify-content:center; 
      z-index:9999;
    }
    
    .modal-usuarios.open{ 
      display:flex;
    }
    
    .modal-card-usuarios{
      width:min(1200px,95vw); 
      height:min(90vh,1000px);
      background:#fff; 
      border-radius:16px; 
      box-shadow:0 20px 60px rgba(0,0,0,.25);
      display:flex; 
      flex-direction:column; 
      overflow:hidden;
    }
    
    .modal-head{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      padding:10px 14px;
      border-bottom:1px solid #e5e7eb;
      background:#f8fafc;
    }
    
    .modal-head h3{
      margin:0;
      font-size:16px;
      font-family: 'Montserrat', sans-serif;
    }
    
    .modal-body{
      flex:1;
      display:flex;
    }
    
    .modal-body iframe{
      width:100%;
      height:100%;
      border:0;
      background:#fff;
    }
    
    .modal-close{
      border:1px solid #e5e7eb;
      background:#fff;
      color:#374151;
      border-radius:8px;
      padding:8px 12px;
      cursor:pointer;
      font-family: 'Montserrat', sans-serif;
    }
    
    .modal-close:hover{
      background:#f3f4f6;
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
        padding: 20px;
      }
      
      .admin-wrapper {
        flex-direction: column;
      }
      
      .top-bar {
        flex-direction: column;
        gap: 15px;
      }
      
      .top-search input {
        width: 100%;
      }
      
      .dashboard-stats {
        grid-template-columns: 1fr;
      }
      
      .charts {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="admin-wrapper">

    <!-- ====== SIDEBAR CON EL NUEVO DISEÑO ====== -->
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
          <li><a href="gestion_financiera.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
          <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
          <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
          <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
          <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
        </ul>
      </div>
      <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </aside>

    <!-- ====== CONTENIDO ====== -->
    <main class="content">
      <div class="top-bar">
        <form class="top-search" onsubmit="event.preventDefault()">
          <input type="text" placeholder="Buscar...">
          <button title="Buscar"><i class="fas fa-search"></i></button>
        </form>
        <div class="user-info">
          <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar">
          <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
        </div>
      </div>

      <h1 class="dashboard-title">Panel Administrativo</h1>

      <header class="dashboard-header">
        <?php if (isset($_SESSION["usuario_rol"]) && (int)$_SESSION["usuario_rol"] === 1): ?>
  <button id="btnUsuariosDash" class="btn-usuarios" type="button" title="Gestionar usuarios">
    <i class="fas fa-users-cog"></i> Usuarios y roles
  </button>
<?php endif; ?>
        <div class="admin-info">
          <img src="https://images.squarespace-cdn.com/content/v1/58e167a8414fb5c0b2b8c13e/1503561540900-K0FXVM3QNP4843AJGQCD/Circle+Profile.jpg" alt="Admin" class="admin-avatar">
          
          <div>
            <h2>Bienvenido, <span><?php echo htmlspecialchars($usuario_nombre); ?></span></h2>
            <p class="role">Panel de Control General</p>
          </div>
        </div>
        <form class="top-search" onsubmit="event.preventDefault()">
          <input type="text" id="searchInput" placeholder="Buscar datos...">
          <button id="searchBtn" title="Buscar"><i class="fas fa-search"></i></button>
        </form>
      </header>

      <!-- KPIs -->
      <section class="dashboard-stats">
  <div class="card">
    <h3>Ingresos (mes)</h3>
    <p class="value" id="kpi-ingresos">Bs. 0,00</p>
    <p class="change positive">en tiempo real</p>
  </div>
  <div class="card">
    <h3>Pagos pendientes</h3>
    <p class="value" id="kpi-pendientes">0</p>
    <p class="change neutral">actualizado</p>
  </div>
  <div class="card">
    <h3>Reservas pendientes</h3>
    <p class="value" id="kpi-reservas">0</p>
    <p class="change neutral">actualizado</p>
  </div>
  <div class="card">
    <h3>Incidencias abiertas</h3>
    <p class="value" id="kpi-incidencias">0</p>
    <p class="change neutral">actualizado</p>
  </div>
  <div class="card">
    <h3>Accesos hoy</h3>
    <p class="value" id="kpi-accesos">0</p>
    <p class="change neutral">actualizado</p>
  </div>
</section>


      <!-- FILTROS -->
      <section class="filters">
        <label for="fecha">📅 Fecha:</label>
        <input type="month" id="fecha" value="<?php echo date('Y-m'); ?>">
        <label for="estado">🏷 Estado:</label>
        <select id="estado">
          <option value="todos">Todos</option>
          <option value="pagados">Pagados</option>
          <option value="pendientes">Pendientes</option>
        </select>
        <button id="export-pdf" type="button">Exportar PDF</button>
        <button id="export-excel" type="button">Exportar Excel</button>
      </section>

      <!-- GRAFICOS -->
      <section class="charts">
        <div class="chart-card">
          <h3>Tendencia de Ingresos</h3>
          <canvas id="chartIngresos"></canvas>
        </div>
        <div class="chart-card">
          <h3>Distribución de Gastos</h3>
          <canvas id="chartGastos"></canvas>
        </div>
      </section>
    </main>
  </div>
<div id="modalUsuariosDash" class="modal-usuarios" aria-hidden="true">
  <div class="modal-card-usuarios" role="dialog" aria-modal="true" aria-label="Gestión de usuarios">
    <div class="modal-head">
      <h3><i class="fas fa-users"></i> Gestión de Usuarios y Roles</h3>
      <div style="display:flex; gap:8px">
        <button id="btnRecargarEmbed" class="modal-close" title="Recargar"><i class="fas fa-rotate-right"></i></button>
        <button id="btnCerrarUsuarios" class="modal-close" title="Cerrar"><i class="fas fa-times"></i> Cerrar</button>
      </div>
    </div>
    <div class="modal-body">
      <iframe id="iframeUsuarios" src="gestion_usuarios.php" referrerpolicy="no-referrer"></iframe>
    </div>
  </div>
</div>

  <script>
  let chartIngresos, chartGastos;

  async function cargarMetrikas() {
    try {
      const res = await fetch('api_dashboard_metrics.php', { cache:'no-store' });
      if (!res.ok) throw new Error('Error ' + res.status);
      const data = await res.json();

      // === KPIs ===
      document.getElementById('kpi-ingresos')    .textContent = 'Bs. ' + (data.kpis.ingresos_mes || 0).toLocaleString('es-BO',{minimumFractionDigits:2});
      document.getElementById('kpi-pendientes')  .textContent = data.kpis.pagos_pendientes ?? 0;
      document.getElementById('kpi-reservas')    .textContent = data.kpis.reservas_pendientes ?? 0;
      document.getElementById('kpi-incidencias') .textContent = data.kpis.incidencias_abiertas ?? 0;
      document.getElementById('kpi-accesos')     .textContent = data.kpis.accesos_hoy ?? 0;

      // === Gráfico Ingresos (línea) vs Consumos (barra) 12 meses ===
      const ctx1 = document.getElementById("chartIngresos")?.getContext("2d");
      if (ctx1) {
        if (chartIngresos) chartIngresos.destroy();
        const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim();
        chartIngresos = new Chart(ctx1, {
          type: "line",
          data: {
            labels: data.series.labelsYM || [],
            datasets: [{
              label: "Ingresos (Bs.)",
              data: data.series.ingresos_mensuales || [],
              borderColor: primary,
              backgroundColor: "rgba(37,99,235,.10)",
              tension:.35, fill:true, pointRadius:3
            },{
              type: "bar",
              label: "Consumos (Bs.)",
              data: data.series.consumos_mensuales || [],
              backgroundColor: "rgba(15,23,42,.15)"
            }]
          },
          options: {
            responsive: true,
            plugins: { legend: { position: "bottom" } },
            scales: {
              x: { grid: { color: "rgba(191,219,254,.35)" } },
              y: { grid: { color: "rgba(191,219,254,.35)" } }
            }
          }
        });
      }

      // === Gráfico Distribución de Consumos (doughnut) ===
      const ctx2 = document.getElementById("chartGastos")?.getContext("2d");
      if (ctx2) {
        if (chartGastos) chartGastos.destroy();
        chartGastos = new Chart(ctx2, {
          type: "doughnut",
          data: {
            labels: data.series.dist_consumo_labels || [],
            datasets: [{
              data: data.series.dist_consumo_pct || [],
              backgroundColor: ["#bfdbfe","#93c5fd","#60a5fa","#3b82f6","#1d4ed8","#0ea5e9","#0369a1"],
              borderWidth: 0
            }]
          },
          options: { plugins: { legend: { position: "bottom" } } }
        });
      }
    } catch (err) {
      console.error('Fallo al cargar métricas:', err);
    }
  }

  // Primera carga inmediata
  cargarMetrikas();
  // RNF1: refresco máximo cada 3 segundos
  setInterval(cargarMetrikas, 3000);
// Conectar botones de exportación
document.getElementById('export-pdf')?.addEventListener('click', () => {
  window.open('export_dashboard_pdf.php', '_blank');
});
document.getElementById('export-excel')?.addEventListener('click', () => {
  window.open('export_dashboard_excel.php', '_blank');
});


</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Elementos del modal
  const modalUsr   = document.getElementById('modalUsuariosDash');
  const btnOpenUsr = document.getElementById('btnUsuariosDash');
  const btnCloseUsr= document.getElementById('btnCerrarUsuarios');
  const btnReload  = document.getElementById('btnRecargarEmbed');
  const iframeUsr  = document.getElementById('iframeUsuarios');

  // Abrir modal
  if (btnOpenUsr && modalUsr) {
    btnOpenUsr.addEventListener('click', () => {
      // (opcional) abrir directo el formulario de crear
      // const u = new URL('gestion_usuarios.php', window.location.origin);
      // u.searchParams.set('mostrar_crear','1');
      // iframeUsr.src = u.toString();

      modalUsr.classList.add('open');
    });
  }

  // Cerrar modal
  function closeUsuariosModal(){
    modalUsr.classList.remove('open');
    try { if (typeof cargarMetrikas === 'function') cargarMetrikas(); } catch(e){}
  }

  if (btnCloseUsr) btnCloseUsr.addEventListener('click', closeUsuariosModal);

  // Cerrar clic fuera de la tarjeta
  modalUsr?.addEventListener('click', (e) => {
    if (e.target === modalUsr) closeUsuariosModal();
  });

  // Recargar iframe (evita caché)
  btnReload?.addEventListener('click', () => {
    const url = new URL(iframeUsr.src, window.location.origin);
    url.searchParams.set('_', Date.now());
    iframeUsr.src = url.toString();
  });

  // Accesibilidad: ESC para cerrar
  window.addEventListener('keydown', (e)=>{
    if (e.key === 'Escape' && modalUsr?.classList.contains('open')) closeUsuariosModal();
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
 