<?php
// Iniciar buffer de salida y configuración de errores
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
require_once('config.php');
require_once('vendor/autoload.php');

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

// Obtener fechas del filtro
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Consulta de datos del reporte
$reporte_query = "
    SELECT 
        DATE(p.fecha_pago) as fecha,
        p.metodo_pago,
        COUNT(*) as cantidad_pagos,
        SUM(p.monto) as total_dia,
        p.estado,
        COUNT(CASE WHEN p.estado = 'completado' THEN 1 END) as completados,
        COUNT(CASE WHEN p.estado = 'pendiente' THEN 1 END) as pendientes
    FROM bdnexus.pago p
    WHERE DATE(p.fecha_pago) BETWEEN $1 AND $2
    GROUP BY DATE(p.fecha_pago), p.metodo_pago, p.estado
    ORDER BY fecha DESC
";

$reporte_result = pg_query_params($conn, $reporte_query, [$fecha_inicio, $fecha_fin]);

// Consulta de totales
$totales_query = "
    SELECT 
        COUNT(*) as total_pagos,
        COUNT(CASE WHEN estado = 'completado' THEN 1 END) as pagos_completados,
        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pagos_pendientes,
        COALESCE(SUM(CASE WHEN estado = 'completado' THEN monto ELSE 0 END), 0) as total_pagado,
        COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN monto ELSE 0 END), 0) as total_pendiente,
        COALESCE(SUM(monto), 0) as total_general
    FROM bdnexus.pago
    WHERE DATE(fecha_pago) BETWEEN $1 AND $2
";

$totales_result = pg_query_params($conn, $totales_query, [$fecha_inicio, $fecha_fin]);
$totales = pg_fetch_assoc($totales_result);

// Consulta de pagos por método
$metodos_query = "
    SELECT 
        metodo_pago,
        COUNT(*) as cantidad,
        SUM(monto) as total
    FROM bdnexus.pago
    WHERE DATE(fecha_pago) BETWEEN $1 AND $2 AND estado = 'completado'
    GROUP BY metodo_pago
    ORDER BY total DESC
";

$metodos_result = pg_query_params($conn, $metodos_query, [$fecha_inicio, $fecha_fin]);

// Consulta de top residentes pagadores
$top_residentes_query = "
    SELECT 
        r.nombre,
        d.codigo as departamento,
        COUNT(p.id_pago) as num_pagos,
        SUM(p.monto) as total_pagado
    FROM bdnexus.pago p
    INNER JOIN bdnexus.residente r ON p.residente_id = r.id_residente
    INNER JOIN bdnexus.departamento d ON r.departamento_id = d.id_departamento
    WHERE DATE(p.fecha_pago) BETWEEN $1 AND $2 AND p.estado = 'completado'
    GROUP BY r.id_residente, r.nombre, d.codigo
    ORDER BY total_pagado DESC
    LIMIT 10
";

$top_residentes_result = pg_query_params($conn, $top_residentes_query, [$fecha_inicio, $fecha_fin]);

// Clase personalizada para el PDF
class ReportePDF extends TCPDF {
    private $headerColor = array(26, 82, 118); // Azul oscuro elegante
    
