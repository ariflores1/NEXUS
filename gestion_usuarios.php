<?php
session_start();

// Verificación de sesión
if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciosesion.php");
    exit();
}
// Solo Administradores (rol 1) pueden acceder
if (!isset($_SESSION["usuario_rol"]) || $_SESSION["usuario_rol"] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Nota: Debes asegurarte de que tu archivo 'config.php' contenga la conexión a PostgreSQL ($conn)
include("config.php"); 

if (!isset($conn)) {
    die("Error: la conexión a la base de datos no está definida en config.php");
}

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
$mensaje_exito = null;
$mensaje_error = null;

// ===================================================
// CARGAR ROLES DINÁMICAMENTE (para filtros y selects)
// ===================================================
$roles = [];
$roles_query = "SELECT id_rol, nombre FROM bdnexus.rol ORDER BY id_rol";
$res_roles = pg_query($conn, $roles_query);
if ($res_roles) {
    while ($r = pg_fetch_assoc($res_roles)) {
        $roles[] = ['id_rol' => $r['id_rol'], 'nombre_rol' => $r['nombre']];
    }
}

// Obtener id del rol "Visitante" (para asignarlo por defecto al crear)
$rol_visitante_id = null;
$buscar_visitante_q = "SELECT id_rol FROM bdnexus.rol WHERE LOWER(nombre) = 'visitante' LIMIT 1";
$res_visitante = pg_query($conn, $buscar_visitante_q);
if ($res_visitante && pg_num_rows($res_visitante) > 0) {
    $rol_visitante_id = intval(pg_fetch_result($res_visitante, 0, 'id_rol'));
} else {
    // intento más laxo (nombres como 'Visitante', 'visitante', 'visitantes', etc.)
    $buscar_like = "SELECT id_rol FROM bdnexus.rol WHERE LOWER(nombre) LIKE 'visit%' LIMIT 1";
    $res_visitante2 = pg_query($conn, $buscar_like);
    if ($res_visitante2 && pg_num_rows($res_visitante2) > 0) {
        $rol_visitante_id = intval(pg_fetch_result($res_visitante2, 0, 'id_rol'));
    } else {
        // Si no se encuentra, dejamos null; la columna rol_id en usuario puede quedar NULL
        $rol_visitante_id = null;
    }
}

// ==========================================
// PROCESAR ACCIONES: Crear, Eliminar
// (La edición se maneja en editar_usuario.php)
// ==========================================

// CREAR USUARIO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_usuario'])) {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : null;

    // Validar campos
    if (empty($nombre) || empty($email) || empty($password)) {
        $mensaje_error = "Error: Nombre, email y contraseña son obligatorios para crear un usuario.";
    } else {
        // Hash de la contraseña
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Verificar si el email ya existe
        $check_query = "SELECT id_usuario FROM bdnexus.usuario WHERE email = $1";
        $check_result = pg_query_params($conn, $check_query, [$email]);

        if ($check_result && pg_num_rows($check_result) > 0) {
            $mensaje_error = "Error: El email ya está registrado.";
        } else {
            // Usar el rol visitante por defecto si existe, sino NULL
            $rol_id_insert = $rol_visitante_id; // puede ser null

            // Insertar usuario
            $insert_query = "
                INSERT INTO bdnexus.usuario (nombre, email, password_hash, rol_id, telefono, created_at) 
                VALUES ($1, $2, $3, $4, $5, CURRENT_TIMESTAMP) 
                RETURNING id_usuario
            ";
            $result = pg_query_params($conn, $insert_query, [$nombre, $email, $password_hash, $rol_id_insert, $telefono]);

            if ($result && pg_num_rows($result) > 0) {
                $nuevo_usuario_id = pg_fetch_result($result, 0, 'id_usuario');

                // Insertar un registro base en visitante para mantener consistencia (si existe la tabla)
                // Intentamos insertar solo si la tabla visitante existe en la DB.
                $try_insert_visitante = @pg_query_params($conn, "
                    INSERT INTO bdnexus.visitante (nombre, ci, telefono, motivo_visita)
                    VALUES ($1, '', $2, 'Registrado por administrador')
                ", [$nombre, $telefono]);

                // Redirigir para evitar re-envío del formulario
                header("Location: gestion_usuarios.php?exito=creado");
                exit();
            } else {
                $mensaje_error = "Error al crear el usuario: " . pg_last_error($conn);
            }
        }
    }
}

// ELIMINAR USUARIO
if (isset($_GET['eliminar_id'])) {
    $id_usuario = intval($_GET['eliminar_id']);

    // Primero eliminar referencias en tabla residente si existe
    $delete_residente = "DELETE FROM bdnexus.residente WHERE usuario_id = $1";
    pg_query_params($conn, $delete_residente, [$id_usuario]);

    // También intentar limpiar personal_seguridad o visitante según convenga (silencioso si falla)
    @pg_query_params($conn, "DELETE FROM bdnexus.personal_seguridad WHERE nombre = (SELECT nombre FROM bdnexus.usuario WHERE id_usuario = $1)", [$id_usuario]);
    @pg_query_params($conn, "DELETE FROM bdnexus.visitante WHERE nombre = (SELECT nombre FROM bdnexus.usuario WHERE id_usuario = $1)", [$id_usuario]);

    // Luego eliminar usuario
    $delete_query = "DELETE FROM bdnexus.usuario WHERE id_usuario = $1";
    $result = pg_query_params($conn, $delete_query, [$id_usuario]);

    if ($result) {
        header("Location: gestion_usuarios.php?exito=eliminado");
        exit();
    } else {
        $mensaje_error = "Error al eliminar el usuario: " . pg_last_error($conn);
    }
}

// Mostrar mensajes después de la redirección
if (isset($_GET['exito'])) {
    if ($_GET['exito'] == 'creado') {
        $mensaje_exito = "Usuario creado exitosamente.";
    } elseif ($_GET['exito'] == 'actualizado') {
        $mensaje_exito = "Usuario actualizado exitosamente.";
    } elseif ($_GET['exito'] == 'eliminado') {
        $mensaje_exito = "Usuario eliminado exitosamente.";
    }
}

// ==========================================
// OBTENER LISTA DE USUARIOS (FILTROS)
// ==========================================
$filtro_rol = isset($_GET['rol']) ? intval($_GET['rol']) : 0;
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Construir query con JOIN a rol para obtener nombre real del rol
$query = "
    SELECT u.id_usuario, u.nombre, u.email, u.rol_id,
           r.nombre AS nombre_rol,
           CASE WHEN u.id_usuario IS NOT NULL THEN 'Activo' ELSE 'Inactivo' END as estado
    FROM bdnexus.usuario u
    LEFT JOIN bdnexus.rol r ON u.rol_id = r.id_rol
    WHERE 1=1
";

$params = [];
$param_count = 1;

if ($filtro_rol > 0) {
    $query .= " AND u.rol_id = $" . $param_count;
    $params[] = $filtro_rol;
    $param_count++;
}

if (!empty($buscar)) {
    $query .= " AND (LOWER(u.nombre) LIKE $" . $param_count . " OR LOWER(u.email) LIKE $" . $param_count . ")";
    $params[] = '%' . strtolower($buscar) . '%';
}

$query .= " ORDER BY u.id_usuario DESC";

$result_usuarios = pg_query_params($conn, $query, $params);
$usuarios = [];
if ($result_usuarios) {
    while ($row = pg_fetch_assoc($result_usuarios)) {
        $usuarios[] = $row;
    }
}
?>
<style>
    /* VARIABLES CSS */
:root {
    --color-primary: #4a5568;
    --color-secondary: #667eea;
    --color-text-dark: #2d3748;
    --color-border: #e2e8f0;
    --color-bg-light: #f7fafc;
    --sidebar-bg: #1e2f3f;
    --sidebar-hover: #22364b;
    --sidebar-accent: #f3b23d;
    --sidebar-light: #ffffff;
    --sidebar-text: #cfd8e3;
}

/* RESET Y ESTRUCTURA PRINCIPAL */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: "Segoe UI", sans-serif;
}

