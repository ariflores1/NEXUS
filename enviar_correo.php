<?php
// enviar_correo.php - Función para enviar correos a técnicos

require_once 'PHPMailer/PHPMailer.php';
require_once 'PHPMailer/SMTP.php';
require_once 'PHPMailer/Exception.php';
require_once 'email_config.php';
require_once 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarCorreoAsignacion($nombreTecnico, $incidenteId, $tituloIncidente, $descripcion, $ubicacion, $prioridad) {
    global $conn;
    
    // 🆕 DEBUG: Mostrar que se está intentando enviar
    error_log("=== INTENTANDO ENVIAR CORREO ===");
    error_log("Técnico: $nombreTecnico");
    error_log("Email será buscado en la BD...");

    // Obtener el correo del técnico desde la base de datos
    $query = "SELECT email FROM bdnexus.tecnicos WHERE nombre = $1";
    $result = pg_query_params($conn, $query, [$nombreTecnico]);
    
    if (!$result || pg_num_rows($result) == 0) {
        error_log("No se encontró el correo del técnico: $nombreTecnico");
        return false;
    }
    
    $tecnico = pg_fetch_assoc($result);
    $emailTecnico = $tecnico['email'];
    
    // Crear instancia de PHPMailer
    $mail = new PHPMailer(true);
    
    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';
        
        // Remitente y destinatario
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($emailTecnico, $nombreTecnico);
        
        // Contenido del correo
        $mail->isHTML(true);
        $mail->Subject = "🔔 Nuevo Incidente Asignado: $tituloIncidente";
        
        // Determinar color según prioridad
        $colorPrioridad = '#3b82f6'; // Azul por defecto
        if ($prioridad === 'Alta') $colorPrioridad = '#ef4444';
        elseif ($prioridad === 'Media') $colorPrioridad = '#f59e0b';
        
        // Plantilla HTML del correo
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
                .incident-box { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid $colorPrioridad; }
                .priority { display: inline-block; padding: 5px 15px; border-radius: 20px; font-weight: bold; color: white; background: $colorPrioridad; }
                .info-row { margin: 15px 0; padding: 10px; background: #f3f4f6; border-radius: 5px; }
                .footer { background: #1f2937; color: #9ca3af; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 0.85em; }
                .btn { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; font-weight: bold; }
                h2 { margin: 0 0 10px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin: 0;'>🔧 Sistema de Incidentes</h1>
                    <p style='margin: 10px 0 0 0;'>Nuevo incidente asignado</p>
                </div>
                
                <div class='content'>
                    <h2>Hola, $nombreTecnico</h2>
                    <p>Se te ha asignado un nuevo incidente que requiere tu atención:</p>
                    
                    <div class='incident-box'>
                        <h3 style='margin-top: 0; color: #1f2937;'>$tituloIncidente</h3>
                        <span class='priority'>Prioridad: $prioridad</span>
                        
                        <div class='info-row'>
                            <strong>📍 Ubicación:</strong><br>
                            $ubicacion
                        </div>
                        
                        <div class='info-row'>
                            <strong>📝 Descripción:</strong><br>
                            $descripcion
                        </div>
                        
                        <div class='info-row'>
                            <strong>🆔 ID del Incidente:</strong> #$incidenteId
                        </div>
                    </div>
                    
                    <p><strong>⏰ Fecha de asignación:</strong> " . date('d/m/Y H:i') . "</p>
                    
                    <center>
                        <a href='http://localhost:8000/incidentes.php' class='btn'>Ver Detalles del Incidente</a>
                    </center>
                    
                    <p style='margin-top: 30px; padding: 15px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 5px;'>
                        <strong>⚠️ Importante:</strong> Por favor, revisa este incidente lo antes posible y actualiza su estado cuando comiences a trabajar en él.
                    </p>
                </div>
                
                <div class='footer'>
                    <p>Este es un mensaje automático del Sistema de Gestión de Incidentes.</p>
                    <p>Por favor, no respondas a este correo.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Versión texto plano (alternativa)
        $mail->AltBody = "
        Hola $nombreTecnico,
        
        Se te ha asignado un nuevo incidente:
        
        Título: $tituloIncidente
        Prioridad: $prioridad
        Ubicación: $ubicacion
        Descripción: $descripcion
        ID del Incidente: #$incidenteId
        
        Fecha de asignación: " . date('d/m/Y H:i') . "
        
        Por favor, revisa este incidente lo antes posible.
        
        ---
        Sistema de Gestión de Incidentes
        ";
        
        // Enviar correo
        $mail->send();
        error_log("Correo enviado exitosamente a: $emailTecnico");
        return true;
        
    } catch (Exception $e) {
        error_log("Error al enviar correo: {$mail->ErrorInfo}");
        return false;
    }
}
?>