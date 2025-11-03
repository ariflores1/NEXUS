<?php
session_start();
include("config.php");

// Verificar si es admin
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 1) {
    header("Location: iniciosesion.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: gestion_usuarios.php");
    exit();
}

$id_usuario = intval($_GET['id']);

// Obtener datos del usuario
$query_usuario = "SELECT * FROM bdnexus.usuario WHERE id_usuario = $1";
$result_usuario = pg_query_params($conn, $query_usuario, [$id_usuario]);
if (!$result_usuario || pg_num_rows($result_usuario) == 0) {
    header("Location: gestion_usuarios.php");
    exit();
}
$usuario = pg_fetch_assoc($result_usuario);

// Obtener roles disponibles
$roles = [];
$q_roles = pg_query($conn, "SELECT id_rol, nombre FROM bdnexus.rol ORDER BY id_rol");
if ($q_roles) {
    while ($r = pg_fetch_assoc($q_roles)) {
        $roles[] = $r;
    }
}

// Funciones auxiliares: verificar existencia en tablas relacionadas
function existe_residente($conn, $usuario_id) {
    $q = "SELECT id_residente FROM bdnexus.residente WHERE usuario_id = $1 LIMIT 1";
    $r = pg_query_params($conn, $q, [$usuario_id]);
    return ($r && pg_num_rows($r) > 0);
}
function existe_visitante($conn, $nombre) {
    $q = "SELECT id_visitante FROM bdnexus.visitante WHERE nombre = $1 LIMIT 1";
    $r = pg_query_params($conn, $q, [$nombre]);
    return ($r && pg_num_rows($r) > 0);
}
function existe_personal($conn, $nombre) {
    $q = "SELECT id_personal FROM bdnexus.personal_seguridad WHERE nombre = $1 LIMIT 1";
    $r = pg_query_params($conn, $q, [$nombre]);
    return ($r && pg_num_rows($r) > 0);
}

