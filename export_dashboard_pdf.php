<?php
// export_dashboard_pdf.php
session_start();
require_once "config.php";
if (!isset($_SESSION["usuario_id"])) { header("Location: iniciosesion.php"); exit(); }

// Cargar datos básicos (mismos que el Excel)
function get_or($val, $def=0){ return $val===null ? $def : $val; }
function pg_val($conn, $sql) { $r = @pg_query($conn, $sql); if(!$r) return 0; $row = pg_fetch_row($r); return $row ? (float)$row[0] : 0; }
function pg_count($conn, $sql) { $r = @pg_query($conn, $sql); if(!$r) return 0; $row = pg_fetch_row($r); return $row ? (int)$row[0] : 0; }

$ingresos_mes = pg_val($conn, "
  SELECT COALESCE(SUM(monto),0)
  FROM bdnexus.pago
  WHERE LOWER(estado)='pagado'
    AND date_trunc('month', fecha_pago)=date_trunc('month', CURRENT_DATE)
");
$pagos_pend = pg_count($conn, "SELECT COUNT(1) FROM bdnexus.pago WHERE LOWER(estado)='pendiente'");
$reservas_pend = pg_count($conn, "SELECT COUNT(1) FROM bdnexus.reserva WHERE LOWER(estado)='pendiente'");
$incidencias_abiertas = pg_count($conn, "SELECT COUNT(1) FROM bdnexus.incidencia WHERE LOWER(estado)='abierta'");
$accesos_hoy = pg_count($conn, "SELECT COUNT(1) FROM bdnexus.acceso WHERE (fecha::date)=CURRENT_DATE");

// Series (solo ingresos para resumen)
$q = @pg_query($conn, "
  WITH meses AS (
    SELECT to_char(date_trunc('month', CURRENT_DATE) - (n||' months')::interval, 'YYYY-MM') ym,
           date_trunc('month', CURRENT_DATE) - (n||' months')::interval AS dt
    FROM generate_series(0,11) n
  )
  SELECT m.ym,
         COALESCE((
           SELECT SUM(p.monto)
           FROM bdnexus.pago p
           WHERE LOWER(p.estado)='pagado'
             AND date_trunc('month', p.fecha_pago)=date_trunc('month', m.dt)
         ),0) AS total
  FROM meses m
  ORDER BY m.dt
");
$rows = [];
if ($q) while($r = pg_fetch_assoc($q)) $rows[] = $r;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte Dashboard - BDNEXUS</title>
<style>
  @page { size: A4; margin: 18mm; }
  body { font-family: Arial, Helvetica, sans-serif; color: #111827; }
  h1 { margin: 0 0 8px; font-size: 22px; }
  .muted { color:#6b7280; font-size: 12px; margin-bottom: 16px; }

  .kpis { display: grid; grid-template-columns: repeat(3,1fr); gap:12px; margin: 12px 0 20px; }
  .card {
    border:1px solid #e5e7eb; border-radius:12px; padding:12px;
    background:#ffffff;
  }
  .card h3 { margin:0 0 6px; font-size:13px; color:#374151 }
  .card .val { font-weight:700; font-size:18px }

  table { width:100%; border-collapse: collapse; margin-top: 8px; }
  th, td { border:1px solid #e5e7eb; padding:8px; font-size:12px; text-align:left; }
  th { background:#f3f4f6; }

  /* Colores corporativos del sidebar (coherencia visual) */
  .brand { background:#0b1220; color:#fff; padding:10px 12px; border-radius:10px; margin-bottom:10px; }
  .brand b { color:#93c5fd; }
  .footer { margin-top: 14px; font-size: 11px; color:#6b7280; }

  /* Modo impresión directa */
  @media print {
    .noprint{ display:none !important; }
  }
</style>
</head>
<body>
  <div class="brand"><b>NEXUS</b> · Reporte de Panel</div>
  <h1>Resumen de métricas</h1>
  <div class="muted">Generado el <?php echo date('d/m/Y H:i'); ?></div>

  <div class="kpis">
    <div class="card"><h3>Ingresos (mes)</h3><div class="val">Bs. <?php echo number_format($ingresos_mes,2,',','.'); ?></div></div>
    <div class="card"><h3>Pagos pendientes</h3><div class="val"><?php echo $pagos_pend; ?></div></div>
    <div class="card"><h3>Reservas pendientes</h3><div class="val"><?php echo $reservas_pend; ?></div></div>
    <div class="card"><h3>Incidencias abiertas</h3><div class="val"><?php echo $incidencias_abiertas; ?></div></div>
    <div class="card"><h3>Accesos hoy</h3><div class="val"><?php echo $accesos_hoy; ?></div></div>
  </div>

  <h3>Ingresos últimos 12 meses</h3>
  <table>
    <thead><tr><th>Mes</th><th>Ingresos (Bs.)</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['ym']); ?></td>
          <td><?php echo number_format($r['total'],2,',','.'); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="footer noprint">
    <p>Para guardar como PDF: <b>Guardar (Ctrl/Cmd + P)</b> → “Guardar como PDF”.</p>
  </div>

  <script>
    // Lanza el diálogo de impresión automáticamente (para guardarlo como PDF)
    window.onload = () => setTimeout(() => window.print(), 350);
  </script>
</body>
</html>
