<?php
include("config.php");

$codigo = $_GET['codigo'] ?? '';

$boleta_query = "
    SELECT 
        bp.codigo_boleta,
        bp.fecha_emision,
        pn.monto,
        pn.mes_pagado,
        pn.año_pagado,
        pn.fecha_pago,
        ps.nombre,
        ps.turno,
        ps.salario
    FROM bdnexus.boleta_pago bp
    JOIN bdnexus.pagos_nomina pn ON bp.pago_nomina_id = pn.id_pago_nomina
    JOIN bdnexus.personal_seguridad ps ON pn.personal_id = ps.id_personal
    WHERE bp.codigo_boleta = $1
";

$result = pg_query_params($conn, $boleta_query, [$codigo]);
$boleta = pg_fetch_assoc($result);

if (!$boleta) {
    die("Boleta no encontrada.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Boleta de Pago</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .boleta { border: 1px solid #ccc; padding: 20px; max-width: 600px; margin: auto; }
        .boleta h2 { text-align: center; }
        .boleta p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class="boleta">
        <h2>Boleta de Pago</h2>
        <p><strong>Código:</strong> <?= htmlspecialchars($boleta['codigo_boleta']) ?></p>
        <p><strong>Fecha de Emisión:</strong> <?= htmlspecialchars($boleta['fecha_emision']) ?></p>
        <hr>
        <p><strong>Empleado:</strong> <?= htmlspecialchars($boleta['nombre']) ?></p>
        <p><strong>Turno:</strong> <?= htmlspecialchars($boleta['turno']) ?></p>
        <p><strong>Salario Base:</strong> Bs. <?= number_format($boleta['salario'], 2) ?></p>
        <p><strong>Monto Pagado:</strong> Bs. <?= number_format($boleta['monto'], 2) ?></p>
        <p><strong>Mes Pagado:</strong> <?= htmlspecialchars($boleta['mes_pagado']) ?>/<?= htmlspecialchars($boleta['año_pagado']) ?></p>
        <p><strong>Fecha de Pago:</strong> <?= htmlspecialchars($boleta['fecha_pago']) ?></p>
    </div>
</body>
</html>