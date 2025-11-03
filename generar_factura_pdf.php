<?php
require 'vendor/autoload.php';
include("config.php");

use Dompdf\Dompdf;
use chillerlan\QRCode\{QRCode, QROptions};

// Verificar si se recibió un ID de pago
if (!isset($_GET['id_pago']) || !is_numeric($_GET['id_pago'])) {
    die("ID de pago no válido.");
}

$id_pago = (int)$_GET['id_pago'];

// 1. Obtener datos del pago, residente, departamento y servicio - CORREGIDO: usando 'estado' en lugar de 'estado_pago'
$query = "
    SELECT
        p.id_pago,
        p.monto,
        p.fecha_pago,
        p.metodo_pago,
        p.codigo_transaccion,
        p.estado,  -- CORREGIDO: era estado_pago
        p.factura_id,
        s.nombre AS servicio_nombre,
        s.descripcion AS servicio_descripcion,
        res.nombre AS residente_nombre,
        res.documento AS residente_documento,
        res.email AS residente_email,
        dep.codigo AS departamento_codigo,
        dep.piso AS departamento_piso,
        res.bloque AS residente_bloque,
        f.id_factura,
        f.nit_cliente,
        f.codigo_control,
        f.fecha_emision
    FROM
        bdnexus.pago p
    JOIN
        bdnexus.servicio s ON p.servicio_id = s.id_servicio
    JOIN
        bdnexus.residente res ON p.residente_id = res.id_residente
    LEFT JOIN   
        bdnexus.departamento dep ON res.departamento_id = dep.id_departamento
    LEFT JOIN
        bdnexus.factura f ON p.factura_id = f.id_factura
    WHERE
        p.id_pago = $1;
";

$result = pg_query_params($conn, $query, [$id_pago]);

if (!$result || pg_num_rows($result) === 0) {
    die("No se encontró el pago o los datos asociados.");
}

$pago_data = pg_fetch_assoc($result);

// Verificar si el pago está completado - CORREGIDO: usando 'estado' en lugar de 'estado_pago'
if ($pago_data['estado'] !== 'completado') {
    die("Solo se pueden generar facturas para pagos completados.");
}

// VERIFICAR CORRECTAMENTE si ya existe factura
$check_factura_query = "SELECT id_factura FROM bdnexus.factura WHERE pago_id = $1";
$check_factura_result = pg_query_params($conn, $check_factura_query, [$id_pago]);

if (pg_num_rows($check_factura_result) > 0) {
    // Ya existe factura, obtener sus datos
    $factura_existente = pg_fetch_assoc($check_factura_result);
    $pago_data['id_factura'] = $factura_existente['id_factura'];
    
    // Cargar datos completos de la factura existente
    $query_factura_completa = "
        SELECT id_factura, nit_cliente, codigo_control, total, fecha_emision
        FROM bdnexus.factura 
        WHERE id_factura = $1
    ";
    $result_factura = pg_query_params($conn, $query_factura_completa, [$factura_existente['id_factura']]);
    if ($result_factura && pg_num_rows($result_factura) > 0) {
        $factura_data = pg_fetch_assoc($result_factura);
        $pago_data = array_merge($pago_data, $factura_data);
    }
} else {
    // --- Crear nueva factura ---
    $nit_cliente = $pago_data['residente_documento'] ?? '0'; // CORREGIDO: era residente.documento
    if (empty($nit_cliente)) {
        $nit_cliente = '99002';
    }

    // Generar código de control único
    $codigo_control = 'CC-' . date('YmdHis') . '-' . rand(100, 999);

    $insert_factura_query = "
        INSERT INTO bdnexus.factura (nit_cliente, pago_id, codigo_control, total, fecha_emision)
        VALUES ($1, $2, $3, $4, CURRENT_DATE)
        RETURNING id_factura;
    ";
    
    $insert_factura_result = pg_query_params($conn, $insert_factura_query, [
        $nit_cliente, // CORREGIDO: era $nit_clientes (variable no definida)
        $id_pago,
        $codigo_control,
        $pago_data['monto']
    ]);

    if (!$insert_factura_result) {
        die("Error al crear la factura: " . pg_last_error($conn));
    }

    $id_factura_nueva = pg_fetch_result($insert_factura_result, 0, 'id_factura');

    // Asociar la nueva factura al pago
    $update_pago_query = "
        UPDATE bdnexus.pago
        SET factura_id = $1
        WHERE id_pago = $2;
    ";
    $update_result = pg_query_params($conn, $update_pago_query, [$id_factura_nueva, $id_pago]);

    if (!$update_result) {
        die("Error al actualizar el pago con la factura: " . pg_last_error($conn));
    }

    // Recargar los datos del pago ya con la factura asociada
    $result = pg_query_params($conn, $query, [$id_pago]);
    $pago_data = pg_fetch_assoc($result);
}

