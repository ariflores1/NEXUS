<?php
session_start();
include("config.php");
ini_set('display_errors', 1);
error_reporting(E_ALL);

define('ENCRYPTION_KEY', 'tu_clave_secreta_32_bytes_123456789012');
define('ENCRYPTION_METHOD', 'AES-256-CBC');

function decryptData($encryptedData) {
    if (empty($encryptedData)) return $encryptedData;
    
    try {
        $data = base64_decode($encryptedData);
        $ivLength = openssl_cipher_iv_length(ENCRYPTION_METHOD);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        return openssl_decrypt($encrypted, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
    } catch (Exception $e) {
        error_log("Error descifrando datos: " . $e->getMessage());
        return false;
    }
}

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    error_log("Token recibido: $token");
    
    // Buscar token en tabla token_recuperacion
    $sql = "SELECT tr.usuario_id, tr.expiracion, u.nombre_cifrado, u.email_cifrado 
            FROM bdnexus.token_recuperacion tr
            INNER JOIN bdnexus.usuario u ON tr.usuario_id = u.id_usuario
            WHERE tr.token = $1 AND tr.expiracion > NOW()";
    
    $result = pg_query_params($conn, $sql, array($token));
    
    if (!$result) {
        error_log("Error en consulta: " . pg_last_error($conn));
        echo "<script>alert('Error del sistema.'); window.location='registro.php';</script>";
        exit();
    }
    
    if (pg_num_rows($result) === 1) {
        $user = pg_fetch_assoc($result);
        
        // Descifrar datos
        $nombreDescifrado = decryptData($user['nombre_cifrado']);
        $emailDescifrado = decryptData($user['email_cifrado']);
        
        error_log("Usuario encontrado: " . $emailDescifrado);
        
        // Iniciar transacción
        pg_query($conn, "BEGIN");
        
        try {
            // Si quieres usar campo 'activo', descomenta esto:
            // $sqlUpdate = "UPDATE bdnexus.usuario SET activo = true WHERE id_usuario = $1";
            // pg_query_params($conn, $sqlUpdate, array($user['usuario_id']));
            
            // Eliminar token usado
            $sqlDelete = "DELETE FROM bdnexus.token_recuperacion WHERE token = $1";
            $deleteResult = pg_query_params($conn, $sqlDelete, array($token));
            
            if (!$deleteResult) {
                throw new Exception('Error eliminando token');
            }
            
            // Confirmar transacción
            pg_query($conn, "COMMIT");
            
            error_log("Usuario activado correctamente");
            echo "<script>
                alert('¡Cuenta verificada correctamente!\\n\\n✅ Tu cuenta ha sido activada\\n👤 Bienvenido " . addslashes($nombreDescifrado) . "\\n📧 Ahora puedes iniciar sesión con: " . addslashes($emailDescifrado) . "');
                window.location='iniciosesion.php';
            </script>";
            exit();
            
        } catch (Exception $e) {
            // Revertir transacción
            pg_query($conn, "ROLLBACK");
            error_log("Error en transacción: " . $e->getMessage());
            echo "<script>alert('Error al verificar la cuenta. Intenta más tarde.'); window.location='registro.php';</script>";
            exit();
        }
        
    } else {
        error_log("Token no encontrado o expirado");
        echo "<script>
            alert('Token inválido o expirado.\\n\\nPor favor, regístrate nuevamente o solicita un nuevo enlace de verificación.');
            window.location='registro.php';
        </script>";
        exit();
    }
    
} else {
    error_log("Token no proporcionado en URL");
    echo "<script>alert('Token no proporcionado.'); window.location='registro.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificando cuenta...</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .verification-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 500px;
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin: 15px 0;
            font-size: 12px;
            color: #666;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <h2>Verificando tu cuenta...</h2>
        <div class="spinner"></div>
        <p>Por favor espera mientras procesamos tu verificación.</p>
    </div>
</body>
</html>