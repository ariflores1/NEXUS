<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
header('Content-Type: application/json; charset=utf-8');

// === DEPURACIÓN (muestra qué llega desde el formulario) ===
file_put_contents('debug_post.txt', print_r($_POST, true));
file_put_contents('debug_files.txt', print_r($_FILES, true));

// === Capturar datos enviados por POST ===
$tipo_select = trim($_POST['tipo'] ?? '');
$tipo_otro = trim($_POST['tipo_otro'] ?? '');

// Si seleccionó "Otros", usar el texto ingresado
$tipo = ($tipo_select === 'Otros' && !empty($tipo_otro)) ? $tipo_otro : $tipo_select;

$prioridad = trim($_POST['prioridad'] ?? '');
$titulo = trim($_POST['titulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$ubicacion = trim($_POST['ubicacion'] ?? '');
$contacto = trim($_POST['contacto'] ?? '');

// === Manejo de archivo subido ===
$archivo = null;
if (!empty($_FILES['archivo']['name'])) {
    $targetDir = "uploads/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Generar nombre único para evitar sobrescritura
    $extension = pathinfo($_FILES["archivo"]["name"], PATHINFO_EXTENSION);
    $nombreUnico = uniqid() . '_' . time() . '.' . $extension;
    $archivo = $targetDir . $nombreUnico;

    // Validar tipo de archivo
    $tiposPermitidos = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'mov', 'avi'];
    if (!in_array(strtolower($extension), $tiposPermitidos)) {
        echo json_encode(["success" => false, "message" => "Tipo de archivo no permitido"]);
        pg_close($conn);
        exit;
    }

    // Validar tamaño (máximo 10MB)
    if ($_FILES["archivo"]["size"] > 10 * 1024 * 1024) {
        echo json_encode(["success" => false, "message" => "El archivo es demasiado grande (max 10MB)"]);
        pg_close($conn);
        exit;
    }

    if (!move_uploaded_file($_FILES["archivo"]["tmp_name"], $archivo)) {
        echo json_encode(["success" => false, "message" => "Error al subir el archivo"]);
        pg_close($conn);
        exit;
    }
}

// === Validar campos obligatorios ===
if (empty($titulo) || empty($descripcion) || empty($tipo)) {
    echo json_encode(["success" => false, "message" => "Faltan campos requeridos: titulo, descripcion y tipo"]);
    pg_close($conn);
    exit;
}

// === Insertar en la base de datos ===
$query = "INSERT INTO bdnexus.incidente 
          (tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo) 
          VALUES ($1, $2, $3, $4, $5, $6, $7)";

$params = [$tipo, $prioridad, $titulo, $descripcion, $ubicacion, $contacto, $archivo];
$result = pg_query_params($conn, $query, $params);

// === UN SOLO BLOQUE DE RESPUESTA ===
if ($result) {
    // Obtener el ID de la incidencia recien creada
    $query_id = "SELECT id FROM bdnexus.incidente ORDER BY id DESC LIMIT 1";
    $result_id = pg_query($conn, $query_id);
    $incidente_id = $result_id ? pg_fetch_result($result_id, 0, 'id') : null;
    
    // Crear aviso automaticamente
    if ($incidente_id) {
        $query_aviso = "INSERT INTO bdnexus.avisos 
                       (tipo_aviso, titulo, descripcion, prioridad, id_incidente, ubicacion) 
                       VALUES ($1, $2, $3, $4, $5, $6)";
        
        $titulo_aviso = "Nueva incidencia reportada: " . $titulo;
        $descripcion_aviso = $descripcion . " - Ubicacion: " . $ubicacion;
        
        $params_aviso = [
            'incidencia',
            $titulo_aviso,
            $descripcion_aviso,
            $prioridad,
            $incidente_id,
            $ubicacion
        ];
        
        pg_query_params($conn, $query_aviso, $params_aviso);
    }
    
    echo json_encode([
        "success" => true, 
        "message" => "Incidencia registrada correctamente"
    ]);
} else {
    echo json_encode([
        "success" => false, 
        "message" => "Error al insertar: " . pg_last_error($conn)
    ]);
}

// === Cerrar conexión ===
pg_close($conn);
?>