body {
    display: flex;
    background: #f6f8fa;
    min-height: 100vh;
}

.admin-wrapper {
    display: flex;
    width: 100%;
}

/* ====== PANEL LATERAL ====== */
.sidebar {
    width: 260px;
    background: var(--sidebar-bg);
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 25px 0;
    border-radius: 0 25px 25px 0;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
}

/* ====== PERFIL / LOGO ====== */
.sidebar-header {
    text-align: center;
    margin-bottom: 25px;
    padding: 0 20px;
}

.profile {
    width: 70px;
    height: 70px;
    margin: 0 auto 10px;
    border-radius: 50%;
    overflow: hidden;
    background: rgba(255,255,255,0.1);
}

.profile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sidebar-header h2 {
    font-size: 18px;
    color: #fff;
    margin: 5px 0 2px;
    font-weight: 600;
}

.sidebar-header p {
    font-size: 13px;
    opacity: 0.7;
    color: var(--sidebar-text);
}

.logo-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border: none;
    box-shadow: none;
    background: none;
}

/* ====== MENÚ ====== */
.menu {
    list-style: none;
    padding: 15px 0;
    margin: 0;
    flex: 1;
}

.menu li {
    position: relative;
    margin: 5px 20px;
    overflow: hidden;
}

/* ====== ENLACES ====== */
.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: var(--sidebar-text);
    text-decoration: none;
    padding: 12px 16px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    position: relative;
    transition: all 0.4s ease;
}

