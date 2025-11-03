<?php
include("config.php");

if (isset($_GET["token"])) {
    $token = $_GET["token"];
    
    // Buscar token válido y no expirado
    $sql = "SELECT tr.usuario_id, tr.expiracion 
            FROM bdnexus.token_recuperacion tr
            WHERE tr.token = $1";
    
    $result = pg_query_params($conn, $sql, array($token));
    
    if (!$result) {
        echo "Error del sistema.";
        exit();
    }
    
    if (pg_num_rows($result) === 0) {
        echo "Token no válido.";
        exit();
    }
    
    $user = pg_fetch_assoc($result);
    
    // Verificar si expiró
    if (strtotime($user["expiracion"]) < time()) {
        echo "Token expirado.";
        exit();
    }

    // Procesar cambio de contraseña
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $nueva = password_hash($_POST["nueva"], PASSWORD_DEFAULT);
        
        // Iniciar transacción
        pg_query($conn, "BEGIN");
        
        try {
            // Actualizar contraseña
            $update_sql = "UPDATE bdnexus.usuario 
                          SET password_hash = $1 
                          WHERE id_usuario = $2";
            $update_result = pg_query_params($conn, $update_sql, array(
                $nueva,
                $user["usuario_id"]
            ));
            
            if (!$update_result) {
                throw new Exception('Error actualizando contraseña');
            }
            
            // Eliminar token usado
            $delete_sql = "DELETE FROM bdnexus.token_recuperacion WHERE token = $1";
            $delete_result = pg_query_params($conn, $delete_sql, array($token));
            
            if (!$delete_result) {
                throw new Exception('Error eliminando token');
            }
            
            // Confirmar transacción
            pg_query($conn, "COMMIT");
            
            echo "<script>
                alert('Contraseña cambiada correctamente.');
                window.location='iniciosesion.php';
            </script>";
            exit();
            
        } catch (Exception $e) {
            // Revertir transacción
            pg_query($conn, "ROLLBACK");
            echo "Error al cambiar contraseña.";
            exit();
        }
    }
} else {
    echo "Token no válido.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resetear contraseña - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="form-body">
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-lock"></i> Resetear contraseña</h2>
            <p>Ingresa tu nueva contraseña</p>
        </div>
        
        <form method="POST" class="nexus-form">
            <div class="input-group">
                <i class="fas fa-key"></i>
                <input type="password" name="nueva" required placeholder="Nueva contraseña" minlength="8">
            </div>
            
            <button type="submit" class="btn-primary">
                <i class="fas fa-save"></i> Cambiar contraseña
            </button>
            
            <div class="form-footer">
                <a href="iniciosesion.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
            </div>
        </form>
    </div>
</body>
</html>