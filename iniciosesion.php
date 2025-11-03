<?php
session_start();
include("config.php");

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

define('ENCRYPTION_KEY', 'tu_clave_secreta_32_bytes_123456789012');
define('ENCRYPTION_METHOD', 'AES-256-CBC');
define('MAX_INTENTOS', 5);
define('BLOQUEO_MINUTOS', 10);

function decryptData($encryptedData) {
    if (empty($encryptedData)) return $encryptedData;
    $data = base64_decode($encryptedData);
    $ivLength = openssl_cipher_iv_length(ENCRYPTION_METHOD);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    return openssl_decrypt($encrypted, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
}

// === Manejo de intentos fallidos ===
if (!isset($_SESSION['intentos'])) {
    $_SESSION['intentos'] = 0;
    $_SESSION['bloqueado_hasta'] = null;
}

// Verificar si está bloqueado
if ($_SESSION['bloqueado_hasta'] && time() < $_SESSION['bloqueado_hasta']) {
    $restante = ($_SESSION['bloqueado_hasta'] - time()) / 60;
    echo "<script>alert('Demasiados intentos fallidos. Intenta nuevamente en " . ceil($restante) . " minutos.'); window.location='iniciosesion.php';</script>";
    exit();
}

// === PROCESAR LOGIN ===
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["contrasena"] ?? '';
    
    // Validar CAPTCHA
    $captcha = $_POST['g-recaptcha-response'] ?? '';
    $secretKey = "6LfxocYrAAAAAOGy28LTLNAF3O27K2ZTxD0AEhWx";
    
    $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$secretKey&response=$captcha");
    $responseKeys = json_decode($response, true);
    
    if (intval($responseKeys["success"]) !== 1) {
        echo "<script>alert('Verificación de captcha fallida.'); window.location='iniciosesion.php';</script>";
        exit();
    }
    
    // Buscar usuarios activos
    $sql = "SELECT * FROM bdnexus.usuario";
    $result = pg_query($conn, $sql);
    
    if (!$result) {
        echo "<script>alert('Error del sistema.'); window.location='iniciosesion.php';</script>";
        exit();
    }
    
    $userFound = false;
    $user = null;
    
    // Buscar el usuario descifrando emails
    while ($row = pg_fetch_assoc($result)) {
        $emailDescifrado = decryptData($row["email_cifrado"]);
        
        if ($emailDescifrado === $email) {
            $userFound = true;
            $user = $row;
            break;
        }
    }
    
    if (!$userFound || !password_verify($password, $user["password_hash"])) {
        $_SESSION['intentos']++;
        
        if ($_SESSION['intentos'] >= MAX_INTENTOS) {
            $_SESSION['bloqueado_hasta'] = time() + (BLOQUEO_MINUTOS * 60);
            echo "<script>alert('Has superado el número máximo de intentos. Tu cuenta está bloqueada por " . BLOQUEO_MINUTOS . " minutos.'); window.location='iniciosesion.php';</script>";
            exit();
        }
        
        $restantes = MAX_INTENTOS - $_SESSION['intentos'];
        echo "<script>alert('Usuario o contraseña incorrectos. Intentos restantes: $restantes'); window.location='iniciosesion.php';</script>";
        exit();
    }
    
    // === Si pasa la verificación, reiniciar contador ===
    $_SESSION['intentos'] = 0;
    $_SESSION['bloqueado_hasta'] = null;
    
    // Generar código 2FA
    $codigo2FA = rand(100000, 999999);
    $_SESSION["usuario_2fa"] = $codigo2FA;
    $_SESSION["usuario_id_temp"] = $user["id_usuario"];
    $_SESSION["usuario_nombre_temp"] = decryptData($user["nombre_cifrado"]);
    $_SESSION["usuario_email_temp"] = $email;
    
    // Datos adicionales para notificación
    $ip = $_SERVER['REMOTE_ADDR'];
    $hora = date("Y-m-d H:i:s");
    $navegador = $_SERVER['HTTP_USER_AGENT'];
    
    // Enviar correo con código 2FA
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
        $mail->Subject = '🔐 Código de verificación 2FA y notificación de inicio de sesión';
        
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto;'>
                <div style='background: linear-gradient(135deg, #4a5fc1, #3b4ba8); padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0;'>🔐 Código de verificación</h1>
                </div>
                <div style='padding: 30px; background: white;'>
                    <p>Hola <b>" . $_SESSION["usuario_nombre_temp"] . "</b>,</p>
                    <p>Tu código de verificación es:</p>
                    <div style='text-align: center; margin: 20px 0;'>
                        <h2 style='color:#4a5fc1; font-size: 36px; letter-spacing: 5px; background: #f0f4ff; padding: 20px; border-radius: 10px; display: inline-block;'>$codigo2FA</h2>
                    </div>
                    <p style='color: #e74c3c; font-weight: 600;'>⏱️ Este código expira en 5 minutos.</p>
                    <hr style='margin: 30px 0; border: none; border-top: 1px solid #e0e0e0;'>
                    <p><b>📍 Notificación de inicio de sesión:</b></p>
                    <p>Se ha intentado acceder a tu cuenta con los siguientes datos:</p>
                    <ul style='background: #f8f9fa; padding: 20px; border-radius: 8px; list-style: none;'>
                        <li style='margin: 10px 0;'><b>🌐 Dirección IP:</b> $ip</li>
                        <li style='margin: 10px 0;'><b>🕐 Fecha y hora:</b> $hora</li>
                        <li style='margin: 10px 0;'><b>💻 Dispositivo/Navegador:</b> $navegador</li>
                    </ul>
                    <div style='background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px;'>
                        <p style='margin: 0; color: #856404;'><b>⚠️ ¿No fuiste tú?</b> Te recomendamos cambiar tu contraseña de inmediato.</p>
                    </div>
                </div>
                <div style='background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666;'>
                    <p>Este es un correo automático de NEXUS. No respondas a este mensaje.</p>
                </div>
            </div>
        ";
        
        $mail->send();
        header("Location: verificar2fa.php");
        exit();
        
    } catch (Exception $e) {
        echo "<script>alert('Error al enviar el correo: " . $mail->ErrorInfo . "'); window.location='iniciosesion.php';</script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS - Iniciar Sesión</title>
    
    <!-- Estilos externos -->
    <link rel="stylesheet" href="iniciosesion.css">
    
    <!-- Fuentes -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google reCAPTCHA -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>
<body class="form-body">
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-sign-in-alt"></i> Bienvenido</h2>
            <p>Ingresa a tu cuenta NEXUS</p>
        </div>
        
        <div class="verification-notice">
            <strong>⚠️ Importante:</strong> Si te acabas de registrar, debes verificar tu correo electrónico antes de poder iniciar sesión.
            Revisa tu bandeja de entrada y carpeta de SPAM.
        </div>
        
        <form method="POST" class="nexus-form" id="loginForm">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" id="email" placeholder="Correo electrónico" required maxlength="255">
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="contrasena" id="contrasena" placeholder="Contraseña" required minlength="8">
            </div>
            
            <div class="g-recaptcha" data-sitekey="6LfxocYrAAAAAHXfy4JZE9W0WDI1hmfdCL4ywBU0"></div>
            
            <button type="submit" class="btn-primary" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i> Ingresar
            </button>
            
            <div class="form-footer">
                <p>¿No tienes cuenta? <a href="registro.php">
                    <i class="fas fa-user-plus"></i> Regístrate aquí
                </a></p>
                
                <p><a href="recuperar_contrasena.php" style="color: #e74c3c;">
                    <i class="fas fa-key"></i> ¿Olvidaste tu contraseña?
                </a></p>
                
                <p><a href="#" onclick="showVerificationHelp(); return false;">
                    <i class="fas fa-question-circle"></i> ¿No recibiste el correo de verificación?
                </a></p>
                
                <a href="inicio.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Ayuda para verificación de correo
        function showVerificationHelp() {
            alert('¿No recibiste el correo de verificación?\n\n' +
                  '📧 Sigue estos pasos:\n\n' +
                  '1. Revisa tu carpeta de SPAM/Correo no deseado\n' +
                  '2. Busca correos de: bdnexus2025@gmail.com\n' +
                  '3. Si no lo encuentras, intenta registrarte nuevamente\n' +
                  '4. Asegúrate de usar un correo válido (no temporal)\n' +
                  '5. Agrega nuestro correo a tu lista de contactos\n\n' +
                  '💡 Tip: Algunos proveedores tardan unos minutos en entregar el correo.');
        }
        
        // Prevenir múltiples envíos del formulario
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginBtn = document.getElementById('loginBtn');
            
            if (loginBtn.disabled) {
                e.preventDefault();
                return;
            }
            
            // Verificar que reCAPTCHA esté completo
            const recaptchaResponse = grecaptcha.getResponse();
            if (recaptchaResponse.length === 0) {
                e.preventDefault();
                alert('Por favor completa la verificación de seguridad (reCAPTCHA)');
                return;
            }
            
            loginBtn.disabled = true;
            loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
        });
        
        // Validación en tiempo real del email
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                this.style.borderColor = '#dc3545';
            } else if (email) {
                this.style.borderColor = '#28a745';
            }
        });
        
        // Efecto visual al escribir en inputs
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.2s ease';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
        
        // Detectar Enter para enviar formulario
        document.getElementById('contrasena').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('loginForm').dispatchEvent(new Event('submit'));
            }
        });
        
        // Prevenir copiar/pegar en campo de contraseña (opcional, comentado por seguridad)
        /*
        document.getElementById('contrasena').addEventListener('paste', function(e) {
            e.preventDefault();
            alert('Por seguridad, no puedes pegar en el campo de contraseña');
        });
        */
    </script>
</body>
</html>