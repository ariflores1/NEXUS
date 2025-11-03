<?php
session_start();
include("config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $codigoIngresado = $_POST["codigo2fa"] ?? '';

    if (isset($_SESSION["usuario_2fa"]) && $codigoIngresado == $_SESSION["usuario_2fa"]) {
        // Login completo - Guardar datos en sesión
        $_SESSION["usuario_id"]     = $_SESSION["usuario_id_temp"];
        $_SESSION["usuario_nombre"] = $_SESSION["usuario_nombre_temp"];
        $_SESSION["usuario_email"]  = $_SESSION["usuario_email_temp"];

        // Obtener el rol del usuario
        $sql    = "SELECT rol_id FROM bdnexus.usuario WHERE id_usuario = $1";
        $result = pg_query_params($conn, $sql, array($_SESSION["usuario_id"]));

        if ($result && pg_num_rows($result) > 0) {
            $user = pg_fetch_assoc($result);

            // Guardar rol en sesión
            $_SESSION["usuario_rol"] = $user["rol_id"];

            // Registrar en log_actividad
            $log_sql = "INSERT INTO bdnexus.log_actividad (usuario_id, accion, fecha) 
                        VALUES ($1, 'Inicio de sesión exitoso', NOW())";
            pg_query_params($conn, $log_sql, array($_SESSION["usuario_id"]));

            // Limpiar datos temporales
            unset($_SESSION["usuario_2fa"], $_SESSION["usuario_id_temp"], 
                  $_SESSION["usuario_nombre_temp"], $_SESSION["usuario_email_temp"]);

            // Redirigir según el rol (header real, no JS)
            if ($user["rol_id"] == 1) {
                header("Location: admin.php");
                exit();
            } elseif ($user["rol_id"] == 3 || $user["rol_id"] == 2) {
                header("Location: dashboard.php");
                exit();
            } else {
                header("Location: inicio.php");
                exit();
            }
        } else {
            echo "<script>alert('Error al obtener información del usuario.'); window.location='iniciosesion.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Código inválido.'); window.location='verificar2fa.php';</script>";
        exit();
    }
}

// Verificar que exista sesión temporal
if (!isset($_SESSION["usuario_2fa"]) || !isset($_SESSION["usuario_id_temp"])) {
    echo "<script>alert('Sesión expirada. Por favor inicia sesión nuevamente.'); window.location='iniciosesion.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación 2FA - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .verification-info {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            font-size: 14px;
            color: #1565C0;
        }
        .code-input {
            text-align: center;
            font-size: 24px;
            letter-spacing: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body class="form-body">
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-shield-alt"></i> Verificación 2FA</h2>
            <p>Introduce el código de 6 dígitos que recibiste en tu correo</p>
        </div>

        <div class="verification-info">
            <p><i class="fas fa-info-circle"></i> <strong>Revisa tu correo:</strong> 
                <?php echo htmlspecialchars($_SESSION["usuario_email_temp"] ?? ''); ?></p>
            <p style="margin-top: 8px; font-size: 13px;">Si no ves el correo, revisa tu carpeta de SPAM</p>
        </div>

        <form class="nexus-form" method="post" id="verifyForm">
            <div class="input-group">
                <i class="fas fa-key"></i>
                <input type="text" name="codigo2fa" class="code-input" placeholder="000000" maxlength="6" pattern="\d{6}" required autofocus>
            </div>
            <button type="submit" class="btn-primary" id="verifyBtn">
                <i class="fas fa-check-circle"></i> Verificar Código
            </button>
        </form>

        <div class="form-footer">
            <p>¿No recibiste el código? <a href="#" onclick="resendCode(); return false;">Reenviar código</a></p>
            <p><a href="iniciosesion.php">Volver al inicio de sesión</a></p>
        </div>
    </div>

    <script>
        document.querySelector('input[name="codigo2fa"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '');
        });
        document.getElementById('verifyForm').addEventListener('submit', function(e) {
            const verifyBtn = document.getElementById('verifyBtn');
            if (verifyBtn.disabled) {
                e.preventDefault();
                return;
            }
            verifyBtn.disabled = true;
            verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
        });
        function resendCode() {
            alert('Para recibir un nuevo código, por favor inicia sesión nuevamente.');
            window.location.href = 'iniciosesion.php';
        }
    </script>
</body>
</html>
