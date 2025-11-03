<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
$mensaje_exito = null;
$mensaje_error = null;

$pagos_query = "
    SELECT 
        p.id_pago,
        p.monto,
        p.estado,
        p.fecha_pago,
        p.metodo_pago,
        p.codigo_transaccion,
        p.factura_id,
        p.concepto,
        r.nombre AS residente_nombre,
        d.codigo AS departamento,
        s.nombre AS servicio_nombre,
        s.descripcion AS servicio_descripcion,
        a.nombre AS area_nombre,
        res.fecha_reserva,
        res.hora_inicio,
        res.hora_fin,
        cg.concepto AS consumo_general_concepto,
        CASE 
            WHEN p.servicio_id IS NOT NULL THEN 'servicio'
            WHEN p.reserva_id IS NOT NULL THEN 'reserva' 
            WHEN p.consumo_general_id IS NOT NULL THEN 'consumo_general'
            ELSE 'otro'
        END AS tipo_pago
    FROM bdnexus.pago p
    INNER JOIN bdnexus.residente r ON p.residente_id = r.id_residente
    INNER JOIN bdnexus.departamento d ON r.departamento_id = d.id_departamento
    LEFT JOIN bdnexus.servicio s ON p.servicio_id = s.id_servicio
    LEFT JOIN bdnexus.reserva res ON p.reserva_id = res.id_reserva
    LEFT JOIN bdnexus.area a ON res.area_id = a.id_area
    LEFT JOIN bdnexus.consumos_generales cg ON p.consumo_general_id = cg.id
    ORDER BY p.fecha_pago DESC
";

$pagos_result = pg_query($conn, $pagos_query);
$pagos = [];
if ($pagos_result) {
    while ($row = pg_fetch_assoc($pagos_result)) {
        $pagos[] = $row;
    }
}

$morosidad_query = "
    SELECT 
        r.id_residente,
        r.nombre,
        d.codigo AS departamento,
        COUNT(p.id_pago) AS total_pagos_pendientes,
        COALESCE(SUM(p.monto), 0) AS total_monto_pendiente,
        MAX(p.fecha_pago) AS ultimo_pago
    FROM bdnexus.residente r
    INNER JOIN bdnexus.departamento d ON r.departamento_id = d.id_departamento
    LEFT JOIN bdnexus.pago p ON r.id_residente = p.residente_id 
        AND p.estado = 'pendiente'
    GROUP BY r.id_residente, r.nombre, d.codigo
    HAVING COUNT(p.id_pago) > 0
    ORDER BY total_monto_pendiente DESC
";

$morosidad_result = pg_query($conn, $morosidad_query);
$residentes_morosos = [];
if ($morosidad_result) {
    while ($row = pg_fetch_assoc($morosidad_result)) {
        $residentes_morosos[] = $row;
    }
}

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

$reporte_query = "
    SELECT 
        DATE(p.fecha_pago) as fecha,
        p.metodo_pago,
        COUNT(*) as cantidad_pagos,
        SUM(p.monto) as total_dia,
        p.estado
    FROM bdnexus.pago p
    WHERE DATE(p.fecha_pago) BETWEEN $1 AND $2
    GROUP BY DATE(p.fecha_pago), p.metodo_pago, p.estado
    ORDER BY fecha DESC
";

$reporte_result = pg_query_params($conn, $reporte_query, [$fecha_inicio, $fecha_fin]);
$reporte_datos = [];
if ($reporte_result) {
    while ($row = pg_fetch_assoc($reporte_result)) {
        $reporte_datos[] = $row;
    }
}

$totales_query = "
    SELECT 
        COUNT(*) as total_pagos,
        COUNT(CASE WHEN estado = 'completado' THEN 1 END) as pagos_completados,
        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pagos_pendientes,
        COALESCE(SUM(CASE WHEN estado = 'completado' THEN monto ELSE 0 END), 0) as total_pagado,
        COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN monto ELSE 0 END), 0) as total_pendiente
    FROM bdnexus.pago
";

$totales_result = pg_query($conn, $totales_query);
if ($totales_result && pg_num_rows($totales_result) > 0) {
    $totales = pg_fetch_assoc($totales_result);
    $total_pagos = $totales['total_pagos'];
    $pagos_completados = $totales['pagos_completados'];
    $pagos_pendientes = $totales['pagos_pendientes'];
    $total_pagado = $totales['total_pagado'];
    $total_pendiente = $totales['total_pendiente'];
} else {
    $total_pagos = 0;
    $pagos_completados = 0;
    $pagos_pendientes = 0;
    $total_pagado = 0;
    $total_pendiente = 0;
}

// ========== GESTIÓN DE NÓMINA ==========

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_personal'])) {
    $nombre = $_POST['nombre'] ?? '';
    $turno = $_POST['turno'] ?? 'Día';
    $telefono = $_POST['telefono'] ?? '';
    $fecha_contrato = $_POST['fecha_contrato'] ?? date('Y-m-d');
    $salario = $_POST['salario'] ?? 0;
    
    if (empty($nombre) || empty($turno) || empty($telefono) || empty($salario)) {
        $mensaje_error = "Todos los campos son obligatorios";
    } else {
        $insert_sql = "INSERT INTO bdnexus.personal_seguridad (nombre, turno, telefono, fecha_contrato, salario) VALUES ($1, $2, $3, $4, $5)";
        $result = pg_query_params($conn, $insert_sql, [$nombre, $turno, $telefono, $fecha_contrato, $salario]);
        
        if ($result) {
            $mensaje_exito = "Personal agregado correctamente";
        } else {
            $mensaje_error = "Error al agregar personal: " . pg_last_error($conn);
        }
    }
}

// Función para despedir personal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['despedir_personal'])) {
    $id_personal = $_POST['id_personal'] ?? '';
    $motivo_despido = $_POST['motivo_despido'] ?? '';
    
    if (!empty($id_personal)) {
        $update_sql = "UPDATE bdnexus.personal_seguridad SET estado = 'inactivo', fecha_despido = CURRENT_DATE WHERE id_personal = $1";
        $result = pg_query_params($conn, $update_sql, [$id_personal]);
        
        if ($result) {
            $mensaje_exito = "Personal despedido correctamente";
        } else {
            $mensaje_error = "Error al despedir personal: " . pg_last_error($conn);
        }
    }
}

