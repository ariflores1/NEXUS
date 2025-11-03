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

// Obtener residente_id del usuario
$query_residente = "SELECT id_residente FROM bdnexus.residente WHERE usuario_id = $1";
$result_residente = pg_query_params($conn, $query_residente, [$usuario_id]);
$residente = pg_fetch_assoc($result_residente);
$residente_id = $residente['id_residente'] ?? null;

// Procesar nueva queja/sugerencia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_queja'])) {
    $tipo = $_POST['tipo'];
    $asunto = trim($_POST['asunto']);
    $descripcion = trim($_POST['descripcion']);
    
    if (!empty($asunto) && !empty($descripcion) && $residente_id) {
        $query = "INSERT INTO bdnexus.buzon_digital (usuario_id, residente_id, tipo, asunto, descripcion) 
                  VALUES ($1, $2, $3, $4, $5)";
        $result = pg_query_params($conn, $query, [$usuario_id, $residente_id, $tipo, $asunto, $descripcion]);
        
        if ($result) {
            $_SESSION['success'] = "Tu mensaje ha sido enviado al buzón digital";
        } else {
            $_SESSION['error'] = "Error al enviar el mensaje";
        }
        header("Location: buzon_digital.php");
        exit();
    }
}

// Procesar respuesta del admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['responder_queja']) && $usuario_rol == 1) {
    $queja_id = $_POST['queja_id'];
    $respuesta = trim($_POST['respuesta']);
    
    if (!empty($respuesta)) {
        $query = "UPDATE bdnexus.buzon_digital 
                  SET respuesta_admin = $1, fecha_respuesta = CURRENT_TIMESTAMP, estado = 'respondido', admin_id = $2 
                  WHERE id_queja = $3";
        $result = pg_query_params($conn, $query, [$respuesta, $usuario_id, $queja_id]);
        
        if ($result) {
            $_SESSION['success'] = "Respuesta enviada correctamente";
        } else {
            $_SESSION['error'] = "Error al enviar la respuesta";
        }
        header("Location: buzon_digital.php");
        exit();
    }
}

// Obtener quejas/sugerencias
if ($usuario_rol == 1) {
    // Admin ve todas las quejas
    $query_quejas = "
        SELECT b.*, u.nombre as usuario_nombre, r.nombre as residente_nombre,
               a.nombre as admin_nombre
        FROM bdnexus.buzon_digital b
        LEFT JOIN bdnexus.usuario u ON b.usuario_id = u.id_usuario
        LEFT JOIN bdnexus.residente r ON b.residente_id = r.id_residente
        LEFT JOIN bdnexus.usuario a ON b.admin_id = a.id_usuario
        ORDER BY b.fecha_creacion DESC
    ";
} else {
    // Residente ve solo sus quejas
    $query_quejas = "
        SELECT b.*, u.nombre as usuario_nombre, r.nombre as residente_nombre,
               a.nombre as admin_nombre
        FROM bdnexus.buzon_digital b
        LEFT JOIN bdnexus.usuario u ON b.usuario_id = u.id_usuario
        LEFT JOIN bdnexus.residente r ON b.residente_id = r.id_residente
        LEFT JOIN bdnexus.usuario a ON b.admin_id = a.id_usuario
        WHERE b.usuario_id = $1
        ORDER BY b.fecha_creacion DESC
    ";
}

$result_quejas = $usuario_rol == 1 ? 
    pg_query($conn, $query_quejas) : 
    pg_query_params($conn, $query_quejas, [$usuario_id]);
