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

// Procesar nueva votación (solo admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_votacion']) && $usuario_rol == 1) {
    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $tipo = $_POST['tipo'];
    $opciones = $_POST['opciones'] ?? [];
    
    if (!empty($titulo) && !empty($fecha_inicio) && !empty($fecha_fin) && count($opciones) >= 2) {
        // Insertar votación
        $query_votacion = "INSERT INTO bdnexus.votacion (titulo, descripcion, usuario_id, fecha_inicio, fecha_fin, tipo) 
                          VALUES ($1, $2, $3, $4, $5, $6) RETURNING id_votacion";
        $result_votacion = pg_query_params($conn, $query_votacion, [$titulo, $descripcion, $usuario_id, $fecha_inicio, $fecha_fin, $tipo]);
        
        if ($result_votacion) {
            $votacion_id = pg_fetch_assoc($result_votacion)['id_votacion'];
            
            // Insertar opciones
            foreach ($opciones as $opcion) {
                if (!empty(trim($opcion))) {
                    $query_opcion = "INSERT INTO bdnexus.opcion_votacion (votacion_id, texto_opcion) VALUES ($1, $2)";
                    pg_query_params($conn, $query_opcion, [$votacion_id, trim($opcion)]);
                }
            }
            
            $_SESSION['success'] = "Votación creada exitosamente";
        } else {
            $_SESSION['error'] = "Error al crear la votación";
        }
        header("Location: votaciones.php");
        exit();
    }
}

// Procesar voto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['votar'])) {
    $votacion_id = $_POST['votacion_id'];
    $opcion_id = $_POST['opcion_id'];
    
    // Verificar si ya votó
    $query_check = "SELECT 1 FROM bdnexus.voto_usuario WHERE votacion_id = $1 AND usuario_id = $2";
    $result_check = pg_query_params($conn, $query_check, [$votacion_id, $usuario_id]);
    
    if (pg_num_rows($result_check) === 0) {
        // Registrar voto
        $query_voto = "INSERT INTO bdnexus.voto_usuario (votacion_id, usuario_id, opcion_id) VALUES ($1, $2, $3)";
        pg_query_params($conn, $query_voto, [$votacion_id, $usuario_id, $opcion_id]);
        
        // Actualizar contador de votos
        $query_update = "UPDATE bdnexus.opcion_votacion SET votos = votos + 1 WHERE id_opcion = $1";
        pg_query_params($conn, $query_update, [$opcion_id]);
        
        $_SESSION['success'] = "¡Tu voto ha sido registrado!";
    } else {
        $_SESSION['error'] = "Ya has votado en esta encuesta";
    }
    header("Location: votaciones.php");
    exit();
}

// Obtener votaciones activas
$query_votaciones = "
    SELECT v.*, u.nombre as creador_nombre,
           (SELECT COUNT(*) FROM bdnexus.voto_usuario vu WHERE vu.votacion_id = v.id_votacion) as total_votos,
           EXISTS(SELECT 1 FROM bdnexus.voto_usuario vu WHERE vu.votacion_id = v.id_votacion AND vu.usuario_id = $1) as ya_voto
    FROM bdnexus.votacion v
    LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario
    WHERE v.estado = 'activa' AND v.fecha_fin >= CURRENT_DATE
    ORDER BY v.fecha_creacion DESC
";
$result_votaciones = pg_query_params($conn, $query_votaciones, [$usuario_id]);
$votaciones = pg_fetch_all($result_votaciones) ?: [];

