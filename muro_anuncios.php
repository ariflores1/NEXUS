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

// Procesar nuevo anuncio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_anuncio'])) {
    $titulo = trim($_POST['titulo']);
    $contenido = trim($_POST['contenido']);
    $tipo = $_POST['tipo'];
    $prioridad = $_POST['prioridad'];
    $fecha_expiracion = $_POST['fecha_expiracion'] ?: null;
    
    if (!empty($titulo) && !empty($contenido)) {
        $query = "INSERT INTO bdnexus.anuncio (titulo, contenido, tipo, usuario_id, prioridad, fecha_expiracion) 
                  VALUES ($1, $2, $3, $4, $5, $6)";
        $result = pg_query_params($conn, $query, [$titulo, $contenido, $tipo, $usuario_id, $prioridad, $fecha_expiracion]);
        
        if ($result) {
            $_SESSION['success'] = "Anuncio publicado exitosamente";
        } else {
            $_SESSION['error'] = "Error al publicar el anuncio";
        }
        header("Location: muro_anuncios.php");
        exit();
    }
}

// Obtener anuncios
$query_anuncios = "
    SELECT a.*, u.nombre as autor_nombre 
    FROM bdnexus.anuncio a 
    LEFT JOIN bdnexus.usuario u ON a.usuario_id = u.id_usuario 
    WHERE a.estado = 'activo' 
    AND (a.fecha_expiracion IS NULL OR a.fecha_expiracion >= CURRENT_DATE)
    ORDER BY 
        CASE a.prioridad 
            WHEN 'urgente' THEN 1
            WHEN 'alta' THEN 2
            WHEN 'normal' THEN 3
            ELSE 4
        END,
        a.fecha_publicacion DESC
";
$result_anuncios = pg_query($conn, $query_anuncios);
$anuncios = pg_fetch_all($result_anuncios) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Muro de Anuncios - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .anuncios-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .anuncio-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .anuncio-card.urgente {
            border-left-color: #e53e3e;
            background: #fed7d7;
        }
        
        .anuncio-card.alta {
            border-left-color: #ed8936;
            background: #feebc8;
        }
        
        .anuncio-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .anuncio-titulo {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin: 0;
        }
        
        .anuncio-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #718096;
            margin-bottom: 10px;
        }
        
        .anuncio-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-urgente { background: #e53e3e; color: white; }
        .badge-alta { background: #ed8936; color: white; }
        .badge-normal { background: #667eea; color: white; }
        .badge-baja { background: #718096; color: white; }
        
        .btn-crear-anuncio {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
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
            <li><a href="muro_anuncios.php" class="active"><i class="fas fa-bullhorn"></i> <span>Muro de Anuncios</span></a></li>
            <li><a href="votaciones.php"><i class="fas fa-vote-yea"></i> <span>Votaciones</span></a></li>
            <li><a href="chat_comunitario.php"><i class="fas fa-comments"></i> <span>Chat</span></a></li>
            <li><a href="buzon_digital.php"><i class="fas fa-envelope"></i> <span>Buzón Digital</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Muro de Anuncios</h1>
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

        <div class="anuncios-container">
            <!-- Botón para crear anuncio (solo admin puede crear anuncios oficiales, residentes pueden crear anuncios generales) -->
            <button class="btn-crear-anuncio" onclick="abrirModalAnuncio()">
                <i class="fas fa-plus"></i> Crear Nuevo Anuncio
            </button>

            <!-- Lista de anuncios -->
            <?php if (empty($anuncios)): ?>
                <div class="anuncio-card">
                    <p style="text-align: center; color: #718096;">No hay anuncios publicados</p>
                </div>
            <?php else: ?>
                <?php foreach ($anuncios as $anuncio): 
                    $clase_prioridad = '';
                    $badge_class = '';
                    switch ($anuncio['prioridad']) {
                        case 'urgente': $clase_prioridad = 'urgente'; $badge_class = 'badge-urgente'; break;
                        case 'alta': $clase_prioridad = 'alta'; $badge_class = 'badge-alta'; break;
                        case 'normal': $badge_class = 'badge-normal'; break;
                        default: $badge_class = 'badge-baja';
                    }
                ?>
                <div class="anuncio-card <?php echo $clase_prioridad; ?>">
                    <div class="anuncio-header">
                        <h3 class="anuncio-titulo"><?php echo htmlspecialchars($anuncio['titulo']); ?></h3>
                        <span class="anuncio-badge <?php echo $badge_class; ?>">
                            <?php echo ucfirst($anuncio['prioridad']); ?>
                        </span>
                    </div>
                    
                    <div class="anuncio-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($anuncio['autor_nombre']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($anuncio['fecha_publicacion'])); ?></span>
                        <span><i class="fas fa-tag"></i> <?php echo ucfirst($anuncio['tipo']); ?></span>
                        <?php if ($anuncio['fecha_expiracion']): ?>
                            <span><i class="fas fa-clock"></i> Expira: <?php echo date('d/m/Y', strtotime($anuncio['fecha_expiracion'])); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="anuncio-contenido">
                        <?php echo nl2br(htmlspecialchars($anuncio['contenido'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal para crear anuncio -->
<div id="modalAnuncio" class="modal">
    <div class="modal-content">
        <h2>Crear Nuevo Anuncio</h2>
        <form method="POST" action="muro_anuncios.php">
            <input type="hidden" name="crear_anuncio" value="1">
            
            <div class="form-group">
                <label>Título del anuncio *</label>
                <input type="text" name="titulo" class="form-control" required maxlength="200">
            </div>
            
            <div class="form-group">
                <label>Contenido *</label>
                <textarea name="contenido" class="form-control" rows="6" required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo" class="form-control">
                        <option value="general">General</option>
                        <option value="emergencia">Emergencia</option>
                        <option value="mantenimiento">Mantenimiento</option>
                        <option value="evento">Evento</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Prioridad</label>
                    <select name="prioridad" class="form-control">
                        <option value="baja">Baja</option>
                        <option value="normal" selected>Normal</option>
                        <option value="alta">Alta</option>
                        <option value="urgente">Urgente</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Fecha de expiración (opcional)</label>
                <input type="date" name="fecha_expiracion" class="form-control" min="<?php echo date('Y-m-d'); ?>">
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalAnuncio()" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary">Publicar Anuncio</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalAnuncio() {
    document.getElementById('modalAnuncio').style.display = 'block';
}

function cerrarModalAnuncio() {
    document.getElementById('modalAnuncio').style.display = 'none';
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('modalAnuncio');
    if (event.target === modal) {
        cerrarModalAnuncio();
    }
}
</script>
</body>
</html>