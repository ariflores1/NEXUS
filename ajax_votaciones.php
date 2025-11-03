<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$usuario_rol = $_SESSION["usuario_rol"];

if (isset($_GET['action']) && $_GET['action'] == 'get_votaciones') {
    // Obtener votaciones activas
    $query_votaciones = "
        SELECT v.*, u.nombre as creador_nombre,
               COUNT(DISTINCT vo.id_voto) as total_votos,
               EXISTS(SELECT 1 FROM bdnexus.voto WHERE votacion_id = v.id_votacion AND usuario_id = $1) as ya_voto
        FROM bdnexus.votacion v
        LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario
        LEFT JOIN bdnexus.voto vo ON v.id_votacion = vo.votacion_id
        WHERE v.estado = 'activa' AND v.fecha_cierre >= CURRENT_TIMESTAMP
        GROUP BY v.id_votacion, u.nombre
        ORDER BY v.fecha_creacion DESC
        LIMIT 3
    ";
    
    $result_votaciones = pg_query_params($conn, $query_votaciones, [$usuario_id]);
    $votaciones = pg_fetch_all($result_votaciones) ?: [];
    
    // Para cada votación, obtener sus opciones
    foreach ($votaciones as &$votacion) {
        $votacion_id = $votacion['id_votacion'];
        
        $query_opciones = "
            SELECT o.*, COUNT(v.id_voto) as votos
            FROM bdnexus.opcion_votacion o
            LEFT JOIN bdnexus.voto v ON o.id_opcion = v.opcion_id
            WHERE o.votacion_id = $1
            GROUP BY o.id_opcion
            ORDER BY o.id_opcion
        ";
        $result_opciones = pg_query_params($conn, $query_opciones, [$votacion_id]);
        $opciones = pg_fetch_all($result_opciones) ?: [];
        $votacion['opciones'] = $opciones;
    }
    
    // Generar HTML
    ob_start();
    if (empty($votaciones)): ?>
        <p style="text-align: center; color: #718096; padding: 20px;">No hay votaciones activas</p>
    <?php else: 
        foreach ($votaciones as $votacion): 
            $expirada = strtotime($votacion['fecha_cierre']) < time();
            $clase_votacion = $expirada ? 'votacion-expirada' : 'votacion-activa';
            $ya_voto = $votacion['ya_voto'] == 't';
            ?>
            <div class="votacion-item <?php echo $clase_votacion; ?>" id="votacion-<?php echo $votacion['id_votacion']; ?>">
                <div class="votacion-header">
                    <div class="item-title"><?php echo htmlspecialchars($votacion['titulo']); ?></div>
                    <div class="item-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($votacion['creador_nombre']); ?></span>
                        <span><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($votacion['fecha_cierre'])); ?></span>
                        <span><i class="fas fa-users"></i> <?php echo $votacion['total_votos']; ?> votos</span>
                    </div>
                </div>
                
                <div class="votacion-descripcion">
                    <?php echo nl2br(htmlspecialchars($votacion['descripcion'])); ?>
                </div>
                
                <?php if (!$expirada && !$ya_voto && $usuario_rol != 1): ?>
                    <!-- Formulario para votar (SOLO RESIDENTES) -->
                    <form method="POST" class="form-votacion">
                        <input type="hidden" name="votacion_id" value="<?php echo $votacion['id_votacion']; ?>">
                        <div class="opciones-votacion">
                            <?php foreach ($votacion['opciones'] as $opcion): ?>
                                <label class="opcion-radio">
                                    <input type="radio" name="opcion_id" value="<?php echo $opcion['id_opcion']; ?>" required>
                                    <span><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn-votar">
                            <i class="fas fa-check"></i> Votar
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Mostrar resultados (PARA TODOS) -->
                    <div class="resultados-votacion">
                        <?php 
                        $total_votos = max(1, $votacion['total_votos']);
                        foreach ($votacion['opciones'] as $opcion): 
                            $porcentaje = ($opcion['votos'] / $total_votos) * 100;
                        ?>
                            <div class="resultado-item">
                                <div class="resultado-header">
                                    <span class="opcion-texto"><?php echo htmlspecialchars($opcion['texto_opcion']); ?></span>
                                    <span class="opcion-stats"><?php echo $opcion['votos']; ?> (<?php echo round($porcentaje, 1); ?>%)</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $porcentaje; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if ($expirada): ?>
                            <div class="alert alert-warning" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-exclamation-triangle"></i> Esta votación ha expirado
                            </div>
                        <?php elseif ($ya_voto && $usuario_rol != 1): ?>
                            <div class="alert alert-success" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-check-circle"></i> Ya has votado en esta encuesta
                            </div>
                        <?php elseif ($usuario_rol == 1): ?>
                            <div class="alert alert-info" style="margin-top: 10px; font-size: 12px;">
                                <i class="fas fa-eye"></i> Vista de administrador - Solo monitoreo
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($usuario_rol == 1): ?>
                    <div style="margin-top: 15px; text-align: right;">
                        <button type="button" class="btn-danger" onclick="eliminarVotacion(<?php echo $votacion['id_votacion']; ?>)">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; 
    endif;
    
    $html = ob_get_clean();
    echo json_encode(['success' => true, 'html' => $html]);
    exit();
}
?>