// Actualizar datos al enviar el formulario
$mensaje_error = null;
$mensaje_exito = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono'] ?? '');
    $rol_id = intval($_POST['rol_id']);

    if (empty($nombre) || empty($email)) {
        $mensaje_error = "Nombre y email son obligatorios.";
    } else {
        // 1) Actualizar tabla usuario
        $update_user_q = "UPDATE bdnexus.usuario SET nombre = $1, email = $2, telefono = $3, rol_id = $4 WHERE id_usuario = $5";
        $res_up = pg_query_params($conn, $update_user_q, [$nombre, $email, ($telefono === '' ? null : $telefono), $rol_id, $id_usuario]);

        if (!$res_up) {
            $mensaje_error = "Error al actualizar usuario: " . pg_last_error($conn);
        } else {
            // 2) Manejo de tablas específicas según rol
            // a) Si cambia a Residente (suponemos que rol con nombre que contiene 'resid' es residente)
            $rol_nombre_q = "SELECT nombre FROM bdnexus.rol WHERE id_rol = $1 LIMIT 1";
            $rol_nombre_r = pg_query_params($conn, $rol_nombre_q, [$rol_id]);
            $rol_nombre = ($rol_nombre_r && pg_num_rows($rol_nombre_r) > 0) ? strtolower(pg_fetch_result($rol_nombre_r, 0, 'nombre')) : '';

            // -- Eliminar registros de tablas que no correspondan al nuevo rol (limpieza)
            // Borramos residente si el rol no es residente
            if (stripos($rol_nombre, 'resid') === false) {
                @pg_query_params($conn, "DELETE FROM bdnexus.residente WHERE usuario_id = $1", [$id_usuario]);
            }
            // Borramos personal_seguridad si el rol no tiene 'personal' o 'segur'
            if (!(stripos($rol_nombre, 'personal') !== false || stripos($rol_nombre, 'segur') !== false)) {
                @pg_query_params($conn, "DELETE FROM bdnexus.personal_seguridad WHERE nombre = $1", [$nombre]);
            }
            // Borramos visitante si el rol no es visitante
            if (stripos($rol_nombre, 'visit') === false) {
                @pg_query_params($conn, "DELETE FROM bdnexus.visitante WHERE nombre = $1", [$nombre]);
            }

            // -- Insertar/Actualizar según el rol elegido
            if (stripos($rol_nombre, 'resid') !== false) {
                // Campos del formulario para residente
                $bloque = $_POST['bloque'] ?? null;
                $documento = $_POST['documento'] ?? null;
                $departamento_id = !empty($_POST['departamento_id']) ? intval($_POST['departamento_id']) : null;
                $fecha_ingreso = !empty($_POST['fecha_ingreso']) ? $_POST['fecha_ingreso'] : date('Y-m-d');

                if (existe_residente($conn, $id_usuario)) {
                    // actualizar residente (si existe)
                    $q_up = "UPDATE bdnexus.residente SET nombre = $1, telefono = $2, bloque = $3, documento = $4, email = $5, departamento_id = $6, fecha_ingreso = $7 WHERE usuario_id = $8";
                    pg_query_params($conn, $q_up, [$nombre, $telefono ?: null, $bloque ?: null, $documento ?: null, $email ?: null, $departamento_id, $fecha_ingreso, $id_usuario]);
                } else {
                    // insertar nuevo residente
                    $q_ins = "INSERT INTO bdnexus.residente (usuario_id, nombre, telefono, bloque, documento, email, fecha_ingreso) VALUES ($1, $2, $3, $4, $5, $6, $7)";
                    pg_query_params($conn, $q_ins, [$id_usuario, $nombre, $telefono ?: null, $bloque ?: null, $documento ?: null, $email ?: null, $fecha_ingreso]);
                }
            }

            if (stripos($rol_nombre, 'personal') !== false || stripos($rol_nombre, 'segur') !== false) {
                $turno = $_POST['turno'] ?? null;

                if (existe_personal($conn, $nombre)) {
                    $q_up = "UPDATE bdnexus.personal_seguridad SET telefono = $1, turno = $2 WHERE nombre = $3";
                    pg_query_params($conn, $q_up, [$telefono ?: null, $turno ?: null, $nombre]);
                } else {
                    $q_ins = "INSERT INTO bdnexus.personal_seguridad (nombre, telefono, turno) VALUES ($1, $2, $3)";
                    pg_query_params($conn, $q_ins, [$nombre, $telefono ?: null, $turno ?: null]);
                }
            }

            if (stripos($rol_nombre, 'visit') !== false) {
                $ci = $_POST['ci'] ?? '';
                $motivo = $_POST['motivo_visita'] ?? 'Visita';

                if (existe_visitante($conn, $nombre)) {
                    $q_up = "UPDATE bdnexus.visitante SET ci = $1, telefono = $2, motivo_visita = $3 WHERE nombre = $4";
                    pg_query_params($conn, $q_up, [$ci ?: null, $telefono ?: null, $motivo ?: null, $nombre]);
                } else {
                    $q_ins = "INSERT INTO bdnexus.visitante (nombre, ci, telefono, motivo_visita) VALUES ($1, $2, $3, $4)";
                    pg_query_params($conn, $q_ins, [$nombre, $ci ?: null, $telefono ?: null, $motivo ?: null]);
                }
            }

            // Éxito
            header("Location: gestion_usuarios.php?exito=actualizado");
            exit();
        }
    }
}

// Para mostrar valores en campos dinámicos si ya había datos en tablas relacionadas, los vamos a consultar:
$residente_data = null;
$visitante_data = null;
$personal_data = null;

$q_res = pg_query_params($conn, "SELECT * FROM bdnexus.residente WHERE usuario_id = $1 LIMIT 1", [$id_usuario]);
if ($q_res && pg_num_rows($q_res) > 0) $residente_data = pg_fetch_assoc($q_res);

// try visitante by name (nombre del usuario)
$q_vis = pg_query_params($conn, "SELECT * FROM bdnexus.visitante WHERE nombre = $1 LIMIT 1", [$usuario['nombre']]);
if ($q_vis && pg_num_rows($q_vis) > 0) $visitante_data = pg_fetch_assoc($q_vis);

// try personal by name
$q_per = pg_query_params($conn, "SELECT * FROM bdnexus.personal_seguridad WHERE nombre = $1 LIMIT 1", [$usuario['nombre']]);
if ($q_per && pg_num_rows($q_per) > 0) $personal_data = pg_fetch_assoc($q_per);

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuario - NEXUS</title>
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="gestion_usuarios.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .campos-rol { margin-top:12px; padding:10px; border-radius:8px; background:#fafafa; }
        .form-group { margin-bottom:10px; }
        .editar-container { max-width:900px; margin:20px auto; }
    </style>
    <script>
        function mostrarCamposRol() {
            var select = document.getElementById('rol_id');
            var rolTexto = select.options[select.selectedIndex].text.toLowerCase();

            document.querySelectorAll('.campos-rol').forEach(div => div.style.display = 'none');

            if (rolTexto.indexOf('resid') !== -1) document.getElementById('campos-residente').style.display = 'block';
            if (rolTexto.indexOf('visit') !== -1) document.getElementById('campos-visitante').style.display = 'block';
            if (rolTexto.indexOf('personal') !== -1 || rolTexto.indexOf('segur') !== -1) document.getElementById('campos-personal').style.display = 'block';
        }
    </script>