// Obtener opciones para cada votación
foreach ($votaciones as &$votacion) {
    $query_opciones = "SELECT * FROM bdnexus.opcion_votacion WHERE votacion_id = $1 ORDER BY id_opcion";
    $result_opciones = pg_query_params($conn, $query_opciones, [$votacion['id_votacion']]);
    $votacion['opciones'] = pg_fetch_all($result_opciones) ?: [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votaciones - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .votaciones-grid {
            display: grid;
            gap: 20px;
            margin: 20px 0;
        }
        
        .votacion-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .votacion-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .votacion-titulo {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin: 0;
        }
        
        .votacion-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #718096;
            margin-bottom: 15px;
        }
        
        .opciones-list {
            margin: 15px 0;
        }
        
        .opcion-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            margin-bottom: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .opcion-item:hover {
            background-color: #f7fafc;
        }
        
        .opcion-item.selected {
            background-color: #ebf8ff;
            border-color: #667eea;
        }
        
        .btn-votar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .btn-votar:disabled {
            background: #a0aec0;
            cursor: not-allowed;
        }
        
        .resultados-bar {
            background: #e2e8f0;
            border-radius: 10px;
            height: 20px;
            margin: 5px 0;
            overflow: hidden;
        }
        
        .resultados-fill {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100%;
            transition: width 0.3s;
        }
        
        .opcion-resultado {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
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
            <li><a href="comunicacion.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <li><a href="muro_anuncios.php"><i class="fas fa-bullhorn"></i> <span>Muro de Anuncios</span></a></li>
            <li><a href="votaciones.php" class="active"><i class="fas fa-vote-yea"></i> <span>Votaciones</span></a></li>
            <li><a href="chat_comunitario.php"><i class="fas fa-comments"></i> <span>Chat</span></a></li>
            <li><a href="buzon_digital.php"><i class="fas fa-envelope"></i> <span>Buzón Digital</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Votaciones Comunitarias</h1>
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

        <!-- Botón para crear votación (solo admin) -->
        <?php if ($usuario_rol == 1): ?>
            <button class="btn-crear-anuncio" onclick="abrirModalVotacion()" style="margin-bottom: 20px;">
                <i class="fas fa-plus"></i> Crear Nueva Votación
            </button>
        <?php endif; ?>

        <div class="votaciones-grid">
            <?php if (empty($votaciones)): ?>
                <div class="votacion-card">
                    <p style="text-align: center; color: #718096;">No hay votaciones activas en este momento</p>
                </div>
            <?php else: ?>
                <?php foreach ($votaciones as $votacion): ?>
                <div class="votacion-card">
                    <div class="votacion-header">
                        <h3 class="votacion-titulo"><?php echo htmlspecialchars($votacion['titulo']); ?></h3>
                        <span class="anuncio-badge badge-normal">
                            <?php echo $votacion['total_votos']; ?> votos
                        </span>
                    </div>
                    
                    <div class="votacion-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($votacion['creador_nombre']); ?></span>
                        <span><i class="fas fa-calendar"></i> Inicio: <?php echo date('d/m/Y', strtotime($votacion['fecha_inicio'])); ?></span>
                        <span><i class="fas fa-clock"></i> Fin: <?php echo date('d/m/Y', strtotime($votacion['fecha_fin'])); ?></span>
                        <span><i class="fas fa-chart-pie"></i> <?php echo $votacion['tipo'] == 'multiple' ? 'Múltiple' : 'Única'; ?></span>
                    </div>
                    
                    <?php if (!empty($votacion['descripcion'])): ?>
                        <p><?php echo nl2br(htmlspecialchars($votacion['descripcion'])); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($votacion['ya_voto']): ?>
                        <!-- Mostrar resultados -->
                        <div class="opciones-list">
                            <?php 
                            $total_votos = max(1, $votacion['total_votos']);
                            foreach ($votacion['opciones'] as $opcion): 
                                $porcentaje = ($opcion['votos'] / $total_votos) * 100;
                            ?>
                            <div class="opcion-resultado">
                                <span><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                <span><?php echo $opcion['votos']; ?> votos (<?php echo round($porcentaje, 1); ?>%)</span>
                            </div>
                            <div class="resultados-bar">
                                <div class="resultados-fill" style="width: <?php echo $porcentaje; ?>%"></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <p style="color: #38a169; font-weight: 600;"><i class="fas fa-check-circle"></i> Ya has votado en esta encuesta</p>
                    <?php else: ?>
                        <!-- Mostrar opciones para votar -->
                        <form method="POST" action="votaciones.php">
                            <input type="hidden" name="votar" value="1">
                            <input type="hidden" name="votacion_id" value="<?php echo $votacion['id_votacion']; ?>">
                            
                            <div class="opciones-list">
                                <?php foreach ($votacion['opciones'] as $opcion): ?>
                                <label class="opcion-item">
                                    <input type="<?php echo $votacion['tipo'] == 'multiple' ? 'checkbox' : 'radio'; ?>" 
                                           name="opcion_id" 
                                           value="<?php echo $opcion['id_opcion']; ?>"
                                           required>
                                    <span><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            
                            <button type="submit" class="btn-votar">
                                <i class="fas fa-vote-yea"></i> Votar
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal para crear votación (solo admin) -->
<?php if ($usuario_rol == 1): ?>
<div id="modalVotacion" class="modal">
    <div class="modal-content">
        <h2>Crear Nueva Votación</h2>
        <form method="POST" action="votaciones.php" id="formVotacion">
            <input type="hidden" name="crear_votacion" value="1">
            
            <div class="form-group">
                <label>Título de la votación *</label>
                <input type="text" name="titulo" class="form-control" required maxlength="200">
            </div>
            
            <div class="form-group">
                <label>Descripción (opcional)</label>
                <textarea name="descripcion" class="form-control" rows="3"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Fecha de inicio *</label>
                    <input type="date" name="fecha_inicio" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <div class="form-group">
                    <label>Fecha de fin *</label>
                    <input type="date" name="fecha_fin" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Tipo de votación</label>
                <select name="tipo" class="form-control">
                    <option value="unica">Votación única</option>
                    <option value="multiple">Votación múltiple</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Opciones de votación * (mínimo 2)</label>
                <div id="opciones-container">
                    <div class="opcion-input">
                        <input type="text" name="opciones[]" class="form-control" placeholder="Opción 1" required>
                        <button type="button" class="btn-remove-opcion" onclick="removerOpcion(this)" style="display: none;">×</button>
                    </div>
                    <div class="opcion-input">
                        <input type="text" name="opciones[]" class="form-control" placeholder="Opción 2" required>
                        <button type="button" class="btn-remove-opcion" onclick="removerOpcion(this)">×</button>
                    </div>
                </div>
                <button type="button" class="btn-secondary" onclick="agregarOpcion()" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Agregar Opción
                </button>
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" onclick="cerrarModalVotacion()" class="btn-secondary">Cancelar</button>
                <button type="submit" class="btn-primary">Crear Votación</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function abrirModalVotacion() {
    document.getElementById('modalVotacion').style.display = 'block';
}

function cerrarModalVotacion() {
    document.getElementById('modalVotacion').style.display = 'none';
}

function agregarOpcion() {
    const container = document.getElementById('opciones-container');
    const opcionCount = container.children.length + 1;
    const div = document.createElement('div');
    div.className = 'opcion-input';
    div.innerHTML = `
        <input type="text" name="opciones[]" class="form-control" placeholder="Opción ${opcionCount}" required>
        <button type="button" class="btn-remove-opcion" onclick="removerOpcion(this)">×</button>
    `;
    container.appendChild(div);
    
    // Mostrar botones de remover en todas las opciones
    document.querySelectorAll('.btn-remove-opcion').forEach(btn => {
        btn.style.display = 'inline-block';
    });
}

function removerOpcion(button) {
    const container = document.getElementById('opciones-container');
    if (container.children.length > 2) {
        button.parentElement.remove();
    }
    
    // Ocultar botones de remover si solo quedan 2 opciones
    if (container.children.length <= 2) {
        document.querySelectorAll('.btn-remove-opcion').forEach(btn => {
            btn.style.display = 'none';
        });
    }
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('modalVotacion');
    if (modal && event.target === modal) {
        cerrarModalVotacion();
    }
}

// Validación del formulario de votación
document.getElementById('formVotacion')?.addEventListener('submit', function(e) {
    const opciones = document.querySelectorAll('input[name="opciones[]"]');
    const opcionesValidas = Array.from(opciones).filter(op => op.value.trim() !== '').length;
    
    if (opcionesValidas < 2) {
        e.preventDefault();
        alert('Debe haber al menos 2 opciones válidas para la votación');
    }
});
</script>
</body>
</html>