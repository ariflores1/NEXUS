<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include("config.php");

function sendJsonResponse($success, $message, $additionalData = []) {
    $response = array_merge(['success' => $success, 'message' => $message], $additionalData);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_TAG);
    exit;
}

if (!isset($_SESSION["usuario_id"])) {
    sendJsonResponse(false, 'No autorizado. Por favor, inicia sesión.');
}

$usuario_id = intval($_SESSION["usuario_id"]);
$usuario_rol = isset($_SESSION['usuario_rol']) ? intval($_SESSION['usuario_rol']) : 0;

if (!$conn) {
    sendJsonResponse(false, 'Error de conexión a la base de datos: ' . pg_last_error());
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Método no permitido');
}

try {
    // Crear votación (solo admin)
    if (isset($_POST['crear_votacion'])) {
        // VERIFICAR QUE SEA ADMIN
        if ($usuario_rol !== 1) {
            sendJsonResponse(false, 'No tienes permisos para crear votaciones');
        }
        
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $fecha_limite = trim($_POST['fecha_limite'] ?? '');
        $opciones = $_POST['opciones'] ?? [];

        // Validaciones
        if (strlen($titulo) < 3) {
            sendJsonResponse(false, 'El título debe tener al menos 3 caracteres');
        }

        $fecha_ts = strtotime($fecha_limite);
        if ($fecha_ts === false || $fecha_ts < time()) {
            sendJsonResponse(false, 'La fecha límite debe ser una fecha futura válida');
        }

        // Limpiar y validar opciones
        $opciones_validas = [];
        foreach ($opciones as $opcion) {
            $opcion_limpia = trim($opcion);
            if ($opcion_limpia !== '' && !in_array($opcion_limpia, $opciones_validas, true)) {
                $opciones_validas[] = $opcion_limpia;
            }
        }
        
        if (count($opciones_validas) < 2) {
            sendJsonResponse(false, 'Debe haber al menos 2 opciones válidas y únicas');
        }

        // Transacción para insertar votación y opciones
        pg_query($conn, 'BEGIN');
        
        $query_votacion = "INSERT INTO bdnexus.votacion (titulo, descripcion, fecha_cierre, usuario_id, estado) VALUES ($1, $2, $3, $4, 'activa') RETURNING id_votacion";
        $result_votacion = pg_query_params($conn, $query_votacion, [$titulo, $descripcion, $fecha_limite, $usuario_id]);

        if (!$result_votacion) {
            pg_query($conn, 'ROLLBACK');
            sendJsonResponse(false, 'Error al crear la votación: ' . pg_last_error($conn));
        }

        $votacion_row = pg_fetch_assoc($result_votacion);
        $votacion_id = intval($votacion_row['id_votacion']);

        // Insertar opciones
        $opciones_insertadas = 0;
        foreach ($opciones_validas as $opcion_texto) {
            $query_opcion = "INSERT INTO bdnexus.opcion_votacion (votacion_id, texto_opcion) VALUES ($1, $2)";
            $result_opcion = pg_query_params($conn, $query_opcion, [$votacion_id, $opcion_texto]);
            
            if ($result_opcion) {
                $opciones_insertadas++;
            } else {
                pg_query($conn, 'ROLLBACK');
                sendJsonResponse(false, 'Error al insertar opciones: ' . pg_last_error($conn));
            }
        }

        if ($opciones_insertadas >= 2) {
            pg_query($conn, 'COMMIT');
            sendJsonResponse(true, "Votación '$titulo' creada exitosamente", ['votacion_id' => $votacion_id]);
        } else {
            pg_query($conn, 'ROLLBACK');
            sendJsonResponse(false, 'No se insertaron suficientes opciones');
        }
    }

    // Votar (residentes, rol != admin)
    elseif (isset($_POST['votar'])) {
        // VERIFICAR QUE NO SEA ADMIN
        if ($usuario_rol === 1) {
            sendJsonResponse(false, 'Los administradores no pueden votar');
        }
        
        $votacion_id = intval($_POST['votacion_id'] ?? 0);
        $opcion_id = intval($_POST['opcion_id'] ?? 0);
        
        if ($votacion_id <= 0 || $opcion_id <= 0) {
            sendJsonResponse(false, 'Datos de votación inválidos');
        }

        // Verificar si ya votó
        $query_check = "SELECT id_voto FROM bdnexus.voto WHERE votacion_id = $1 AND usuario_id = $2";
        $result_check = pg_query_params($conn, $query_check, [$votacion_id, $usuario_id]);
        
        if ($result_check && pg_num_rows($result_check) > 0) {
            sendJsonResponse(false, 'Ya has votado en esta encuesta');
        }

        // Verificar votación activa y no expirada
        $query_votacion = "SELECT titulo, fecha_cierre FROM bdnexus.votacion WHERE id_votacion = $1 AND estado = 'activa'";
        $result_votacion = pg_query_params($conn, $query_votacion, [$votacion_id]);
        
        if (!$result_votacion || pg_num_rows($result_votacion) === 0) {
            sendJsonResponse(false, 'La votación no existe o no está activa');
        }

        $votacion_data = pg_fetch_assoc($result_votacion);
        if (strtotime($votacion_data['fecha_cierre']) < time()) {
            sendJsonResponse(false, 'La votación ha expirado');
        }

        // Verificar que la opción pertenece a la votación
        $query_opcion = "SELECT texto_opcion FROM bdnexus.opcion_votacion WHERE id_opcion = $1 AND votacion_id = $2";
        $result_opcion = pg_query_params($conn, $query_opcion, [$opcion_id, $votacion_id]);
        
        if (!$result_opcion || pg_num_rows($result_opcion) === 0) {
            sendJsonResponse(false, 'Opción de votación inválida');
        }

        $opcion_data = pg_fetch_assoc($result_opcion);

        // Registrar voto
        $query_voto = "INSERT INTO bdnexus.voto (votacion_id, opcion_id, usuario_id, fecha_voto) VALUES ($1, $2, $3, NOW())";
        $result_voto = pg_query_params($conn, $query_voto, [$votacion_id, $opcion_id, $usuario_id]);
        
        if ($result_voto) {
            sendJsonResponse(true, "Tu voto por '{$opcion_data['texto_opcion']}' ha sido registrado exitosamente");
        } else {
            sendJsonResponse(false, 'Error al registrar tu voto: ' . pg_last_error($conn));
        }
    }

    // Eliminar votación (solo admin)
    elseif (isset($_POST['eliminar_votacion'])) {
        // VERIFICAR QUE SEA ADMIN
        if ($usuario_rol !== 1) {
            sendJsonResponse(false, 'No tienes permisos para eliminar votaciones');
        }
        
        $votacion_id = intval($_POST['votacion_id'] ?? 0);
        
        if ($votacion_id <= 0) {
            sendJsonResponse(false, 'ID de votación inválido');
        }

        // Obtener título de la votación antes de eliminar
        $query_titulo = "SELECT titulo FROM bdnexus.votacion WHERE id_votacion = $1";
        $result_titulo = pg_query_params($conn, $query_titulo, [$votacion_id]);
        $titulo = '';
        
        if ($result_titulo && pg_num_rows($result_titulo) > 0) {
            $titulo_data = pg_fetch_assoc($result_titulo);
            $titulo = $titulo_data['titulo'];
        }

        // Marcar como eliminada
        $query_eliminar = "UPDATE bdnexus.votacion SET estado = 'eliminada' WHERE id_votacion = $1";
        $result_eliminar = pg_query_params($conn, $query_eliminar, [$votacion_id]);
        
        if ($result_eliminar) {
            $mensaje = $titulo ? "Votación '$titulo' eliminada exitosamente" : "Votación eliminada exitosamente";
            sendJsonResponse(true, $mensaje);
        } else {
            sendJsonResponse(false, 'Error al eliminar la votación: ' . pg_last_error($conn));
        }
    }

    else {
        sendJsonResponse(false, 'Acción no reconocida o privilegios insuficientes');
    }

} catch (Exception $e) {
    // En caso de error, hacer rollback si hay transacción activa
    if ($conn) {
        pg_query($conn, 'ROLLBACK');
    }
    sendJsonResponse(false, 'Error interno del servidor: ' . $e->getMessage());
}
?>