// Función para reactivar personal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reactivar_personal'])) {
    $id_personal = $_POST['id_personal'] ?? '';
    
    if (!empty($id_personal)) {
        $update_sql = "UPDATE bdnexus.personal_seguridad SET estado = 'activo', fecha_despido = NULL WHERE id_personal = $1";
        $result = pg_query_params($conn, $update_sql, [$id_personal]);
        
        if ($result) {
            $mensaje_exito = "Personal reactivado correctamente";
        } else {
            $mensaje_error = "Error al reactivar personal: " . pg_last_error($conn);
        }
    }
}

// Función para ELIMINAR definitivamente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_personal'])) {
    $id_personal = $_POST['id_personal'] ?? '';
    
    if (!empty($id_personal)) {
        $delete_pagos = "DELETE FROM bdnexus.pagos_nomina WHERE personal_id = $1";
        pg_query_params($conn, $delete_pagos, [$id_personal]);
        
        $delete_sql = "DELETE FROM bdnexus.personal_seguridad WHERE id_personal = $1";
        $result = pg_query_params($conn, $delete_sql, [$id_personal]);
        
        if ($result) {
            $mensaje_exito = "Personal eliminado definitivamente";
        } else {
            $mensaje_error = "Error al eliminar personal: " . pg_last_error($conn);
        }
    }
}

// Función para PAGAR nómina
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pagar_nomina'])) {
    $id_personal = $_POST['id_personal'] ?? '';
    $mes_pagado = $_POST['mes_pagado'] ?? date('Y-m');
    $monto = $_POST['monto'] ?? 0;
    
    if (!empty($id_personal) && $monto > 0) {
        $verificar_pago = "SELECT id_pago_nomina FROM bdnexus.pagos_nomina 
                          WHERE personal_id = $1 AND mes_pagado = $2";
        $result_verificar = pg_query_params($conn, $verificar_pago, [$id_personal, $mes_pagado]);
        
        if ($result_verificar && pg_num_rows($result_verificar) > 0) {
            $mensaje_error = "Este empleado ya recibió pago para el mes seleccionado";
        } else {
            $insert_pago = "INSERT INTO bdnexus.pagos_nomina (personal_id, monto, mes_pagado, año_pagado) 
                           VALUES ($1, $2, $3, $4)";
            $año_pagado = date('Y');
            $result = pg_query_params($conn, $insert_pago, [$id_personal, $monto, $mes_pagado, $año_pagado]);
            
            if ($result) {
                $mensaje_exito = "Pago de nómina registrado correctamente";
            } else {
                $mensaje_error = "Error al registrar pago: " . pg_last_error($conn);
            }
        }
    }
}

// Consulta para obtener historial de pagos
$historial_pagos_query = "
    SELECT pn.*, ps.nombre as personal_nombre, ps.turno
    FROM bdnexus.pagos_nomina pn
    INNER JOIN bdnexus.personal_seguridad ps ON pn.personal_id = ps.id_personal
    ORDER BY pn.fecha_pago DESC
";
$historial_pagos_result = pg_query($conn, $historial_pagos_query);
$historial_pagos = [];
if ($historial_pagos_result) {
    while ($row = pg_fetch_assoc($historial_pagos_result)) {
        $historial_pagos[] = $row;
    }
}

