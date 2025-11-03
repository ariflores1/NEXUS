<?php
session_start();
include("config.php");

// Validar sesión
if (!isset($_SESSION["usuario_id"]) || !isset($_SESSION["id_residente"])) {
    header("Location: iniciosesion.php");
    exit();
}

$residente_id = $_SESSION["id_residente"];

// Validar que sea POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pagos.php?error=Método no permitido");
    exit();
}

// Obtener datos del formulario
$concepto_id = isset($_POST['concepto_id']) ? trim($_POST['concepto_id']) : '';
$monto = isset($_POST['monto']) ? floatval($_POST['monto']) : 0;
$metodo_pago = isset($_POST['metodo_pago']) ? trim($_POST['metodo_pago']) : '';
$reserva_id = isset($_POST['reserva_id']) && !empty($_POST['reserva_id']) ? intval($_POST['reserva_id']) : null;
$pago_id = isset($_POST['pago_id']) && !empty($_POST['pago_id']) ? trim($_POST['pago_id']) : null;
$tipo_pago = isset($_POST['tipo_pago']) ? trim($_POST['tipo_pago']) : 'servicio';

// Datos adicionales según método de pago
$numero_tarjeta = isset($_POST['numero_tarjeta']) ? $_POST['numero_tarjeta'] : null;
$cvv = isset($_POST['cvv']) ? $_POST['cvv'] : null;
$fecha_vencimiento = isset($_POST['fecha_vencimiento']) ? $_POST['fecha_vencimiento'] : null;
$nombre_titular = isset($_POST['nombre_titular']) ? $_POST['nombre_titular'] : null;
$referencia = isset($_POST['referencia']) ? trim($_POST['referencia']) : null;
$referencia_qr = isset($_POST['referencia_qr']) ? trim($_POST['referencia_qr']) : null;

// Si es pago QR, usar la referencia QR
if ($metodo_pago === 'QR' && !empty($referencia_qr)) {
    $referencia = 'QR-' . $referencia_qr;
}

// Validaciones básicas
if (empty($concepto_id)) {
    header("Location: pagos.php?error=Concepto de pago inválido");
    exit();
}

if ($monto <= 0) {
    header("Location: pagos.php?error=Monto inválido");
    exit();
}

if (empty($metodo_pago)) {
    header("Location: pagos.php?error=Método de pago requerido");
    exit();
}

// Generar código de transacción único
$codigo_transaccion = 'TXN-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

// Iniciar transacción
pg_query($conn, "BEGIN");

