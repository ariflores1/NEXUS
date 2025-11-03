<?php
session_start();
include("config.php");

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

$token = $_GET['token'] ?? '';
$error = '';
$valid_token = false;
$user_data = null;

// IMPORTANTE: Esta versión busca el token en la tabla token_recuperacion
// Si tu versión original usa el campo 'token' en la tabla usuario,
// cambia la consulta según sea necesario
if (!empty($token)) {
    // Opción 1: Buscar en token_recuperacion (RECOMENDADO)
    $sql = "SELECT tr.usuario_id, tr.expiracion, u.nombre_cifrado, u.email_cifrado 
            FROM bdnexus.token_recuperacion tr
            INNER JOIN bdnexus.usuario u ON tr.usuario_id = u.id_usuario
            WHERE tr.token = $1 AND tr.expiracion > NOW()";
    
    /* Opción 2: Si usas campo 'token' en usuario directamente:
    $sql = "SELECT * FROM bdnexus.usuario WHERE token = $1";
    // Y luego verificas manualmente la expiración con created_at o updated_at
    */
    
    $result = pg_query_params($conn, $sql, array($token));
    
    if ($result && pg_num_rows($result) > 0) {
        $user_data = pg_fetch_assoc($result);
        $valid_token = true;
    } else {
        $error = 'El enlace de recuperación ha expirado o no es válido. Por favor, solicita uno nuevo.';
    }
} else {
    $error = 'No se proporcionó un token de recuperación.';
}