/* ====== ICONOS ====== */
.menu a i {
    font-size: 16px;
    width: 20px;
    text-align: center;
    transition: transform 0.3s ease, color 0.3s ease;
    color: var(--sidebar-text);
}

/* ====== EFECTO DE PESTAÑA ====== */
.menu a::before {
    content: "";
    position: absolute;
    inset: 0;
    background: var(--sidebar-light);
    border-radius: 0 25px 25px 0;
    transform: translateX(-100%);
    transition: transform 0.4s ease;
    z-index: -1;
}

/* ====== HOVER ====== */
.menu a:hover::before {
    transform: translateX(0);
}

.menu a:hover {
    color: var(--sidebar-accent);
}

.menu a:hover i {
    color: var(--sidebar-accent);
    transform: scale(1.1);
}

/* ====== ACTIVO ====== */
.menu a.active {
    color: var(--sidebar-accent);
    background: transparent;
}

.menu a.active::before {
    transform: translateX(0);
}

.menu a.active i {
    color: var(--sidebar-accent);
}

/* ====== BOTÓN LOGOUT ====== */
.logout {
    text-align: center;
    color: #fff;
    padding: 15px 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 0 20px;
    border-radius: 8px;
}

.logout:hover {
    color: var(--sidebar-accent);
    background: rgba(255,255,255,0.05);
}

/* ====== ANIMACIÓN DE ENTRADA ====== */
@keyframes fadeInLeft {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 1; transform: translateX(0); }
}

.menu li {
    animation: fadeInLeft 0.4s ease forwards;
}

.menu li:nth-child(1) { animation-delay: 0.1s; }
.menu li:nth-child(2) { animation-delay: 0.15s; }
.menu li:nth-child(3) { animation-delay: 0.2s; }
.menu li:nth-child(4) { animation-delay: 0.25s; }
.menu li:nth-child(5) { animation-delay: 0.3s; }
.menu li:nth-child(6) { animation-delay: 0.35s; }
.menu li:nth-child(7) { animation-delay: 0.4s; }

/* ====== CONTENIDO PRINCIPAL ====== */
.content {
    flex: 1;
    padding: 20px;
    margin-left: 260px; /* Para compensar el sidebar fijo */
    width: calc(100% - 260px);
    min-height: 100vh;
    background: #f6f8fa;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding: 20px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.search-bar {
    padding: 12px 20px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 14px;
    width: 100%;
    max-width: 400px;
    transition: all 0.3s;
}

.search-bar:focus {
    outline: none;
    border-color: var(--color-secondary);
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 16px;
    background: #f8fafc;
    border-radius: 25px;
}

.user-info img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #e2e8f0;
}

.user-info span {
    font-weight: 600;
    color: var(--color-text-dark);
}

/* ESTILOS ESPECÍFICOS PARA GESTIÓN DE USUARIOS */
.usuarios-header {
    background-color: #fff;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.usuarios-header h1 {
    font-size: 28px;
    color: var(--color-text-dark);
    margin-bottom: 10px;
    font-weight: 700;
}

.usuarios-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.search-filter {
    display: flex;
    gap: 15px;
    flex: 1;
    align-items: center;
}

