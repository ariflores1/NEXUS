<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: iniciosesion.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

// Procesar nueva configuración de notificación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_notificacion'])) {
    $tipo_evento = $_POST['tipo_evento'];
    $titulo = trim($_POST['titulo']);
    $mensaje = trim($_POST['mensaje']);
    $canal = $_POST['canal'];
    $activo = isset($_POST['activo']) ? true : false;
    
    if (!empty($tipo_evento) && !empty($titulo) && !empty($mensaje)) {
        $query = "INSERT INTO bdnexus.config_notificacion (tipo_evento, titulo, mensaje, canal, activo, usuario_creador) 
                  VALUES ($1, $2, $3, $4, $5, $6)";
        $result = pg_query_params($conn, $query, [$tipo_evento, $titulo, $mensaje, $canal, $activo, $usuario_id]);
        
        if ($result) {
            $_SESSION['success'] = "Configuración de notificación creada exitosamente";
        } else {
            $_SESSION['error'] = "Error al crear la configuración";
        }
        header("Location: config_notificaciones.php");
        exit();
    }
}

// Obtener configuraciones de notificación
$query_configs = "
    SELECT * FROM bdnexus.config_notificacion 
    ORDER BY fecha_creacion DESC
";
$result_configs = pg_query($conn, $query_configs);
$configs = pg_fetch_all($result_configs) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Notificaciones - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="admin-wrapper">
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="NEXUS" class="logo-img">
            <h2>NEXUS</h2>
            <p>Panel de administración</p>
        </div>

        <ul class="sidebar-menu">
            <li><a href="admin.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
            <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <li><a href="config_notificaciones.php" class="active"><i class="fas fa-bell"></i> <span>Notificaciones</span></a></li>
            <li><a href="reportes_comunicacion.php"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Configuración de Notificaciones</h1>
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

        <div style="max-width: 800px; margin: 0 auto;">
            <!-- Formulario para crear nueva configuración -->
            <div class="queja-card">
                <h3>Crear Nueva Configuración de Notificación</h3>
                <form method="POST" action="config_notificaciones.php">
                    <input type="hidden" name="crear_notificacion" value="1">
                    
                    <div class="form-group">
                        <label>Tipo de Evento *</label>
                        <select name="tipo_evento" class="form-control" required>
                            <option value="reserva_confirmada">Reserva Confirmada</option>
                            <option value="reserva_recordatorio">Recordatorio de Reserva</option>
                            <option value="pago_pendiente">Pago Pendiente</option>
                            <option value="pago_confirmado">Pago Confirmado</option>
                            <option value="incidencia_reportada">Incidencia Reportada</option>
                            <option value="incidencia_resuelta">Incidencia Resuelta</option>
                            <option value="anuncio_importante">Anuncio Importante</option>
                            <option value="votacion_nueva">Nueva Votación</option>
                            <option value="votacion_finalizada">Votación Finalizada</option>
                            <option value="emergencia">Emergencia</option>
                            <option value="mantenimiento">Mantenimiento Programado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Título de la Notificación *</label>
                        <input type="text" name="titulo" class="form-control" required maxlength="200" placeholder="Título que verán los residentes">
                    </div>
                    
                    <div class="form-group">
                        <label>Mensaje de la Notificación *</label>
                        <textarea name="mensaje" class="form-control" rows="4" required placeholder="Contenido del mensaje de notificación"></textarea>
                        <small>Puedes usar variables como {nombre}, {fecha}, {hora} que se reemplazarán automáticamente</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Canal de Envío</label>
                            <select name="canal" class="form-control">
                                <option value="ambos">Email y Push</option>
                                <option value="email">Solo Email</option>
                                <option value="push">Solo Push</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label style="display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" name="activo" value="1" checked>
                                Notificación Activa
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Guardar Configuración
                    </button>
                </form>
            </div>

            <!-- Lista de configuraciones existentes -->
            <h3 style="margin-top: 30px;">Configuraciones de Notificación Existentes</h3>
            
            <?php if (empty($configs)): ?>
                <div class="queja-card">
                    <p style="text-align: center; color: #718096;">No hay configuraciones de notificación creadas</p>
                </div>
            <?php else: ?>
                <?php foreach ($configs as $config): ?>
                <div class="queja-card <?php echo $config['activo'] ? 'respondido' : 'pendiente'; ?>">
                    <div class="queja-header">
                        <h4 class="queja-titulo"><?php echo htmlspecialchars($config['titulo']); ?></h4>
                        <div style="display: flex; gap: 8px;">
                            <span class="queja-badge <?php echo $config['activo'] ? 'badge-respondido' : 'badge-pendiente'; ?>">
                                <?php echo $config['activo'] ? 'Activa' : 'Inactiva'; ?>
                            </span>
                            <span class="queja-badge badge-sugerencia">
                                <?php echo htmlspecialchars($config['canal']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="queja-meta">
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($config['tipo_evento']); ?></span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($config['fecha_creacion'])); ?></span>
                    </div>
                    
                    <div class="queja-contenido">
                        <strong>Mensaje:</strong><br>
                        <?php echo nl2br(htmlspecialchars($config['mensaje'])); ?>
                    </div>
                    
                    <div style="margin-top: 15px; display: flex; gap: 10px;">
                        <button class="btn-responder" onclick="editarConfig(<?php echo $config['id_config']; ?>)">
                            <i class="fas fa-edit"></i> Editar
                        </button>
                        <button class="btn-responder" style="background: #e53e3e;" 
                                onclick="eliminarConfig(<?php echo $config['id_config']; ?>)">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function editarConfig(configId) {
    alert('Funcionalidad de edición para la configuración ID: ' + configId);
    // Aquí se implementaría la edición de la configuración
}

function eliminarConfig(configId) {
    if (confirm('¿Estás seguro de que deseas eliminar esta configuración de notificación?')) {
        // Aquí se implementaría la eliminación
        alert('Configuración eliminada (ID: ' + configId + ')');
    }
}
</script>
</body>
</html>