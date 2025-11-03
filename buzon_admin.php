<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: iniciosesion.php");
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

// Procesar respuesta del admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['responder_queja'])) {
    $queja_id = $_POST['queja_id'];
    $respuesta = trim($_POST['respuesta']);
    
    if (!empty($respuesta)) {
        $query = "UPDATE bdnexus.buzon_digital 
                  SET respuesta_admin = $1, fecha_respuesta = CURRENT_TIMESTAMP, estado = 'respondido', admin_id = $2 
                  WHERE id_queja = $3";
        $result = pg_query_params($conn, $query, [$respuesta, $usuario_id, $queja_id]);
        
        if ($result) {
            $_SESSION['success'] = "Respuesta enviada correctamente";
        }
    }
    header("Location: buzon_admin.php");
    exit();
}

// Obtener todas las quejas
$query_quejas = "
    SELECT b.*, u.nombre as usuario_nombre, r.nombre as residente_nombre,
           a.nombre as admin_nombre
    FROM bdnexus.buzon_digital b
    LEFT JOIN bdnexus.usuario u ON b.usuario_id = u.id_usuario
    LEFT JOIN bdnexus.residente r ON b.residente_id = r.id_residente
    LEFT JOIN bdnexus.usuario a ON b.admin_id = a.id_usuario
    ORDER BY 
        CASE WHEN b.estado = 'pendiente' THEN 1 ELSE 2 END,
        b.fecha_creacion DESC
";
$quejas = pg_fetch_all(pg_query($conn, $query_quejas)) ?: [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buzón Digital - Admin - NEXUS</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .buzon-admin-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .queja-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .queja-pendiente {
            border-left: 4px solid #ed8936;
            background: #fffaf0;
        }
        
        .queja-respondida {
            border-left: 4px solid #38a169;
        }
        
        .btn-volver {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
     <aside class="sidebar" id="sidebar">
      <div>
        <div class="sidebar-header">
          <img src="logo.png" alt="NEXUS" class="logo-img">
          <h2>NEXUS</h2>
          <p>Panel de administración</p>
        </div>
        <ul class="sidebar-menu">
          <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
          <li><a href="reservas.php"><i class="fas fa-calendar-alt"></i> <span>Reservas</span></a></li>
          <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
          <li><a href="#"><i class="fas fa-hand-holding-usd"></i> <span>Gestión financiera</span></a></li>
          <li><a href="#"><i class="fas fa-ticket-alt"></i> <span>Tickets</span></a></li>
          <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
          <li><a href="#"><i class="fas fa-cog"></i> <span>Configuración</span></a></li>
          
        </ul>
      </div>
      <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <h1 style="color: #2d3748;">Buzón Digital - Administración</h1>
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" width="40" style="border-radius:50%;">
                <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <div class="buzon-admin-container">
            <a href="comunicacionInt.php" class="btn-volver">
                <i class="fas fa-arrow-left"></i> Volver al Panel
            </a>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <?php if (empty($quejas)): ?>
                <div class="queja-card">
                    <p style="text-align: center; color: #718096; padding: 40px;">
                        No hay quejas o sugerencias en el buzón
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($quejas as $queja): ?>
                <div class="queja-card <?php echo $queja['estado'] == 'pendiente' ? 'queja-pendiente' : 'queja-respondida'; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                        <div>
                            <h3 style="margin: 0 0 5px 0; color: #2d3748;"><?php echo htmlspecialchars($queja['asunto']); ?></h3>
                            <div style="display: flex; gap: 15px; font-size: 12px; color: #718096;">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($queja['usuario_nombre']); ?></span>
                                <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($queja['fecha_creacion'])); ?></span>
                                <span class="badge-<?php echo $queja['tipo']; ?>"><?php echo ucfirst($queja['tipo']); ?></span>
                                <span class="badge-<?php echo $queja['estado']; ?>"><?php echo ucfirst($queja['estado']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="background: #f7fafc; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <strong>Descripción:</strong><br>
                        <?php echo nl2br(htmlspecialchars($queja['descripcion'])); ?>
                    </div>
                    
                    <?php if ($queja['estado'] == 'pendiente'): ?>
                        <form method="POST" action="buzon_admin.php">
                            <input type="hidden" name="responder_queja" value="1">
                            <input type="hidden" name="queja_id" value="<?php echo $queja['id_queja']; ?>">
                            
                            <div class="form-group">
                                <label><strong>Respuesta del administrador:</strong></label>
                                <textarea name="respuesta" class="form-control" rows="4" required placeholder="Escribe tu respuesta formal..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-reply"></i> Enviar Respuesta
                            </button>
                        </form>
                    <?php else: ?>
                        <div style="background: #e6ffed; padding: 15px; border-radius: 8px; border-left: 4px solid #38a169;">
                            <strong><i class="fas fa-shield-alt"></i> Respuesta del Administrador:</strong><br>
                            <?php echo nl2br(htmlspecialchars($queja['respuesta_admin'])); ?>
                            <div style="margin-top: 10px; font-size: 12px; color: #718096;">
                                Respondido por: <?php echo htmlspecialchars($queja['admin_nombre']); ?> 
                                el <?php echo date('d/m/Y H:i', strtotime($queja['fecha_respuesta'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>