$quejas = pg_fetch_all($result_quejas) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buzón Digital - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .buzon-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .queja-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .queja-card.pendiente {
            border-left-color: #ed8936;
        }
        
        .queja-card.respondido {
            border-left-color: #38a169;
        }
        
        .queja-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .queja-titulo {
            font-size: 16px;
            font-weight: 600;
            color: #2d3748;
            margin: 0;
        }
        
        .queja-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #718096;
            margin-bottom: 10px;
        }
        
        .queja-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-pendiente { background: #ed8936; color: white; }
        .badge-respondido { background: #38a169; color: white; }
        .badge-queja { background: #e53e3e; color: white; }
        .badge-sugerencia { background: #667eea; color: white; }
        .badge-felicitacion { background: #38a169; color: white; }
        
        .respuesta-admin {
            background: #f7fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            border-left: 3px solid #667eea;
        }
        
        .btn-responder {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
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
            <li><a href="chat_comunitario.php"><i class="fas fa-comments"></i> <span>Chat</span></a></li>
            <li><a href="buzon_digital.php" class="active"><i class="fas fa-envelope"></i> <span>Buzón Digital</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Buzón Digital</h1>
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" width="40" style="border-radius:50%;">
                <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="buzon-container">
            <!-- Formulario para enviar queja/sugerencia (solo residentes) -->
            <?php if ($usuario_rol != 1 && $residente_id): ?>
                <div class="queja-card">
                    <h3>Enviar Mensaje al Buzón Digital</h3>
                    <form method="POST" action="buzon_digital.php">
                        <input type="hidden" name="enviar_queja" value="1">
                        
                        <div class="form-group">
                            <label>Tipo de mensaje *</label>
                            <select name="tipo" class="form-control" required>
                                <option value="sugerencia">Sugerencia</option>
                                <option value="queja">Queja</option>
                                <option value="felicitacion">Felicitación</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Asunto *</label>
                            <input type="text" name="asunto" class="form-control" required maxlength="200" placeholder="Resumen breve de tu mensaje">
                        </div>
                        
                        <div class="form-group">
                            <label>Descripción detallada *</label>
                            <textarea name="descripcion" class="form-control" rows="5" required placeholder="Describe tu queja, sugerencia o felicitación..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-paper-plane"></i> Enviar Mensaje
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Lista de quejas/sugerencias -->
            <h3><?php echo $usuario_rol == 1 ? 'Todas las quejas y sugerencias' : 'Mis mensajes enviados'; ?></h3>
            
            <?php if (empty($quejas)): ?>
                <div class="queja-card">
                    <p style="text-align: center; color: #718096;">
                        <?php echo $usuario_rol == 1 ? 'No hay quejas o sugerencias pendientes' : 'No has enviado ningún mensaje al buzón digital'; ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($quejas as $queja): 
                    $clase_estado = $queja['estado'] == 'pendiente' ? 'pendiente' : 'respondido';
                    $badge_tipo_class = 'badge-' . $queja['tipo'];
                ?>
                <div class="queja-card <?php echo $clase_estado; ?>">
                    <div class="queja-header">
                        <h4 class="queja-titulo"><?php echo htmlspecialchars($queja['asunto']); ?></h4>
                        <div style="display: flex; gap: 8px;">
                            <span class="queja-badge <?php echo $badge_tipo_class; ?>">
                                <?php echo ucfirst($queja['tipo']); ?>
                            </span>
                            <span class="queja-badge badge-<?php echo $queja['estado']; ?>">
                                <?php echo ucfirst($queja['estado']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="queja-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($queja['usuario_nombre']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($queja['fecha_creacion'])); ?></span>
                        <?php if ($queja['residente_nombre']): ?>
                            <span><i class="fas fa-home"></i> <?php echo htmlspecialchars($queja['residente_nombre']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="queja-contenido">
                        <?php echo nl2br(htmlspecialchars($queja['descripcion'])); ?>
                    </div>
                    
                    <!-- Respuesta del administrador -->
                    <?php if ($queja['respuesta_admin']): ?>
                        <div class="respuesta-admin">
                            <div class="queja-meta">
                                <strong><i class="fas fa-shield-alt"></i> Respuesta del Administrador</strong>
                                <span><?php echo date('d/m/Y H:i', strtotime($queja['fecha_respuesta'])); ?></span>
                                <?php if ($queja['admin_nombre']): ?>
                                    <span>Por: <?php echo htmlspecialchars($queja['admin_nombre']); ?></span>
                                <?php endif; ?>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($queja['respuesta_admin'])); ?></p>
                        </div>
                    <?php elseif ($usuario_rol == 1 && $queja['estado'] == 'pendiente'): ?>
                        <!-- Botón para responder (solo admin) -->
                        <button class="btn-responder" onclick="abrirModalRespuesta(<?php echo $queja['id_queja']; ?>)">
                            <i class="fas fa-reply"></i> Responder
                        </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal para responder queja (solo admin) -->
<?php if ($usuario_rol == 1): ?>
<div id="modalRespuesta" class="modal">
    <div class="modal-content">
        <h2>Responder Queja/Sugerencia</h2>
        <form method="POST" action="buzon_digital.php" id="formRespuesta">
            <input type="hidden" name="responder_queja" value="1">
            <input type="hidden" name="queja_id" id="queja_id">
            
            <div class="form-group">
                <label>Respuesta *</label>
                <textarea name="respuesta" class="form-control" rows="6" required placeholder="Escribe tu respuesta formal..."></textarea>
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalRespuesta()" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary">Enviar Respuesta</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function abrirModalRespuesta(quejaId) {
    document.getElementById('queja_id').value = quejaId;
    document.getElementById('modalRespuesta').style.display = 'block';
}

function cerrarModalRespuesta() {
    document.getElementById('modalRespuesta').style.display = 'none';
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('modalRespuesta');
    if (modal && event.target === modal) {
        cerrarModalRespuesta();
    }
}
</script>
</body>
</html>