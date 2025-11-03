<?php
session_start();
include("config.php");

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

define('ENCRYPTION_KEY', 'tu_clave_secreta_32_bytes_123456789012');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

function decryptData($encryptedData) {
    if (empty($encryptedData)) return $encryptedData;
    $data = base64_decode($encryptedData);
    $ivLength = openssl_cipher_iv_length(ENCRYPTION_METHOD);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    return openssl_decrypt($encrypted, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? '');

    if (empty($email)) {
        echo "<script>alert('Por favor ingresa tu correo electrónico.'); window.location='recuperar_contrasena.php';</script>";
        exit();
    }

    // Buscar usuario por email (sin filtro activo)
    $sql = "SELECT * FROM bdnexus.usuario";
    $result = pg_query($conn, $sql);

    if (!$result) {
        echo "<script>alert('Error del sistema.'); window.location='recuperar_contrasena.php';</script>";
        exit();
    }

    $userFound = false;
    while ($row = pg_fetch_assoc($result)) {
        $emailDescifrado = decryptData($row["email_cifrado"]);
        if ($emailDescifrado === $email) {
            $userFound = true;
            $user = $row;
            break;
        }
    }

    if (!$userFound) {
        // Por seguridad, no revelar si el email existe o no
        echo "<script>
            alert('Si el correo existe en nuestro sistema, recibirás un enlace de recuperación.');
            window.location='iniciosesion.php';
        </script>";
        exit();
    }

    // Generar token seguro
    $token = bin2hex(random_bytes(32));
    $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Guardar token en token_recuperacion
    $sql_insert = "INSERT INTO bdnexus.token_recuperacion (usuario_id, token, expiracion) 
                   VALUES ($1, $2, $3)";
    $result_insert = pg_query_params($conn, $sql_insert, array(
        $user["id_usuario"],
        $token,
        $token_expiry
    ));

    if (!$result_insert) {
        echo "<script>alert('Error al generar token.'); window.location='recuperar_contrasena.php';</script>";
        exit();
    }

    // Crear enlace de recuperación
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['PHP_SELF']);
    $baseURL = $protocol . '://' . $host . $path;
    $reset_link = $baseURL . "/restablecer_contrasena.php?token=" . $token;

    // Enviar correo
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bdnexus2025@gmail.com';
        $mail->Password = 'bavhkbsikuzrrspn';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom('bdnexus2025@gmail.com', 'NEXUS');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = '🔑 Recuperación de contraseña - NEXUS';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #2E86C1;'>Recuperación de contraseña</h2>
                <p>Hola <b>" . decryptData($user["nombre_cifrado"]) . "</b>,</p>
                <p>Hemos recibido una solicitud para restablecer tu contraseña.</p>
                <p>Haz clic en el siguiente botón para crear una nueva contraseña:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$reset_link' style='background-color: #2E86C1; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Restablecer Contraseña
                    </a>
                </div>
                <p style='color: #e74c3c;'><strong>⚠️ Este enlace expirará en 1 hora.</strong></p>
                <p>Si no solicitaste este cambio, puedes ignorar este correo.</p>
                <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                <p style='font-size: 12px; color: #666;'>
                    Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
                    <a href='$reset_link'>$reset_link</a>
                </p>
            </div>
        ";

        $mail->send();
        
        echo "<script>
            alert('✅ Se ha enviado un correo con instrucciones para restablecer tu contraseña.');
            window.location='iniciosesion.php';
        </script>";
        exit();

    } catch (Exception $e) {
        echo "<script>alert('Error al enviar el correo: " . $mail->ErrorInfo . "'); window.location='recuperar_contrasena.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS - Recuperar Contraseña</title>
    <link rel="stylesheet" href="recuperar_contrasena.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="form-body">
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-key"></i> Recuperar Contraseña</h2>
            <p>Ingresa tu correo electrónico registrado</p>
        </div>

        <div class="info-box">
            <p><i class="fas fa-info-circle"></i> <strong>¿Cómo funciona?</strong></p>
            <p>1. Ingresa tu correo electrónico</p>
            <p>2. Recibirás un enlace seguro en tu correo</p>
            <p>3. Haz clic en el enlace para crear una nueva contraseña</p>
            <p>4. El enlace expirará en 1 hora por seguridad</p>
        </div>
        
        <form method="POST" class="nexus-form" id="recoveryForm">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="tu-correo@ejemplo.com" required>
            </div>
            
            <button type="submit" class="btn-primary" id="recoveryBtn">
                <i class="fas fa-paper-plane"></i> Enviar enlace de recuperación
            </button>
            
            <div class="form-footer">
                <p>¿Recordaste tu contraseña? <a href="iniciosesion.php">Iniciar sesión</a></p>
                <a href="inicio.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('recoveryForm').addEventListener('submit', function(e) {
            const recoveryBtn = document.getElementById('recoveryBtn');
            
            if (recoveryBtn.disabled) {
                e.preventDefault();
                return;
            }
            
            recoveryBtn.disabled = true;
            recoveryBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
        });
    </script>
</body>
</html>