.input-buscar {
    padding: 10px 20px;
    border: 1px solid var(--color-border);
    border-radius: 25px;
    font-size: 14px;
    width: 100%;
    max-width: 350px;
}

.btn-filter {
    padding: 10px 20px;
    background-color: #fff;
    border: 1px solid var(--color-border);
    border-radius: 25px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    transition: all 0.3s;
}

.btn-filter:hover {
    border-color: var(--color-secondary);
    background: #f8fafc;
}

.btn-nuevo-usuario {
    padding: 12px 30px;
    background: linear-gradient(135deg, var(--color-secondary) 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
    text-decoration: none;
}

.btn-nuevo-usuario:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.usuarios-table-container {
    background-color: #fff;
    border-radius: 10px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    overflow-x: auto;
    margin-bottom: 30px;
}

.usuarios-table-container h2 {
    font-size: 22px;
    color: var(--color-text-dark);
    margin-bottom: 20px;
    font-weight: 600;
}

.tabla-usuarios {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    margin-top: 20px;
}

.tabla-usuarios thead {
    background-color: var(--color-bg-light);
}

.tabla-usuarios th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: var(--color-text-dark);
    border-bottom: 2px solid var(--color-border);
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.tabla-usuarios td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    color: var(--color-text-dark);
}

.tabla-usuarios tbody tr:hover {
    background-color: #f9fafb;
}

.badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.badge-administrador {
    background: #fef3c7;
    color: #92400e;
}

.badge-residente {
    background: #dbeafe;
    color: #1e40af;
}

.badge-visitante {
    background: #e0e7ff;
    color: #3730a3;
}

.badge-personal {
    background: #fce7f3;
    color: #9f1239;
}

.badge-tecnico {
    background: #d1fae5;
    color: #065f46;
}

.badge-activo {
    background: #d1fae5;
    color: #065f46;
}

.badge-inactivo {
    background: #fee2e2;
    color: #991b1b;
}

.acciones-btn {
    display: flex;
    gap: 8px;
}

.btn-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid var(--color-border);
    background: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    color: #6b7280;
    text-decoration: none;
}

.btn-icon:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.btn-icon.editar:hover {
    background: #dbeafe;
    color: #1e40af;
    border-color: #1e40af;
}

.btn-icon.eliminar:hover {
    background: #fee2e2;
    color: #dc2626;
    border-color: #dc2626;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #d1d5db;
    border-radius: 10px;
    font-size: 14px;
    transition: all 0.2s;
}