// Ahora tenemos los datos de factura en $pago_data
$factura_id = $pago_data['id_factura'];
$nit_cliente = $pago_data['nit_cliente'];
$codigo_control = $pago_data['codigo_control'];
$fecha_emision = new DateTime($pago_data['fecha_emision']);

// Datos de factura
$residente_nombre = htmlspecialchars($pago_data['residente_nombre']);
$servicio_nombre = htmlspecialchars($pago_data['servicio_nombre']);
$servicio_descripcion = htmlspecialchars($pago_data['servicio_descripcion']);
$monto = number_format((float)$pago_data['monto'], 2, ',', '.');
$fecha_pago_obj = new DateTime($pago_data['fecha_pago']);
$metodo_pago = htmlspecialchars($pago_data['metodo_pago'] ?? 'N/A');
$codigo_transaccion = htmlspecialchars($pago_data['codigo_transaccion'] ?? 'N/A');

$departamento_info = '';
if (!empty($pago_data['residente_bloque']) && !empty($pago_data['departamento_codigo'])) {
    $departamento_info = "Bloque " . htmlspecialchars($pago_data['residente_bloque']) . " - Dpto. " . htmlspecialchars($pago_data['departamento_codigo']);
} elseif (!empty($pago_data['departamento_piso']) && !empty($pago_data['departamento_codigo'])) {
    $departamento_info = "Piso " . htmlspecialchars($pago_data['departamento_piso']) . " - Dpto. " . htmlspecialchars($pago_data['departamento_codigo']);
} elseif (!empty($pago_data['departamento_codigo'])) {
    $departamento_info = "Dpto. " . htmlspecialchars($pago_data['departamento_codigo']);
}

// --- Generación del Código QR ---
$qr_data = "Factura ID: {$factura_id}\n";
$qr_data .= "Residente: {$residente_nombre}\n";
$qr_data .= "Servicio: {$servicio_nombre}\n";
$qr_data .= "Monto: {$monto} BOB\n";
$qr_data .= "Fecha Emisión: " . $fecha_emision->format('d/m/Y') . "\n";
$qr_data .= "NIT Cliente: {$nit_cliente}\n";
$qr_data .= "Cod. Control: {$codigo_control}";

// Configuración de QRCode - Generar como base64 directamente
$options = new QROptions([
    'outputType' => QRCode::OUTPUT_IMAGE_PNG,
    'eccLevel'   => QRCode::ECC_L,
    'scale'      => 5,
    'imageBase64' => true,
]);

