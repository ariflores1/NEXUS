<?php
// export_dashboard_excel.php
session_start();
require_once "config.php";

// Asegura sesión
if (!isset($_SESSION["usuario_id"])) {
  header("Location: iniciosesion.php");
  exit();
}

// Helper: correr consulta de forma segura
function pg_val($conn, $sql, $params = []) {
  $res = @pg_query_params($conn, $sql, $params);
  if (!$res) return null;
  $row = pg_fetch_row($res);
  return $row ? (float)$row[0] : 0.0;
}
function pg_count($conn, $sql, $params = []) {
  $res = @pg_query_params($conn, $sql, $params);
  if (!$res) return 0;
  $row = pg_fetch_row($res);
  return $row ? (int)$row[0] : 0;
}

// ===== KPIs =====
$ingresos_mes = pg_val($conn, "
  SELECT COALESCE(SUM(monto),0)
  FROM bdnexus.pago
  WHERE LOWER(estado) = 'pagado'
    AND date_trunc('month', fecha_pago) = date_trunc('month', CURRENT_DATE)
");

$pagos_pend = pg_count($conn, "
  SELECT COUNT(1) FROM bdnexus.pago WHERE LOWER(estado) = 'pendiente'
");

$reservas_pend = pg_count($conn, "
  SELECT COUNT(1) FROM bdnexus.reserva WHERE LOWER(estado) = 'pendiente'
");

$incidencias_abiertas = pg_count($conn, "
  SELECT COUNT(1) FROM bdnexus.incidencia WHERE LOWER(estado) = 'abierta'
");

$accesos_hoy = pg_count($conn, "
  SELECT COUNT(1) FROM bdnexus.acceso WHERE (fecha::date) = CURRENT_DATE
");

// ===== Series (últimos 12 meses) =====
// Ingresos
$qIngresos = @pg_query($conn, "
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
$series_ingresos = [];
if ($qIngresos) {
  while($r = pg_fetch_assoc($qIngresos)) $series_ingresos[] = [$r['ym'], (float)$r['total']];
}

// Consumos (si existe la tabla bdnexus.consumo)
$series_consumos = [];
$tbl_consumo = @pg_query($conn, "SELECT to_regclass('bdnexus.consumo')");
$has_consumo = false;
if ($tbl_consumo && ($idtbl = pg_fetch_result($tbl_consumo,0,0))) $has_consumo = !is_null($idtbl);

if ($has_consumo) {
  $qConsumos = @pg_query($conn, "
    WITH meses AS (
      SELECT to_char(date_trunc('month', CURRENT_DATE) - (n||' months')::interval, 'YYYY-MM') ym,
             date_trunc('month', CURRENT_DATE) - (n||' months')::interval AS dt
      FROM generate_series(0,11) n
    )
    SELECT m.ym,
           COALESCE((
             SELECT SUM(c.monto)
             FROM bdnexus.consumo c
             WHERE date_trunc('month', c.fecha)=date_trunc('month', m.dt)
           ),0) AS total
    FROM meses m
    ORDER BY m.dt
  ");
  if ($qConsumos) {
    while($r = pg_fetch_assoc($qConsumos)) $series_consumos[] = [$r['ym'], (float)$r['total']];
  }
}

// === Salida CSV (Excel lo abre sin problemas) ===
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="dashboard_bdnexus_'.date('Ymd_His').'.csv"');

$fp = fopen('php://output', 'w');
// UTF-8 BOM para Excel
fwrite($fp, "\xEF\xBB\xBF");

// KPIs
fputcsv($fp, ['KPI','Valor']);
fputcsv($fp, ['Ingresos (mes)', number_format($ingresos_mes,2,'.','')]);
fputcsv($fp, ['Pagos pendientes', $pagos_pend]);
fputcsv($fp, ['Reservas pendientes', $reservas_pend]);
fputcsv($fp, ['Incidencias abiertas', $incidencias_abiertas]);
fputcsv($fp, ['Accesos hoy', $accesos_hoy]);

fputcsv($fp, []);

// Series
fputcsv($fp, ['Mes','Ingresos (Bs.)','Consumos (Bs.)']);
$labels = [];
foreach ($series_ingresos as $row) $labels[$row[0]] = ['ing'=>$row[1], 'con'=>null];
foreach ($series_consumos as $row) {
  if (!isset($labels[$row[0]])) $labels[$row[0]] = ['ing'=>null,'con'=>$row[1]];
  else $labels[$row[0]]['con'] = $row[1];
}
ksort($labels);
foreach ($labels as $ym=>$vals) {
  fputcsv($fp, [$ym, $vals['ing'] ?? 0, $vals['con'] ?? 0]);
}
fclose($fp);
exit;
