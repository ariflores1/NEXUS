<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("config.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// === FUNCIONES DE CIFRADO Y SEGURIDAD ===
define('ENCRYPTION_KEY', 'tu_clave_secreta_32_bytes_123456789012');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

function encryptData($data) {
    if (empty($data)) return $data;
    
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(ENCRYPTION_METHOD));
    $encrypted = openssl_encrypt($data, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
    return base64_encode($iv . $encrypted);
}

function decryptData($encryptedData) {
    if (empty($encryptedData)) return $encryptedData;
    
    $data = base64_decode($encryptedData);
    $ivLength = openssl_cipher_iv_length(ENCRYPTION_METHOD);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    return openssl_decrypt($encrypted, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
}

// Rate limiting
function checkRateLimit($ip) {
    global $conn;
    
    $timeWindow = 3600;
    $maxAttempts = 5;
    
    $sql = "SELECT COUNT(*) as attempts FROM bdnexus.registro_attempts 
            WHERE ip_address = $1 AND timestamp > (NOW() - INTERVAL '1 hour')";
    
    $result = pg_query_params($conn, $sql, array($ip));
    
    if (!$result) {
        error_log("Error checking rate limit: " . pg_last_error($conn));
        return true;
    }
    
    $row = pg_fetch_assoc($result);
    return $row['attempts'] < $maxAttempts;
}

function logAttempt($ip, $email, $success) {
    global $conn;
    
    $sql = "INSERT INTO bdnexus.registro_attempts (ip_address, email, success, timestamp) 
            VALUES ($1, $2, $3, NOW())";
    
    $result = pg_query_params($conn, $sql, array($ip, $email, $success ? 't' : 'f'));
    
    if (!$result) {
        error_log("Error logging attempt: " . pg_last_error($conn));
    }
    
    error_log("Registration attempt - IP: $ip, Email: $email, Success: " . ($success ? 'YES' : 'NO'));
}

function validateEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    $disposableDomains = [
        'tempmail.org', '10minutemail.com', 'guerrillamail.com', 
        'mailinator.com', 'tempmail.net', 'throwaway.email'
    ];
    
    $domain = substr(strrchr($email, "@"), 1);
    return !in_array(strtolower($domain), $disposableDomains);
}

function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 8) $errors[] = "Mínimo 8 caracteres";
    if (strlen($password) > 128) $errors[] = "Máximo 128 caracteres";
    if (!preg_match('/[A-Z]/', $password)) $errors[] = "Al menos una mayúscula";
    if (!preg_match('/[a-z]/', $password)) $errors[] = "Al menos una minúscula";
    if (!preg_match('/[0-9]/', $password)) $errors[] = "Al menos un número";
    if (!preg_match('/[^A-Za-z0-9]/', $password)) $errors[] = "Al menos un carácter especial";
    
    $commonPasswords = ['password', '12345678', 'qwerty', 'password123'];
    if (in_array(strtolower($password), $commonPasswords)) {
        $errors[] = "Contraseña muy común";
    }
    
    return empty($errors) ? true : $errors;
}

function validatePhone($phone) {
    if (empty($phone)) return true;
    
    $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
    
    if (preg_match('/^\+[1-9]\d{6,14}$/', $cleanPhone)) {
        return true;
    }
    
    if (preg_match('/^[67]\d{7}$/', $cleanPhone)) {
        return true;
    }
    
    return false;
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function generateVerificationToken() {
    return bin2hex(random_bytes(32));
}

function logSecurityEvent($event, $details = []) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $timestamp = date('Y-m-d H:i:s');
    
    $logData = [
        'timestamp' => $timestamp,
        'ip' => $ip,
        'user_agent' => $userAgent,
        'event' => $event,
        'details' => $details
    ];
    
    error_log("SECURITY: " . json_encode($logData));
}