$qrcode_base64 = (new QRCode($options))->render($qr_data);

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Factura de Pago - Nexus</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Courier New", monospace;
        }
        
        body {
            background-color: #fff;
            padding: 15px;
            color: #000;
            font-size: 12px;
            line-height: 1.2;
        }
        
        .factura-container {
            max-width: 700px;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 20px;
            background: white;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #000;
            padding-bottom: 10px;
        }
        
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .header p {
            font-size: 11px;
            margin: 2px 0;
        }
        
        .empresa-info {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .empresa-nombre {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .contenido {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .seccion {
            margin-bottom: 15px;
        }
        
        .seccion-titulo {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
            text-decoration: underline;
        }
        
        .datos-factura, .datos-cliente {
            display: grid;
            gap: 5px;
        }
        
        .campo {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        
        .etiqueta {
            font-weight: bold;
            min-width: 120px;
        }
        
        .valor {
            text-align: right;
            flex-grow: 1;
        }
        
        .tabla-productos {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        
        .tabla-productos th {
            text-align: left;
            padding: 6px 8px;
            font-weight: bold;
            border-bottom: 1px solid #000;
            border-top: 1px solid #000;
        }
        
        .tabla-productos td {
            padding: 6px 8px;
            border-bottom: 1px solid #ccc;
        }
        
        .totales {
            margin-top: 15px;
            border-top: 2px solid #000;
            padding-top: 8px;
        }
        
        .total-linea {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        
        .total-final {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #000;
            padding-top: 6px;
            margin-top: 6px;
        }
        
        .detalles-pago {
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #000;
        }
        
        .verificacion {
            margin-top: 15px;
            padding: 10px;
            border: 1px dashed #000;
        }
        
        .qr-section {
            text-align: center;
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #000;
        }
        
        .qr-code {
            display: inline-block;
            margin: 8px 0;
        }
        
        .qr-text {
            font-size: 10px;
            margin-top: 5px;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #000;
            font-size: 10px;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .bordered {
            border: 1px solid #000;
            padding: 8px;
            margin: 5px 0;
        }
        
        .datos-verificacion {
            margin-top: 10px;
            padding: 8px;
            border: 1px solid #000;
        }
        
        .divider {
            border-top: 1px solid #000;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="factura-container">
        <div class="header">
            <h1>FACTURA ORIGINAL</h1>
            <p>NEXUS - ADMINISTRACIÓN DE CONDOMINIOS</p>
            <p>La Paz, BOLIVIA</p>
        </div>
        
        <div class="empresa-info">
            <div class="empresa-nombre">NEXUS</div>
        </div>
        
        <div class="contenido">
            <div class="columna-izquierda">
                <div class="seccion">
                    <div class="seccion-titulo">DATOS DE FACTURA</div>
                    <div class="datos-factura">
                        <div class="campo">
                            <div class="etiqueta">FACTURA No:</div>
                            <div class="valor">' . str_pad($factura_id, 6, '0', STR_PAD_LEFT) . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">FECHA EMISIÓN:</div>
                            <div class="valor">' . $fecha_emision->format('d/m/Y') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">CÓDIGO CONTROL:</div>
                            <div class="valor">' . $codigo_control . '</div>
                        </div>
                    </div>
                </div>
                
                <div class="seccion">
                    <div class="seccion-titulo">DATOS DEL CLIENTE</div>
                    <div class="datos-cliente">
                        <div class="campo">
                            <div class="etiqueta">NOMBRE:</div>
                            <div class="valor">' . $residente_nombre . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">DEPARTAMENTO:</div>
                            <div class="valor">' . ($departamento_info ?: 'N/A') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">NIT/CI:</div>
                            <div class="valor">' . ($nit_cliente ?: 'N/A') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">EMAIL:</div>
                            <div class="valor">' . ($pago_data['residente_email'] ?? 'N/A') . '</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="columna-derecha">
                <div class="seccion">
                    <div class="seccion-titulo">INFORMACIÓN FACTURA</div>
                    <div class="bordered">
                        <div class="campo">
                            <div class="etiqueta">REF:</div>
                            <div class="valor">' . str_pad($factura_id, 6, '0', STR_PAD_LEFT) . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">FECHA:</div>
                            <div class="valor">' . $fecha_emision->format('d/m/Y') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">CÓDIGO:</div>
                            <div class="valor">' . $codigo_control . '</div>
                        </div>
                    </div>
                </div>
                
                <div class="seccion">
                    <div class="seccion-titulo">DETALLES PAGO</div>
                    <div class="detalles-pago">
                        <div class="campo">
                            <div class="etiqueta">FECHA PAGO:</div>
                            <div class="valor">' . $fecha_pago_obj->format('d/m/Y H:i:s') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">MÉTODO:</div>
                            <div class="valor">' . $metodo_pago . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">TRANSACCIÓN:</div>
                            <div class="valor">' . $codigo_transaccion . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">ESTADO:</div>
                            <div class="valor">COMPLETADO</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="divider"></div>
        
        <div class="seccion">
            <div class="seccion-titulo text-center">DESCRIPCIÓN</div>
            <table class="tabla-productos">
                <thead>
                    <tr>
                        <th>DESCRIPCIÓN</th>
                        <th class="text-right">MONTO</th>
                        <th class="text-right">CANT</th>
                        <th class="text-right">SUBTOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>' . $servicio_nombre . '</td>
                        <td class="text-right">Bs. ' . number_format((float)$pago_data['monto'], 2, ',', '.') . '</td>
                        <td class="text-right">1</td>
                        <td class="text-right">Bs. ' . $monto . '</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="totales">
                <div class="total-linea">
                    <div>SUBTOTAL:</div>
                    <div>Bs. ' . $monto . '</div>
                </div>
                <div class="total-linea">
                    <div>DESCUENTO:</div>
                    <div>Bs. 0,00</div>
                </div>
                <div class="total-linea total-final">
                    <div>TOTAL:</div>
                    <div>Bs. ' . $monto . '</div>
                </div>
            </div>
        </div>
        
        <div class="divider"></div>
        
        <div class="contenido">
            <div class="columna-izquierda">
                <div class="seccion">
                    <div class="seccion-titulo">INFORMACIÓN VERIFICACIÓN</div>
                    <div class="verificacion">
                        <div class="campo">
                            <div class="etiqueta">CÓDIGO CONTROL:</div>
                            <div class="valor">' . $codigo_control . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">No FACTURA:</div>
                            <div class="valor">' . str_pad($factura_id, 6, '0', STR_PAD_LEFT) . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">FECHA EMISIÓN:</div>
                            <div class="valor">' . $fecha_emision->format('d/m/Y') . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">NIT/CI:</div>
                            <div class="valor">' . ($nit_cliente ?: 'N/A') . '</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="columna-derecha">
                <div class="seccion">
                    <div class="seccion-titulo">DATOS VERIFICACIÓN</div>
                    <div class="datos-verificacion">
                        <div class="campo">
                            <div class="etiqueta">ID:</div>
                            <div class="valor">' . $factura_id . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">RESIDENTE:</div>
                            <div class="valor">' . substr($residente_nombre, 0, 15) . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">SERVICIO:</div>
                            <div class="valor">' . substr($servicio_nombre, 0, 12) . '</div>
                        </div>
                        <div class="campo">
                            <div class="etiqueta">MONTO:</div>
                            <div class="valor">Bs. ' . $monto . '</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="qr-section">
            <div class="qr-code">
                <img src="' . $qrcode_base64 . '" alt="QR Code" style="width: 120px; height: 120px; display: block; margin: 0 auto;">
            </div>
            <div class="qr-text">
                USE LOS DATOS PARA VERIFICAR LA AUTENTICIDAD DE ESTA FACTURA
            </div>
        </div>
        
        <div class="footer">
            <div>GRACIAS POR SU PREFERENCIA</div>
            <div>NEXUS - ADMINISTRACIÓN DE CONDOMINIOS</div>
        </div>
    </div>
</body>
</html>';

// --- Generar PDF ---
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Guardar y descargar PDF
$filename = "factura_pago_" . $factura_id . ".pdf";

if (!is_dir(__DIR__ . '/facturas')) {
    mkdir(__DIR__ . '/facturas', 0777, true);
}

$filepath = __DIR__ . "/facturas/" . $filename;
file_put_contents($filepath, $dompdf->output());

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo $dompdf->output();

pg_close($conn);
exit;
?>