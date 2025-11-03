<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: dashboard.php");
    exit();
}

include("config.php");

if (!isset($conn)) {
    die("Error: la conexión a la base de datos no está definida");
}

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

// Crear tabla si no existe
$query_check = "
    SELECT EXISTS (
        SELECT FROM information_schema.tables 
        WHERE table_schema = 'bdnexus' 
        AND table_name = 'fecha_bloqueada'
    )
";

$result_check = pg_query($conn, $query_check);
$row = pg_fetch_row($result_check);

if ($row[0] === 'f') {
    $create_table = "
        CREATE TABLE bdnexus.fecha_bloqueada (
            id_bloqueo SERIAL PRIMARY KEY,
            area_id INT REFERENCES bdnexus.area(id_area) ON DELETE CASCADE,
            fecha_inicio DATE NOT NULL,
            fecha_fin DATE NOT NULL,
            motivo TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ";
    pg_query($conn, $create_table);
}

// Obtener áreas
$q_areas = "SELECT id_area, nombre FROM bdnexus.area ORDER BY nombre";
$res_areas = pg_query($conn, $q_areas);
$areas = [];
while ($r = pg_fetch_assoc($res_areas)) { $areas[] = $r; }

// Obtener bloqueos existentes
$q_bloqueos = "
    SELECT b.*, a.nombre AS area_nombre
    FROM bdnexus.fecha_bloqueada b
    LEFT JOIN bdnexus.area a ON b.area_id = a.id_area
    ORDER BY b.fecha_inicio DESC
";
$res_bloqueos = pg_query($conn, $q_bloqueos);
$bloqueos = [];
while ($r = pg_fetch_assoc($res_bloqueos)) { $bloqueos[] = $r; }

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $area_id = $_POST['area_id'] ?? null;
    $fecha_inicio = $_POST['fecha_inicio'] ?? null;
    $fecha_fin = $_POST['fecha_fin'] ?? null;
    $motivo = $_POST['motivo'] ?? '';
    
    if ($area_id && $fecha_inicio && $fecha_fin) {
        $query = "
            INSERT INTO bdnexus.fecha_bloqueada (area_id, fecha_inicio, fecha_fin, motivo)
            VALUES ($1, $2, $3, $4)
        ";
        
        $result = pg_query_params($conn, $query, [$area_id, $fecha_inicio, $fecha_fin, $motivo]);
        
        if ($result) {
            $_SESSION['success'] = "Fechas bloqueadas exitosamente";
            header("Location: bloquear_fechas.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bloquear Fechas - BDNEXUS</title>
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.bloqueo-container {
  max-width: 1200px;
  margin: 30px auto;
}

.bloqueo-form {
  background: rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(6px);
  border-radius: 15px;
  padding: 30px;
  margin-bottom: 30px;
}

.bloqueo-form h2 {
  color: #fff;
  margin-bottom: 25px;
  font-size: 24px;
}

.form-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  color: #ddd;
  font-size: 14px;
  margin-bottom: 8px;
  font-weight: 500;
}

.form-group input,
.form-group select,
.form-group textarea {
  width: 100%;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: #fff;
  padding: 12px 15px;
  border-radius: 8px;
  font-size: 14px;
  box-sizing: border-box;
}

.form-group select option {
  background: #1a1f3a;
  color: #fff;
}

.btn-submit {
  background: linear-gradient(135deg, #ff6b6b 0%, #ff4d4d 100%);
  color: #fff;
  padding: 14px 30px;
  border-radius: 10px;
  border: none;
  cursor: pointer;
  font-weight: 600;
  font-size: 15px;
  transition: transform 0.2s;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.btn-submit:hover {
  transform: translateY(-2px);
}

.tabla-bloqueos {
  width: 100%;
  border-collapse: collapse;
  color: #333;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
}

.tabla-bloqueos thead {
  background-color: #f8f9fa;
}

.tabla-bloqueos th,
.tabla-bloqueos td {
  padding: 15px 20px;
  text-align: left;
  border-bottom: 1px solid #f0f0f0;
}

.btn-eliminar {
  background: #f44336;
  color: #fff;
  padding: 6px 12px;
  border-radius: 5px;
  border: none;
  cursor: pointer;
  font-size: 12px;
}

.alert {
  padding: 15px 20px;
  border-radius: 10px;
  margin-bottom: 20px;
  font-weight: 500;
}

.alert-success {
  background: #e8f5e9;
  color: #2e7d32;
  border: 1px solid #4caf50;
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
        <li><a href="admin.php"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
        <li><a href="#"><i class="fas fa-hand-holding-usd"></i> <span>Gestión financiera</span></a></li>
        <li><a href="reservas.php" class="active"><i class="fas fa-calendar-alt"></i> <span>Reservas</span></a></li>
        <li><a href="#"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
        <li><a href="#"><i class="fas fa-ticket-alt"></i> <span>Tickets</span></a></li>
        <li><a href="#"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
      </ul>
    </div>

    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Cerrar Sesión</span></a>
  </aside>

  <main class="content">
    <div class="top-bar">
      <input class="search-bar" type="text" placeholder="Buscar...">
      <div class="user-info">
        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar" style="width:40px;border-radius:50%;">
        <span style="margin-left:8px;font-weight:600;"><?php echo htmlspecialchars($usuario_nombre); ?></span>
      </div>
    </div>

    <div class="bloqueo-container">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 style="color: #fff; font-size: 28px; margin: 0;">Bloquear Fechas</h1>
        <a href="reservas.php" style="background: #fff; color: #333; padding: 12px 24px; border-radius: 25px; text-decoration: none; font-weight: 600;">
          <i class="fas fa-arrow-left"></i> Volver a Reservas
        </a>
      </div>

      <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <!-- FORMULARIO DE BLOQUEO -->
      <div class="bloqueo-form">
        <h2><i class="fas fa-ban"></i> Bloquear período de fechas</h2>
        <form method="POST">
          <div class="form-row">
            <div class="form-group">
              <label>Área *</label>
              <select name="area_id" required>
                <option value="">Seleccionar área</option>
                <?php foreach ($areas as $area): ?>
                  <option value="<?php echo $area['id_area']; ?>">
                    <?php echo htmlspecialchars($area['nombre']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label>Fecha inicio *</label>
              <input type="date" name="fecha_inicio" required min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="form-group">
              <label>Fecha fin *</label>
              <input type="date" name="fecha_fin" required min="<?php echo date('Y-m-d'); ?>">
            </div>
          </div>

          <div class="form-group">
            <label>Motivo del bloqueo</label>
            <textarea name="motivo" rows="3" placeholder="Ej: Mantenimiento programado, evento especial, reparaciones..."></textarea>
          </div>

          <button type="submit" class="btn-submit">
            <i class="fas fa-ban"></i> Bloquear fechas
          </button>
        </form>
      </div>

      <!-- TABLA DE BLOQUEOS -->
      <div class="card" style="background: transparent; padding: 0;">
        <h2 style="color: #fff; font-size: 20px; margin-bottom: 20px;">Fechas bloqueadas activas</h2>
        <table class="tabla-bloqueos">
          <thead>
            <tr>
              <th>ID</th>
              <th>Área</th>
              <th>Fecha Inicio</th>
              <th>Fecha Fin</th>
              <th>Motivo</th>
              <th>Creado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($bloqueos) === 0): ?>
              <tr><td colspan="7" style="text-align: center; padding: 40px; color: #666;">No hay fechas bloqueadas</td></tr>
            <?php else: ?>
              <?php foreach ($bloqueos as $bloqueo): ?>
                <tr>
                  <td><strong>#<?php echo $bloqueo['id_bloqueo']; ?></strong></td>
                  <td><?php echo htmlspecialchars($bloqueo['area_nombre']); ?></td>
                  <td><?php echo htmlspecialchars($bloqueo['fecha_inicio']); ?></td>
                  <td><?php echo htmlspecialchars($bloqueo['fecha_fin']); ?></td>
                  <td><?php echo htmlspecialchars($bloqueo['motivo'] ?: 'Sin motivo especificado'); ?></td>
                  <td><?php echo date('d/m/Y', strtotime($bloqueo['created_at'])); ?></td>
                  <td>
                    <button class="btn-eliminar" onclick="eliminarBloqueo(<?php echo $bloqueo['id_bloqueo']; ?>)">
                      <i class="fas fa-trash"></i> Eliminar
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script>
function eliminarBloqueo(id) {
  if (confirm('¿Está seguro de eliminar este bloqueo de fechas?')) {
    fetch('eliminar_bloqueo.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ bloqueo_id: id })
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert('Bloqueo eliminado exitosamente');
        location.reload();
      } else {
        alert('Error: ' + data.message);
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error de conexión');
    });
  }
}

// Validar que fecha_fin sea mayor que fecha_inicio
document.querySelector('input[name="fecha_fin"]').addEventListener('change', function() {
  const fechaInicio = document.querySelector('input[name="fecha_inicio"]').value;
  const fechaFin = this.value;
  
  if (fechaInicio && fechaFin && new Date(fechaFin) < new Date(fechaInicio)) {
    alert('La fecha fin debe ser posterior a la fecha inicio');
    this.value = '';
  }
});
</script>
</body>
</html>