// Procesar cambio de contraseña
if ($_SERVER["REQUEST_METHOD"] == "POST" && $valid_token) {
    $nueva_contrasena = $_POST["nueva_contrasena"] ?? '';
    $confirmar_contrasena = $_POST["confirmar_contrasena"] ?? '';
    
    // Validaciones
    if (empty($nueva_contrasena) || empty($confirmar_contrasena)) {
        $error = 'Por favor completa todos los campos.';
    } elseif (strlen($nueva_contrasena) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif (!preg_match('/[A-Z]/', $nueva_contrasena)) {
        $error = 'La contraseña debe contener al menos una letra mayúscula.';
    } elseif (!preg_match('/[a-z]/', $nueva_contrasena)) {
        $error = 'La contraseña debe contener al menos una letra minúscula.';
    } elseif (!preg_match('/[0-9]/', $nueva_contrasena)) {
        $error = 'La contraseña debe contener al menos un número.';
    } elseif ($nueva_contrasena !== $confirmar_contrasena) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        // Iniciar transacción
        pg_query($conn, "BEGIN");
        
        try {
            // Actualizar contraseña
            $password_hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
            
            $update_sql = "UPDATE bdnexus.usuario 
                          SET password_hash = $1 
                          WHERE id_usuario = $2";
            $update_result = pg_query_params($conn, $update_sql, array(
                $password_hash,
                $user_data['usuario_id']
            ));
            
            if (!$update_result) {
                throw new Exception('Error al actualizar contraseña');
            }
            
            // Eliminar token usado
            $delete_sql = "DELETE FROM bdnexus.token_recuperacion WHERE token = $1";
            $delete_result = pg_query_params($conn, $delete_sql, array($token));
            
            if (!$delete_result) {
                throw new Exception('Error al eliminar token');
            }
            
            // Confirmar transacción
            pg_query($conn, "COMMIT");
            
            echo "<script>
                alert('✅ Tu contraseña ha sido actualizada exitosamente. Ya puedes iniciar sesión.');
                window.location='iniciosesion.php';
            </script>";
            exit();
            
        } catch (Exception $e) {
            // Revertir transacción
            pg_query($conn, "ROLLBACK");
            $error = 'Error al actualizar la contraseña. Intenta nuevamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXUS - Restablecer Contraseña</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .password-requirements {
            background: #f0f4f8;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-size: 13px;
        }
        .password-requirements h4 {
            margin: 0 0 10px 0;
            color: #2E86C1;
            font-size: 14px;
        }
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
            color: #555;
        }
        .password-requirements li {
            margin: 5px 0;
        }
        .requirement-met {
            color: #27ae60;
        }
        .requirement-unmet {
            color: #e74c3c;
        }
        .error-box {
            background: #ffebee;
            border-left: 4px solid #f44336;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            color: #c62828;
        }
        .password-strength {
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            margin: 10px 0;
            overflow: hidden;
        }
        .password-strength-bar {
            height: 100%;
            transition: all 0.3s;
        }
        .strength-weak { background: #f44336; width: 33%; }
        .strength-medium { background: #ff9800; width: 66%; }
        .strength-strong { background: #4caf50; width: 100%; }
        .toggle-password {
            cursor: pointer;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
        }
        .input-group {
            position: relative;
        }
    </style>
</head>
<body class="form-body">
    <div class="form-container">
        <?php if (!$valid_token): ?>
            <div class="form-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Enlace Inválido</h2>
            </div>
            <div class="error-box">
                <p><strong><?php echo $error; ?></strong></p>
            </div>
            <div class="form-footer">
                <a href="recuperar_contrasena.php" class="btn-primary">
                    <i class="fas fa-redo"></i> Solicitar nuevo enlace
                </a>
                <a href="iniciosesion.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al inicio de sesión
                </a>
            </div>
        <?php else: ?>
            <div class="form-header">
                <h2><i class="fas fa-lock"></i> Nueva Contraseña</h2>
                <p>Crea una contraseña segura para tu cuenta</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-box">
                    <p><strong><?php echo $error; ?></strong></p>
                </div>
            <?php endif; ?>

            <div class="password-requirements">
                <h4><i class="fas fa-shield-alt"></i> Requisitos de la contraseña:</h4>
                <ul id="requirements">
                    <li id="req-length"><i class="fas fa-circle"></i> Mínimo 8 caracteres</li>
                    <li id="req-uppercase"><i class="fas fa-circle"></i> Al menos una letra mayúscula</li>
                    <li id="req-lowercase"><i class="fas fa-circle"></i> Al menos una letra minúscula</li>
                    <li id="req-number"><i class="fas fa-circle"></i> Al menos un número</li>
                </ul>
            </div>
            
            <form method="POST" class="nexus-form" id="resetForm">
                <div class="input-group">
                    <i class="fas fa-key"></i>
                    <input type="password" name="nueva_contrasena" id="nueva_contrasena" placeholder="Nueva contraseña" required>
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('nueva_contrasena')"></i>
                </div>

                <div class="password-strength" id="strength-meter" style="display:none;">
                    <div class="password-strength-bar" id="strength-bar"></div>
                </div>
                <p id="strength-text" style="font-size: 12px; margin-top: 5px; display:none;"></p>
                
                <div class="input-group">
                    <i class="fas fa-check-circle"></i>
                    <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" placeholder="Confirmar contraseña" required>
                    <i class="fas fa-eye toggle-password" onclick="togglePassword('confirmar_contrasena')"></i>
                </div>

                <p id="match-message" style="font-size: 12px; margin-top: -10px;"></p>
                
                <button type="submit" class="btn-primary" id="resetBtn">
                    <i class="fas fa-save"></i> Actualizar Contraseña
                </button>
                
                <div class="form-footer">
                    <a href="iniciosesion.php" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver al inicio de sesión
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.parentElement.querySelector('.toggle-password');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        document.getElementById('nueva_contrasena')?.addEventListener('input', function() {
            const password = this.value;
            const strengthMeter = document.getElementById('strength-meter');
            const strengthBar = document.getElementById('strength-bar');
            const strengthText = document.getElementById('strength-text');
            
            strengthMeter.style.display = 'block';
            strengthText.style.display = 'block';
            
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            
            updateRequirement('req-length', hasLength);
            updateRequirement('req-uppercase', hasUppercase);
            updateRequirement('req-lowercase', hasLowercase);
            updateRequirement('req-number', hasNumber);
            
            let strength = 0;
            if (hasLength) strength++;
            if (hasUppercase) strength++;
            if (hasLowercase) strength++;
            if (hasNumber) strength++;
            
            strengthBar.className = 'password-strength-bar';
            if (strength <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Contraseña débil';
                strengthText.style.color = '#f44336';
            } else if (strength === 3) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Contraseña media';
                strengthText.style.color = '#ff9800';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Contraseña fuerte';
                strengthText.style.color = '#4caf50';
            }
            
            checkPasswordMatch();
        });
        
        function updateRequirement(id, met) {
            const element = document.getElementById(id);
            if (met) {
                element.className = 'requirement-met';
                element.querySelector('i').className = 'fas fa-check-circle';
            } else {
                element.className = 'requirement-unmet';
                element.querySelector('i').className = 'fas fa-circle';
            }
        }
        
        document.getElementById('confirmar_contrasena')?.addEventListener('input', checkPasswordMatch);
        
        function checkPasswordMatch() {
            const password = document.getElementById('nueva_contrasena').value;
            const confirm = document.getElementById('confirmar_contrasena').value;
            const matchMessage = document.getElementById('match-message');
            
            if (confirm === '') {
                matchMessage.textContent = '';
                return;
            }
            
            if (password === confirm) {
                matchMessage.textContent = '✓ Las contraseñas coinciden';
                matchMessage.style.color = '#4caf50';
            } else {
                matchMessage.textContent = '✗ Las contraseñas no coinciden';
                matchMessage.style.color = '#f44336';
            }
        }
        
        document.getElementById('resetForm')?.addEventListener('submit', function(e) {
            const resetBtn = document.getElementById('resetBtn');
            const password = document.getElementById('nueva_contrasena').value;
            const confirm = document.getElementById('confirmar_contrasena').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Las contraseñas no coinciden');
                return;
            }
            
            if (resetBtn.disabled) {
                e.preventDefault();
                return;
            }
            
            resetBtn.disabled = true;
            resetBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando...';
        });
    </script>
</body>
</html>