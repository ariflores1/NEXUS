<?php
session_start();
include("config.php");

// Asegúrate que tengas creado el directorio uploads/chat/ y permisos de escritura.
// Ej: mkdir -p uploads/chat && chown -R www-data:www-data uploads/chat && chmod 755 uploads/chat

header('Content-Type: application/json');

if (!isset($_SESSION["usuario_id"])) {
    echo json_encode([]);
    exit();
}

$usuario_id = $_SESSION["usuario_id"];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function json_error($msg) {
    echo json_encode(['success' => false, 'message' => $msg]);
    exit();
}

$UPLOAD_DIR = __DIR__ . '/uploads/chat/';
if (!is_dir($UPLOAD_DIR)) {
    mkdir($UPLOAD_DIR, 0755, true);
}

// Allowed types and max size (adjust as needed)
$MAX_SIZE = 10 * 1024 * 1024; // 10 MB
$ALLOWED_MIME = [
    'image/jpeg','image/png','image/gif','image/webp',
    'application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'audio/mpeg','audio/mp3','audio/wav','audio/ogg',
    'text/plain','application/zip'
];

if ($action === 'send') {
    $mensaje = trim($_POST['mensaje'] ?? '');

    // Start transaction
    pg_query($conn, 'BEGIN');

    // Insert mensaje (texto puede ser vacío si se envía solo archivo)
    $query = "INSERT INTO bdnexus.mensaje_chat (usuario_id, mensaje) VALUES ($1, $2) RETURNING id_mensaje, fecha_envio";
    $res = pg_query_params($conn, $query, [$usuario_id, $mensaje]);
    if (!$res) {
        pg_query($conn, 'ROLLBACK');
        json_error('Error al guardar el mensaje.');
    }
    $row = pg_fetch_assoc($res);
    $mensaje_id = $row['id_mensaje'];

    // Manejar archivo opcional (campo 'file')
    if (!empty($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            pg_query($conn, 'ROLLBACK');
            json_error('Error al subir archivo.');
        }
        if ($f['size'] > $MAX_SIZE) {
            pg_query($conn, 'ROLLBACK');
            json_error('Archivo demasiado grande (máx 10MB).');
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $f['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $ALLOWED_MIME)) {
            pg_query($conn, 'ROLLBACK');
            json_error('Tipo de archivo no permitido: ' . htmlspecialchars($mime));
        }

        // Generate safe filename
        $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
        $basename = bin2hex(random_bytes(8));
        $filename = $basename . ($ext ? ('.' . $ext) : '');
        $destination = $UPLOAD_DIR . $filename;

        if (!move_uploaded_file($f['tmp_name'], $destination)) {
            pg_query($conn, 'ROLLBACK');
            json_error('No se pudo mover el archivo al destino.');
        }

        // Prevent execution by dropping execute permissions and optionally create .htaccess to block php execution
        @chmod($destination, 0644);

        // Determine tipo_general
        if (strpos($mime, 'image/') === 0) $tipo_general = 'image';
        elseif (strpos($mime, 'audio/') === 0) $tipo_general = 'audio';
        else $tipo_general = 'file';

        // Insert metadata
        $ruta_relativa = 'uploads/chat/' . $filename; // ruta pública relativa al proyecto
        $query_file = "INSERT INTO bdnexus.mensaje_archivo (mensaje_id, nombre_original, ruta, mime, tamano, tipo_general) VALUES ($1, $2, $3, $4, $5, $6)";
        $resf = pg_query_params($conn, $query_file, [$mensaje_id, $f['name'], $ruta_relativa, $mime, $f['size'], $tipo_general]);
        if (!$resf) {
            // cleanup
            @unlink($destination);
            pg_query($conn, 'ROLLBACK');
            json_error('Error al guardar metadata del archivo.');
        }
    }

    pg_query($conn, 'COMMIT');

    echo json_encode(['success' => true, 'message_id' => $mensaje_id]);
    exit();

} elseif ($action === 'get_new') {
    $last_id = intval($_GET['last_id'] ?? 0);

    $query = "
        SELECT m.id_mensaje, m.usuario_id, m.mensaje, u.nombre as usuario_nombre, u.rol_id,
               TO_CHAR(m.fecha_envio, 'HH24:MI') as hora, m.fecha_envio
        FROM bdnexus.mensaje_chat m
        LEFT JOIN bdnexus.usuario u ON m.usuario_id = u.id_usuario
        WHERE m.id_mensaje > $1
        ORDER BY m.fecha_envio ASC
    ";
    $res = pg_query_params($conn, $query, [$last_id]);
    $rows = pg_fetch_all($res) ?: [];

    // For each message, get files
    $output = [];
    foreach ($rows as $r) {
        $msg = $r;
        $files_q = "SELECT id_archivo, nombre_original, ruta, mime, tamano, tipo_general FROM bdnexus.mensaje_archivo WHERE mensaje_id = $1 ORDER BY id_archivo ASC";
        $fres = pg_query_params($conn, $files_q, [$r['id_mensaje']]);
        $files = pg_fetch_all($fres) ?: [];
        $msg['archivos'] = $files;
        $output[] = $msg;
    }

    echo json_encode($output);
    exit();
}

echo json_encode([]);
exit();
?>
