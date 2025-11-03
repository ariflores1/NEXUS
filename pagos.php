    <?php
    session_start();
    include("config.php");

    // Validar sesión
    if (!isset($_SESSION["usuario_id"])) {
        header("Location: iniciosesion.php");
        exit();
    }

    $usuario_id = $_SESSION["usuario_id"];

    // Obtener datos del residente
    $query_residente_details = "
        SELECT
            r.id_residente,
            r.nombre AS residente_nombre,
            r.bloque AS residente_bloque,
            d.piso,
            d.codigo AS departamento_codigo,
            u.nombre AS usuario_nombre,
            u.email AS usuario_email
        FROM
            bdnexus.residente r
        JOIN
            bdnexus.usuario u ON r.usuario_id = u.id_usuario
        LEFT JOIN
            bdnexus.departamento d ON r.departamento_id = d.id_departamento
        WHERE
            r.usuario_id = $1
    ";
    $result_residente_details = pg_query_params($conn, $query_residente_details, [$usuario_id]);

    if (!$result_residente_details || pg_num_rows($result_residente_details) === 0) {
        die("Error: Este usuario no está registrado como residente.");
    }

    $residente_data = pg_fetch_assoc($result_residente_details);
    $residente_id = $residente_data["id_residente"];
    $_SESSION["id_residente"] = $residente_id;

    $usuario_nombre = htmlspecialchars($residente_data["usuario_nombre"]);
    $usuario_iniciales = strtoupper(substr($usuario_nombre, 0, 1) . (strpos($usuario_nombre, ' ') !== false ? substr(strrchr($usuario_nombre, ' '), 1, 1) : ''));

    // Construir info del departamento
    $departamento_info = "Información no disponible";
    $departamento_bloque = htmlspecialchars($residente_data["residente_bloque"]);
    $departamento_codigo = htmlspecialchars($residente_data["departamento_codigo"]);
    $piso = htmlspecialchars($residente_data["piso"]);

    if (!empty($departamento_bloque) && !empty($departamento_codigo)) {
        $departamento_info = "Bloque " . $departamento_bloque . " - Dpto. " . $departamento_codigo;
    } elseif (!empty($piso) && !empty($departamento_codigo)) {
        $departamento_info = "Piso " . $piso . " - Dpto. " . $departamento_codigo;
    } elseif (!empty($departamento_codigo)) {
        $departamento_info = "Dpto. " . $departamento_codigo;
    } elseif (!empty($departamento_bloque)) {
        $departamento_info = "Bloque " . $departamento_bloque;
    }

    // Función auxiliar para obtener ID de consumo general
    function obtenerIdConsumoGeneral($concepto, $residente_id) {
        global $conn;
        
        // Extraer el concepto base (sin el mes)
        $concepto_base = trim($concepto);
        
        // Buscar el consumo general más reciente con ese concepto
        $query = "
            SELECT id 
            FROM bdnexus.consumos_generales 
            WHERE concepto = $1 
            AND mes_vigencia >= DATE_TRUNC('month', CURRENT_DATE - INTERVAL '2 month')
            ORDER BY mes_vigencia DESC 
            LIMIT 1
        ";
        
        $result = pg_query_params($conn, $query, [$concepto_base]);
        
        if ($result && pg_num_rows($result) > 0) {
            return pg_fetch_result($result, 0, 'id');
        }
        
        return null;
    }

    // ===== PROCESAR PAGO SIMULADO =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['procesar_pago_simulado'])) {
        $pago_id = $_POST['pago_id'];
        $tipo_pago = $_POST['tipo_pago'];
        $monto = $_POST['monto'];
        $metodo_pago = $_POST['metodo_pago'];
        $concepto = $_POST['concepto'] ?? '';
        
        // Generar código de transacción único
        $codigo_transaccion = 'TXN-' . date('YmdHis') . '-' . rand(1000, 9999);
        $id_pago_generado = null;
        $result = false;
        
        if ($tipo_pago === 'pago_directo') {
            // Actualizar pago existente - CAMBIADO: usar estado en lugar de estado_pago
            $update_pago = "
                UPDATE bdnexus.pago 
                SET estado = 'completado', 
                    metodo_pago = $1,
                    codigo_transaccion = $2,
                    fecha_pago = NOW(),
                    concepto = COALESCE(concepto, $3)
                WHERE id_pago = $4 AND residente_id = $5
                RETURNING id_pago
            ";
            $result = pg_query_params($conn, $update_pago, [
                $metodo_pago, 
                $codigo_transaccion, 
                $concepto,
                $pago_id, 
                $residente_id
            ]);
            
            if ($result) {
                $id_pago_generado = pg_fetch_result($result, 0, 'id_pago');
            }
            
        } elseif ($tipo_pago === 'consumo_individual') {
            // Actualizar consumo individual
            $update_consumo = "
                UPDATE bdnexus.consumo 
                SET estado = 'pagado'
                WHERE id_consumo = $1 AND residente_id = $2
            ";
            $result = pg_query_params($conn, $update_consumo, [$pago_id, $residente_id]);
            
            // Crear registro de pago para el consumo - CAMBIADO: usar estado en lugar de estado_pago
            $insert_pago_consumo = "
                INSERT INTO bdnexus.pago (
                    residente_id, servicio_id, monto, estado, 
                    metodo_pago, codigo_transaccion, fecha_pago, concepto
                ) 
                VALUES ($1, 1, $2, 'completado', $3, $4, NOW(), $5)
                RETURNING id_pago
            ";
            $concepto_completo = 'Consumo Individual: ' . $concepto;
            $result_pago = pg_query_params($conn, $insert_pago_consumo, [
                $residente_id, $monto, $metodo_pago, $codigo_transaccion, $concepto_completo
            ]);
            
            if ($result_pago) {
                $id_pago_generado = pg_fetch_result($result_pago, 0, 'id_pago');
                $result = true;
            }
            
        } elseif ($tipo_pago === 'consumo_general') {
            // Obtener el ID del consumo general
            $consumo_general_id = obtenerIdConsumoGeneral($concepto, $residente_id);
            
            // Crear pago para consumo general con relación directa - CAMBIADO: usar estado en lugar de estado_pago
            $mes_actual = date('Y-m-01');
            $concepto_completo = 'Consumo General: ' . $concepto . ' (' . date('F Y') . ')';
            
            $insert_pago_general = "
                INSERT INTO bdnexus.pago (
                    residente_id, servicio_id, monto, estado, 
                    metodo_pago, codigo_transaccion, fecha_pago, concepto,
                    consumo_general_id
                ) 
                VALUES ($1, 2, $2, 'completado', $3, $4, NOW(), $5, $6)
                RETURNING id_pago
            ";
            
            $result = pg_query_params($conn, $insert_pago_general, [
                $residente_id, $monto, $metodo_pago, $codigo_transaccion, $concepto_completo,
                $consumo_general_id
            ]);
            
            if (!$result) {
                $error = pg_last_error($conn);
                error_log("ERROR al insertar pago: " . $error);
                
                // Intentar con inserción simplificada (sin consumo_general_id)
                $insert_pago_simple = "
                    INSERT INTO bdnexus.pago (
                        residente_id, monto, estado, 
                        metodo_pago, codigo_transaccion, fecha_pago, concepto
                    ) 
                    VALUES ($1, $2, 'completado', $3, $4, NOW(), $5)
                    RETURNING id_pago
                ";
                
                $result = pg_query_params($conn, $insert_pago_simple, [
                    $residente_id, $monto, $metodo_pago, $codigo_transaccion, $concepto_completo
                ]);
                
                if ($result) {
                    $id_pago_generado = pg_fetch_result($result, 0, 'id_pago');
                }
            } else {
                $id_pago_generado = pg_fetch_result($result, 0, 'id_pago');
            }
        }
        
        if ($result && $id_pago_generado) {
            $_SESSION['pago_exitoso'] = [
                'codigo_transaccion' => $codigo_transaccion,
                'monto' => $monto,
                'metodo_pago' => $metodo_pago,
                'id_pago' => $id_pago_generado,
                'concepto' => $concepto
            ];
            header("Location: pagos.php?exito=pago_procesado");
            exit();
        } else {
            // Mostrar error
            $error_msg = pg_last_error($conn);
            $_SESSION['error_pago'] = "Error al procesar el pago: " . $error_msg;
            header("Location: pagos.php?error=pago_fallido");
            exit();
        }
    }

    // 1. TOTAL PENDIENTE (CON RELACIÓN DIRECTA) - CAMBIADO: usar estado en lugar de estado_pago
    $total_pendiente_query = "
        SELECT COALESCE((
            -- Pagos pendientes directos
            (SELECT COALESCE(SUM(p.monto), 0) 
            FROM bdnexus.pago p 
            WHERE p.residente_id = $1 
            AND p.estado = 'pendiente')
            +
            -- Consumos individuales pendientes
            (SELECT COALESCE(SUM(c.monto_total), 0) 
            FROM bdnexus.consumo c 
            WHERE c.residente_id = $1 
            AND c.estado = 'pendiente')
            +
            -- Consumos generales PENDIENTES (excluyendo los ya pagados)
            (SELECT COALESCE(SUM(cg.monto_base + COALESCE(cg.monto_extra, 0)), 0) 
            FROM bdnexus.consumos_generales cg 
            WHERE cg.mes_vigencia >= DATE_TRUNC('month', CURRENT_DATE - INTERVAL '2 month')
            AND NOT EXISTS (
                SELECT 1 FROM bdnexus.pago p 
                WHERE p.consumo_general_id = cg.id 
                AND p.residente_id = $1 
                AND p.estado = 'completado'
            ))
        ), 0) AS total_pendiente
    ";
    $result_total_pendiente = pg_query_params($conn, $total_pendiente_query, [$residente_id]);
    $total_pendiente = $result_total_pendiente ? pg_fetch_result($result_total_pendiente, 0, 'total_pendiente') : 0;
    $total_pendiente_formatted = number_format((float)$total_pendiente, 2, ',', '.');

    // 2. PRÓXIMO VENCIMIENTO - CAMBIADO: usar estado en lugar de estado_pago
    $proximo_vencimiento_query = "
        SELECT fecha, descripcion
        FROM (
            SELECT 
                p.fecha_pago as fecha,
                COALESCE(p.concepto, s.nombre) as descripcion
            FROM bdnexus.pago p
            LEFT JOIN bdnexus.servicio s ON p.servicio_id = s.id_servicio
            WHERE p.residente_id = $1 
            AND p.estado = 'pendiente'
            AND p.fecha_pago >= CURRENT_DATE
            
            UNION ALL
            
            SELECT 
                c.fecha_consumo as fecha,
                CONCAT('Consumo: ', c.tipo_consumo) as descripcion
            FROM bdnexus.consumo c
            WHERE c.residente_id = $1
            AND c.estado = 'pendiente'
            AND c.fecha_consumo >= CURRENT_DATE
            
            UNION ALL
            
            SELECT 
                (DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month' - INTERVAL '1 day')::date as fecha,
                'Consumos generales del mes' as descripcion
            FROM bdnexus.consumos_generales
            WHERE mes_vigencia >= DATE_TRUNC('month', CURRENT_DATE - INTERVAL '2 month')
            LIMIT 1
        ) AS vencimientos
        ORDER BY fecha ASC
        LIMIT 1
    ";
    $result_proximo_vencimiento = pg_query_params($conn, $proximo_vencimiento_query, [$residente_id]);
    $row_vencimiento = $result_proximo_vencimiento ? pg_fetch_assoc($result_proximo_vencimiento) : null;

    $proximo_vencimiento = "N/A";
    $proximo_vencimiento_descripcion = "Sin vencimientos próximos";

    if ($row_vencimiento && !empty($row_vencimiento['fecha'])) {
        $fecha_vencimiento_raw = $row_vencimiento['fecha'];
        $date_obj = new DateTime($fecha_vencimiento_raw);
        
        $meses_es = [
            'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo',
            'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio',
            'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre',
            'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
        ];
        $mes_en = $date_obj->format('F');
        $mes_es = $meses_es[$mes_en] ?? $mes_en;
        $proximo_vencimiento = $date_obj->format('d') . ' de ' . $mes_es;
        $proximo_vencimiento_descripcion = $row_vencimiento['descripcion'];
    }

    // 3. PAGADO ESTE MES - CAMBIADO: usar estado en lugar de estado_pago
    $pagado_este_mes_query = "
        SELECT COALESCE(SUM(p.monto), 0) AS total
        FROM bdnexus.pago p
        WHERE p.residente_id = $1
        AND p.estado = 'completado'
        AND p.fecha_pago >= DATE_TRUNC('month', CURRENT_DATE)
        AND p.fecha_pago < DATE_TRUNC('month', CURRENT_DATE) + INTERVAL '1 month'
    ";
    $result_pagado_este_mes = pg_query_params($conn, $pagado_este_mes_query, [$residente_id]);
    $pagado_este_mes = $result_pagado_este_mes ? pg_fetch_result($result_pagado_este_mes, 0, 'total') : 0;
    $pagado_este_mes_formatted = number_format((float)$pagado_este_mes, 2, ',', '.');

    // 4. LISTA DE PAGOS Y CONSUMOS PENDIENTES - CAMBIADO: usar estado en lugar de estado_pago
    $pagos_pendientes_query = "
        SELECT
            p.id_pago AS id,
            'pago' AS tipo,
            p.monto,
            p.estado AS estado,
            p.fecha_pago AS fecha,
            COALESCE(p.concepto, s.nombre, 'Pago') AS servicio_nombre,
            COALESCE(p.concepto, s.descripcion, s.nombre, 'Pago pendiente') AS servicio_descripcion,
            p.metodo_pago,
            p.codigo_transaccion,
            p.factura_id,
            NULL AS tipo_consumo,
            NULL AS descripcion_consumo,
            NULL AS cantidad,
            NULL AS precio_unitario
        FROM
            bdnexus.pago p
        LEFT JOIN
            bdnexus.servicio s ON p.servicio_id = s.id_servicio
        WHERE
            p.residente_id = $1 
            AND p.estado = 'pendiente'
        
        UNION ALL
        
        SELECT
            c.id_consumo AS id,
            'consumo' AS tipo,
            c.monto_total AS monto,
            c.estado,
            c.fecha_consumo AS fecha,
            c.tipo_consumo AS servicio_nombre,
            c.descripcion AS servicio_descripcion,
            NULL AS metodo_pago,
            NULL AS codigo_transaccion,
            NULL AS factura_id,
            c.tipo_consumo,
            c.descripcion,
            c.cantidad,
            c.precio_unitario
        FROM
            bdnexus.consumo c
        WHERE
            c.residente_id = $1 
            AND c.estado = 'pendiente'
        
        ORDER BY fecha ASC
    ";
    $result_pagos_pendientes = pg_query_params($conn, $pagos_pendientes_query, [$residente_id]);
    $pagos_pendientes = $result_pagos_pendientes ? pg_fetch_all($result_pagos_pendientes) : [];

    // 5. HISTORIAL DE PAGOS - CAMBIADO: usar estado en lugar de estado_pago
    $historial_pagos_query = "
        SELECT
            p.id_pago,
            p.monto,
            p.estado,
            p.fecha_pago,
            COALESCE(p.concepto, s.nombre, 'Pago sin concepto') AS servicio_nombre,
            COALESCE(p.concepto, s.descripcion, 'Sin descripción') AS servicio_descripcion,
            p.metodo_pago,
            p.codigo_transaccion,
            p.factura_id
        FROM
            bdnexus.pago p
        LEFT JOIN
            bdnexus.servicio s ON p.servicio_id = s.id_servicio
        WHERE
            p.residente_id = $1 
            AND p.estado = 'completado'
        ORDER BY
            p.fecha_pago DESC
        LIMIT 50
    ";
    $result_historial_pagos = pg_query_params($conn, $historial_pagos_query, [$residente_id]);
    $historial_pagos = $result_historial_pagos ? pg_fetch_all($result_historial_pagos) : [];

    // 6. CONSUMOS INDIVIDUALES
    $consumos_query = "
        SELECT 
            id_consumo,
            tipo_consumo,
            descripcion,
            monto_total,
            cantidad,
            precio_unitario,
            fecha_consumo,
            estado,
            created_at
        FROM bdnexus.consumo
        WHERE residente_id = $1 
        ORDER BY fecha_consumo DESC
        LIMIT 50
    ";
    $result_consumos = pg_query_params($conn, $consumos_query, [$residente_id]);
    $consumos_individuales = $result_consumos ? pg_fetch_all($result_consumos) : [];

    // 7. CONSUMOS GENERALES (CON RELACIÓN DIRECTA) - CAMBIADO: usar estado en lugar de estado_pago
    $consumos_generales_query = "
        SELECT 
            cg.*, 
            (cg.monto_base + COALESCE(cg.monto_extra, 0)) as monto_total,
            TO_CHAR(cg.mes_vigencia, 'YYYY-MM') as mes_vigencia_format,
            EXISTS(
                SELECT 1 
                FROM bdnexus.pago p 
                WHERE p.consumo_general_id = cg.id
                AND p.residente_id = $1 
                AND p.estado = 'completado'
            ) as esta_pagado
        FROM bdnexus.consumos_generales cg
        WHERE cg.mes_vigencia >= DATE_TRUNC('month', CURRENT_DATE - INTERVAL '2 month')
        ORDER BY cg.mes_vigencia DESC, cg.id ASC
    ";
    $result_consumos_generales = pg_query_params($conn, $consumos_generales_query, [$residente_id]);
    $consumos_generales = $result_consumos_generales ? pg_fetch_all($result_consumos_generales) : [];

    // Calcular total de consumos generales PENDIENTES
    $total_consumos_generales = 0;
    if ($consumos_generales) {
        foreach ($consumos_generales as $cg) {
            if ($cg['esta_pagado'] !== 't') {
                $total_consumos_generales += ($cg['monto_base'] + $cg['monto_extra']);
            }
        }
    }

    // 8. SERVICIOS
    $services = [];
    $sql_services = "SELECT id_servicio, nombre, costo FROM bdnexus.servicio ORDER BY nombre";
    $result_services = pg_query($conn, $sql_services);
    if ($result_services && pg_num_rows($result_services) > 0) {
        while($row = pg_fetch_assoc($result_services)) {
            $services[] = $row;
        }
    }

    ?>

    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Gestión Financiera - Nexus</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
        <link rel="stylesheet" href="pagos.css">
        <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
        <style>
            .payment-form {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                border: 1px solid #e9ecef;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .form-group label {
                display: block;
                margin-bottom: 5px;
                font-weight: 500;
                color: #495057;
            }
            
            .form-group input,
            .form-group select {
                width: 100%;
                padding: 10px;
                border: 1px solid #ced4da;
                border-radius: 4px;
                font-size: 14px;
                transition: border-color 0.3s;
            }
            
            .form-group input:focus,
            .form-group select:focus {
                outline: none;
                border-color: #007bff;
                box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
            }
            
            .form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            
            .form-section {
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 1px solid #e9ecef;
            }
            
            .form-section-title {
                font-size: 16px;
                font-weight: 600;
                color: #495057;
                margin-bottom: 15px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .payment-method-tabs {
                display: flex;
                gap: 10px;
                margin-bottom: 20px;
                border-bottom: 1px solid #e9ecef;
                padding-bottom: 10px;
            }
            
            .payment-method-tab {
                padding: 10px 20px;
                border: none;
                background: #f8f9fa;
                border-radius: 4px;
                cursor: pointer;
                transition: all 0.3s;
                font-size: 14px;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .payment-method-tab.active {
                background: #007bff;
                color: white;
            }
            
            .payment-method-content {
                display: none;
            }
            
            .payment-method-content.active {
                display: block;
            }
            
            .qr-section {
                text-align: center;
                padding: 20px;
            }
            
            .qr-code-container {
                margin: 20px auto;
                padding: 20px;
                background: white;
                border-radius: 8px;
                display: inline-block;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            
            .payment-details {
                background: #e7f3ff;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                border-left: 4px solid #007bff;
            }
            
            .payment-detail-item {
                display: flex;
                justify-content: space-between;
                margin-bottom: 8px;
                font-size: 14px;
            }
            
            .payment-detail-item:last-child {
                margin-bottom: 0;
            }
            
            .payment-detail-item strong {
                color: #495057;
            }
        </style>
    </head>
    <body>
        <div class="container">
<aside class="sidebar-left">
    <div class="sidebar-header">
        <div class="logo-container">
            <i class="fas fa-building"></i>
        </div>
    </div>
    
    <div class="user-badge">
        <div class="user-avatar"><?php echo $usuario_iniciales; ?></div>
        <div class="user-info">
            <h3><?php echo $usuario_nombre; ?></h3>
            <p><?php echo $departamento_info; ?></p>
        </div>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Panel</span>
            </a>
        </li>
        <li>
            <a href="pagos.php" class="menu-item active">
                <i class="fas fa-file-invoice-dollar"></i>
                <span>Finanzas</span>
            </a>
        </li>
        <li>
            <a href="areas_comunes.php" class="menu-item">
                <i class="fas fa-calendar-check"></i>
                <span>Reservas</span>
            </a>
        </li>
        <li>
            <a href="comunicacionInt.php" class="menu-item">
                <i class="fas fa-comments"></i>
                <span>Comunicación</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</aside>
            
            <div class="main-content">
                <header class="header">
                    <div>
                        <h1>Gestión Financiera</h1>
                        <p>Control de pagos, facturación y reportes financieros</p>
                    </div>
                </header>

                <?php if (isset($_GET['exito']) && $_GET['exito'] === 'pago_procesado' && isset($_SESSION['pago_exitoso'])): 
                    $pago_exitoso = $_SESSION['pago_exitoso'];
                    unset($_SESSION['pago_exitoso']);
                ?>
                    <div class="payment-success">
                        <i class="fas fa-check-circle"></i>
                        <h3>¡Pago Procesado Exitosamente!</h3>
                        <div class="transaction-details">
                            <div class="transaction-detail">
                                <span>Código de Transacción:</span>
                                <strong><?php echo $pago_exitoso['codigo_transaccion']; ?></strong>
                            </div>
                            <div class="transaction-detail">
                                <span>Concepto:</span>
                                <strong><?php echo htmlspecialchars($pago_exitoso['concepto']); ?></strong>
                            </div>
                            <div class="transaction-detail">
                                <span>Monto:</span>
                                <strong>Bs. <?php echo number_format($pago_exitoso['monto'], 2, ',', '.'); ?></strong>
                            </div>
                            <div class="transaction-detail">
                                <span>Método de Pago:</span>
                                <strong><?php echo htmlspecialchars($pago_exitoso['metodo_pago']); ?></strong>
                            </div>
                            <div class="transaction-detail">
                                <span>Fecha:</span>
                                <strong><?php echo date('d/m/Y H:i'); ?></strong>
                            </div>
                        </div>
                        <p>Tu pago ha sido procesado correctamente.</p>
                        
                        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
                            <a href="generar_factura_pdf.php?id_pago=<?php echo $pago_exitoso['id_pago']; ?>" 
                            class="btn-primary" target="_blank" style="text-decoration: none;">
                                <i class="fas fa-file-pdf"></i> Descargar Factura PDF
                            </a>
                            <button class="btn-secondary" onclick="cerrarMensajeExito()">
                                <i class="fas fa-times"></i> Cerrar
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'pago_fallido' && isset($_SESSION['error_pago'])): 
                    $error_pago = $_SESSION['error_pago'];
                    unset($_SESSION['error_pago']);
                ?>
                    <div class="payment-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Error en el Procesamiento del Pago</h3>
                        <p><?php echo htmlspecialchars($error_pago); ?></p>
                        <button class="btn-secondary" onclick="cerrarMensajeError()">
                            <i class="fas fa-times"></i> Cerrar
                        </button>
                    </div>
                <?php endif; ?>
                
                <div class="payment-summary">
                    <div class="summary-card total-pendiente">
                        <span>Total Pendiente</span>
                        <span class="amount">Bs. <?php echo $total_pendiente_formatted; ?></span>
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="summary-card proximo-vencimiento">
                        <span>Próximo Vencimiento</span>
                        <span class="date"><?php echo $proximo_vencimiento; ?></span>
                        <span class="date-description" style="font-size: 12px; color: #64748b; margin-top: 4px;">
                            <?php echo $proximo_vencimiento_descripcion; ?>
                        </span>
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="summary-card pagado-este-mes">
                        <span>Pagado este Mes</span>
                        <span class="amount">Bs. <?php echo $pagado_este_mes_formatted; ?></span>
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                
                <div class="payment-tabs">
                    <button class="tab-button active" data-tab="pendientes">
                        <i class="fas fa-clock"></i> Pagos Pendientes
                    </button>
                    <button class="tab-button" data-tab="consumos">
                        <i class="fas fa-shopping-cart"></i> Consumos
                    </button>
                    <button class="tab-button" data-tab="historial">
                        <i class="fas fa-history"></i> Historial de Pagos
                    </button>
                </div>
                
                <div class="tab-content active" id="pendientes-content">
                    <?php if (!empty($pagos_pendientes)): ?>
                        <?php foreach ($pagos_pendientes as $item):
                            $es_consumo = ($item['tipo'] === 'consumo');
                            $estado_class = strtolower($item['estado']);
                            $fecha_obj = new DateTime($item['fecha']);
                            
                            $actual_status = $estado_class;
                            if (in_array($estado_class, ['pendiente', 'pending']) && $fecha_obj < new DateTime('today')) {
                                $actual_status = 'vencido';
                            }
                            
                            $status_icon = ($actual_status == 'vencido') ? 'fas fa-exclamation-triangle' : 'fas fa-hourglass-half';
                            $item_icon = $es_consumo ? 'fas fa-shopping-cart' : 'fas fa-receipt';
                            
                            $item_due_date = "Vence: " . $fecha_obj->format('d/m/Y');
                            $badge_extra = $es_consumo ? '<span class="badge-consumo"><i class="fas fa-tag"></i> Consumo</span>' : '';
                        ?>
                        <div class="payment-item <?php echo $es_consumo ? 'consumo-item' : ''; ?>">
                            <div class="item-icon <?php echo $es_consumo ? 'icon-consumo' : ''; ?>">
                                <i class="<?php echo $item_icon; ?>"></i>
                            </div>
                            <div class="item-details">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span class="item-title"><?php echo htmlspecialchars($item['servicio_nombre']); ?></span>
                                    <?php echo $badge_extra; ?>
                                </div>
                                <span class="item-description"><?php echo htmlspecialchars($item['servicio_descripcion']); ?></span>
                                <span class="item-due-date"><?php echo $item_due_date; ?></span>
                                
                                <?php if ($es_consumo && !empty($item['cantidad'])): ?>
                                    <span class="item-extra-info">
                                        <i class="fas fa-hashtag"></i> 
                                        Cantidad: <?php echo htmlspecialchars($item['cantidad']); ?> 
                                        × Bs. <?php echo number_format($item['precio_unitario'], 2, ',', '.'); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="item-actions">
                                <span class="item-amount">Bs. <?php echo number_format($item['monto'], 2, ',', '.'); ?></span>
                                <span class="item-status <?php echo $actual_status; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i> 
                                    <?php echo htmlspecialchars(ucfirst($actual_status)); ?>
                                </span>
                                
                                <button class="btn-secondary" 
                                        onclick="iniciarPago(
                                            <?php echo $item['id']; ?>, 
                                            '<?php echo $es_consumo ? 'consumo_individual' : 'pago_directo'; ?>', 
                                            <?php echo $item['monto']; ?>, 
                                            '<?php echo htmlspecialchars($item['servicio_nombre'], ENT_QUOTES); ?>'
                                        )">
                                    <i class="fas fa-credit-card"></i> Pagar Ahora
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-state">
                            <i class="fas fa-check-circle" style="font-size: 48px; color: #10b981; margin-bottom: 10px;"></i>
                            <br>
                            ¡No tienes pagos pendientes!
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="tab-content" id="consumos-content">
                    <div class="consumos-section">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-receipt" style="color: #10b981;"></i>
                                Gastos Generales del Condominio
                            </h3>
                            <div class="section-total">
                                Total Pendiente: Bs. <?php echo number_format($total_consumos_generales, 2, ',', '.'); ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($consumos_generales)): ?>
                            <?php foreach ($consumos_generales as $consumo_general): 
                                $esta_pagado = ($consumo_general['esta_pagado'] === 't');
                                $tiene_extra = $consumo_general['monto_extra'] > 0;
                                $monto_total = $consumo_general['monto_base'] + $consumo_general['monto_extra'];
                                $mes_vigencia = DateTime::createFromFormat('Y-m', $consumo_general['mes_vigencia_format']);
                                
                                $item_class = $esta_pagado ? 'consumo-general-item pagado' : 'consumo-general-item';
                                if (!$esta_pagado && $tiene_extra) {
                                    $item_class .= ' con-extra';
                                }
                            ?>
                            <div class="payment-item <?php echo $item_class; ?>">
                                <div class="item-icon icon-consumo-general <?php echo $tiene_extra && !$esta_pagado ? 'icono-con-extra' : ''; ?>">
                                    <i class="fas fa-building"></i>
                                    <?php if ($tiene_extra && !$esta_pagado): ?>
                                        <div class="badge-extra">+</div>
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <div class="mes-info">
                                        <i class="fas fa-calendar"></i> 
                                        Mes: <?php echo $mes_vigencia ? $mes_vigencia->format('F Y') : 'N/A'; ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
                                        <span class="item-title"><?php echo htmlspecialchars($consumo_general['concepto']); ?></span>
                                        <span class="badge-consumo-general">
                                            <i class="fas fa-users"></i> General
                                        </span>
                                        <?php if ($tiene_extra && !$esta_pagado): ?>
                                            <span class="badge-extra-info">
                                                <i class="fas fa-plus-circle"></i> Con Extra
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!$esta_pagado): ?>
                                            <span class="badge-obligatorio">
                                                <i class="fas fa-exclamation-circle"></i> Obligatorio
                                            </span>
                                        <?php else: ?>
                                            <span class="badge-consumo-pagado">
                                                <i class="fas fa-check-circle"></i> Pagado
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="monto-desglose">
                                        <span class="monto-base">
                                            Base: Bs. <?php echo number_format($consumo_general['monto_base'], 2, ',', '.'); ?>
                                        </span>
                                        <?php if ($tiene_extra): ?>
                                            <span class="monto-extra">
                                                + Extra: Bs. <?php echo number_format($consumo_general['monto_extra'], 2, ',', '.'); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="monto-total">
                                            = Total: <strong>Bs. <?php echo number_format($monto_total, 2, ',', '.'); ?></strong>
                                        </span>
                                    </div>
                                    
                                    <?php if ($tiene_extra && !empty($consumo_general['descripcion_extra'])): ?>
                                        <span class="item-description-extra">
                                            <i class="fas fa-info-circle"></i> 
                                            <?php echo htmlspecialchars($consumo_general['descripcion_extra']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="item-description">Gasto general del condominio</span>
                                    <?php endif; ?>
                                    
                                    <?php if (!$esta_pagado): ?>
                                        <span class="item-due-date">
                                            <i class="far fa-calendar-alt"></i> 
                                            Vence: <?php echo date('d/m/Y', strtotime('last day of this month')); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="item-actions">
                                    <span class="item-amount">Bs. <?php echo number_format($monto_total, 2, ',', '.'); ?></span>
                                    
                                    <?php if ($esta_pagado): ?>
                                        <span class="item-status completado">
                                            <i class="fas fa-check-circle"></i> 
                                            Pagado
                                        </span>
                                    <?php else: ?>
                                        <span class="item-status pendiente">
                                            <i class="fas fa-clock"></i> 
                                            Pendiente
                                        </span>
                                        <button class="btn-secondary" 
                                                onclick="iniciarPago(
                                                    null, 
                                                    'consumo_general', 
                                                    <?php echo $monto_total; ?>, 
                                                    '<?php echo htmlspecialchars($consumo_general['concepto'], ENT_QUOTES); ?>'
                                                )">
                                            <i class="fas fa-credit-card"></i> Pagar Ahora
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="empty-state">
                                <i class="fas fa-info-circle" style="font-size: 48px; margin-bottom: 10px;"></i>
                                <br>
                                No hay gastos generales configurados
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="consumos-section">
                        <div class="section-header">
                            <h3 class="section-title">
                                <i class="fas fa-user" style="color: #8b5cf6;"></i>
                                Mis Consumos Individuales
                            </h3>
                        </div>
                        
                        <?php if (!empty($consumos_individuales)): ?>
                            <?php foreach ($consumos_individuales as $consumo): 
                                $fecha_consumo = new DateTime($consumo['fecha_consumo']);
                                $estado_badge = $consumo['estado'] === 'pendiente' ? 
                                    '<span class="badge-consumo-pendiente"><i class="fas fa-clock"></i> Pendiente</span>' : 
                                    '<span class="badge-consumo-pagado"><i class="fas fa-check"></i> Pagado</span>';
                            ?>
                            <div class="payment-item consumo-item">
                                <div class="item-icon icon-consumo">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="item-details">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span class="item-title"><?php echo htmlspecialchars($consumo['tipo_consumo']); ?></span>
                                        <?php echo $estado_badge; ?>
                                    </div>
                                    <span class="item-description"><?php echo htmlspecialchars($consumo['descripcion']); ?></span>
                                    <span class="item-due-date">
                                        <i class="far fa-calendar-alt"></i> 
                                        <?php echo $fecha_consumo->format('d/m/Y H:i'); ?>
                                    </span>
                                    <?php if (!empty($consumo['cantidad'])): ?>
                                    <span class="item-extra-info">
                                        <i class="fas fa-hashtag"></i> 
                                        Cantidad: <?php echo htmlspecialchars($consumo['cantidad']); ?> 
                                        × Bs. <?php echo number_format($consumo['precio_unitario'], 2, ',', '.'); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <div class="item-actions">
                                    <span class="item-amount">Bs. <?php echo number_format($consumo['monto_total'], 2, ',', '.'); ?></span>
                                    
                                    <?php if ($consumo['estado'] === 'pendiente'): ?>
                                        <button class="btn-secondary" 
                                                onclick="iniciarPago(
                                                    <?php echo $consumo['id_consumo']; ?>, 
                                                    'consumo_individual', 
                                                    <?php echo $consumo['monto_total']; ?>, 
                                                    '<?php echo htmlspecialchars($consumo['tipo_consumo'], ENT_QUOTES); ?>'
                                                )">
                                            <i class="fas fa-credit-card"></i> Pagar Ahora
                                        </button>
                                    <?php else: ?>
                                        <span class="item-status completado">
                                            <i class="fas fa-check-circle"></i> 
                                            Pagado
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="empty-state">
                                <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 10px;"></i>
                                <br>
                                ¡No tienes consumos individuales!
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="tab-content" id="historial-content">
                    <?php if (!empty($historial_pagos)): ?>
                        <?php foreach ($historial_pagos as $pago):
                            $fecha_pago_obj = new DateTime($pago['fecha_pago']);
                            $metodo_pago_display = empty($pago['metodo_pago']) ? 'N/A' : htmlspecialchars($pago['metodo_pago']);
                            $codigo_transaccion_display = empty($pago['codigo_transaccion']) ? 'N/A' : htmlspecialchars($pago['codigo_transaccion']);
                        ?>
                        <div class="history-item">
                            <div class="history-left">
                                <i class="fas fa-circle status-icon-completed"></i>
                                <div class="history-details">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span class="history-title"><?php echo htmlspecialchars($pago['servicio_nombre']); ?></span>
                                    </div>
                                    <span class="history-description"><?php echo htmlspecialchars($pago['servicio_descripcion']); ?></span>
                                    <div class="history-meta">
                                        <span><i class="far fa-calendar-alt"></i> <?php echo $fecha_pago_obj->format('d/m/Y'); ?></span>
                                        <span><i class="fas fa-credit-card"></i> <?php echo $metodo_pago_display; ?></span>
                                        <span><i class="fas fa-hashtag"></i> <?php echo $codigo_transaccion_display; ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="history-right">
                                <span class="history-amount">Bs. <?php echo number_format($pago['monto'], 2, ',', '.'); ?></span>
                                <span class="history-status status-paid"><i class="fas fa-check-circle"></i> Pagado</span>
                                <div class="history-actions">
                                    <a href="generar_factura_pdf.php?id_pago=<?php echo $pago['id_pago']; ?>" 
                                    class="btn-icon" title="Descargar Factura" target="_blank" style="background: #dc3545; color: white;">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-state">
                            <i class="fas fa-inbox" style="font-size: 48px; color: #94a3b8; margin-bottom: 10px;"></i>
                            <br>
                            No hay historial de pagos disponibles.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="qr-modal" id="qrModal">
            <div class="qr-modal-content" style="max-width: 800px;">
                <h2>Realizar Pago</h2>
                
                <div class="payment-details">
                    <div class="payment-detail-item">
                        <span>Concepto:</span>
                        <strong id="paymentConcept"></strong>
                    </div>
                    <div class="payment-detail-item">
                        <span>Monto:</span>
                        <strong id="paymentAmount"></strong>
                    </div>
                    <div class="payment-detail-item">
                        <span>Residente:</span>
                        <strong><?php echo htmlspecialchars($usuario_nombre); ?></strong>
                    </div>
                    <div class="payment-detail-item">
                        <span>Departamento:</span>
                        <strong><?php echo htmlspecialchars($departamento_info); ?></strong>
                    </div>
                </div>

                <div class="payment-method-tabs">
                    <button class="payment-method-tab active" data-method="tigo-money">
                        <i class="fas fa-mobile-alt"></i> Tigo Money
                    </button>
                    <button class="payment-method-tab" data-method="billetera">
                        <i class="fas fa-wallet"></i> Billetera Virtual
                    </button>
                    <button class="payment-method-tab" data-method="tarjeta">
                        <i class="fas fa-credit-card"></i> Tarjeta de Crédito/Débito
                    </button>
                    <button class="payment-method-tab" data-method="qr">
                        <i class="fas fa-qrcode"></i> QR Bancario
                    </button>
                </div>

                <!-- Tigo Money -->
                <div class="payment-method-content active" id="tigo-money-content">
                    <div class="payment-form">
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-user"></i> Información Personal
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="tigo-phone">Número de Teléfono *</label>
                                    <input type="tel" id="tigo-phone" placeholder="Ej: 77712345" required>
                                </div>
                                <div class="form-group">
                                    <label for="tigo-pin">PIN de Tigo Money *</label>
                                    <input type="password" id="tigo-pin" placeholder="Ingresa tu PIN" required maxlength="4">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-shield-alt"></i> Verificación de Seguridad
                            </div>
                            <div class="form-group">
                                <label for="tigo-verification">Código de Verificación *</label>
                                <input type="text" id="tigo-verification" placeholder="Código recibido por SMS" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Billetera Virtual -->
                <div class="payment-method-content" id="billetera-content">
                    <div class="payment-form">
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-wallet"></i> Información de Billetera
                            </div>
                            <div class="form-group">
                                <label for="billetera-type">Tipo de Billetera *</label>
                                <select id="billetera-type" required>
                                    <option value="">Selecciona una billetera</option>
                                    <option value="bimo">BIMO</option>
                                    <option value="yape">Yape</option>
                                    <option value="plin">Plin</option>
                                    <option value="otra">Otra Billetera</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="billetera-phone">Número de Teléfono *</label>
                                    <input type="tel" id="billetera-phone" placeholder="Número asociado" required>
                                </div>
                                <div class="form-group">
                                    <label for="billetera-email">Correo Electrónico</label>
                                    <input type="email" id="billetera-email" placeholder="correo@ejemplo.com">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta de Crédito/Débito -->
                <div class="payment-method-content" id="tarjeta-content">
                    <div class="payment-form">
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-credit-card"></i> Información de Tarjeta
                            </div>
                            <div class="form-group">
                                <label for="card-number">Número de Tarjeta *</label>
                                <input type="text" id="card-number" placeholder="1234 5678 9012 3456" required maxlength="19">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card-expiry">Fecha de Expiración *</label>
                                    <input type="text" id="card-expiry" placeholder="MM/AA" required maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label for="card-cvv">CVV *</label>
                                    <input type="text" id="card-cvv" placeholder="123" required maxlength="3">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="card-name">Nombre en la Tarjeta *</label>
                                <input type="text" id="card-name" placeholder="Como aparece en la tarjeta" required>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <div class="form-section-title">
                                <i class="fas fa-user"></i> Información Personal
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card-dni">DNI/Carnet *</label>
                                    <input type="text" id="card-dni" placeholder="Número de identificación" required>
                                </div>
                                <div class="form-group">
                                    <label for="card-phone">Teléfono *</label>
                                    <input type="tel" id="card-phone" placeholder="Número de contacto" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QR Bancario -->
                <div class="payment-method-content" id="qr-content">
                    <div class="qr-section">
                        <div class="qr-code-container">
                            <div id="qrcode"></div>
                        </div>
                        
                        <div class="qr-instructions">
                            <h4>Instrucciones para pagar:</h4>
                            <ol>
                                <li>Escanea el código QR con tu aplicación de pagos</li>
                                <li>Confirma el monto y destinatario</li>
                                <li>Completa la transacción en tu app</li>
                                <li>Regresa aquí para verificar el pago</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="simulation-controls">
                    <button class="btn-simulate-success" onclick="simularPagoExitoso()">
                        <i class="fas fa-check"></i> Simular Pago Exitoso
                    </button>
                    <button class="btn-simulate-failure" onclick="simularPagoFallido()">
                        <i class="fas fa-times"></i> Simular Pago Fallido
                    </button>
                    <button class="btn-cancel-payment" onclick="cerrarModalQR()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>

                <form id="pagoForm" method="POST" style="display: none;">
                    <input type="hidden" name="procesar_pago_simulado" value="1">
                    <input type="hidden" name="pago_id" id="formPagoId">
                    <input type="hidden" name="tipo_pago" id="formTipoPago">
                    <input type="hidden" name="monto" id="formMonto">
                    <input type="hidden" name="metodo_pago" id="formMetodoPago">
                    <input type="hidden" name="concepto" id="formConcepto">
                </form>
            </div>
        </div>

        <script>
            let pagoActual = null;
            let metodoPagoActual = 'Tigo Money';

            // Cambiar entre métodos de pago
            document.querySelectorAll('.payment-method-tab').forEach(tab => {
                tab.addEventListener('click', function() {
                    const method = this.getAttribute('data-method');
                    
                    // Actualizar tabs
                    document.querySelectorAll('.payment-method-tab').forEach(t => {
                        t.classList.remove('active');
                    });
                    this.classList.add('active');
                    
                    // Actualizar contenidos
                    document.querySelectorAll('.payment-method-content').forEach(content => {
                        content.classList.remove('active');
                    });
                    document.getElementById(method + '-content').classList.add('active');
                    
                    // Actualizar método de pago
                    metodoPagoActual = this.textContent.trim();
                    
                    // Si es QR, generar código
                    if (method === 'qr') {
                        generarQRCode();
                    }
                });
            });

            function iniciarPago(pagoId, tipoPago, monto, concepto) {
                pagoActual = { pagoId, tipoPago, monto, concepto };
                
                // Actualizar detalles del pago
                document.getElementById('paymentConcept').textContent = concepto;
                document.getElementById('paymentAmount').textContent = 'Bs. ' + monto.toFixed(2).replace('.', ',');
                
                // Actualizar formulario oculto
                document.getElementById('formPagoId').value = pagoId || '';
                document.getElementById('formTipoPago').value = tipoPago;
                document.getElementById('formMonto').value = monto;
                document.getElementById('formConcepto').value = concepto;
                
                // Mostrar modal
                document.getElementById('qrModal').style.display = 'flex';
                
                // Generar QR por defecto
                generarQRCode();
            }

            function generarQRCode() {
                const qrContainer = document.getElementById('qrcode');
                qrContainer.innerHTML = '';
                
                if (!pagoActual) return;
                
                const qrData = JSON.stringify({
                    pagoId: pagoActual.pagoId,
                    tipo: pagoActual.tipoPago,
                    monto: pagoActual.monto,
                    concepto: pagoActual.concepto,
                    pasarela: 'QR Bancario',
                    timestamp: new Date().getTime(),
                    residente: '<?php echo $residente_id; ?>',
                    destinatario: 'CONDOMINIO NEXUS',
                    cuenta: '123-456789-01-02'
                });

                QRCode.toCanvas(qrContainer, qrData, {
                    width: 200,
                    height: 200,
                    margin: 1,
                    color: {
                        dark: '#000000',
                        light: '#FFFFFF'
                    }
                }, function(error) {
                    if (error) console.error(error);
                });
            }

            function simularPagoExitoso() {
                // Obtener método de pago actual
                let metodoPago = 'Tigo Money';
                const activeTab = document.querySelector('.payment-method-tab.active');
                if (activeTab) {
                    metodoPago = activeTab.textContent.trim();
                }
                
                document.getElementById('formMetodoPago').value = metodoPago;
                
                alert('🔄 Procesando pago... La página se recargará automáticamente.');
                
                cerrarModalQR();
                
                setTimeout(() => {
                    document.getElementById('pagoForm').submit();
                }, 1000);
            }

            function simularPagoFallido() {
                alert('❌ Pago fallido: Simulación de transacción rechazada por el banco.');
                cerrarModalQR();
            }

            function cerrarModalQR() {
                document.getElementById('qrModal').style.display = 'none';
                pagoActual = null;
            }

            function cerrarMensajeExito() {
                document.querySelector('.payment-success').style.display = 'none';
                setTimeout(() => {
                    window.location.href = 'pagos.php';
                }, 500);
            }

            function cerrarMensajeError() {
                document.querySelector('.payment-error').style.display = 'none';
            }

            document.getElementById('qrModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    cerrarModalQR();
                }
            });

            document.addEventListener('DOMContentLoaded', function() {
                const tabButtons = document.querySelectorAll('.tab-button');
                const tabContents = document.querySelectorAll('.tab-content');
                
                tabButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        tabButtons.forEach(btn => btn.classList.remove('active'));
                        tabContents.forEach(content => content.classList.remove('active'));
                        
                        button.classList.add('active');
                        const targetTab = button.getAttribute('data-tab');
                        const targetContent = document.getElementById(`${targetTab}-content`);
                        if (targetContent) {
                            targetContent.classList.add('active');
                        }
                    });
                });

                // Formatear número de tarjeta
                const cardNumberInput = document.getElementById('card-number');
                if (cardNumberInput) {
                    cardNumberInput.addEventListener('input', function(e) {
                        let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
                        let matches = value.match(/\d{4,16}/g);
                        let match = matches && matches[0] || '';
                        let parts = [];
                        
                        for (let i=0, len=match.length; i<len; i+=4) {
                            parts.push(match.substring(i, i+4));
                        }
                        
                        if (parts.length) {
                            e.target.value = parts.join(' ');
                        } else {
                            e.target.value = value;
                        }
                    });
                }

                // Formatear fecha de expiración
                const expiryInput = document.getElementById('card-expiry');
                if (expiryInput) {
                    expiryInput.addEventListener('input', function(e) {
                        let value = e.target.value.replace(/\D/g, '');
                        if (value.length >= 2) {
                            e.target.value = value.substring(0, 2) + '/' + value.substring(2, 4);
                        }
                    });
                }
            });
        </script>
        <?php include("agente.php"); ?>
    </body>
    </html>
    <?php
    pg_close($conn);
    ?>