.form-control:focus {
    outline: none;
    border-color: var(--color-secondary);
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.btn-submit {
    background: linear-gradient(135deg, var(--color-secondary) 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 14px 30px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: all 0.2s;
    margin-top: 10px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-cancelar {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #d1d5db;
    padding: 12px 30px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.2s;
    text-decoration: none;
    margin-left: 10px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-cancelar:hover {
    background: #e5e7eb;
}

.alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid transparent;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border-color: #10b981;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border-color: #dc2626;
}

/* Estilos para el formulario de búsqueda en top-bar */
.top-bar form {
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.top-bar select.form-control {
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 14px;
    background: white;
}

.top-bar .btn-filter {
    padding: 10px 20px;
    background: var(--color-secondary);
    color: white;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s;
}

.top-bar .btn-filter:hover {
    background: #5a67d8;
    transform: translateY(-1px);
}

/* Estilos responsivos */
@media (max-width: 1024px) {
    .sidebar {
        width: 80px;
    }
    
    .sidebar-header h2,
    .sidebar-header p,
    .menu span,
    .logout span {
        display: none;
    }
    
    .content {
        margin-left: 80px;
        width: calc(100% - 80px);
    }
    
    .menu a {
        justify-content: center;
        padding: 12px;
    }
    
    .menu a i {
        margin-right: 0;
    }
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
        border-radius: 0;
    }
    
    .content {
        margin-left: 0;
        width: 100%;
    }
    
    .admin-wrapper {
        flex-direction: column;
    }
    
    .top-bar {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .top-bar form {
        flex-direction: column;
    }
    
    .search-bar {
        max-width: 100%;
    }
    
    .usuarios-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-filter {
        flex-direction: column;
    }
    
    .input-buscar {
        max-width: 100%;
    }
    
    .btn-nuevo-usuario {
        justify-content: center;
    }
    
    .usuarios-table-container {
        padding: 15px;
    }
    
    .tabla-usuarios {
        font-size: 12px;
    }
    
    .tabla-usuarios th,
    .tabla-usuarios td {
        padding: 10px 8px;
    }
    
    .acciones-btn {
        flex-direction: column;
        gap: 5px;
    }
    
    .btn-icon {
        width: 32px;
        height: 32px;
    }
}

/* ============================================
   ESTILOS ESPECÍFICOS PARA EDITAR USUARIO
   ============================================ */

/* Contenedor principal */
.editar-usuario-container {
    background-color: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    max-width: 800px;
    margin: 0 auto;
    margin-top: 30px;
}

/* Título */
.editar-usuario-container h2 {
    font-size: 24px;
    color: var(--color-text-dark);
    margin-bottom: 25px;
    text-align: center;
    font-weight: 600;
}

/* Secciones por rol */
.seccion-rol {
    border: 1px solid var(--color-border);
    padding: 20px;
    border-radius: 10px;
    background: var(--color-bg-light);
    margin-bottom: 20px;
}

.seccion-rol h3 {
    font-size: 18px;
    margin-bottom: 15px;
    color: var(--color-text-dark);
}

/* Agrupar campos en columnas */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}

/* Campos de formulario */
.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    transition: border 0.2s, box-shadow 0.2s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--color-secondary);
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Botones */
.botones-acciones {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 25px;
}

.btn-guardar {
    background: linear-gradient(135deg, var(--color-secondary) 0%, #764ba2 100%);
    color: #fff;
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: transform 0.2s, box-shadow 0.2s;
}

.btn-guardar:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-cancelar {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #d1d5db;
    padding: 12px 30px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.2s;
}

.btn-cancelar:hover {
    background: #e5e7eb;
}

/* Mensajes */
.alerta-editar {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alerta-editar.success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #10b981;
}

.alerta-editar.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #dc2626;
}
</style>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gestión de Usuarios - NEXUS</title>
    <link rel="stylesheet" href="gestion_usuarios.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="admin-wrapper">

    <!-- MENÚ LATERAL -->
    <aside class="sidebar">
        <div>
            <div class="sidebar-header">
                <div class="profile">
                    <img src="logo.png" alt="NEXUS" class="logo-img">
                </div>
                <h2>NEXUS</h2>
                <p>Panel de administración</p>
            </div>
        <ul class="menu">
          <li><a href="admin.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
          <li><a href="gestion_usuarios.php"><i class="fas fa-users"></i> <span>Usuarios y roles</span></a></li>
          <li><a href="gestion_financiera.php"><i class="fas fa-wallet"></i> <span>Finanzas</span></a></li>
          <li><a href="reservas.php"><i class="fas fa-calendar-check"></i> <span>Reservas</span></a></li>
          <li><a href="comunicacion.php"><i class="fas fa-bell"></i> <span>Tickets</span></a></li>
          <li><a href="incidentes.php"><i class="fas fa-exclamation-triangle"></i> <span>Incidencias</span></a></li>
          <li><a href="comunicacionInt.php"><i class="fas fa-comments"></i> <span>Comunicación</span></a></li>
        </ul>
        </div>
        <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</a>
    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="content">
        <div class="top-bar">
            <form method="GET" action="gestion_usuarios.php" style="display:flex; gap:10px; align-items:center;">
                <input class="search-bar" name="buscar" type="text" placeholder="Buscar..." value="<?php echo htmlspecialchars($buscar); ?>">
                <select name="rol" class="form-control" style="border-radius:8px;">
                    <option value="0">Filtrar por Rol</option>
                    <?php foreach ($roles as $rol): ?>
                        <option value="<?php echo $rol['id_rol']; ?>" <?php echo ($filtro_rol == $rol['id_rol']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-filter" style="border-radius: 10px; padding: 8px 12px;">
                    <i class="fas fa-search"></i>
                </button>
            </form>
            <div class="user-info">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="avatar">
                <span><?php echo htmlspecialchars($usuario_nombre); ?></span>
            </div>
        </div>

        <div class="usuarios-header">
            <h1>Gestión de Usuarios</h1>
            
            <?php if (isset($mensaje_exito) && $mensaje_exito): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensaje_error) && $mensaje_error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $mensaje_error; ?>
                </div>
            <?php endif; ?>
            
            <div class="usuarios-controls">
                <div></div>
                <a href="gestion_usuarios.php?mostrar_crear=1" class="btn-nuevo-usuario">
                    <i class="fas fa-user-plus"></i> Crear usuario
                </a>
            </div>
        </div>

        <?php if (isset($_GET['mostrar_crear']) && $_GET['mostrar_crear'] == 1): ?>
        <div class="usuarios-table-container" style="margin-bottom: 30px;">
            <h2>Crear Nuevo Usuario</h2>
            <form method="POST" action="gestion_usuarios.php" id="formCrearUsuario">
                <input type="hidden" name="crear_usuario" value="1">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nombre completo</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Contraseña</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Teléfono (opcional)</label>
                    <input type="text" name="telefono" class="form-control">
                </div>

                <p style="font-size:13px; color:#6b7280;">
                    Nota: Todos los usuarios creados inicialmente se registrarán con el rol <strong>Visitante</strong> por defecto.
                    <?php if ($rol_visitante_id === null): ?>
                        <br><strong style="color:#b91c1c;">Aviso:</strong> No se encontró un rol llamado "Visitante" en la tabla de roles; el usuario se creó con rol vacío. Crea el rol "Visitante" en la tabla <code>bdnexus.rol</code> para que el sistema lo asigne correctamente.
                    <?php endif; ?>
                </p>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check"></i> Crear Usuario
                </button>
                <a href="gestion_usuarios.php" class="btn-cancelar">Cancelar</a>
            </form>
        </div>
        <?php endif; ?>

        <!-- EDICIÓN ahora en editar_usuario.php; si llegaba editar_id aquí redirigimos -->
        <?php
        if (isset($_GET['editar_id'])) {
            $redir_id = intval($_GET['editar_id']);
            header("Location: editar_usuario.php?id=" . $redir_id);
            exit();
        }
        ?>

        <div class="usuarios-table-container">
            <table class="tabla-usuarios">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 40px; color: #6b7280;">No se encontraron usuarios</td></tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $usuario): 
                            $rol_class = '';
                            $nombre_rol = $usuario['nombre_rol'] ?? 'Sin rol';
                            if ($nombre_rol === 'Administrador') $rol_class = 'badge-administrador';
                            elseif ($nombre_rol === 'Personal') $rol_class = 'badge-personal';
                            elseif ($nombre_rol === 'Residente') $rol_class = 'badge-residente';
                            elseif ($nombre_rol === 'Técnico') $rol_class = 'badge-tecnico';
                            elseif (strtolower($nombre_rol) === 'visitante') $rol_class = 'badge-visitante';
                            
                            $estado_class = ($usuario['estado'] === 'Activo') ? 'badge-activo' : 'badge-inactivo';
                        ?>
                        <tr>
                            <td>U-<?php echo str_pad($usuario['id_usuario'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            <td><span class="badge <?php echo $rol_class; ?>"><?php echo htmlspecialchars($nombre_rol); ?></span></td>
                            <td><span class="badge <?php echo $estado_class; ?>"><?php echo htmlspecialchars($usuario['estado']); ?></span></td>
                            <td>
                                <div class="acciones-btn">
                                    <a href="editar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn-icon editar" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="javascript:void(0);" onclick="confirmarEliminar(<?php echo $usuario['id_usuario']; ?>, '<?php echo htmlspecialchars($usuario['nombre']); ?>')" class="btn-icon eliminar" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<script>
// Función simple para confirmar la eliminación (usando la ventana de confirmación del navegador)
function confirmarEliminar(id, nombre) {
    if (confirm("¿Estás seguro de que deseas eliminar al usuario " + nombre + "? Esta acción no se puede deshacer.")) {
        // Redirige al script PHP para manejar la eliminación
        window.location.href = 'gestion_usuarios.php?eliminar_id=' + id;
    }
}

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

// Script para el menú activo
document.addEventListener('DOMContentLoaded', () => {
    const current = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.menu a');
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
    });
});
</script>
<?php include("agente.php"); ?>
</body>
</html>