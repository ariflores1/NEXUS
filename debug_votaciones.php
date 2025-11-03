<?php
session_start();
include("config.php");

if (!isset($_SESSION["usuario_id"])) {
    die("No autenticado");
}

echo "<h3>DEBUG VOTACIONES - SISTEMA MEJORADO</h3>";
echo "<p><strong>Usuario ID:</strong> {$_SESSION['usuario_id']}</p>";
echo "<p><strong>Usuario Rol:</strong> {$_SESSION['usuario_rol']} (" . ($_SESSION['usuario_rol'] == 1 ? 'Administrador' : 'Residente') . ")</p>";

// Verificar estructura de tablas
echo "<h4>1. Verificación de Tablas:</h4>";

$tablas = ['votacion', 'opcion_votacion', 'voto_usuario', 'usuario'];
foreach ($tablas as $tabla) {
    $query = "SELECT COUNT(*) as count FROM bdnexus.$tabla";
    $result = pg_query($conn, $query);
    if ($result) {
        $count = pg_fetch_assoc($result)['count'];
        echo "<p>✅ Tabla <strong>$tabla</strong>: $count registros</p>";
    } else {
        echo "<p>❌ Error en tabla <strong>$tabla</strong>: " . pg_last_error($conn) . "</p>";
    }
}

// Ver todas las votaciones en la base de datos
echo "<h4>2. Todas las votaciones en BD:</h4>";
$query_all = "
    SELECT v.*, u.nombre as creador,
           (SELECT COUNT(*) FROM bdnexus.voto_usuario vu WHERE vu.votacion_id = v.id_votacion) as total_votos
    FROM bdnexus.votacion v 
    LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario 
    ORDER BY v.fecha_creacion DESC
";
$result_all = pg_query($conn, $query_all);