    public function Header() {
        // Fondo del header con degradado
        $this->Rect(0, 0, 210, 35, 'F', array(), array(240, 248, 255));
        
        // Logo
        if (file_exists('logo.png')) {
            $this->Image('logo.png', 15, 8, 28, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        // Título principal
        $this->SetFont('helvetica', 'B', 22);
        $this->SetTextColor(26, 82, 118);
        $this->SetXY(50, 10);
        $this->Cell(0, 8, 'REPORTE FINANCIERO', 0, 1, 'L', 0, '', 0, false, 'M', 'M');
        
        // Subtítulo
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(80, 80, 80);
        $this->SetXY(50, 19);
        $this->Cell(0, 5, 'Sistema de Gestión Residencial NEXUS', 0, 1, 'L', 0, '', 0, false, 'M', 'M');
        
        // Línea decorativa
        $this->SetDrawColor(26, 82, 118);
        $this->SetLineWidth(0.8);
        $this->Line(15, 32, 195, 32);
    }
    
    public function Footer() {
        $this->SetY(-18);
        
        // Línea superior
        $this->SetDrawColor(200, 200, 200);
        $this->SetLineWidth(0.3);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        
        $this->Ln(2);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(120, 120, 120);
        
        // Información izquierda
        $this->Cell(90, 5, 'Generado: ' . date('d/m/Y H:i:s'), 0, 0, 'L');
        
        // Página derecha
        $this->Cell(90, 5, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }
}

// Crear PDF
$pdf = new ReportePDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('NEXUS');
$pdf->SetTitle('Reporte Financiero - ' . date('d/m/Y'));
$pdf->SetSubject('Reporte de Pagos y Finanzas');

$pdf->SetMargins(15, 40, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 22);

$pdf->AddPage();

// ==================== PERÍODO DEL REPORTE ====================
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(26, 82, 118);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetDrawColor(26, 82, 118);
$pdf->Cell(0, 9, '  PERÍODO DEL REPORTE', 1, 1, 'L', true);

$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(60, 60, 60);
$pdf->SetFillColor(248, 251, 253);
$pdf->Cell(0, 7, '  Desde: ' . date('d/m/Y', strtotime($fecha_inicio)) . '  |  Hasta: ' . date('d/m/Y', strtotime($fecha_fin)), 1, 1, 'L', true);
$pdf->Ln(4);

// ==================== RESUMEN GENERAL ====================
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(52, 152, 219);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 9, '  RESUMEN GENERAL', 1, 1, 'L', true);

// Tarjetas de estadísticas - Primera fila
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetTextColor(80, 80, 80);
$pdf->SetFillColor(245, 247, 250);

$pdf->Cell(60, 7, 'Total de Pagos', 1, 0, 'L', true);
$pdf->Cell(60, 7, 'Pagos Completados', 1, 0, 'L', true);
$pdf->Cell(60, 7, 'Pagos Pendientes', 1, 1, 'L', true);

$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(26, 82, 118);
$pdf->SetFillColor(255, 255, 255);

$pdf->Cell(60, 10, $totales['total_pagos'], 1, 0, 'C', true);
$pdf->SetTextColor(46, 204, 113);
$pdf->Cell(60, 10, $totales['pagos_completados'], 1, 0, 'C', true);
$pdf->SetTextColor(231, 76, 60);
$pdf->Cell(60, 10, $totales['pagos_pendientes'], 1, 1, 'C', true);

$pdf->Ln(2);

// Tarjetas monetarias - Segunda fila
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetTextColor(80, 80, 80);
$pdf->SetFillColor(245, 247, 250);

$pdf->Cell(60, 7, 'Total Pagado', 1, 0, 'L', true);
$pdf->Cell(60, 7, 'Total Pendiente', 1, 0, 'L', true);
$pdf->Cell(60, 7, 'Total General', 1, 1, 'L', true);

$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(255, 255, 255);

$pdf->SetTextColor(46, 204, 113);
$pdf->Cell(60, 10, 'Bs. ' . number_format($totales['total_pagado'], 2), 1, 0, 'C', true);
$pdf->SetTextColor(231, 76, 60);
$pdf->Cell(60, 10, 'Bs. ' . number_format($totales['total_pendiente'], 2), 1, 0, 'C', true);
$pdf->SetTextColor(26, 82, 118);
$pdf->Cell(60, 10, 'Bs. ' . number_format($totales['total_general'], 2), 1, 1, 'C', true);

$pdf->Ln(6);

// ==================== PAGOS POR MÉTODO ====================
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(155, 89, 182);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 9, '  PAGOS POR MÉTODO DE PAGO', 1, 1, 'L', true);

$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(52, 152, 219);
$pdf->SetDrawColor(200, 200, 200);

$pdf->Cell(95, 8, 'Método de Pago', 1, 0, 'L', true);
$pdf->Cell(45, 8, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(40, 8, 'Total (Bs.)', 1, 1, 'R', true);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(60, 60, 60);
$row_color = true;

while ($metodo = pg_fetch_assoc($metodos_result)) {
    $pdf->SetFillColor($row_color ? 255 : 248, $row_color ? 255 : 251, $row_color ? 255 : 253);
    
    $pdf->Cell(95, 7, '  ' . ($metodo['metodo_pago'] ?? 'No especificado'), 1, 0, 'L', true);
    $pdf->Cell(45, 7, $metodo['cantidad'], 1, 0, 'C', true);
    
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(40, 7, number_format($metodo['total'], 2), 1, 1, 'R', true);
    $pdf->SetFont('helvetica', '', 9);
    
    $row_color = !$row_color;
}

if (pg_num_rows($metodos_result) === 0) {
    $pdf->SetFillColor(255, 243, 205);
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->Cell(180, 8, 'No hay datos disponibles para este período', 1, 1, 'C', true);
}

$pdf->Ln(6);

// ==================== TOP 10 RESIDENTES ====================
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(230, 126, 34);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 9, '  TOP 10 RESIDENTES CON MAYOR PAGO', 1, 1, 'L', true);

$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(52, 152, 219);

$pdf->Cell(12, 8, '#', 1, 0, 'C', true);
$pdf->Cell(78, 8, 'Residente', 1, 0, 'L', true);
$pdf->Cell(35, 8, 'Depto.', 1, 0, 'C', true);
$pdf->Cell(25, 8, 'Pagos', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Total (Bs.)', 1, 1, 'R', true);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(60, 60, 60);
$row_color = true;
$pos = 1;

while ($residente = pg_fetch_assoc($top_residentes_result)) {
    $pdf->SetFillColor($row_color ? 255 : 248, $row_color ? 255 : 251, $row_color ? 255 : 253);
    
    // Medalla para el top 3
    $pdf->SetFont('helvetica', 'B', 9);
    if ($pos == 1) {
        $pdf->SetTextColor(255, 215, 0); // Oro
    } elseif ($pos == 2) {
        $pdf->SetTextColor(192, 192, 192); // Plata
    } elseif ($pos == 3) {
        $pdf->SetTextColor(205, 127, 50); // Bronce
    } else {
        $pdf->SetTextColor(100, 100, 100);
    }
    
    $pdf->Cell(12, 7, $pos, 1, 0, 'C', true);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->Cell(78, 7, '  ' . $residente['nombre'], 1, 0, 'L', true);
    $pdf->Cell(35, 7, $residente['departamento'], 1, 0, 'C', true);
    $pdf->Cell(25, 7, $residente['num_pagos'], 1, 0, 'C', true);
    
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetTextColor(46, 204, 113);
    $pdf->Cell(30, 7, number_format($residente['total_pagado'], 2), 1, 1, 'R', true);
    
    $row_color = !$row_color;
    $pos++;
}

if (pg_num_rows($top_residentes_result) === 0) {
    $pdf->SetFillColor(255, 243, 205);
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->Cell(180, 8, 'No hay datos disponibles para este período', 1, 1, 'C', true);
}

// ==================== NUEVA PÁGINA PARA DETALLE ====================
$pdf->AddPage();

// ==================== DETALLE DIARIO ====================
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(52, 73, 94);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 9, '  DETALLE DIARIO DE PAGOS', 1, 1, 'L', true);

$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(52, 152, 219);

$pdf->Cell(25, 8, 'Fecha', 1, 0, 'C', true);
$pdf->Cell(45, 8, 'Método', 1, 0, 'C', true);
$pdf->Cell(25, 8, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Total (Bs.)', 1, 0, 'R', true);
$pdf->Cell(25, 8, 'Completos', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Pendientes', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 8);
$pdf->SetTextColor(60, 60, 60);
$row_color = true;

pg_result_seek($reporte_result, 0);
while ($reporte = pg_fetch_assoc($reporte_result)) {
    $pdf->SetFillColor($row_color ? 255 : 248, $row_color ? 255 : 251, $row_color ? 255 : 253);
    
    $pdf->Cell(25, 6, date('d/m/Y', strtotime($reporte['fecha'])), 1, 0, 'C', true);
    $pdf->Cell(45, 6, $reporte['metodo_pago'] ?? 'N/E', 1, 0, 'L', true);
    $pdf->Cell(25, 6, $reporte['cantidad_pagos'], 1, 0, 'C', true);
    $pdf->Cell(30, 6, number_format($reporte['total_dia'], 2), 1, 0, 'R', true);
    
    $pdf->SetTextColor(46, 204, 113);
    $pdf->Cell(25, 6, $reporte['completados'], 1, 0, 'C', true);
    $pdf->SetTextColor(231, 76, 60);
    $pdf->Cell(30, 6, $reporte['pendientes'], 1, 1, 'C', true);
    $pdf->SetTextColor(60, 60, 60);
    
    $row_color = !$row_color;
}

if (pg_num_rows($reporte_result) === 0) {
    $pdf->SetFillColor(255, 243, 205);
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->Cell(180, 8, 'No hay datos para el período seleccionado', 1, 1, 'C', true);
}

$pdf->Ln(10);

// ==================== NOTA FINAL ====================
$pdf->SetDrawColor(26, 82, 118);
$pdf->SetLineWidth(0.5);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(3);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0, 4, 
    "Este documento es un reporte oficial generado automáticamente por el Sistema NEXUS.\n" .
    "Contiene información financiera confidencial correspondiente al período especificado.\n" .
    "Para consultas adicionales, favor contactar con el Departamento de Administración.", 
    0, 'C', 0, 1, '', '', true);

// Cerrar conexión
pg_close($conn);

// Limpiar buffer y generar PDF
ob_end_clean();

$filename = 'Reporte_Financiero_' . date('Ymd_His') . '.pdf';
$pdf->Output($filename, 'I');