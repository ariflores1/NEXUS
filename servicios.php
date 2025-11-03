<?php
// servicios.php — Módulo "Servicios" (vista principal sin barra lateral)
// NOTA: los valores son de ejemplo. Conecta tus consultas y reemplaza
// el contenido dentro de los <span data-*="..."> para mostrar datos reales.
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Servicios | NEXUS</title>
  <style>
    :root{
      --bg:#f7f8fb;
      --card:#ffffff;
      --ink:#1f2937;
      --muted:#6b7280;
      --primary:#4f46e5;
      --ok:#16a34a;
      --warn:#f59e0b;
      --bad:#ef4444;
      --stroke:#e5e7eb;
      --chip:#eef2ff;
      --chip-ink:#4338ca;
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{
      margin:0;
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, "Helvetica Neue", Arial;
      color:var(--ink);
      background:var(--bg);
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
    }
    .wrap{
      max-width:1100px;
      margin-inline:auto;
      padding:24px 20px 40px;
    }
    header.top{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:12px;
      margin-bottom:14px;
    }
    .title h1{
      font-size:20px;
      margin:0 0 6px;
      letter-spacing:.2px;
    }
    .subtitle{
      font-size:13px;color:var(--muted);
    }
    .actions{display:flex; gap:8px; flex-wrap:wrap}
    .btn{
      appearance:none;border:1px solid var(--stroke);
      background:#fff;color:var(--ink);
      padding:8px 12px;border-radius:10px;font-size:13px;
      display:inline-flex;align-items:center;gap:8px;cursor:pointer;
      transition:.15s ease-in-out;
    }
    .btn:hover{transform:translateY(-1px); box-shadow:0 6px 16px rgba(0,0,0,.06)}
    .btn.primary{background:var(--primary); border-color:var(--primary); color:#fff}
    .pill{
      display:inline-flex;align-items:center;gap:6px;
      background:#ecfdf5;color:var(--ok); font-size:12px;
      padding:6px 10px;border-radius:999px;border:1px solid #d1fae5;
    }

    /* RESUMEN */
    .summary{
      background:var(--card);
      border:1px solid var(--stroke);
      border-radius:16px;
      padding:16px 18px;
      display:flex;align-items:center;justify-content:space-between;gap:16px;
      margin:16px 0 10px;
    }
    .summary h2{margin:0;font-size:14px;color:var(--muted);font-weight:600}
    .summary .amount{font-size:26px;font-weight:800;margin-top:3px}
    .summary .right{display:flex;align-items:center;gap:10px;color:var(--muted);font-size:12px}

    /* SECCIÓN */
    .section-title{
      margin:18px 0 10px;font-size:14px;color:var(--muted);font-weight:700;
    }

    /* CARDS 3-UP */
    .grid-3{
      display:grid; grid-template-columns:repeat(3,1fr); gap:14px;
    }
    .card{
      background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:14px;
      display:flex; flex-direction:column; gap:12px;
      min-height:148px;
    }
    .card .hd{display:flex; align-items:center; justify-content:space-between}
    .card .hd .name{font-size:13px; color:var(--muted); font-weight:700}
    .card .hd .trend{
      font-size:12px; padding:4px 8px; border-radius:999px;
      background:var(--chip); color:var(--chip-ink); border:1px solid #e0e7ff;
    }
    .metric{display:flex; align-items:baseline; gap:8px}
    .metric b{font-size:22px}
    .metric small{color:var(--muted)}
    .bar{
      height:8px; background:#eef2f7; border-radius:999px; overflow:hidden; position:relative;
    }
    .bar > span{
      position:absolute; inset:0 auto 0 0; width:45%; background:linear-gradient(90deg,var(--primary),#7c3aed);
      border-radius:999px;
    }
    .row{
      display:grid; grid-template-columns:1fr auto; gap:8px; align-items:center;
      font-size:13px; color:var(--muted);
    }
    .row strong{color:var(--ink)}

    /* ALERTAS */
    .alerts{
      display:flex; flex-direction:column; gap:10px; margin-top:12px;
    }
    .alert{
      background:#fffbeb; border:1px solid #fef3c7; color:#92400e;
      padding:12px 14px; border-radius:12px; font-size:13px;
    }
    .alert.info{background:#eef2ff;border-color:#e0e7ff;color:#3730a3}

    /* HISTORIAL */
    .history{
      margin-top:4px; background:var(--card); border:1px solid var(--stroke); border-radius:16px; overflow:hidden;
    }
    .history .rowh{
      display:grid; grid-template-columns:150px 1fr 140px; gap:10px; align-items:center;
      padding:12px 14px; border-top:1px solid var(--stroke); font-size:14px;
    }
    .history .rowh:first-child{border-top:none}
    .history .small{color:var(--muted); font-size:12px}
    .money{font-weight:700; text-align:right}

    /* Responsive */
    @media (max-width: 980px){
      .grid-3{grid-template-columns:1fr}
      .summary{flex-direction:column; align-items:flex-start}
      .history .rowh{grid-template-columns:1fr; text-align:left}
      .money{text-align:left}
    }
  </style>
</head>
<body>
  <div class="wrap">

    <header class="top">
      <div class="title">
        <h1>Consumo de Servicios</h1>
        <div class="subtitle">Monitorea tu consumo en tiempo real y optimiza tus gastos</div>
      </div>
      <div class="actions">
        <button class="btn">Descargar Reporte</button>
        <button class="btn">Ver Gráficos</button>
        <span class="pill">Última actualización: <span data-now>—</span></span>
      </div>
    </header>

    <!-- Resumen del mes actual -->
    <section class="summary">
      <div>
        <h2>Resumen del Mes Actual</h2>
        <div class="amount">$ <span data-total-mes>370.000</span></div>
        <div class="subtitle">Consumos + tarifas — Mes en curso</div>
      </div>
      <div class="right">
        <span>Estado: <strong style="color:var(--ok)">Al día</strong></span>
      </div>
    </section>

    <!-- Consumo Actual -->
    <div class="section-title">Consumo Actual</div>
    <section class="grid-3">

      <!-- Agua -->
      <article class="card" id="card-agua">
        <div class="hd">
          <div class="name">Consumo de Agua</div>
          <div class="trend"><span data-agua-var>+2%</span> vs. mes pasado</div>
        </div>
        <div class="metric">
          <b><span data-agua-valor>85</span> m³</b>
          <small>Límite: <span data-agua-limite>120</span> m³</small>
        </div>
        <div class="bar"><span style="width:55%"></span></div>
        <div class="row">
          <div>Consumo actual</div>
          <strong><span data-agua-monto>$ 125.000</span></strong>
        </div>
      </article>

      <!-- Electricidad -->
      <article class="card" id="card-luz">
        <div class="hd">
          <div class="name">Consumo de Electricidad</div>
          <div class="trend"><span data-luz-var>-1%</span> vs. mes pasado</div>
        </div>
        <div class="metric">
          <b><span data-luz-valor>320</span> kWh</b>
          <small>Límite: <span data-luz-limite>400</span> kWh</small>
        </div>
        <div class="bar"><span style="width:70%"></span></div>
        <div class="row">
          <div>Consumo actual</div>
          <strong><span data-luz-monto>$ 180.000</span></strong>
        </div>
      </article>

      <!-- Gas -->
      <article class="card" id="card-gas">
        <div class="hd">
          <div class="name">Consumo de Gas Natural</div>
          <div class="trend"><span data-gas-var>-3%</span> vs. mes pasado</div>
        </div>
        <div class="metric">
          <b><span data-gas-valor>45</span> m³</b>
          <small>Límite: <span data-gas-limite>60</span> m³</small>
        </div>
        <div class="bar"><span style="width:40%"></span></div>
        <div class="row">
          <div>Consumo actual</div>
          <strong><span data-gas-monto>$ 65.000</span></strong>
        </div>
      </article>

    </section>

    <!-- Alertas y Notificaciones -->
    <div class="section-title">Alertas y Notificaciones</div>
    <section class="alerts">
      <div class="alert">
        <strong>Consumo de agua elevado.</strong> Revisar posibles fugas o un uso inusual.
      </div>
      <div class="alert info">
        <strong>Lectura programada.</strong> Se realizará una lectura general programada para el 21 de este mes.
      </div>
    </section>

    <!-- Historial de Consumo (Últimos 6 meses) -->
    <div class="section-title" style="margin-top:18px">Historial de Consumo</div>
    <section class="history">
      <div class="rowh">
        <div><strong>Dic 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">85 m³ · 320 kWh · 45 m³</div>
        <div class="money">$ 370.000</div>
      </div>
      <div class="rowh">
        <div><strong>Nov 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">80 m³ · 300 kWh · 44 m³</div>
        <div class="money">$ 358.000</div>
      </div>
      <div class="rowh">
        <div><strong>Oct 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">78 m³ · 310 kWh · 43 m³</div>
        <div class="money">$ 351.800</div>
      </div>
      <div class="rowh">
        <div><strong>Sep 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">75 m³ · 305 kWh · 42 m³</div>
        <div class="money">$ 335.600</div>
      </div>
      <div class="rowh">
        <div><strong>Ago 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">72 m³ · 298 kWh · 40 m³</div>
        <div class="money">$ 326.200</div>
      </div>
      <div class="rowh">
        <div><strong>Jul 2024</strong><div class="small">Agua · Luz · Gas</div></div>
        <div class="small">70 m³ · 290 kWh · 39 m³</div>
        <div class="money">$ 318.500</div>
      </div>
    </section>

  </div>

  <script>
    // Muestra la hora de actualización (demo)
    function nowStr(){
      const d = new Date();
      const pad = n => n.toString().padStart(2,'0');
      return pad(d.getHours())+':'+pad(d.getMinutes());
    }
    document.querySelector('[data-now]').textContent = nowStr();

    // Puntos de anclaje para reemplazar con Fetch + JSON
    // Ejemplo (cuando conectes con tu endpoint PHP):
    //
    // fetch('api/servicios_resumen.php')
    //  .then(r=>r.json())
    //  .then(d => {
    //     document.querySelector('[data-total-mes]').textContent = d.total_mes;
    //     document.querySelector('[data-agua-valor]').textContent = d.agua.m3;
    //     document.querySelector('[data-agua-monto]').textContent = d.agua.monto;
    //     /* ... y así con luz/gas */
    //  });
  </script>
</body>
</html>
