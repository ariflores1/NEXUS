<?php
// Iniciar buffer de salida y deshabilitar display de errores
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

if (!isset($_GET['factura_id']) || !isset($_GET['pago_id'])) {
    die("Error: Parámetros incompletos");
}

$factura_id = $_GET['factura_id'];
$pago_id = $_GET['pago_id'];

// Consulta para obtener datos de la factura
$query = "
    SELECT 
        f.id_factura,
        f.codigo_control,
        f.fecha_emision,
        f.total,
        f.nit_cliente,
        p.monto,
        p.fecha_pago,
        p.metodo_pago,
        p.concepto,
        r.nombre AS residente_nombre,
        r.documento AS residente_ci,
        r.telefono AS residente_telefono,
        r.email AS residente_email,
        d.codigo AS departamento,
        d.piso AS departamento_piso,
        d.tipo AS departamento_tipo,
        s.nombre AS servicio_nombre,
        s.descripcion AS servicio_descripcion,
        cg.concepto AS consumo_general_concepto,
        cg.descripcion_extra AS consumo_descripcion_extra,
        a.nombre AS area_nombre,
        res.fecha_reserva,
        res.hora_inicio,
        res.hora_fin,
        CASE 
            WHEN p.servicio_id IS NOT NULL THEN 'servicio'
            WHEN p.reserva_id IS NOT NULL THEN 'reserva' 
            WHEN p.consumo_general_id IS NOT NULL THEN 'consumo_general'
            ELSE 'otro'
        END AS tipo_pago
    FROM bdnexus.factura f
    INNER JOIN bdnexus.pago p ON f.pago_id = p.id_pago
    INNER JOIN bdnexus.residente r ON p.residente_id = r.id_residente
    INNER JOIN bdnexus.departamento d ON r.departamento_id = d.id_departamento
    LEFT JOIN bdnexus.servicio s ON p.servicio_id = s.id_servicio
    LEFT JOIN bdnexus.consumos_generales cg ON p.consumo_general_id = cg.id
    LEFT JOIN bdnexus.reserva res ON p.reserva_id = res.id_reserva
    LEFT JOIN bdnexus.area a ON res.area_id = a.id_area
    WHERE f.id_factura = $1 AND p.id_pago = $2
";

$result = pg_query_params($conn, $query, [$factura_id, $pago_id]);

if (!$result) {
    ob_end_clean();
    die("Error en la consulta: " . pg_last_error($conn));
}

if (pg_num_rows($result) === 0) {
    ob_end_clean();
    die("Error: Factura no encontrada");
}

$factura = pg_fetch_assoc($result);

// Clase PDF
class FacturaPDF extends TCPDF {
    public function Header() {
        if (file_exists('logo.png')) {
            $this->Image('logo.png', 15, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        $this->SetFont('helvetica', 'B', 20);
        $this->SetTextColor(44, 62, 80);
        $this->Cell(0, 15, 'NEXUS', 0, 1, 'C', 0, '', 0, false, 'M', 'M');
        
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, 'Sistema de Gestión Residencial', 0, 1, 'C', 0, '', 0, false, 'M', 'M');
        $this->Cell(0, 5, 'NIT: 123456789 | Teléfono: +591 2 1234567', 0, 1, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(5);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, 0, 'C');
    }
}

// Crear instancia de PDF
$pdf = new FacturaPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('NEXUS');
$pdf->SetTitle('Factura #' . $factura['codigo_control']);
$pdf->SetSubject('Factura de Pago');

$pdf->SetMargins(15, 50, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 25);

$pdf->AddPage();

// Información de la factura
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetFillColor(52, 152, 219);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 10, 'FACTURA', 0, 1, 'C', true);
$pdf->Ln(5);

// Datos de factura y cliente
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(0, 0, 0);

$pdf->SetX(15);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 6, 'DATOS DE LA FACTURA', 0, 0, 'L');
$pdf->SetX(105);
$pdf->Cell(90, 6, 'DATOS DEL CLIENTE', 0, 1, 'L');

$pdf->SetFont('helvetica', '', 9);

$pdf->SetX(15);
$pdf->Cell(90, 5, 'Número: ' . $factura['codigo_control'], 0, 0, 'L');
$pdf->SetX(105);
$pdf->Cell(90, 5, 'Nombre: ' . $factura['residente_nombre'], 0, 1, 'L');

