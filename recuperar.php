<?php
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
    $email = trim(strtolower($_POST["email"]));

    // Buscar usuario
    $sql = "SELECT id_usuario, email_cifrado FROM bdnexus.usuario";
    $result = pg_query($conn, $sql);
    
    if (!$result) {
        echo "<script>alert('Error del sistema.'); window.history.back();</script>";
        exit();
    }
    
    $user = null;
    while ($row = pg_fetch_assoc($result)) {
        $emailBD = decryptData($row['email_cifrado']);
        if ($emailBD === $email) {
            $user = $row;
            break;
        }
    }

    if (!$user) {
        echo "<script>alert('Correo no registrado.');</script>";
    } else {
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        // Insertar token en tabla token_recuperacion
        $sql_insert = "INSERT INTO bdnexus.token_recuperacion (usuario_id, token, expiracion) 
                       VALUES ($1, $2, $3)";
        $result_insert = pg_query_params($conn, $sql_insert, array(
            $user["id_usuario"],
            $token,
            $expira
        ));

        if (!$result_insert) {
            echo "<script>alert('Error generando token.');</script>";
            exit();
        }

        // Crear enlace dinámico
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $path = dirname($_SERVER['PHP_SELF']);
        $baseURL = $protocol . '://' . $host . $path;
        $link = $baseURL . "/reset.php?token=" . $token;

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
            $mail->Subject = 'Recuperación de contraseña - NEXUS';
            $mail->Body = "
                <div style='font-family: Arial, sans-serif;'>
                    <h2>Recuperación de contraseña</h2>
                    <p>Haz clic en el siguiente enlace para resetear tu contraseña:</p>
                    <p><a href='$link' style='background: #2E86C1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Restablecer Contraseña</a></p>
                    <p><strong>Este enlace expira en 30 minutos.</strong></p>
                    <p>Si no puedes hacer clic, copia este enlace: <br>$link</p>
                </div>
            ";
            
            $mail->send();
            echo "<script>alert('Correo enviado con instrucciones.');</script>";
        } catch (Exception $e) {
            echo "<script>alert('Error enviando correo: " . $mail->ErrorInfo . "');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperar contraseña</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <form method="POST">
        <h2>Recuperar contraseña</h2>
        <input type="email" name="email" required placeholder="Tu correo">
        <button type="submit">Enviar</button>
    </form>
</body>
</html>