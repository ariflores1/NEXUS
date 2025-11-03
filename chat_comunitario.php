<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$usuario_rol = $_SESSION["usuario_rol"];
$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';

// Obtener últimos mensajes del chat
$query_mensajes = "
    SELECT m.*, u.nombre as usuario_nombre, u.rol_id,
           CASE 
               WHEN u.rol_id = 1 THEN 'admin'
               ELSE 'residente'
           END as tipo_usuario
    FROM bdnexus.mensaje_chat m
    LEFT JOIN bdnexus.usuario u ON m.usuario_id = u.id_usuario
    ORDER BY m.fecha_envio DESC
    LIMIT 50
";
$result_mensajes = pg_query($conn, $query_mensajes);
$mensajes = pg_fetch_all($result_mensajes) ?: [];
$mensajes = array_reverse($mensajes); // Ordenar del más antiguo al más reciente
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Comunitario - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .chat-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .chat-messages {
            height: 500px;
            overflow-y: auto;
            padding: 20px;
            background: #f7fafc;
        }
        
        .message {
            margin-bottom: 15px;
            padding: 12px 15px;
            border-radius: 15px;
            max-width: 70%;
            word-wrap: break-word;
        }
        
        .message.own {
            background: #667eea;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 5px;
        }
        
        .message.other {
            background: white;
            border: 1px solid #e2e8f0;
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }
        
        .message.admin {
            background: #e53e3e;
            color: white;
            border-left: 4px solid #c53030;
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
            font-size: 12px;
        }
        
        .message-sender {
            font-weight: 600;
        }
        
        .message-time {
            opacity: 0.7;
        }
        
        .chat-input-container {
            padding: 20px;
            border-top: 1px solid #e2e8f0;
            background: white;
        }
        
        .chat-input-form {
            display: flex;
            gap: 10px;
        }
        
        .chat-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 25px;
            resize: none;
            font-family: inherit;
        }
        
        .btn-send {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .online-users {
            background: white;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #f7fafc;
            padding: 5px 10px;
            border-radius: 15px;
            margin: 2px;
            font-size: 12px;
        }
        
        .user-badge.admin {
            background: #fed7d7;
            color: #c53030;
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="NEXUS" class="logo-img">
            <h2>NEXUS</h2>
            <p><?php echo $usuario_rol == 1 ? 'Panel de administración' : 'Portal del residente'; ?></p>
        </div>

        <ul class="sidebar-menu">
            <li><a href="<?php echo $usuario_rol == 1 ? 'admin.php' : 'dashboard.php'; ?>"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
            <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <li><a href="muro_anuncios.php"><i class="fas fa-bullhorn"></i> <span>Muro de Anuncios</span></a></li>
            <li><a href="votaciones.php"><i class="fas fa-vote-yea"></i> <span>Votaciones</span></a></li>
            <li><a href="chat_comunitario.php" class="active"><i class="fas fa-comments"></i> <span>Chat</span></a></li>
            <li><a href="buzon_digital.php"><i class="fas fa-envelope"></i> <span>Buzón Digital</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Chat Comunitario</h1>
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" width="40" style="border-radius:50%;">
                <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <div class="chat-container">
            <div class="chat-header">
                <h3><i class="fas fa-comments"></i> Chat de la Comunidad</h3>
                <p>Comunícate en tiempo real con tus vecinos</p>
            </div>

            <!-- Indicadores de usuarios en línea (simulado) -->
            <div class="online-users">
                <strong>En línea:</strong>
                <div style="margin-top: 8px;">
                    <span class="user-badge <?php echo $usuario_rol == 1 ? 'admin' : ''; ?>">
                        <i class="fas fa-circle" style="color: #38a169; font-size: 8px;"></i>
                        <?php echo htmlspecialchars($usuario_nombre); ?>
                        <?php echo $usuario_rol == 1 ? '(Admin)' : ''; ?>
                    </span>
                    <!-- Aquí se podrían agregar más usuarios en línea con WebSockets -->
                </div>
            </div>

            <div class="chat-messages" id="chatMessages">
                <?php if (empty($mensajes)): ?>
                    <div style="text-align: center; color: #718096; padding: 40px;">
                        <i class="fas fa-comments" style="font-size: 48px; margin-bottom: 10px;"></i>
                        <p>No hay mensajes aún. ¡Sé el primero en saludar!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($mensajes as $mensaje): 
                        $esPropio = $mensaje['usuario_id'] == $usuario_id;
                        $claseMensaje = $esPropio ? 'own' : 'other';
                        if ($mensaje['tipo_usuario'] == 'admin') {
                            $claseMensaje = 'admin';
                        }
                    ?>
                    <div class="message <?php echo $claseMensaje; ?>">
                        <div class="message-header">
                            <span class="message-sender">
                                <?php echo htmlspecialchars($mensaje['usuario_nombre']); ?>
                                <?php if ($mensaje['tipo_usuario'] == 'admin'): ?>
                                    <i class="fas fa-shield-alt" style="margin-left: 5px;"></i>
                                <?php endif; ?>
                            </span>
                            <span class="message-time">
                                <?php echo date('H:i', strtotime($mensaje['fecha_envio'])); ?>
                            </span>
                        </div>
                        <div class="message-content">
                            <?php echo nl2br(htmlspecialchars($mensaje['mensaje'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="chat-input-container">
                <form method="POST" action="procesar_mensaje_chat.php" id="chatForm" class="chat-input-form">
                    <input type="hidden" name="enviar_mensaje" value="1">
                    <textarea 
                        name="mensaje" 
                        class="chat-input" 
                        placeholder="Escribe tu mensaje..." 
                        rows="1"
                        required
                        maxlength="1000"
                    ></textarea>
                    <button type="submit" class="btn-send">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
// Auto-scroll al final de los mensajes
function scrollToBottom() {
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Scroll al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    scrollToBottom();
    
    // Auto-expandir textarea
    const textarea = document.querySelector('.chat-input');
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
});

// Envío del formulario con AJAX para mejor experiencia
document.getElementById('chatForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const mensaje = formData.get('mensaje');
    
    if (mensaje.trim() === '') return;
    
    // Aquí iría la lógica AJAX para enviar el mensaje
    // Por ahora, recargamos la página
    this.submit();
});
</script>
</body>
</html>