if (isset($_GET['generar_factura'])) {
    $pago_id = $_GET['generar_factura'];
    
    $verificar_factura = "SELECT id_factura FROM bdnexus.factura WHERE pago_id = $1";
    $result_verificar = pg_query_params($conn, $verificar_factura, [$pago_id]);
    
    if ($result_verificar && pg_num_rows($result_verificar) > 0) {
        $factura_existente = pg_fetch_assoc($result_verificar);
        $factura_id = $factura_existente['id_factura'];
        header("Location: generar_factura_admin.php?factura_id={$factura_id}&pago_id={$pago_id}");
        exit();
    }
    
    $factura_query = "
        SELECT 
            p.*, 
            r.nombre as residente_nombre, 
            r.documento as residente_ci,
            d.codigo as departamento,
            s.nombre as servicio_nombre,
            cg.concepto as consumo_general_concepto
        FROM bdnexus.pago p
        INNER JOIN bdnexus.residente r ON p.residente_id = r.id_residente
        INNER JOIN bdnexus.departamento d ON r.departamento_id = d.id_departamento
        LEFT JOIN bdnexus.servicio s ON p.servicio_id = s.id_servicio
        LEFT JOIN bdnexus.consumos_generales cg ON p.consumo_general_id = cg.id
        WHERE p.id_pago = $1 AND p.estado = 'completado'
    ";
    
    $factura_result = pg_query_params($conn, $factura_query, [$pago_id]);
    $factura_data = pg_fetch_assoc($factura_result);
    
    if ($factura_data) {
        $codigo_control = 'FAC-' . date('Ymd') . '-' . str_pad($pago_id, 6, '0', STR_PAD_LEFT);
        
        $insert_factura = "
            INSERT INTO bdnexus.factura (pago_id, total, nit_cliente, codigo_control, fecha_emision)
            VALUES ($1, $2, $3, $4, CURRENT_DATE)
            RETURNING id_factura
        ";
        
        $nit_cliente = !empty($factura_data['residente_ci']) ? $factura_data['residente_ci'] : 'CF';
        
        $factura_insert_result = pg_query_params($conn, $insert_factura, [
            $pago_id, 
            $factura_data['monto'],
            $nit_cliente,
            $codigo_control
        ]);
        
        if ($factura_insert_result) {
            $factura_id = pg_fetch_result($factura_insert_result, 0, 0);
            
            $update_pago = "UPDATE bdnexus.pago SET factura_id = $1 WHERE id_pago = $2";
            pg_query_params($conn, $update_pago, [$factura_id, $pago_id]);
            
            header("Location: generar_factura_admin.php?factura_id={$factura_id}&pago_id={$pago_id}");
            exit();
        } else {
            $mensaje_error = "Error al generar la factura: " . pg_last_error($conn);
        }
    } else {
        $mensaje_error = "No se encontró el pago o el pago aún no está completado.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_pasarelas'])) {
    $tigo_money = $_POST['tigo_money'] ?? 'inactivo';
    $billeteras = $_POST['billeteras'] ?? 'inactivo';
    $cripto = $_POST['cripto'] ?? 'inactivo';
    
    $configs = [
        'tigo_money' => $tigo_money,
        'billeteras_virtuales' => $billeteras,
        'criptomonedas' => $cripto
    ];
    
    foreach ($configs as $clave => $valor) {
        $upsert_sql = "
            INSERT INTO bdnexus.configuracion_sistema (clave, valor, descripcion)
            VALUES ($1, $2, $3)
            ON CONFLICT (clave) DO UPDATE SET valor = EXCLUDED.valor
        ";
        pg_query_params($conn, $upsert_sql, [
            $clave, 
            $valor,
            "Configuración pasarela de pago: " . $clave
        ]);
    }
    
    $mensaje_exito = "Configuración de pasarelas actualizada";
}

$config_pasarelas = [];
$config_query = "SELECT clave, valor FROM bdnexus.configuracion_sistema WHERE clave IN ('tigo_money', 'billeteras_virtuales', 'criptomonedas')";
$config_result = pg_query($conn, $config_query);
if ($config_result) {
    while ($row = pg_fetch_assoc($config_result)) {
        $config_pasarelas[$row['clave']] = $row['valor'];
    }
}

$consumos_generales_result = pg_query($conn, "
    SELECT *, 
           (monto_base + COALESCE(monto_extra, 0)) as monto_total
    FROM bdnexus.consumos_generales 
    ORDER BY id ASC
");
$consumos_generales = [];
$total_general = 0;

if ($consumos_generales_result) {
    while ($row = pg_fetch_assoc($consumos_generales_result)) {
        $consumos_generales[] = $row;
        $total_general += ($row['monto_base'] + ($row['monto_extra'] ?? 0));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_consumos_generales'])) {
    pg_query($conn, "DELETE FROM bdnexus.consumos_generales");
    
    $consumos = $_POST['consumos'];
    foreach ($consumos as $consumo) {
        if (!empty($consumo['concepto']) && $consumo['monto_base'] >= 0) {
            $monto_base = floatval($consumo['monto_base']);
            $monto_extra = isset($consumo['monto_extra']) ? floatval($consumo['monto_extra']) : 0;
            $descripcion_extra = trim($consumo['descripcion_extra'] ?? '');
            
            $insert_sql = "
                INSERT INTO bdnexus.consumos_generales (concepto, monto_base, monto_extra, descripcion_extra)
                VALUES ($1, $2, $3, $4)
            ";
            pg_query_params($conn, $insert_sql, [
                trim($consumo['concepto']), 
                $monto_base, 
                $monto_extra, 
                $descripcion_extra
            ]);
        }
    }
    
    header("Location: gestion_financiera.php?exito=consumos_actualizados");
    exit();
}

if (isset($_GET['exito'])) {
    switch ($_GET['exito']) {
        case 'consumos_actualizados':
            $mensaje_exito = "Lista de consumos generales actualizada exitosamente.";
            break;
        case 'factura_generada':
            $mensaje_exito = "Factura generada correctamente.";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión Financiera - NEXUS</title>
    <link rel="stylesheet" href="gestion_financiera.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
</head>
<body>
<div class="admin-wrapper">

    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="NEXUS" class="logo-img">
            <h2>NEXUS</h2>
            <p>Panel de administración</p>
        </div>
        <ul class="menu">
          <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
          <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
          <li><a href="gestion_financiera.php" class="active"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
          <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
          <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
          <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
          <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
        </ul>
        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar">
                <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <div class="usuarios-header">
            <h1>Gestión Financiera</h1>

            <?php if ($mensaje_exito): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?></div>
            <?php endif; ?>
            <?php if ($mensaje_error): ?>
                <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $mensaje_error; ?></div>
            <?php endif; ?>

            <div class="usuarios-controls">
                <div></div>
                <div>
                    <a href="#" onclick="abrirModal(); return false;" class="btn-nuevo-usuario" style="background: #28a745;">
                        <i class="fas fa-list"></i> Gestionar Consumos Generales
                    </a>
                </div>
            </div>
        </div>

        <div class="tabs-container">
            <div class="tabs">
                <div class="tab active" onclick="cambiarTab('dashboard')">
                    <i class="fas fa-chart-line"></i> Dashboard
                </div>
                <div class="tab" onclick="cambiarTab('morosidad')">
                    <i class="fas fa-exclamation-triangle"></i> Control de Morosidad
                </div>
                <div class="tab" onclick="cambiarTab('reportes')">
                    <i class="fas fa-chart-bar"></i> Reportes
                </div>
                <div class="tab" onclick="cambiarTab('nomina')">
                    <i class="fas fa-users"></i> Nómina
                </div>
                <div class="tab" onclick="cambiarTab('pasarelas')">
                    <i class="fas fa-credit-card"></i> Pasarelas de Pago
                </div>
            </div>

            <div id="tab-dashboard" class="tab-content active">
                <div class="stats-cards">
                    <div class="stat-card total">
                        <div class="stat-label">Total de Pagos</div>
                        <div class="stat-value"><?php echo $total_pagos; ?></div>
                        <div class="stat-icon">
                            <i class="fas fa-receipt" style="color: #3b82f6;"></i>
                        </div>
                    </div>
                    <div class="stat-card pagado">
                        <div class="stat-label">Total Pagado</div>
                        <div class="stat-value">Bs. <?php echo number_format($total_pagado, 2); ?></div>
                        <div class="stat-icon">
                            <i class="fas fa-check-circle" style="color: #10b981;"></i>
                        </div>
                    </div>
                    <div class="stat-card pendiente">
                        <div class="stat-label">Total Pendiente</div>
                        <div class="stat-value">Bs. <?php echo number_format($total_pendiente, 2); ?></div>
                        <div class="stat-icon">
                            <i class="fas fa-clock" style="color: #f59e0b;"></i>
                        </div>
                    </div>
                    <div class="stat-card completados">
                        <div class="stat-label">Pagos Completados</div>
                        <div class="stat-value"><?php echo $pagos_completados; ?></div>
                        <div class="stat-icon">
                            <i class="fas fa-user-check" style="color: #8b5cf6;"></i>
                        </div>
                    </div>
                </div>

                <div class="chart-container">
                    <canvas id="graficoPagos"></canvas>
                </div>

                <div class="card" style="margin-bottom: 30px;">
                    <div class="card-header">
                        <h3><i class="fas fa-receipt"></i> Consumos Generales (Para todos los residentes)</h3>
                    </div>
                    <div class="card-body">
                        <table class="tabla-usuarios">
                            <thead>
                                <tr>
                                    <th>Concepto</th>
                                    <th>Monto Base</th>
                                    <th>Extra</th>
                                    <th>Descripción Extra</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($consumos_generales)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center;padding:20px;">
                                            No hay consumos generales configurados
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($consumos_generales as $cg): 
                                        $monto_base = $cg['monto_base'];
                                        $monto_extra = $cg['monto_extra'] ?? 0;
                                        $monto_total = $monto_base + $monto_extra;
                                        $tiene_extra = $monto_extra > 0;
                                    ?>
                                    <tr class="<?php echo $tiene_extra ? 'consumo-con-extra' : ''; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($cg['concepto']); ?></strong>
                                            <?php if ($tiene_extra): ?>
                                                <br><span class="badge-extra">CON EXTRA</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>Bs. <?php echo number_format($monto_base, 2); ?></td>
                                        <td>
                                            <?php if ($tiene_extra): ?>
                                                Bs. <?php echo number_format($monto_extra, 2); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($cg['descripcion_extra'])): ?>
                                                <?php echo htmlspecialchars($cg['descripcion_extra']); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><strong>Bs. <?php echo number_format($monto_total, 2); ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr style="background-color: #f8f9fa; font-weight: bold;">
                                    <td colspan="4" style="text-align: right;">TOTAL GENERAL:</td>
                                    <td>Bs. <?php echo number_format($total_general, 2); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-credit-card"></i> Pagos de Residentes</h3>
                    </div>
                    <div class="card-body">
                        <div class="usuarios-table-container">
                            <table class="tabla-usuarios">
                                <thead>
                                    <tr>
                                        <th>ID Pago</th>
                                        <th>Residente</th>
                                        <th>Departamento</th>
                                        <th>Servicio/Concepto</th>
                                        <th>Monto</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Método</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($pagos)): ?>
                                    <tr><td colspan="9" style="text-align:center;padding:40px;">No hay pagos registrados</td></tr>
                                <?php else: ?>
                                    <?php foreach ($pagos as $pago): 
                                        $es_reserva = !empty($pago['fecha_reserva']);
                                        $es_consumo_general = ($pago['tipo_pago'] === 'consumo_general');
                                        $estado_badge = $pago['estado'] === 'completado' ? 
                                            '<span class="badge-completado"><i class="fas fa-check"></i> Completado</span>' : 
                                            '<span class="badge-pendiente"><i class="fas fa-clock"></i> Pendiente</span>';
                                        
                                        if ($es_consumo_general && !empty($pago['consumo_general_concepto'])) {
                                            $concepto_mostrar = $pago['consumo_general_concepto'];
                                            $tipo_badge = '<span class="badge-consumo-general"><i class="fas fa-receipt"></i> Consumo General</span>';
                                        } elseif (!empty($pago['servicio_nombre'])) {
                                            $concepto_mostrar = $pago['servicio_nombre'];
                                            $tipo_badge = $es_reserva ? '<span class="badge-reserva"><i class="fas fa-calendar-check"></i> Reserva</span>' : '';
                                        } elseif (!empty($pago['concepto'])) {
                                            $concepto_mostrar = $pago['concepto'];
                                            $tipo_badge = '';
                                        } else {
                                            $concepto_mostrar = 'Pago sin concepto';
                                            $tipo_badge = '';
                                        }
                                    ?>
                                    <tr>
                                        <td>P-<?php echo str_pad($pago['id_pago'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($pago['residente_nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($pago['departamento']); ?></td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($concepto_mostrar); ?></strong>
                                                <?php if (!empty($tipo_badge)): ?>
                                                    <br><?php echo $tipo_badge; ?>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($pago['servicio_descripcion']) && !$es_consumo_general): ?>
                                                <small style="color: #666;"><?php echo htmlspecialchars($pago['servicio_descripcion']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong>Bs. <?php echo number_format($pago['monto'], 2); ?></strong></td>
                                        <td><?php echo $estado_badge; ?></td>
                                        <td><?php echo date("d/m/Y", strtotime($pago['fecha_pago'])); ?></td>
                                        <td>
                                            <?php if (!empty($pago['metodo_pago'])): ?>
                                                <?php echo htmlspecialchars($pago['metodo_pago']); ?>
                                            <?php else: ?>
                                                <span style="color: #999;">No especificado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($pago['estado'] === 'completado'): ?>
                                                <a href="gestion_financiera.php?generar_factura=<?php echo $pago['id_pago']; ?>" 
                                                   class="btn-nuevo-usuario" style="background: #dc3545; padding: 6px 12px; font-size: 12px;">
                                                    <i class="fas fa-file-pdf"></i> Factura
                                                </a>
                                            <?php else: ?>
                                                <span style="color: #999; font-size: 12px;">Pendiente</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-morosidad" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Control de Morosidad</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($residentes_morosos)): ?>
                            <div style="text-align:center;padding:40px;color:#666;">
                                <i class="fas fa-check-circle" style="font-size:48px;color:#10b981;margin-bottom:15px;"></i>
                                <p>No hay residentes con pagos pendientes</p>
                            </div>
                        <?php else: ?>
                            <table class="tabla-usuarios">
                                <thead>
                                    <tr>
                                        <th>Residente</th>
                                        <th>Departamento</th>
                                        <th>Pagos Pendientes</th>
                                        <th>Total Deudor</th>
                                        <th>Último Pago</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($residentes_morosos as $moroso): 
                                        $dias_morosidad = $moroso['ultimo_pago'] ? floor((time() - strtotime($moroso['ultimo_pago'])) / (60 * 60 * 24)) : 999;
                                        $nivel_alerta = $dias_morosidad > 30 ? 'badge-moroso' : 'badge-alerta';
                                        $texto_alerta = $dias_morosidad > 30 ? 'MOROSO' : 'ALERTA';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($moroso['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($moroso['departamento']); ?></td>
                                        <td><?php echo $moroso['total_pagos_pendientes']; ?></td>
                                        <td><strong>Bs. <?php echo number_format($moroso['total_monto_pendiente'], 2); ?></strong></td>
                                        <td>
                                            <?php if ($moroso['ultimo_pago']): ?>
                                                <?php echo date("d/m/Y", strtotime($moroso['ultimo_pago'])); ?>
                                                <br><small><?php echo $dias_morosidad; ?> días</small>
                                            <?php else: ?>
                                                Sin pagos
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="<?php echo $nivel_alerta; ?>">
                                                <?php echo $texto_alerta; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

<div id="tab-reportes" class="tab-content">
    <div class="filtros-fecha">
        <form method="GET" action="gestion_financiera.php">
            <input type="hidden" name="tab" value="reportes">
            <div class="form-group-inline">
                <div class="form-group">
                    <label>Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label>Fecha Fin</label>
                    <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>" class="form-control">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-filtrar">
                        <i class="fas fa-filter"></i> Filtrar
                    </button>
                </div>
                <div class="form-group">
                    <a href="generar_reporte_pdf.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" 
                       class="btn-nuevo-usuario" 
                       style="background: #dc3545; display: inline-block; padding: 10px 20px; text-decoration: none;"
                       target="_blank">
                        <i class="fas fa-file-pdf"></i> Generar PDF
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="chart-container">
        <canvas id="graficoReportes"></canvas>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-table"></i> Detalle de Reportes</h3>
        </div>
        <div class="card-body">
            <table class="tabla-usuarios">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Método de Pago</th>
                        <th>Cantidad de Pagos</th>
                        <th>Total del Día</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reporte_datos)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:20px;">
                                No hay datos para el período seleccionado
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reporte_datos as $reporte): ?>
                        <tr>
                            <td><?php echo date("d/m/Y", strtotime($reporte['fecha'])); ?></td>
                            <td><?php echo htmlspecialchars($reporte['metodo_pago'] ?? 'No especificado'); ?></td>
                            <td><?php echo $reporte['cantidad_pagos']; ?></td>
                            <td><strong>Bs. <?php echo number_format($reporte['total_dia'], 2); ?></strong></td>
                            <td>
                                <?php if ($reporte['estado'] === 'completado'): ?>
                                    <span class="badge-completado">Completado</span>
                                <?php else: ?>
                                    <span class="badge-pendiente">Pendiente</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

            <div id="tab-nomina" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Gestión de Nómina</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="gestion_financiera.php?tab=nomina" style="margin-bottom: 20px;">
                            <input type="hidden" name="agregar_personal" value="1">
                            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr auto; gap: 10px; align-items: end;">
                                <div class="form-group">
                                    <label>Nombre</label>
                                    <input type="text" name="nombre" class="form-control" required value="<?php echo $_POST['nombre'] ?? ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Turno</label>
                                    <select name="turno" class="form-control" required>
                                        <option value="Día" <?php echo ($_POST['turno'] ?? '') == 'Día' ? 'selected' : ''; ?>>Turno Día</option>
                                        <option value="Noche" <?php echo ($_POST['turno'] ?? '') == 'Noche' ? 'selected' : ''; ?>>Turno Noche</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Teléfono</label>
                                    <input type="text" name="telefono" class="form-control" required value="<?php echo $_POST['telefono'] ?? ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Salario (Bs.)</label>
                                    <input type="number" name="salario" step="0.01" min="0" class="form-control" required value="<?php echo $_POST['salario'] ?? ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label>Fecha Contrato</label>
                                    <input type="date" name="fecha_contrato" class="form-control" required value="<?php echo $_POST['fecha_contrato'] ?? date('Y-m-d'); ?>">
                                </div>
                                <div class="form-group">
                                    <button type="submit" class="btn-nuevo-usuario" style="margin: 0;">
                                        <i class="fas fa-plus"></i> Agregar
                                    </button>
                                </div>
                            </div>
                        </form>

                        <?php
                        $personal_query = "SELECT * FROM bdnexus.personal_seguridad ORDER BY estado ASC, id_personal DESC";
                        $personal_result = pg_query($conn, $personal_query);
                        ?>
                        
                        <table class="tabla-usuarios">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Turno</th>
                                    <th>Teléfono</th>
                                    <th>Salario</th>
                                    <th>Fecha Contrato</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($personal_result && pg_num_rows($personal_result) > 0): ?>
                                    <?php while ($personal = pg_fetch_assoc($personal_result)): 
                                        $esta_activo = ($personal['estado'] ?? 'activo') === 'activo';
                                        $badge_estado = $esta_activo ? 'badge-completado' : 'badge-pendiente';
                                        $texto_estado = $esta_activo ? 'Activo' : 'Inactivo';
                                        $fecha_contrato = $personal['fecha_contrato'] ? date("d/m/Y", strtotime($personal['fecha_contrato'])) : 'No especificada';
                                        $salario = number_format($personal['salario'] ?? 0, 2);
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($personal['nombre']); ?></td>
                                        <td>
                                            <?php 
                                            $badge_class = ($personal['turno'] == 'Día') ? 'badge-completado' : 'badge-pendiente';
                                            echo '<span class="' . $badge_class . '">' . htmlspecialchars($personal['turno']) . '</span>';
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($personal['telefono']); ?></td>
                                        <td class="salario">Bs. <?php echo $salario; ?></td>
                                        <td><?php echo $fecha_contrato; ?></td>
                                        <td>
                                            <span class="<?php echo $badge_estado; ?>">
                                                <?php echo $texto_estado; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($esta_activo): ?>
                                                <button class="btn-nuevo-usuario" 
                                                        onclick="mostrarModalPago(<?php echo $personal['id_personal']; ?>, '<?php echo htmlspecialchars($personal['nombre']); ?>', <?php echo $personal['salario']; ?>)"
                                                        style="background: #28a745; padding: 6px 12px; font-size: 12px; margin-bottom: 5px;">
                                                    <i class="fas fa-money-bill"></i> Pagar
                                                </button>
                                                <br>
                                                <button class="btn-despedir" 
                                                        onclick="mostrarModalDespido(<?php echo $personal['id_personal']; ?>, '<?php echo htmlspecialchars($personal['nombre']); ?>')"
                                                        style="background: #dc3545; padding: 6px 12px; font-size: 12px;">
                                                    <i class="fas fa-user-times"></i> Despedir
                                                </button>
                                            <?php else: ?>
                                                <form method="POST" action="gestion_financiera.php?tab=nomina" style="display: inline;">
                                                    <input type="hidden" name="reactivar_personal" value="1">
                                                    <input type="hidden" name="id_personal" value="<?php echo $personal['id_personal']; ?>">
                                                    <button type="submit" class="btn-nuevo-usuario" style="background: #17a2b8; padding: 6px 12px; font-size: 12px;">
                                                        <i class="fas fa-user-check"></i> Reactivar
                                                    </button>
                                                </form>
                                                <br>
                                                <button class="btn-eliminar-def" 
                                                        onclick="mostrarModalEliminar(<?php echo $personal['id_personal']; ?>, '<?php echo htmlspecialchars($personal['nombre']); ?>')"
                                                        style="background: #6c757d; padding: 6px 12px; font-size: 12px; margin-top: 5px;">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                                <br>
                                                <small style="color: #666;">
                                                    <?php if (!empty($personal['fecha_despido'])): ?>
                                                        Despido: <?php echo date("d/m/Y", strtotime($personal['fecha_despido'])); ?>
                                                    <?php endif; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align:center;padding:20px;">
                                            No hay personal registrado
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <div style="margin-top: 30px;">
                            <h4><i class="fas fa-history"></i> Historial de Pagos de Nómina</h4>
                            <table class="tabla-usuarios">
                                <thead>
                                    <tr>
                                        <th>Empleado</th>
                                        <th>Turno</th>
                                        <th>Monto</th>
                                        <th>Mes Pagado</th>
                                        <th>Fecha Pago</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($historial_pagos)): ?>
                                        <?php foreach ($historial_pagos as $pago): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($pago['personal_nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($pago['turno']); ?></td>
                                            <td class="salario">Bs. <?php echo number_format($pago['monto'], 2); ?></td>
                                            <td><?php echo date("F Y", strtotime($pago['mes_pagado'] . '-01')); ?></td>
                                            <td><?php echo date("d/m/Y", strtotime($pago['fecha_pago'])); ?></td>
                                            <td><span class="badge-pagado">Pagado</span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align:center;padding:20px;">
                                                No hay pagos registrados
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-pasarelas" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-credit-card"></i> Configuración de Pasarelas de Pago</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="gestion_financiera.php?tab=pasarelas">
                            <input type="hidden" name="guardar_pasarelas" value="1">
                            
                            <div class="pasarelas-grid">
                                <div class="pasarela-card">
                                    <h4><i class="fas fa-mobile-alt" style="color: #7c3aed;"></i> Tigo Money</h4>
                                    <p style="color: #666; margin: 10px 0;">Integración con Tigo Money para pagos móviles</p>
                                    <label class="switch">
                                        <input type="checkbox" name="tigo_money" value="activo" 
                                            <?php echo ($config_pasarelas['tigo_money'] ?? 'inactivo') === 'activo' ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                    <span style="margin-left: 10px;">
                                        <?php echo ($config_pasarelas['tigo_money'] ?? 'inactivo') === 'activo' ? 'Activado' : 'Desactivado'; ?>
                                    </span>
                                </div>

                                <div class="pasarela-card">
                                    <h4><i class="fas fa-wallet" style="color: #059669;"></i> Billeteras Virtuales</h4>
                                    <p style="color: #666; margin: 10px 0;">Integración con billeteras virtuales locales</p>
                                    <label class="switch">
                                        <input type="checkbox" name="billeteras" value="activo"
                                            <?php echo ($config_pasarelas['billeteras_virtuales'] ?? 'inactivo') === 'activo' ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                    <span style="margin-left: 10px;">
                                        <?php echo ($config_pasarelas['billeteras_virtuales'] ?? 'inactivo') === 'activo' ? 'Activado' : 'Desactivado'; ?>
                                    </span>
                                </div>

                                <div class="pasarela-card">
                                    <h4><i class="fas fa-coins" style="color: #f59e0b;"></i> Criptomonedas</h4>
                                    <p style="color: #666; margin: 10px 0;">Aceptar pagos con criptomonedas</p>
                                    <label class="switch">
                                        <input type="checkbox" name="cripto" value="activo"
                                            <?php echo ($config_pasarelas['criptomonedas'] ?? 'inactivo') === 'activo' ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                    <span style="margin-left: 10px;">
                                        <?php echo ($config_pasarelas['criptomonedas'] ?? 'inactivo') === 'activo' ? 'Activado' : 'Desactivado'; ?>
                                    </span>
                                </div>
                            </div>

                            <div style="text-align: center; margin-top: 20px;">
                                <button type="submit" class="btn-nuevo-usuario">
                                    <i class="fas fa-save"></i> Guardar Configuración
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- MODAL GESTIONAR CONSUMOS GENERALES -->
<div id="modalConsumosGenerales" class="modal-overlay" onclick="cerrarModalSiFueraDeContenido(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h2>
                <i class="fas fa-receipt"></i>
                Gestionar Consumos Generales
            </h2>
            <button type="button" class="modal-close" onclick="cerrarModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="modal-description">
            <i class="fas fa-info-circle"></i>
            Configura los consumos generales que se aplicarán a todos los residentes. Puedes agregar montos extras con su respectiva descripción.
        </div>
        
        <form method="POST" action="gestion_financiera.php" id="formConsumosGenerales">
            <input type="hidden" name="actualizar_consumos_generales" value="1">
            
            <div class="consumos-grid-header">
                <div>Concepto</div>
                <div>Monto Base</div>
                <div>Extra</div>
                <div>Descripción Extra</div>
                <div>Acción</div>
            </div>

            <div id="consumos-container">
                <?php if (!empty($consumos_generales)): ?>
                    <?php foreach ($consumos_generales as $index => $cg): 
                        $monto_base = $cg['monto_base'];
                        $monto_extra = $cg['monto_extra'] ?? 0;
                        $descripcion_extra = $cg['descripcion_extra'] ?? '';
                    ?>
                    <div class="consumo-row">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-tag"></i> Concepto
                            </label>
                            <input type="text" 
                                   name="consumos[<?php echo $index; ?>][concepto]" 
                                   value="<?php echo htmlspecialchars($cg['concepto']); ?>" 
                                   class="form-control" 
                                   placeholder="Ej: Limpieza común" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-dollar-sign"></i> Monto Base
                            </label>
                            <input type="number" 
                                   name="consumos[<?php echo $index; ?>][monto_base]" 
                                   value="<?php echo $monto_base; ?>" 
                                   step="0.01" 
                                   min="0"
                                   class="form-control" 
                                   placeholder="0.00" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-plus-circle"></i> Extra
                            </label>
                            <input type="number" 
                                   name="consumos[<?php echo $index; ?>][monto_extra]" 
                                   value="<?php echo $monto_extra; ?>" 
                                   step="0.01" 
                                   min="0"
                                   class="form-control" 
                                   placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-comment"></i> Descripción Extra
                            </label>
                            <input type="text" 
                                   name="consumos[<?php echo $index; ?>][descripcion_extra]" 
                                   value="<?php echo htmlspecialchars($descripcion_extra); ?>" 
                                   class="form-control" 
                                   placeholder="Motivo del extra">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="opacity: 0;">Eliminar</label>
                            <button type="button" class="btn-eliminar" onclick="eliminarFila(this)" title="Eliminar concepto">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="consumo-row">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-tag"></i> Concepto
                            </label>
                            <input type="text" 
                                   name="consumos[0][concepto]" 
                                   class="form-control" 
                                   placeholder="Ej: Limpieza común" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-dollar-sign"></i> Monto Base
                            </label>
                            <input type="number" 
                                   name="consumos[0][monto_base]" 
                                   value="0.00" 
                                   step="0.01" 
                                   min="0"
                                   class="form-control" 
                                   placeholder="0.00" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-plus-circle"></i> Extra
                            </label>
                            <input type="number" 
                                   name="consumos[0][monto_extra]" 
                                   value="0.00" 
                                   step="0.01" 
                                   min="0"
                                   class="form-control" 
                                   placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-comment"></i> Descripción Extra
                            </label>
                            <input type="text" 
                                   name="consumos[0][descripcion_extra]" 
                                   class="form-control" 
                                   placeholder="Motivo del extra">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="opacity: 0;">Eliminar</label>
                            <button type="button" class="btn-eliminar" onclick="eliminarFila(this)" title="Eliminar concepto">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div id="empty-state" class="empty-state" style="display: none;">
                <i class="fas fa-inbox"></i>
                <p>No hay conceptos agregados</p>
                <p style="font-size: 14px; color: #64748b;">Haz clic en "Agregar Concepto" para comenzar</p>
            </div>
            
            <button type="button" class="btn-agregar" onclick="agregarFila()">
                <i class="fas fa-plus-circle"></i> 
                Agregar Concepto
            </button>

            <div class="modal-actions">
                <button type="button" class="btn-cancelar" onclick="cerrarModal()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-guardar">
                    <i class="fas fa-save"></i> Guardar Consumos
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Confirmación de Despido -->
<div id="modalDespido" class="modal-overlay" style="display: none;">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i> Confirmar Despido</h3>
            <button type="button" class="modal-close" onclick="cerrarModalDespido()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <p>¿Está seguro que desea despedir a <strong id="nombre-empleado"></strong>?</p>
            
            <form method="POST" action="gestion_financiera.php?tab=nomina" id="formDespido">
                <input type="hidden" name="despedir_personal" value="1">
                <input type="hidden" name="id_personal" id="id-personal-despido">
                
                <div class="form-group">
                    <label>Motivo del despido (opcional):</label>
                    <textarea name="motivo_despido" class="form-control" rows="3" placeholder="Ingrese el motivo del despido..."></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancelar" onclick="cerrarModalDespido()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn-guardar" style="background: #dc3545;">
                        <i class="fas fa-user-times"></i> Confirmar Despido
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Eliminación Definitiva -->
<div id="modalEliminar" class="modal-overlay" style="display: none;">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i> Eliminación Definitiva</h3>
            <button type="button" class="modal-close" onclick="cerrarModalEliminar()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <p style="color: #dc3545; font-weight: bold;">
                <i class="fas fa-exclamation-circle"></i> ADVERTENCIA
            </p>
            <p>¿Está seguro que desea eliminar definitivamente a <strong id="nombre-empleado-eliminar"></strong>?</p>
            <p style="color: #666; font-size: 14px;">
                Esta acción no se puede deshacer. Se eliminarán todos los registros del empleado, incluyendo su historial de pagos.
            </p>
            
            <form method="POST" action="gestion_financiera.php?tab=nomina" id="formEliminar">
                <input type="hidden" name="eliminar_personal" value="1">
                <input type="hidden" name="id_personal" id="id-personal-eliminar">
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancelar" onclick="cerrarModalEliminar()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn-guardar" style="background: #dc3545;">
                        <i class="fas fa-trash"></i> Eliminar Definitivamente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Pagar Nómina -->
<div id="modalPago" class="modal-overlay" style="display: none;">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-money-bill" style="color: #28a745;"></i> Registrar Pago de Nómina</h3>
            <button type="button" class="modal-close" onclick="cerrarModalPago()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="modal-body">
            <p>Registrar pago para: <strong id="nombre-empleado-pago"></strong></p>
            
            <form method="POST" action="gestion_financiera.php?tab=nomina" id="formPago">
                <input type="hidden" name="pagar_nomina" value="1">
                <input type="hidden" name="id_personal" id="id-personal-pago">
                
                <div class="form-group">
                    <label>Salario Base:</label>
                    <input type="text" id="salario-base" class="form-control" readonly style="background-color: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label>Monto a Pagar (Bs.):</label>
                    <input type="number" name="monto" id="monto-pago" step="0.01" min="0" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Mes a Pagar:</label>
                    <input type="month" name="mes_pagado" class="form-control" required value="<?php echo date('Y-m'); ?>">
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancelar" onclick="cerrarModalPago()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn-guardar" style="background: #28a745;">
                        <i class="fas fa-money-bill"></i> Registrar Pago
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Función para cambiar pestañas
function cambiarTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    document.getElementById('tab-' + tabName).classList.add('active');
    
    document.querySelectorAll('.tab').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.classList.add('active');
    
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, '', url);
}

// Gráfico de pagos
const ctxPagos = document.getElementById('graficoPagos').getContext('2d');
const graficoPagos = new Chart(ctxPagos, {
    type: 'doughnut',
    data: {
        labels: ['Pagos Completados', 'Pagos Pendientes'],
        datasets: [{
            data: [<?php echo $pagos_completados; ?>, <?php echo $pagos_pendientes; ?>],
            backgroundColor: ['#10b981', '#f59e0b'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            },
            title: {
                display: true,
                text: 'Distribución de Pagos'
            }
        }
    }
});

// Gráfico de reportes
const ctxReportes = document.getElementById('graficoReportes').getContext('2d');
const graficoReportes = new Chart(ctxReportes, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($reporte_datos, 'fecha')); ?>,
        datasets: [{
            label: 'Ingresos por Día',
            data: <?php echo json_encode(array_column($reporte_datos, 'total_dia')); ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 2,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            title: {
                display: true,
                text: 'Evolución de Ingresos'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Bs. ' + value;
                    }
                }
            }
        }
    }
});

// Cargar pestaña desde URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    if (tab) {
        cambiarTab(tab);
    }
});