</head>
<body onload="mostrarCamposRol()">
<div class="admin-wrapper">

    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="NEXUS" class="logo-img" style="width: 50px; margin-bottom: 10px;">
            <h2 style="margin: 0;">NEXUS</h2>
            <p style="font-size: 12px; opacity: 0.7;">Panel de administración</p>
        </div>

        <ul class="sidebar-menu">
            <li><a href="admin.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
            <li><a href="#"><i class="fas fa-hand-holding-usd"></i> <span>Gestión financiera</span></a></li>
            <li><a href="reservas.php"><i class="fas fa-calendar-alt"></i> <span>Reservas</span></a></li>
            <li><a href="gestion_usuarios.php" class="active"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
            <li><a href="#"><i class="fas fa-ticket-alt"></i> <span>Tickets</span></a></li>
            <li><a href="#"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
            <li><a href="#"><i class="fas fa-cog"></i> <span>Configuración</span></a></li>
        </ul>

        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
    </aside>

    <main class="content">
        <div class="top-bar">
            <div class="user-info" style="margin-left:auto;">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" width="40" style="border-radius:50%;">
                <span style="margin-left:8px;"><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <div class="editar-container">
            <div class="usuarios-header" style="margin-top:20px;">
                <h1>✏️ Editar Usuario</h1>
                
                <?php if ($mensaje_error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($mensaje_error); ?>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">

                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nombre</label>
                    <input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Teléfono</label>
                    <input type="text" name="telefono" class="form-control" value="<?php echo htmlspecialchars($usuario['telefono'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Rol</label>
                    <select name="rol_id" id="rol_id" class="form-control" onchange="mostrarCamposRol()">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?php echo $r['id_rol']; ?>" <?php if ($r['id_rol'] == $usuario['rol_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($r['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Campos Dinámicos -->
                <div id="campos-residente" class="campos-rol" style="display:none;">
                    <h3><i class="fas fa-home"></i> Datos de Residente</h3>
                    <div class="form-group">
                        <label>Bloque</label>
                        <input type="text" name="bloque" class="form-control" value="<?php echo htmlspecialchars($residente_data['bloque'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Documento</label>
                        <input type="text" name="documento" class="form-control" value="<?php echo htmlspecialchars($residente_data['documento'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Departamento ID</label>
                        <input type="text" name="departamento_id" class="form-control" value="<?php echo htmlspecialchars($residente_data['departamento_id'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Fecha de ingreso</label>
                        <input type="date" name="fecha_ingreso" class="form-control" value="<?php echo htmlspecialchars(isset($residente_data['fecha_ingreso']) ? $residente_data['fecha_ingreso'] : ''); ?>">
                    </div>
                </div>

                <div id="campos-personal" class="campos-rol" style="display:none;">
                    <h3><i class="fas fa-shield-alt"></i> Datos Personal de Seguridad</h3>
                    <div class="form-group">
                        <label>Turno</label>
                        <input type="text" name="turno" class="form-control" value="<?php echo htmlspecialchars($personal_data['turno'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Teléfono (si no está arriba)</label>
                        <input type="text" name="telefono_personal" class="form-control" value="<?php echo htmlspecialchars($personal_data['telefono'] ?? ''); ?>">
                    </div>
                </div>

                <div id="campos-visitante" class="campos-rol" style="display:none;">
                    <h3><i class="fas fa-user-clock"></i> Datos Visitante</h3>
                    <div class="form-group">
                        <label>CI</label>
                        <input type="text" name="ci" class="form-control" value="<?php echo htmlspecialchars($visitante_data['ci'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Motivo de visita</label>
                        <input type="text" name="motivo_visita" class="form-control" value="<?php echo htmlspecialchars($visitante_data['motivo_visita'] ?? ''); ?>">
                    </div>
                </div>

                <div style="margin-top:20px;">
                    <button type="submit" class="btn-submit" style="background:#2563eb; color:#fff; padding:10px 16px; border-radius:8px; border:none; cursor:pointer;">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                    <a href="gestion_usuarios.php" style="margin-left:12px; color:#6b7280; text-decoration:none;">
                        <i class="fas fa-arrow-left"></i> Volver a Gestión de Usuarios
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
// Auto-cerrar alertas después de 5 segundos
window.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});
</script>
</body>
</html>