<?php
session_start();
include("config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $residente_id = $_POST["residente_id"];
    $tipo_consumo = $_POST["tipo_consumo"];
    $precio_unitario = $_POST["precio_unitario"];
    $cantidad = $_POST["cantidad"];
    $descripcion = !empty($_POST["descripcion"]) ? $_POST["descripcion"] : null;

    $monto_total = $precio_unitario * $cantidad;
    $estado = 'pendiente';

    $sql = "INSERT INTO bdnexus.consumo (residente_id, tipo_consumo, precio_unitario, cantidad, monto_total, descripcion, estado) 
            VALUES ($1, $2, $3, $4, $5, $6, $7)";
    $params = array($residente_id, $tipo_consumo, $precio_unitario, $cantidad, $monto_total, $descripcion, $estado);

    $result = pg_query_params($conn, $sql, $params);

    if ($result) {
        header("Location: pagos.php");
        exit();
    } else {
        echo "Error al guardar el consumo.";
    }
}
?>