try {
    // CASO 1: PAGO DE CONSUMO
    if ($tipo_pago === 'consumo' && strpos($pago_id, 'consumo_') === 0) {
        $consumo_id = str_replace('consumo_', '', $pago_id);
        
        // Verificar que el consumo existe y está pendiente
        $query_check_consumo = "
            SELECT 
                id_consumo, 
                tipo_consumo,
                descripcion,
                monto_total,
                estado
            FROM bdnexus.consumo 
            WHERE id_consumo = $1 
              AND residente_id = $2
              AND estado = 'pendiente'
        ";
        
        $result_check = pg_query_params($conn, $query_check_consumo, [$consumo_id, $residente_id]);
        
        if (!$result_check || pg_num_rows($result_check) === 0) {
            throw new Exception("Consumo no encontrado o ya fue pagado");
        }
        
        $consumo_data = pg_fetch_assoc($result_check);
        $tipo_consumo = $consumo_data['tipo_consumo'];
        $descripcion_consumo = $consumo_data['descripcion'];
        
        // Crear el pago para el consumo
        $query_insert_pago = "
            INSERT INTO bdnexus.pago (
                residente_id,
                servicio_id,
                monto,
                estado_pago,
                estado,
                metodo_pago,
                codigo_transaccion,
                referencia,
                fecha_pago,
                created_at,
                descripcion_extra
            ) VALUES ($1, $2, $3, 'completado', 'Completado', $4, $5, $6, NOW(), NOW(), $7)
            RETURNING id_pago
        ";
        
        // Usar un servicio genérico para consumos o crear uno específico
        $servicio_consumo_id = 1; // Puedes ajustar esto según tu estructura
        
        $result = pg_query_params($conn, $query_insert_pago, [
            $residente_id,
            $servicio_consumo_id,
            $monto,
            $metodo_pago,
            $codigo_transaccion,
            $referencia,
            "Consumo: " . $tipo_consumo . " - " . $descripcion_consumo
        ]);
        
        if (!$result) {
            throw new Exception("Error al crear el pago del consumo: " . pg_last_error($conn));
        }
        
        $id_pago_procesado = pg_fetch_result($result, 0, 'id_pago');
        
        // Actualizar el estado del consumo a pagado
        $update_consumo = "
            UPDATE bdnexus.consumo 
            SET estado = 'pagado' 
            WHERE id_consumo = $1 AND residente_id = $2
        ";
        $result_update = pg_query_params($conn, $update_consumo, [$consumo_id, $residente_id]);
        
        if (!$result_update) {
            throw new Exception("Error al actualizar estado del consumo");
        }
        
        // Registrar en auditoría
        $auditoria_query = "
            INSERT INTO bdnexus.auditoria (operacion, tabla_afectada, datos_nuevos, usuario_id)
            VALUES ('UPDATE', 'consumo', $1, $2)
        ";
        pg_query_params($conn, $auditoria_query, [
            json_encode([
                'id_consumo' => $consumo_id, 
                'nuevo_estado' => 'pagado',
                'pago_asociado' => $id_pago_procesado
            ]),
            $_SESSION["usuario_id"]
        ]);
    }
    // CASO 2: Si hay un pago_id numérico, actualizar el pago existente
    elseif ($pago_id !== null && is_numeric($pago_id)) {
        $pago_id_num = intval($pago_id);
        
        $query_update_pago = "
            UPDATE bdnexus.pago 
            SET 
                estado_pago = 'completado',
                estado = 'Completado',
                metodo_pago = $1,
                codigo_transaccion = $2,
                referencia = $3,
                fecha_pago = NOW()
            WHERE 
                id_pago = $4 
                AND residente_id = $5
                AND estado_pago != 'completado'
            RETURNING id_pago
        ";
        
        $result = pg_query_params($conn, $query_update_pago, [
            $metodo_pago,
            $codigo_transaccion,
            $referencia,
            $pago_id_num,
            $residente_id
        ]);
        
        if (!$result || pg_num_rows($result) === 0) {
            throw new Exception("No se pudo actualizar el pago o ya fue procesado");
        }
        
        $id_pago_procesado = pg_fetch_result($result, 0, 'id_pago');
        
        // Si el pago estaba asociado a una reserva, actualizar estado de la reserva
        $query_check_reserva = "SELECT reserva_id FROM bdnexus.pago WHERE id_pago = $1";
        $result_reserva = pg_query_params($conn, $query_check_reserva, [$id_pago_procesado]);
        
        if ($result_reserva && pg_num_rows($result_reserva) > 0) {
            $reserva_id_asociada = pg_fetch_result($result_reserva, 0, 'reserva_id');
            
            if ($reserva_id_asociada) {
                $query_update_reserva = "
                    UPDATE bdnexus.reserva 
                    SET estado_reserva = 'Confirmada'
                    WHERE id_reserva = $1
                ";
                pg_query_params($conn, $query_update_reserva, [$reserva_id_asociada]);
            }
        }
    }
    // CASO 3: Si hay reserva_id sin pago previo, crear nuevo pago
    elseif ($reserva_id !== null) {
        // Verificar que la reserva existe y es del residente
        $query_check_reserva = "
            SELECT r.id_reserva, r.estado_reserva
            FROM bdnexus.reserva r
            WHERE r.id_reserva = $1 
              AND r.residente_id = $2
              AND r.estado_reserva = 'Pendiente'
        ";
        
        $result_check = pg_query_params($conn, $query_check_reserva, [$reserva_id, $residente_id]);
        
        if (!$result_check || pg_num_rows($result_check) === 0) {
            throw new Exception("Reserva no encontrada o no está pendiente");
        }
        
        // Crear el pago
        $query_insert_pago = "
            INSERT INTO bdnexus.pago (
                residente_id,
                servicio_id,
                monto,
                estado_pago,
                estado,
                metodo_pago,
                codigo_transaccion,
                referencia,
                reserva_id,
                fecha_pago,
                created_at
            ) VALUES ($1, $2, $3, 'completado', 'Completado', $4, $5, $6, $7, NOW(), NOW())
            RETURNING id_pago
        ";
        
        $result = pg_query_params($conn, $query_insert_pago, [
            $residente_id,
            $concepto_id,
            $monto,
            $metodo_pago,
            $codigo_transaccion,
            $referencia,
            $reserva_id
        ]);
        
        if (!$result) {
            throw new Exception("Error al crear el pago: " . pg_last_error($conn));
        }
        
        $id_pago_procesado = pg_fetch_result($result, 0, 'id_pago');
        
        // Actualizar estado de la reserva a Confirmada
        $query_update_reserva = "
            UPDATE bdnexus.reserva 
            SET estado_reserva = 'Confirmada'
            WHERE id_reserva = $1
        ";
        
        $result_update = pg_query_params($conn, $query_update_reserva, [$reserva_id]);
        
        if (!$result_update) {
            throw new Exception("Error al actualizar estado de reserva");
        }
    }
    // CASO 4: Pago regular nuevo (sin reserva)
    else {
        $query_insert_pago = "
            INSERT INTO bdnexus.pago (
                residente_id,
                servicio_id,
                monto,
                estado_pago,
                estado,
                metodo_pago,
                codigo_transaccion,
                referencia,
                fecha_pago,
                created_at
            ) VALUES ($1, $2, $3, 'completado', 'Completado', $4, $5, $6, NOW(), NOW())
            RETURNING id_pago
        ";
        
        $result = pg_query_params($conn, $query_insert_pago, [
            $residente_id,
            $concepto_id,
            $monto,
            $metodo_pago,
            $codigo_transaccion,
            $referencia
        ]);
        
        if (!$result) {
            throw new Exception("Error al crear el pago: " . pg_last_error($conn));
        }
        
        $id_pago_procesado = pg_fetch_result($result, 0, 'id_pago');
    }
    
    // Generar factura automáticamente
    $nit_cliente = '0'; // Puedes obtener el NIT del residente si lo tienes
    
    // Generar código de control (simplificado - en producción usar dosificación real)
    $codigo_control = strtoupper(substr(md5($id_pago_procesado . date('YmdHis')), 0, 16));
    
    $query_insert_factura = "
        INSERT INTO bdnexus.factura (
            pago_id,
            fecha_emision,
            total,
            nit_cliente,
            codigo_control
        ) VALUES ($1, CURRENT_DATE, $2, $3, $4)
        RETURNING id_factura
    ";
    
    $result_factura = pg_query_params($conn, $query_insert_factura, [
        $id_pago_procesado,
        $monto,
        $nit_cliente,
        $codigo_control
    ]);
    
    if ($result_factura) {
        $id_factura = pg_fetch_result($result_factura, 0, 'id_factura');
        
        // Actualizar el pago con el ID de la factura
        $query_update_pago_factura = "
            UPDATE bdnexus.pago 
            SET factura_id = $1 
            WHERE id_pago = $2
        ";
        pg_query_params($conn, $query_update_pago_factura, [$id_factura, $id_pago_procesado]);
    }
    
    // Registrar en log de actividad
    $query_log = "
        INSERT INTO bdnexus.log_actividad (
            usuario_id,
            accion,
            fecha
        ) VALUES ($1, $2, NOW())
    ";
    
    $accion_log = "Pago procesado: Bs. " . $monto . " - Método: " . $metodo_pago . " - Código: " . $codigo_transaccion;
    
    if ($tipo_pago === 'consumo') {
        $accion_log .= " - Tipo: Consumo";
    } elseif ($reserva_id !== null) {
        $accion_log .= " - Tipo: Reserva";
    } else {
        $accion_log .= " - Tipo: Servicio";
    }
    
    pg_query_params($conn, $query_log, [$_SESSION["usuario_id"], $accion_log]);
    
    // Crear notificación para el residente
    $mensaje_notificacion = "Tu pago de Bs. " . number_format($monto, 2) . " ha sido procesado exitosamente. Código de transacción: " . $codigo_transaccion;
    
    $query_notificacion = "
        INSERT INTO bdnexus.notificacion (
            usuario_id,
            mensaje,
            fecha,
            leido
        ) VALUES ($1, $2, NOW(), false)
    ";
    pg_query_params($conn, $query_notificacion, [$_SESSION["usuario_id"], $mensaje_notificacion]);
    
    // Commit de la transacción
    pg_query($conn, "COMMIT");
    
    // Redirigir con éxito
    header("Location: pagos.php?pago_exitoso=1&codigo=" . $codigo_transaccion);
    exit();
    
} catch (Exception $e) {
    // Rollback en caso de error
    pg_query($conn, "ROLLBACK");
    
    // Registrar error en log
    error_log("Error procesando pago: " . $e->getMessage());
    
    // Redirigir con error
    header("Location: pagos.php?error=" . urlencode($e->getMessage()));
    exit();
}

pg_close($conn);
?>