// === PROCESAMIENTO DEL FORMULARIO ===
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar CAPTCHA
    $captcha = $_POST['g-recaptcha-response'];
    $secretKey = "6LfxocYrAAAAAOGy28LTLNAF3O27K2ZTxD0AEhWx";
    
    $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$secretKey&response=$captcha");
    $responseKeys = json_decode($response, true);
    
    if (intval($responseKeys["success"]) !== 1) {
        echo "<script>alert('Verificación de captcha fallida.'); window.location='registro.php';</script>";
        exit();
    }
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // 1. CSRF Token validation
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        logSecurityEvent('CSRF_TOKEN_INVALID', ['ip' => $ip]);
        echo "<script>alert('Token de seguridad inválido. Recarga la página.'); window.location='registro.php';</script>";
        exit();
    }
    
    // 2. Rate limiting check
    if (!checkRateLimit($ip)) {
        logSecurityEvent('RATE_LIMIT_EXCEEDED', ['ip' => $ip]);
        echo "<script>alert('Demasiados intentos. Espera una hora antes de intentar nuevamente.'); window.location='registro.php';</script>";
        exit();
    }
    
    // 3. Validar consentimientos
    if (!isset($_POST['consentimiento_datos'])) {
        echo "<script>alert('Debes aceptar el uso de tus datos para continuar.'); window.location='registro.php';</script>";
        exit();
    }
    
    if (!isset($_POST['acepto'])) {
        echo "<script>alert('Debes aceptar la Política de Privacidad para continuar.'); window.location='registro.php';</script>";
        exit();
    }
    
    // 4. Sanitizar y validar datos
    $nombre = trim($_POST["nombre"] ?? '');
    $email = trim(strtolower($_POST["email"] ?? ''));
    $telefono = trim($_POST["telefono"] ?? '');
    $contrasenaPlano = $_POST["contrasena"] ?? '';
    
    $nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
    
    // 5. Validaciones
    if (strlen($nombre) < 2 || strlen($nombre) > 100) {
        echo "<script>alert('El nombre debe tener entre 2 y 100 caracteres.'); window.location='registro.php';</script>";
        exit();
    }
    
    if (!validateEmail($email)) {
        logAttempt($ip, $email, false);
        echo "<script>alert('Por favor ingresa un email válido.'); window.location='registro.php';</script>";
        exit();
    }
    
    if (!validatePhone($telefono)) {
        echo "<script>alert('Formato de teléfono inválido.'); window.location='registro.php';</script>";
        exit();
    }
    
    $passwordValidation = validatePassword($contrasenaPlano);
    if ($passwordValidation !== true) {
        $errors = implode(', ', $passwordValidation);
        echo "<script>alert('La contraseña debe cumplir: $errors'); window.location='registro.php';</script>";
        exit();
    }
    
    // 6. Hash y cifrado
    $contrasenaHash = password_hash($contrasenaPlano, PASSWORD_DEFAULT);
    $nombreCifrado = encryptData($nombre);
    $emailCifrado = encryptData($email);
    $telefonoCifrado = encryptData($telefono);
    
    // 7. Verificar si el email ya existe
    $check_sql = "SELECT id_usuario FROM bdnexus.usuario WHERE email = $1";
    $check_result = pg_query_params($conn, $check_sql, array($email));
    
    if (!$check_result) {
        $error = pg_last_error($conn);
        error_log("ERROR CHECK EMAIL: " . $error);
        logSecurityEvent('DATABASE_ERROR', ['error' => $error]);
        echo "<script>alert('Error verificando email: " . addslashes($error) . "'); window.location='registro.php';</script>";
        exit();
    }
    
    if (pg_num_rows($check_result) > 0) {
        logAttempt($ip, $email, false);
        echo "<script>alert('El correo ya está registrado.'); window.location='registro.php';</script>";
        exit();
    }
    
    // 8. Generar token de verificación
    $verificationToken = generateVerificationToken();
    
    // 9. Insertar usuario
    $sql = "INSERT INTO bdnexus.usuario 
            (nombre, email, telefono, nombre_cifrado, email_cifrado, telefono_cifrado, password_hash, rol_id, created_at) 
            VALUES ($1, $2, $3, $4, $5, $6, $7, 2, NOW()) 
            RETURNING id_usuario";
    
    error_log("INSERTANDO USUARIO - Email: " . $email);
    
    $result = pg_query_params($conn, $sql, array(
        $nombre,
        $email,
        $telefono,
        $nombreCifrado,
        $emailCifrado,
        $telefonoCifrado,
        $contrasenaHash
    ));
    
    if (!$result) {
        $error = pg_last_error($conn);
        error_log("ERROR INSERT USUARIO: " . $error);
        logAttempt($ip, $email, false);
        logSecurityEvent('DATABASE_INSERT_ERROR', ['error' => $error]);
        echo "<script>alert('Error en el registro: " . addslashes($error) . "\\n\\nDetalles técnicos para debugging.'); window.history.back();</script>";
        exit();
    }
    
    if (pg_num_rows($result) > 0) {
        $row = pg_fetch_assoc($result);
        $userId = $row['id_usuario'];
        
        // Guardar token de verificación
        $token_sql = "INSERT INTO bdnexus.token_recuperacion (usuario_id, token, expiracion) 
                      VALUES ($1, $2, NOW() + INTERVAL '24 hours')";
        pg_query_params($conn, $token_sql, array($userId, $verificationToken));
        
        logAttempt($ip, $email, true);
        
        // 10. Enviar email de verificación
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
            $mail->addAddress($email, $nombre);
            
            $mail->isHTML(true);
            $mail->Subject = '🔐 Verifica tu cuenta NEXUS';
            
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $path = dirname($_SERVER['PHP_SELF']);
            $baseURL = $protocol . '://' . $host . $path;
            $verificationLink = $baseURL . "/verificar.php?token=" . $verificationToken;
            
            $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);'>
                <div style='background: linear-gradient(135deg, #4a5fc1, #3b4ba8); padding: 40px 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 28px;'>🔐 Verifica tu cuenta</h1>
                    <p style='color: rgba(255,255,255,0.9); margin: 10px 0 0 0;'>¡Bienvenido a NEXUS!</p>
                </div>
                <div style='padding: 40px 30px;'>
                    <h2 style='color: #2c3e50; margin: 0 0 20px 0;'>¡Hola " . htmlspecialchars($nombre) . "! 👋</h2>
                    <p style='color: #5a6c7d; line-height: 1.6; margin: 0 0 25px 0;'>
                        Gracias por registrarte en <strong style='color: #4a5fc1;'>NEXUS</strong>. 
                        Para activar tu cuenta, haz clic en el botón de abajo:
                    </p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='$verificationLink' style='background: linear-gradient(135deg, #4a5fc1, #3b4ba8); color: white; padding: 15px 30px; text-decoration: none; border-radius: 50px; font-weight: 600; display: inline-block;'>
                            ✅ Verificar mi cuenta
                        </a>
                    </div>
                    <div style='background: #fff3cd; border-radius: 8px; padding: 15px; margin: 20px 0; border-left: 4px solid #ffc107;'>
                        <p style='margin: 0; color: #856404; font-size: 14px;'>
                            <strong>⚠️ Importante:</strong> Este enlace es válido por 24 horas.
                        </p>
                    </div>
                </div>
            </div>";
            
            if ($mail->send()) {
                echo "<script>
                    alert('¡Registro exitoso! 📧\\n\\n✅ Usuario creado correctamente\\n🔒 Datos cifrados en la base de datos\\n📧 Correo de verificación enviado a: $email\\n\\n👀 Revisa tu bandeja de entrada y spam para activar tu cuenta.');
                    window.location='iniciosesion.php';
                </script>";
            }
            
        } catch (Exception $e) {
            logSecurityEvent('EMAIL_ERROR', ['error' => $e->getMessage()]);
            echo "<script>
                alert('✅ Registro exitoso\\n❌ Error enviando correo\\n\\nContacta soporte.');
                window.location='iniciosesion.php';
            </script>";
        }
        
    } else {
        logAttempt($ip, $email, false);
        logSecurityEvent('DATABASE_INSERT_ERROR', ['error' => pg_last_error($conn)]);
        echo "<script>alert('Error en el registro.'); window.history.back();</script>";
    }
}

