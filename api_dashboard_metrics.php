<?php
// api_dashboard_metrics.php
session_start();
header('Content-Type: application/json');

require_once "config.php";
if (!isset($_SESSION["usuario_id"])) {
  http_response_code(401);
  echo json_encode(["error"=>"No autorizado"]);
  exit();
}

// Helper seguro para números
function num($v){ return $v !== null ? (float)$v : 0.0; }
function intv($v){ return $v !== null ? (int)$v : 0; }

$now = new DateTime('now');
$y1  = (clone $now)->modify('-11 months');

// 1) Ingresos pagados (mes actual)
$q1 = "
  SELECT COALESCE(SUM(monto),0) AS total
  FROM bdnexus.pago
  WHERE LOWER(estado) = LOWER('Pagado')
    AND date_trunc('month', fecha_pago) = date_trunc('month', CURRENT_DATE)
";
$r1 = pg_query($conn, $q1);
$ingresos_mes = $r1 ? num(pg_fetch_result($r1,0,'total')) : 0.0;

// 2) Pagos pendientes o vencidos
$q2 = "
  SELECT COUNT(*) AS total
  FROM bdnexus.pago
  WHERE LOWER(estado) IN (LOWER('Pendiente'), LOWER('Vencido'))
";
$r2 = pg_query($conn, $q2);
$pagos_pendientes = $r2 ? intv(pg_fetch_result($r2,0,'total')) : 0;

// 3) Reservas pendientes
$q3 = "
  SELECT COUNT(*) AS total
  FROM bdnexus.reserva
  WHERE LOWER(estado_reserva) = LOWER('Pendiente')
";
$r3 = pg_query($conn, $q3);
$reservas_pendientes = $r3 ? intv(pg_fetch_result($r3,0,'total')) : 0;

// 4) Incidencias abiertas ✅
$q4 = "
  SELECT COUNT(*) AS total
  FROM bdnexus.incidente
  WHERE estado IN ('PENDIENTE', 'EN PROGRESO', 'ABIERTO')
";
$r4 = pg_query($conn, $q4);
$incidencias_abiertas = $r4 ? intv(pg_fetch_result($r4,0,'total')) : 0;

// 5) Accesos de seguridad HOY
$q5a = "
  SELECT COUNT(*) AS total
  FROM bdnexus.acceso_vehicular
  WHERE DATE(fecha_ingreso) = CURRENT_DATE
     OR DATE(fecha_salida) = CURRENT_DATE
";
$r5a = pg_query($conn, $q5a);
$accesos_vehiculares_hoy = $r5a ? intv(pg_fetch_result($r5a,0,'total')) : 0;

$q5b = "
  SELECT COUNT(*) AS total
  FROM bdnexus.visita
  WHERE DATE(fecha_ingreso) = CURRENT_DATE
     OR DATE(fecha_salida)  = CURRENT_DATE
";
$r5b = pg_query($conn, $q5b);
$visitas_hoy = $r5b ? intv(pg_fetch_result($r5b,0,'total')) : 0;

$accesos_hoy = $accesos_vehiculares_hoy + $visitas_hoy;

// ===== Series últimos 12 meses (solo ingresos) =====
$qS1 = "
  SELECT to_char(date_trunc('month', fecha_pago), 'YYYY-MM') AS ym,
         COALESCE(SUM(monto),0) AS total
  FROM bdnexus.pago
  WHERE LOWER(estado)=LOWER('Pagado')
    AND fecha_pago >= $1
  GROUP BY 1
  ORDER BY 1
";
$rS1 = pg_query_params($conn, $qS1, [$y1->format('Y-m-01')]);
$ingresos_series = [];
if ($rS1) while($row = pg_fetch_assoc($rS1)){ $ingresos_series[$row['ym']] = (float)$row['total']; }

// Normalizamos ejes (12 meses)
$labels = [];
$cursor = clone $y1;
for($i=0;$i<12;$i++){
  $labels[] = $cursor->format('Y-m');
  $cursor->modify('+1 month');
}
$serie_ing = [];
$serie_con = []; // Vacío por ahora
foreach($labels as $ym){
  $serie_ing[] = isset($ingresos_series[$ym]) ? $ingresos_series[$ym] : 0;
  $serie_con[] = 0; // Sin datos de consumo
}

echo json_encode([
  "kpis" => [
    "ingresos_mes"       => $ingresos_mes,
    "pagos_pendientes"   => $pagos_pendientes,
    "reservas_pendientes"=> $reservas_pendientes,
    "incidencias_abiertas"=> $incidencias_abiertas,
    "accesos_hoy"        => $accesos_hoy
  ],
  "series" => [
    "labelsYM"           => $labels,
    "ingresos_mensuales" => $serie_ing,
    "consumos_mensuales" => $serie_con,
    "dist_consumo_labels"=> [],
    "dist_consumo_pct"   => []
  ]
]);
?>