$pdf->SetX(15);
$pdf->Cell(90, 5, 'Fecha Emisión: ' . date('d/m/Y', strtotime($factura['fecha_emision'])), 0, 0, 'L');
$pdf->SetX(105);
$pdf->Cell(90, 5, 'CI/NIT: ' . ($factura['residente_ci'] ?? 'CF'), 0, 1, 'L');

$pdf->SetX(15);
$pdf->Cell(90, 5, 'Fecha Pago: ' . date('d/m/Y', strtotime($factura['fecha_pago'])), 0, 0, 'L');
$pdf->SetX(105);
$pdf->Cell(90, 5, 'Departamento: ' . $factura['departamento'], 0, 1, 'L');

$pdf->SetX(15);
$pdf->Cell(90, 5, 'Método Pago: ' . ($factura['metodo_pago'] ?? 'No especificado'), 0, 0, 'L');
$pdf->SetX(105);
$pdf->Cell(90, 5, 'Teléfono: ' . ($factura['residente_telefono'] ?? 'No especificado'), 0, 1, 'L');

$pdf->Ln(8);

// Detalle del pago
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetFillColor(236, 240, 241);
$pdf->Cell(0, 8, 'DETALLE DEL PAGO', 0, 1, 'L', true);

$pdf->SetFont('helvetica', '', 10);

// Determinar concepto
$concepto_detalle = '';
$descripcion_adicional = '';

if ($factura['tipo_pago'] === 'consumo_general') {
    $concepto_detalle = $factura['consumo_general_concepto'];
    if (!empty($factura['consumo_descripcion_extra'])) {
        $descripcion_adicional = $factura['consumo_descripcion_extra'];
    }
} elseif ($factura['tipo_pago'] === 'reserva') {
    $concepto_detalle = 'Reserva de ' . $factura['area_nombre'];
    $descripcion_adicional = 'Fecha: ' . date('d/m/Y', strtotime($factura['fecha_reserva'])) . 
                            ' | Horario: ' . date('H:i', strtotime($factura['hora_inicio'])) . 
                            ' - ' . date('H:i', strtotime($factura['hora_fin']));
} elseif ($factura['tipo_pago'] === 'servicio') {
    $concepto_detalle = $factura['servicio_nombre'];
    if (!empty($factura['servicio_descripcion'])) {
        $descripcion_adicional = $factura['servicio_descripcion'];
    }
} else {
    $concepto_detalle = $factura['concepto'] ?? 'Pago general';
}

// Tabla de detalle
$pdf->SetFillColor(255, 255, 255);
$pdf->SetDrawColor(200, 200, 200);

$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(52, 152, 219);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(110, 7, 'Concepto', 1, 0, 'L', true);
$pdf->Cell(35, 7, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Monto (Bs.)', 1, 1, 'R', true);

$pdf->SetFont('helvetica', '', 9);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(249, 249, 249);

$pdf->Cell(110, 6, $concepto_detalle, 1, 0, 'L', true);
$pdf->Cell(35, 6, '1', 1, 0, 'C', true);
$pdf->Cell(40, 6, number_format($factura['monto'], 2), 1, 1, 'R', true);

if (!empty($descripcion_adicional)) {
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(110, 5, '   ' . $descripcion_adicional, 0, 1, 'L');
    $pdf->SetTextColor(0, 0, 0);
}

$pdf->Ln(3);

// Total
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetFillColor(46, 204, 113);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(145, 10, 'TOTAL A PAGAR', 1, 0, 'R', true);
$pdf->Cell(40, 10, 'Bs. ' . number_format($factura['total'], 2), 1, 1, 'R', true);

$pdf->Ln(10);

// Información adicional
$pdf->SetFont('helvetica', '', 8);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0, 4, 
    "Esta factura es un comprobante de pago válido.\n" .
    "Para consultas o reclamaciones, contactar a la administración.\n" .
    "Gracias por su pago puntual.", 
    0, 'C', 0, 1, '', '', true);

$pdf->Ln(15);

// Firma
$pdf->SetDrawColor(0, 0, 0);
$pdf->Line(70, $pdf->GetY(), 140, $pdf->GetY());
$pdf->Ln(2);
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, 'Firma Autorizada - Administración NEXUS', 0, 1, 'C');

// Cerrar conexión
pg_close($conn);

// IMPORTANTE: Limpiar buffer antes de generar PDF
ob_end_clean();

// Generar PDF
$pdf->Output('Factura_' . $factura['codigo_control'] . '.pdf', 'I');