$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS - Crear Cuenta</title>
    
    <!-- Estilos externos -->
    <link rel="stylesheet" href="registro.css">
    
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
            <h2><i class="fas fa-user-plus"></i> Crear Cuenta</h2>
            <p>Únete a NEXUS y comienza tu experiencia</p>
        </div>
        
        <div class="security-notice">
            <i class="fas fa-shield-alt"></i> 
            <span>Tu información está protegida con encriptación de nivel bancario</span>
        </div>
        
        <form method="POST" class="nexus-form" id="registroForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="nombre" id="nombre" placeholder="Nombres" required minlength="2" maxlength="100">
            </div>
            
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" id="email" placeholder="Correo electrónico" required maxlength="255">
            </div>
            
            <div class="input-group">
                <i class="fab fa-whatsapp"></i>
                <input type="text" name="telefono" id="telefono" placeholder="Celular" maxlength="20">
            </div>
            
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="contrasena" id="contrasena" placeholder="Contraseña" required minlength="8" maxlength="128">
                <div id="passwordStrength" class="password-strength"></div>
            </div>
            
            <div class="consent-section">
                <h4><i class="fas fa-shield-alt"></i> Consentimientos y Privacidad</h4>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="consentimiento_datos" id="consentimiento_datos" required>
                    <label for="consentimiento_datos">
                        Acepto el procesamiento de mis datos personales (requerido)
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="consentimiento_marketing" id="consentimiento_marketing">
                    <label for="consentimiento_marketing">
                        Deseo recibir correos con novedades (opcional)
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="acepto" id="acepto_privacidad" required>
                    <label for="acepto_privacidad">
                        He leído y acepto la <a href="politica-privacidad.php" target="_blank">Política de Privacidad</a>
                    </label>
                </div>
            </div>
                        
            <div class="g-recaptcha" data-sitekey="6LfxocYrAAAAAHXfy4JZE9W0WDI1hmfdCL4ywBU0"></div>
            
            <button type="submit" class="btn-primary" id="submitBtn">
                <i class="fas fa-rocket"></i> Registrarse
            </button>
            
            <div class="form-footer">
                <p>¿Ya tienes cuenta? <a href="iniciosesion.php">Iniciar sesión</a></p>
            </div>
        </form>
    </div>
    
    <script>
        // Validador de fortaleza de contraseña
        document.getElementById('contrasena').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 8) strength++;
            else feedback.push('mín. 8 caracteres');
            
            if (/[A-Z]/.test(password)) strength++;
            else feedback.push('mayúscula');
            
            if (/[a-z]/.test(password)) strength++;
            else feedback.push('minúscula');
            
            if (/[0-9]/.test(password)) strength++;
            else feedback.push('número');
            
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            else feedback.push('carácter especial');
            
            let message, className;
            if (strength < 3) {
                message = '🔴 Débil';
                className = 'strength-weak';
            } else if (strength < 5) {
                message = '🟡 Media';
                className = 'strength-medium';
            } else {
                message = '🟢 Fuerte';
                className = 'strength-strong';
            }
            
            if (feedback.length > 0) {
                message += ` (falta: ${feedback.join(', ')})`;
            }
            
            strengthDiv.innerHTML = message;
            strengthDiv.className = `password-strength ${className}`;
        });
        
        // Prevenir múltiples envíos
        document.getElementById('registroForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            
            if (submitBtn.disabled) {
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
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registrando...';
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
        
        // Validación del teléfono (Bolivia)
        document.getElementById('telefono').addEventListener('input', function() {
            let value = this.value.replace(/[^\d+]/g, '');
            this.value = value;
            
            if (value.length > 0) {
                const boliviaRegex = /^(\+591)?[67]\d{7}$/;
                if (boliviaRegex.test(value) || value.length < 8) {
                    this.style.borderColor = '#28a745';
                } else {
                    this.style.borderColor = '#dc3545';
                }
            }
        });
        
        // Animación de enfoque en inputs
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.2s ease';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>