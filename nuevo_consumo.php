<?php
session_start();
include("config.php");

// Verificar si es administrador (opcional)
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Consumo</title>
    <link rel="stylesheet" href="gestion_financiera.css">
</head>
<body>
    <div class="container">
        <h1>Registrar Consumo</h1>

        <form action="guardar_consumo.php" method="POST" class="formulario">

            <!-- Seleccionar Residente -->
            <label for="residente_id">Residente:</label>
            <select name="residente_id" id="residente_id" required>
                <option value="">-- Seleccione un residente --</option>
                <?php
                $result = pg_query($conn, "SELECT id_residente, nombre FROM bdnexus.residente ORDER BY nombre");
                while ($row = pg_fetch_assoc($result)) {
                    echo "<option value='".$row['id_residente']."'>".$row['nombre']."</option>";
                }
                ?>
            </select>

            <!-- Tipo de consumo -->
            <label for="tipo_consumo">Tipo de consumo:</label>
            <input type="text" name="tipo_consumo" id="tipo_consumo" placeholder="Ej: Jardín General" required>

            <!-- Precio unitario -->
            <label for="precio_unitario">Precio Unitario (Bs.):</label>
            <input type="number" step="0.01" name="precio_unitario" id="precio_unitario" required>

            <!-- Cantidad -->
            <label for="cantidad">Cantidad:</label>
            <input type="number" step="1" name="cantidad" id="cantidad" value="1" required>

            <!-- Descripción -->
            <label for="descripcion">Descripción (opcional):</label>
            <textarea name="descripcion" id="descripcion" rows="3"></textarea>

            <button type="submit" class="btn-registrar">Guardar Consumo</button>
        </form>
    </div>
</body>
</html>