if ($result_all) {
    $todas_votaciones = pg_fetch_all($result_all) ?: [];
    
    if (empty($todas_votaciones)) {
        echo "<p>⚠ No hay votaciones en la base de datos</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Título</th><th>Estado</th><th>Fecha Creación</th><th>Fecha Inicio</th><th>Fecha Fin</th><th>Tipo</th><th>Creador</th><th>Total Votos</th>";
        echo "</tr>";
        
        foreach ($todas_votaciones as $vot) {
            $estado_actual = (strtotime($vot['fecha_fin']) < time()) ? 'finalizada' : 'activa';
            $color = $estado_actual == 'activa' ? '#e6ffe6' : '#ffe6e6';
            
            echo "<tr style='background: $color;'>";
            echo "<td>{$vot['id_votacion']}</td>";
            echo "<td>{$vot['titulo']}</td>";
            echo "<td>{$vot['estado']} ($estado_actual)</td>";
            echo "<td>{$vot['fecha_creacion']}</td>";
            echo "<td>{$vot['fecha_inicio']}</td>";
            echo "<td>{$vot['fecha_fin']}</td>";
            echo "<td>{$vot['tipo']}</td>";
            echo "<td>{$vot['creador']}</td>";
            echo "<td><strong>{$vot['total_votos']}</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Ver opciones de cada votación
        echo "<h4>3. Opciones y votos por votación:</h4>";
        foreach ($todas_votaciones as $vot) {
            $query_opciones = "SELECT * FROM bdnexus.opcion_votacion WHERE votacion_id = {$vot['id_votacion']} ORDER BY votos DESC";
            $opciones = pg_fetch_all(pg_query($conn, $query_opciones)) ?: [];
            
            echo "<div style='border: 1px solid #ccc; margin: 10px 0; padding: 15px; border-radius: 5px;'>";
            echo "<p><strong>📊 Votación {$vot['id_votacion']} - {$vot['titulo']}</strong></p>";
            echo "<p><em>Total de votos: {$vot['total_votos']}</em></p>";
            
            if (empty($opciones)) {
                echo "<p>❌ No tiene opciones configuradas</p>";
            } else {
                echo "<ul>";
                foreach ($opciones as $op) {
                    $porcentaje = $vot['total_votos'] > 0 ? round(($op['votos'] / $vot['total_votos']) * 100, 1) : 0;
                    echo "<li><strong>{$op['texto_opcion']}</strong>: {$op['votos']} votos ({$porcentaje}%)</li>";
                }
                echo "</ul>";
            }
            echo "</div>";
        }
        
        // Ver votos de usuarios
        echo "<h4>4. Historial de votos:</h4>";
        $query_votos = "
            SELECT vu.*, v.titulo as votacion_titulo, u.nombre as usuario_nombre, ov.texto_opcion
            FROM bdnexus.voto_usuario vu
            LEFT JOIN bdnexus.votacion v ON vu.votacion_id = v.id_votacion
            LEFT JOIN bdnexus.usuario u ON vu.usuario_id = u.id_usuario
            LEFT JOIN bdnexus.opcion_votacion ov ON vu.opcion_id = ov.id_opcion
            ORDER BY vu.fecha_voto DESC
            LIMIT 20
        ";
        $result_votos = pg_query($conn, $query_votos);
        
        if ($result_votos) {
            $votos = pg_fetch_all($result_votos) ?: [];
            
            if (empty($votos)) {
                echo "<p>⚠ No hay votos registrados</p>";
            } else {
                echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                echo "<tr style='background: #f0f0f0;'>";
                echo "<th>Usuario</th><th>Votación</th><th>Opción Elegida</th><th>Fecha Voto</th>";
                echo "</tr>";
                
                foreach ($votos as $voto) {
                    echo "<tr>";
                    echo "<td>{$voto['usuario_nombre']}</td>";
                    echo "<td>{$voto['votacion_titulo']}</td>";
                    echo "<td>{$voto['texto_opcion']}</td>";
                    echo "<td>{$voto['fecha_voto']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
    }
} else {
    echo "<p>❌ Error al consultar votaciones: " . pg_last_error($conn) . "</p>";
}

// Verificar permisos del usuario actual
echo "<h4>5. Verificación de permisos del usuario actual:</h4>";
$usuario_id = $_SESSION['usuario_id'];
$query_permisos = "
    SELECT 
        COUNT(*) as votaciones_creadas,
        (SELECT COUNT(*) FROM bdnexus.voto_usuario WHERE usuario_id = $1) as votos_emitidos
    FROM bdnexus.votacion 
    WHERE usuario_id = $1
";
$result_permisos = pg_query_params($conn, $query_permisos, [$usuario_id]);

if ($result_permisos) {
    $permisos = pg_fetch_assoc($result_permisos);
    echo "<p>✅ Votaciones creadas por ti: {$permisos['votaciones_creadas']}</p>";
    echo "<p>✅ Votos emitidos por ti: {$permisos['votos_emitidos']}</p>";
}

// Test de consulta según rol
echo "<h4>6. Test de consulta según rol:</h4>";
if ($_SESSION['usuario_rol'] == 1) {
    echo "<p><strong>Como ADMINISTRADOR, deberías ver:</strong></p>";
    $query_test = "
        SELECT COUNT(*) as total
        FROM bdnexus.votacion v
        LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario
    ";
} else {
    echo "<p><strong>Como RESIDENTE, deberías ver:</strong></p>";
    $query_test = "
        SELECT COUNT(*) as total
        FROM bdnexus.votacion v
        LEFT JOIN bdnexus.usuario u ON v.usuario_id = u.id_usuario
        WHERE v.estado = 'activa' AND v.fecha_fin >= CURRENT_DATE
    ";
}

$result_test = pg_query($conn, $query_test);
if ($result_test) {
    $test = pg_fetch_assoc($result_test);
    echo "<p>✅ Total de votaciones que deberías ver: <strong>{$test['total']}</strong></p>";
}

echo "<h4>7. Enlaces de prueba:</h4>";
echo "<p><a href='votaciones.php' target='_blank'>🔗 Ir a Votaciones</a></p>";
echo "<p><a href='obtener_votaciones.php' target='_blank'>🔗 Test API obtener_votaciones.php</a></p>";

echo "<hr>";
echo "<p><em>Debug generado el " . date('Y-m-d H:i:s') . "</em></p>";
?>