// Funciones del modal de consumos
let contadorFilas = <?php echo !empty($consumos_generales) ? count($consumos_generales) : 1; ?>;

function abrirModal() {
    document.getElementById('modalConsumosGenerales').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModal() {
    const modal = document.getElementById('modalConsumosGenerales');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

function cerrarModalSiFueraDeContenido(event) {
    if (event.target.classList.contains('modal-overlay')) {
        cerrarModal();
    }
}

function agregarFila() {
    const container = document.getElementById('consumos-container');
    const emptyState = document.getElementById('empty-state');
    
    if (emptyState) {
        emptyState.style.display = 'none';
    }
    
    const nuevaFila = document.createElement('div');
    nuevaFila.className = 'consumo-row';
    nuevaFila.style.animation = 'slideIn 0.3s ease';
    
    nuevaFila.innerHTML = `
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-tag"></i> Concepto
            </label>
            <input type="text" 
                   name="consumos[${contadorFilas}][concepto]" 
                   class="form-control" 
                   placeholder="Ej: Limpieza común" 
                   required>
        </div>
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-dollar-sign"></i> Monto Base
            </label>
            <input type="number" 
                   name="consumos[${contadorFilas}][monto_base]" 
                   value="0.00" 
                   step="0.01" 
                   min="0"
                   class="form-control" 
                   placeholder="0.00" 
                   required>
        </div>
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-plus-circle"></i> Extra
            </label>
            <input type="number" 
                   name="consumos[${contadorFilas}][monto_extra]" 
                   value="0.00" 
                   step="0.01" 
                   min="0"
                   class="form-control" 
                   placeholder="0.00">
        </div>
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-comment"></i> Descripción Extra
            </label>
            <input type="text" 
                   name="consumos[${contadorFilas}][descripcion_extra]" 
                   class="form-control" 
                   placeholder="Motivo del extra">
        </div>
        <div class="form-group">
            <label class="form-label" style="opacity: 0;">Eliminar</label>
            <button type="button" class="btn-eliminar" onclick="eliminarFila(this)" title="Eliminar concepto">
                <i class="fas fa-trash-alt"></i>
            </button>
        </div>
    `;
    
    container.appendChild(nuevaFila);
    contadorFilas++;
    
    nuevaFila.querySelector('input').focus();
}

function eliminarFila(boton) {
    const fila = boton.closest('.consumo-row');
    const container = document.getElementById('consumos-container');
    const emptyState = document.getElementById('empty-state');
    
    fila.style.animation = 'fadeOut 0.3s ease';
    
    setTimeout(() => {
        fila.remove();
        
        const filasRestantes = container.querySelectorAll('.consumo-row');
        if (filasRestantes.length === 0 && emptyState) {
            emptyState.style.display = 'block';
        }
    }, 300);
}

// Funciones para el modal de despido
function mostrarModalDespido(idPersonal, nombreEmpleado) {
    document.getElementById('id-personal-despido').value = idPersonal;
    document.getElementById('nombre-empleado').textContent = nombreEmpleado;
    document.getElementById('modalDespido').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalDespido() {
    document.getElementById('modalDespido').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Funciones para el modal de eliminación
function mostrarModalEliminar(idPersonal, nombreEmpleado) {
    document.getElementById('id-personal-eliminar').value = idPersonal;
    document.getElementById('nombre-empleado-eliminar').textContent = nombreEmpleado;
    document.getElementById('modalEliminar').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalEliminar() {
    document.getElementById('modalEliminar').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Funciones para el modal de pago
function mostrarModalPago(idPersonal, nombreEmpleado, salario) {
    document.getElementById('id-personal-pago').value = idPersonal;
    document.getElementById('nombre-empleado-pago').textContent = nombreEmpleado;
    document.getElementById('salario-base').value = 'Bs. ' + parseFloat(salario).toFixed(2);
    document.getElementById('monto-pago').value = parseFloat(salario).toFixed(2);
    document.getElementById('modalPago').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalPago() {
    document.getElementById('modalPago').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Cerrar modales al hacer clic fuera
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        cerrarModalDespido();
        cerrarModalEliminar();
        cerrarModalPago();
        cerrarModal();
    }
});

// Cerrar modales con tecla ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        cerrarModalDespido();
        cerrarModalEliminar();
        cerrarModalPago();
        cerrarModal();
    }
});

// Animación de fadeOut
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeOut {
        from { 
            opacity: 1;
            transform: translateX(0);
        }
        to { 
            opacity: 0;
            transform: translateX(-20px);
        }
    }
`;
document.head.appendChild(style);
</script>
<?php include("agente.php"); ?>
</body>
</html>