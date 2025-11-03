<?php
session_start();
include("config.php");

// Validar sesión
if (!isset($_SESSION["usuario_id"]) || !isset($_SESSION["id_residente"])) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit();
}

$residente_id = $_SESSION["id_residente"];
$pago_id = isset($_GET['pago_id']) ? intval($_GET['pago_id']) : 0;

if ($pago_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID de pago inválido']);
    exit();
}

// Consultar datos del pago con factura
$query = "
    SELECT 
        p.id_pago,
        p.monto,
        p.estado_pago,
        p.fecha_pago,
        p.metodo_pago,
        p.codigo_transaccion,
        p.referencia,
        s.nombre AS servicio_nombre,
        s.descripcion AS servicio_descripcion,
        f.id_factura,
        f.fecha_emision,
        f.nit_cliente,
        f.codigo_control,
        f.total
    FROM 
        bdnexus.pago p
    JOIN 
        bdnexus.servicio s ON p.servicio_id = s.id_servicio
    LEFT JOIN 
        bdnexus.factura f ON p.factura_id = f.id_factura
    WHERE 
        p.id_pago = $1 
        AND p.residente_id = $2
";

$result = pg_query_params($conn, $query, [$pago_id, $residente_id]);

if (!$result || pg_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'error' => 'Pago no encontrado']);
    exit();
}

$pago = pg_fetch_assoc($result);

// Formatear fecha
$fecha_obj = new DateTime($pago['fecha_pago']);
$pago['fecha_emision'] = $fecha_obj->format('d/m/Y H:i');

// Si no tiene factura, generar una ahora
if (empty($pago['id_factura'])) {
    $codigo_control = strtoupper(substr(md5($pago_id . date('YmdHis')), 0, 16));
    
    $query_insert_factura = "
        INSERT INTO bdnexus.factura (
            pago_id,
            fecha_emision,
            total,
            nit_cliente,
            codigo_control
        ) VALUES ($1, CURRENT_DATE, $2, $3, $4)
        RETURNING id_factura, fecha_emision, codigo_control
    ";
    
    $result_factura = pg_query_params($conn, $query_insert_factura, [
        $pago_id,
        $pago['monto'],
        '0',
        $codigo_control
    ]);
    
    if ($result_factura) {
        $factura_data = pg_fetch_assoc($result_factura);
        $pago['id_factura'] = $factura_data['id_factura'];
        $pago['codigo_control'] = $factura_data['codigo_control'];
        
        // Actualizar el pago con el ID de la factura
        $query_update = "UPDATE bdnexus.pago SET factura_id = $1 WHERE id_pago = $2";
        pg_query_params($conn, $query_update, [$pago['id_factura'], $pago_id]);
    }
}

// Retornar datos en JSON
echo json_encode([
    'success' => true,
    'factura' => $pago
]);

pg_close($conn);
?>