<?php
// Si es una solicitud AJAX, procesar la consulta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pregunta'])) {
    // Configuración de conexión a PostgreSQL
    $host = "localhost";
    $port = "5432";
    $dbname = "bdnexus";
    $user = "postgres";
    $password = "12345";
    
    header('Content-Type: application/json; charset=utf-8');
    
    $input = trim($_POST['pregunta']);
    $respuesta = array();

    if ($input === '') {
        $respuesta[] = "Escribe algo para que pueda ayudarte";
        echo json_encode(array("success" => true, "respuesta" => $respuesta));
        exit;
    }

    // Definir $input_lower aquí para evitar errores
    $input_lower = strtolower($input);

    // Conectar a la base de datos
    try {
        $conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password";
        $conn = pg_connect($conn_string);
        
        if (!$conn) {
            $error_msg = pg_last_error();
            throw new Exception("Error de conexión: $error_msg");
        }

        // Consultas sobre residentes
        if (strpos($input_lower, 'residente') !== false || strpos($input_lower, 'usuario') !== false || 
            strpos($input_lower, 'cuántos residentes') !== false || strpos($input_lower, 'cuantos residentes') !== false) {
            
            $query = "SELECT COUNT(*) as total FROM bdnexus.residente WHERE estado = 'activo'";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $row = pg_fetch_assoc($result);
                $total = $row['total'];
                $respuesta[] = "Total de residentes activos: $total";
                
                $query_nombres = "SELECT nombre, email, telefono, created_at as fecha_registro 
                                 FROM bdnexus.residente 
                                 WHERE estado = 'activo' 
                                 ORDER BY created_at DESC 
                                 LIMIT 5";
                $result_nombres = pg_query($conn, $query_nombres);
                
                if ($result_nombres && pg_num_rows($result_nombres) > 0) {
                    $respuesta[] = "Algunos residentes:";
                    while ($row_nombre = pg_fetch_assoc($result_nombres)) {
                        $fecha_registro = date('d/m/Y', strtotime($row_nombre['fecha_registro']));
                        $respuesta[] = $row_nombre['nombre'] . " - " . $row_nombre['email'] . " - Tel: " . $row_nombre['telefono'] . " - Registrado: $fecha_registro";
                    }
                }
            } else {
                $respuesta[] = "No se encontraron residentes activos en el sistema.";
            }
        }
        
        // Consultas sobre vehículos
        elseif (strpos($input_lower, 'vehículo') !== false || strpos($input_lower, 'vehiculo') !== false || 
               strpos($input_lower, 'auto') !== false || strpos($input_lower, 'carro') !== false || 
               strpos($input_lower, 'placa') !== false || strpos($input_lower, 'coche') !== false) {
            
            $query = "SELECT v.placa, v.modelo, v.marca, v.color, r.nombre as residente 
                     FROM bdnexus.vehiculo v 
                     LEFT JOIN bdnexus.residente r ON v.residente_id = r.id_residente 
                     LIMIT 10";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $respuesta[] = "Vehículos registrados:";
                while ($row = pg_fetch_assoc($result)) {
                    $modelo = $row['modelo'] ?: 'No especificado';
                    $marca = $row['marca'] ?: 'No especificada';
                    $color = $row['color'] ?: 'No especificado';
                    $residente = $row['residente'] ?: 'Sin residente asignado';
                    $respuesta[] = "Placa: " . $row['placa'] . " - Marca: $marca - Modelo: $modelo - Color: $color - Residente: $residente";
                }
            } else {
                $respuesta[] = "No hay vehículos registrados en el sistema.";
            }
        }
        
        // Consultas sobre reservas
        elseif (strpos($input_lower, 'reserva') !== false || strpos($input_lower, 'reservar') !== false || 
               strpos($input_lower, 'reservación') !== false || strpos($input_lower, 'reservacion') !== false) {
            
            $query = "SELECT r.id_reserva, a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.estado_reserva,
                     res.nombre as residente
                     FROM bdnexus.reserva r 
                     JOIN bdnexus.area a ON r.area_id = a.id_area 
                     JOIN bdnexus.residente res ON r.residente_id = res.id_residente 
                     WHERE r.fecha_reserva >= CURRENT_DATE 
                     ORDER BY r.fecha_reserva, r.hora_inicio 
                     LIMIT 8";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $respuesta[] = "Reservas próximas:";
                while ($row = pg_fetch_assoc($result)) {
                    $fecha = date('d/m/Y', strtotime($row['fecha_reserva']));
                    $hora_inicio = substr($row['hora_inicio'], 0, 5);
                    $hora_fin = substr($row['hora_fin'], 0, 5);
                    $respuesta[] = $row['area'] . " - $fecha de $hora_inicio a $hora_fin - Estado: " . $row['estado_reserva'] . " - Residente: " . $row['residente'];
                }
            } else {
                $respuesta[] = "No hay reservas próximas en el sistema.";
            }
        }
        
        // Consultas sobre pagos
        elseif (strpos($input_lower, 'pago') !== false || strpos($input_lower, 'factura') !== false || 
               strpos($input_lower, 'deuda') !== false || strpos($input_lower, 'cuenta') !== false ||
               strpos($input_lower, 'pagar') !== false) {
            
            $query = "SELECT COUNT(*) as pendientes, COALESCE(SUM(monto), 0) as total_pendiente 
                     FROM bdnexus.pago 
                     WHERE estado_pago = 'pendiente' OR estado = 'Pendiente'";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $row = pg_fetch_assoc($result);
                $pendientes = $row['pendientes'];
                $total = number_format($row['total_pendiente'], 2);
                
                $respuesta[] = "Estado de pagos:";
                $respuesta[] = "Pagos pendientes: $pendientes";
                $respuesta[] = "Total pendiente: $$total";
                
                if ($pendientes > 0) {
                    $query_detalles = "SELECT p.monto, p.created_at, r.nombre as residente
                                      FROM bdnexus.pago p 
                                      LEFT JOIN bdnexus.residente r ON p.residente_id = r.id_residente 
                                      WHERE (p.estado_pago = 'pendiente' OR p.estado = 'Pendiente')
                                      ORDER BY p.created_at ASC 
                                      LIMIT 5";
                    $result_detalles = pg_query($conn, $query_detalles);
                    
                    if ($result_detalles && pg_num_rows($result_detalles) > 0) {
                        $respuesta[] = "Próximos vencimientos:";
                        while ($row_det = pg_fetch_assoc($result_detalles)) {
                            $fecha_creacion = date('d/m/Y', strtotime($row_det['created_at']));
                            $monto = number_format($row_det['monto'], 2);
                            $respuesta[] = "$$monto - Residente: " . $row_det['residente'] . " - Creado: $fecha_creacion";
                        }
                    }
                }
            } else {
                $respuesta[] = "No hay pagos pendientes en el sistema.";
            }
        }
        
        // Consultas sobre incidentes
        elseif (strpos($input_lower, 'incidente') !== false || strpos($input_lower, 'problema') !== false || 
               strpos($input_lower, 'reporte') !== false || strpos($input_lower, 'falla') !== false) {
            
            $query = "SELECT COUNT(*) as total, 
                     SUM(CASE WHEN estado = 'Pendiente' THEN 1 ELSE 0 END) as pendientes,
                     SUM(CASE WHEN estado = 'Resuelto' THEN 1 ELSE 0 END) as resueltos
                     FROM bdnexus.incidencia";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $row = pg_fetch_assoc($result);
                $total = $row['total'];
                $pendientes = $row['pendientes'];
                $resueltos = $row['resueltos'];
                
                $respuesta[] = "Estado de incidentes:";
                $respuesta[] = "Total de incidentes: $total";
                $respuesta[] = "Incidentes pendientes: $pendientes";
                $respuesta[] = "Incidentes resueltos: $resueltos";
                
                $query_ultimos = "SELECT i.descripcion, i.estado, i.fecha_reporte, r.nombre as residente
                                 FROM bdnexus.incidencia i 
                                 JOIN bdnexus.residente r ON i.residente_id = r.id_residente 
                                 ORDER BY i.fecha_reporte DESC 
                                 LIMIT 5";
                $result_ultimos = pg_query($conn, $query_ultimos);
                
                if ($result_ultimos && pg_num_rows($result_ultimos) > 0) {
                    $respuesta[] = "Últimos incidentes:";
                    while ($row_inc = pg_fetch_assoc($result_ultimos)) {
                        $fecha_reporte = date('d/m/Y H:i', strtotime($row_inc['fecha_reporte']));
                        $desc = substr($row_inc['descripcion'], 0, 50) . (strlen($row_inc['descripcion']) > 50 ? '...' : '');
                        $respuesta[] = $row_inc['residente'] . " - $desc - Estado: " . $row_inc['estado'] . " - Reportado: $fecha_reporte";
                    }
                }
            } else {
                $respuesta[] = "No hay incidentes reportados en el sistema.";
            }
        }
        
        // Consultas sobre anuncios
        elseif (strpos($input_lower, 'anuncio') !== false || strpos($input_lower, 'aviso') !== false || 
               strpos($input_lower, 'noticia') !== false || strpos($input_lower, 'comunicado') !== false) {
            
            $query = "SELECT a.titulo, a.contenido, a.fecha_publicacion, a.fecha_expiracion, a.prioridad, u.nombre as autor
                     FROM bdnexus.anuncio a 
                     LEFT JOIN bdnexus.usuario u ON a.usuario_id = u.id_usuario 
                     WHERE a.estado = 'activo' 
                     AND (a.fecha_expiracion IS NULL OR a.fecha_expiracion >= CURRENT_DATE)
                     ORDER BY a.fecha_publicacion DESC 
                     LIMIT 5";
            $result = pg_query($conn, $query);
            
            if ($result && pg_num_rows($result) > 0) {
                $respuesta[] = "Anuncios activos:";
                while ($row = pg_fetch_assoc($result)) {
                    $fecha_publicacion = date('d/m/Y H:i', strtotime($row['fecha_publicacion']));
                    $fecha_expiracion = $row['fecha_expiracion'] ? date('d/m/Y', strtotime($row['fecha_expiracion'])) : 'Sin expiración';
                    $contenido = substr($row['contenido'], 0, 80) . (strlen($row['contenido']) > 80 ? '...' : '');
                    $respuesta[] = $row['titulo'] . " - " . $contenido . " - Prioridad: " . $row['prioridad'] . " - Autor: " . $row['autor'] . " - Publicado: $fecha_publicacion - Expira: $fecha_expiracion";
                }
            } else {
                $respuesta[] = "No hay anuncios activos en el sistema.";
            }
        }
        
        // CONSULTAS POR FECHAS - NUEVO
        elseif (strpos($input_lower, 'fecha') !== false || strpos($input_lower, 'ayer') !== false || 
               strpos($input_lower, 'hoy') !== false || strpos($input_lower, 'mañana') !== false ||
               strpos($input_lower, 'manana') !== false || strpos($input_lower, 'última') !== false || 
               strpos($input_lower, 'ultima') !== false || strpos($input_lower, 'día') !== false || 
               strpos($input_lower, 'dia') !== false) {
            
            // Consulta para reservas por fecha
            if (strpos($input_lower, 'reserva') !== false) {
                if (strpos($input_lower, 'ayer') !== false) {
                    $query = "SELECT a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, 
                                     r.estado_reserva, res.nombre as residente
                             FROM bdnexus.reserva r 
                             JOIN bdnexus.area a ON r.area_id = a.id_area 
                             JOIN bdnexus.residente res ON r.residente_id = res.id_residente 
                             WHERE r.fecha_reserva = CURRENT_DATE - INTERVAL '1 day'
                             ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC 
                             LIMIT 10";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Reservas de ayer:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha = date('d/m/Y', strtotime($row['fecha_reserva']));
                            $hora_inicio = substr($row['hora_inicio'], 0, 5);
                            $hora_fin = substr($row['hora_fin'], 0, 5);
                            $respuesta[] = $row['area'] . " - $fecha de $hora_inicio a $hora_fin - Estado: " . $row['estado_reserva'] . " - Residente: " . $row['residente'];
                        }
                    } else {
                        $respuesta[] = "No hubo reservas ayer.";
                    }
                }
                elseif (strpos($input_lower, 'hoy') !== false) {
                    $query = "SELECT a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, 
                                     r.estado_reserva, res.nombre as residente
                             FROM bdnexus.reserva r 
                             JOIN bdnexus.area a ON r.area_id = a.id_area 
                             JOIN bdnexus.residente res ON r.residente_id = res.id_residente 
                             WHERE r.fecha_reserva = CURRENT_DATE
                             ORDER BY r.hora_inicio ASC 
                             LIMIT 10";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Reservas para hoy:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha = date('d/m/Y', strtotime($row['fecha_reserva']));
                            $hora_inicio = substr($row['hora_inicio'], 0, 5);
                            $hora_fin = substr($row['hora_fin'], 0, 5);
                            $respuesta[] = $row['area'] . " - $hora_inicio a $hora_fin - Estado: " . $row['estado_reserva'] . " - Residente: " . $row['residente'];
                        }
                    } else {
                        $respuesta[] = "No hay reservas para hoy.";
                    }
                }
                elseif (strpos($input_lower, 'mañana') !== false || strpos($input_lower, 'manana') !== false) {
                    $query = "SELECT a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, 
                                     r.estado_reserva, res.nombre as residente
                             FROM bdnexus.reserva r 
                             JOIN bdnexus.area a ON r.area_id = a.id_area 
                             JOIN bdnexus.residente res ON r.residente_id = res.id_residente 
                             WHERE r.fecha_reserva = CURRENT_DATE + INTERVAL '1 day'
                             ORDER BY r.hora_inicio ASC 
                             LIMIT 10";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Reservas para mañana:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha = date('d/m/Y', strtotime($row['fecha_reserva']));
                            $hora_inicio = substr($row['hora_inicio'], 0, 5);
                            $hora_fin = substr($row['hora_fin'], 0, 5);
                            $respuesta[] = $row['area'] . " - $fecha de $hora_inicio a $hora_fin - Estado: " . $row['estado_reserva'] . " - Residente: " . $row['residente'];
                        }
                    } else {
                        $respuesta[] = "No hay reservas para mañana.";
                    }
                }
                elseif (strpos($input_lower, 'última') !== false || strpos($input_lower, 'ultima') !== false) {
                    $query = "SELECT a.nombre as area, r.fecha_reserva, r.hora_inicio, r.hora_fin, 
                                     r.estado_reserva, res.nombre as residente
                             FROM bdnexus.reserva r 
                             JOIN bdnexus.area a ON r.area_id = a.id_area 
                             JOIN bdnexus.residente res ON r.residente_id = res.id_residente 
                             ORDER BY r.fecha_reserva DESC, r.hora_inicio DESC 
                             LIMIT 5";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Últimas reservas:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha = date('d/m/Y', strtotime($row['fecha_reserva']));
                            $hora_inicio = substr($row['hora_inicio'], 0, 5);
                            $hora_fin = substr($row['hora_fin'], 0, 5);
                            $respuesta[] = $row['area'] . " - $fecha de $hora_inicio a $hora_fin - Estado: " . $row['estado_reserva'] . " - Residente: " . $row['residente'];
                        }
                    } else {
                        $respuesta[] = "No se encontraron reservas recientes.";
                    }
                }
            }
            
            // Consulta para incidentes por fecha
            elseif (strpos($input_lower, 'incidente') !== false || strpos($input_lower, 'reporte') !== false) {
                if (strpos($input_lower, 'hoy') !== false) {
                    $query = "SELECT i.descripcion, i.estado, i.fecha_reporte, r.nombre as residente
                             FROM bdnexus.incidencia i 
                             JOIN bdnexus.residente r ON i.residente_id = r.id_residente 
                             WHERE DATE(i.fecha_reporte) = CURRENT_DATE
                             ORDER BY i.fecha_reporte DESC 
                             LIMIT 10";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Incidentes reportados hoy:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha_reporte = date('d/m/Y H:i', strtotime($row['fecha_reporte']));
                            $desc = substr($row['descripcion'], 0, 50) . (strlen($row['descripcion']) > 50 ? '...' : '');
                            $respuesta[] = $row['residente'] . " - $desc - Estado: " . $row['estado'] . " - Reportado: $fecha_reporte";
                        }
                    } else {
                        $respuesta[] = "No hay incidentes reportados hoy.";
                    }
                }
                elseif (strpos($input_lower, 'ayer') !== false) {
                    $query = "SELECT i.descripcion, i.estado, i.fecha_reporte, r.nombre as residente
                             FROM bdnexus.incidencia i 
                             JOIN bdnexus.residente r ON i.residente_id = r.id_residente 
                             WHERE DATE(i.fecha_reporte) = CURRENT_DATE - INTERVAL '1 day'
                             ORDER BY i.fecha_reporte DESC 
                             LIMIT 10";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $respuesta[] = "Incidentes reportados ayer:";
                        while ($row = pg_fetch_assoc($result)) {
                            $fecha_reporte = date('d/m/Y H:i', strtotime($row['fecha_reporte']));
                            $desc = substr($row['descripcion'], 0, 50) . (strlen($row['descripcion']) > 50 ? '...' : '');
                            $respuesta[] = $row['residente'] . " - $desc - Estado: " . $row['estado'] . " - Reportado: $fecha_reporte";
                        }
                    } else {
                        $respuesta[] = "No hubo incidentes reportados ayer.";
                    }
                }
            }
            
            // Consulta para pagos por fecha
            elseif (strpos($input_lower, 'pago') !== false) {
                if (strpos($input_lower, 'hoy') !== false) {
                    $query = "SELECT COUNT(*) as total, COALESCE(SUM(monto), 0) as total_monto
                             FROM bdnexus.pago 
                             WHERE DATE(created_at) = CURRENT_DATE 
                             AND (estado_pago = 'pagado' OR estado = 'Pagado')";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $row = pg_fetch_assoc($result);
                        $total = $row['total'];
                        $total_monto = number_format($row['total_monto'], 2);
                        $respuesta[] = "Pagos realizados hoy: $total";
                        $respuesta[] = "Total recaudado hoy: $$total_monto";
                    } else {
                        $respuesta[] = "No hay pagos realizados hoy.";
                    }
                }
                elseif (strpos($input_lower, 'ayer') !== false) {
                    $query = "SELECT COUNT(*) as total, COALESCE(SUM(monto), 0) as total_monto
                             FROM bdnexus.pago 
                             WHERE DATE(created_at) = CURRENT_DATE - INTERVAL '1 day'
                             AND (estado_pago = 'pagado' OR estado = 'Pagado')";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $row = pg_fetch_assoc($result);
                        $total = $row['total'];
                        $total_monto = number_format($row['total_monto'], 2);
                        $respuesta[] = "Pagos realizados ayer: $total";
                        $respuesta[] = "Total recaudado ayer: $$total_monto";
                    } else {
                        $respuesta[] = "No hubo pagos realizados ayer.";
                    }
                }
            }
            
            // Consulta para visitas por fecha
            elseif (strpos($input_lower, 'visita') !== false || strpos($input_lower, 'visitante') !== false) {
                if (strpos($input_lower, 'hoy') !== false) {
                    $query = "SELECT COUNT(*) as total
                             FROM bdnexus.visita 
                             WHERE DATE(fecha_ingreso) = CURRENT_DATE";
                    $result = pg_query($conn, $query);
                    
                    if ($result && pg_num_rows($result) > 0) {
                        $row = pg_fetch_assoc($result);
                        $total = $row['total'];
                        $respuesta[] = "Visitas registradas hoy: $total";
                        
                        $query_detalles = "SELECT v.nombre, v.ci, v.motivo_visita, r.nombre as residente, vi.fecha_ingreso
                                          FROM bdnexus.visita vi 
                                          JOIN bdnexus.visitante v ON vi.visitante_id = v.id_visitante 
                                          JOIN bdnexus.residente r ON vi.residente_id = r.id_residente 
                                          WHERE DATE(vi.fecha_ingreso) = CURRENT_DATE
                                          ORDER BY vi.fecha_ingreso DESC 
                                          LIMIT 5";
                        $result_detalles = pg_query($conn, $query_detalles);
                        
                        if ($result_detalles && pg_num_rows($result_detalles) > 0) {
                            $respuesta[] = "Visitas de hoy:";
                            while ($row_vis = pg_fetch_assoc($result_detalles)) {
                                $fecha_ingreso = date('H:i', strtotime($row_vis['fecha_ingreso']));
                                $respuesta[] = $row_vis['nombre'] . " (CI: " . $row_vis['ci'] . ") - Motivo: " . $row_vis['motivo_visita'] . " - Visitando a: " . $row_vis['residente'] . " - Hora: $fecha_ingreso";
                            }
                        }
                    } else {
                        $respuesta[] = "No hay visitas registradas hoy.";
                    }
                }
            }
            
            // Consulta general por fechas
            else {
                $respuesta[] = "Puedo buscar información por fechas para:";
                $respuesta[] = "• Reservas (ayer, hoy, mañana, últimas)";
                $respuesta[] = "• Incidentes (hoy, ayer)"; 
                $respuesta[] = "• Pagos (hoy, ayer)";
                $respuesta[] = "• Visitas (hoy)";
                $respuesta[] = "Ejemplos: 'reservas de ayer', 'incidentes hoy', 'pagos de hoy', 'últimas reservas'";
            }
        }
        
        // Consulta general/información del sistema
        else {
            $queries = array(
                "residentes" => "SELECT COUNT(*) as total FROM bdnexus.residente WHERE estado = 'activo'",
                "vehiculos" => "SELECT COUNT(*) as total FROM bdnexus.vehiculo",
                "reservas_hoy" => "SELECT COUNT(*) as total FROM bdnexus.reserva WHERE fecha_reserva = CURRENT_DATE",
                "pagos_pendientes" => "SELECT COUNT(*) as total FROM bdnexus.pago WHERE estado_pago = 'pendiente' OR estado = 'Pendiente'",
                "incidentes_pendientes" => "SELECT COUNT(*) as total FROM bdnexus.incidencia WHERE estado = 'Pendiente'",
                "anuncios_activos" => "SELECT COUNT(*) as total FROM bdnexus.anuncio WHERE estado = 'activo' AND (fecha_expiracion IS NULL OR fecha_expiracion >= CURRENT_DATE)",
                "visitantes_registrados" => "SELECT COUNT(*) as total FROM bdnexus.visitante"
            );
            
            $respuesta[] = "Resumen del sistema Nexus:";
            
            foreach ($queries as $tipo => $query) {
                $result = pg_query($conn, $query);
                if ($result && pg_num_rows($result) > 0) {
                    $row = pg_fetch_assoc($result);
                    $total = $row['total'];
                    
                    switch($tipo) {
                        case 'residentes': $respuesta[] = "Residentes activos: $total"; break;
                        case 'vehiculos': $respuesta[] = "Vehículos registrados: $total"; break;
                        case 'reservas_hoy': $respuesta[] = "Reservas para hoy: $total"; break;
                        case 'pagos_pendientes': $respuesta[] = "Pagos pendientes: $total"; break;
                        case 'incidentes_pendientes': $respuesta[] = "Incidentes pendientes: $total"; break;
                        case 'anuncios_activos': $respuesta[] = "Anuncios activos: $total"; break;
                        case 'visitantes_registrados': $respuesta[] = "Visitantes registrados: $total"; break;
                    }
                }
            }
            
            $respuesta[] = "Puedo ayudarte con información específica sobre residentes, vehículos, reservas, pagos, incidentes, anuncios o visitantes. ¿Qué necesitas saber?";
        }
        
        pg_close($conn);
        
    } catch (Exception $e) {
        $respuesta[] = "Error de conexión con la base de datos. Verifica la configuración.";
        $respuesta[] = "Detalles técnicos: " . $e->getMessage();
    }

    // Si no se encontró información específica
    if (empty($respuesta)) {
        $respuesta[] = "No encontré información específica sobre \"$input\" en la base de datos.";
        $respuesta[] = "Puedo ayudarte con consultas sobre: residentes, vehículos, reservas, pagos, incidentes, anuncios o visitantes.";
    }

    echo json_encode(array("success" => true, "respuesta" => $respuesta));
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agente Inteligente - Nexus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        #agente-inteligente-img {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 65px;
            height: 65px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            z-index: 1000;
            transition: all 0.3s ease;
            animation: float 3s ease-in-out infinite;
            object-fit: cover;
            border: 3px solid #667eea;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(5deg); }
        }

        #agente-inteligente-img:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
            animation: none;
        }

        #agente-inteligente-container {
            position: fixed;
            bottom: 100px;
            right: 25px;
            width: 380px;
            height: 550px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 999;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        #agente-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        #agente-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #agente-close {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        #agente-close:hover {
            transform: scale(1.2);
        }

        #agente-body {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .agente-message {
            display: flex;
            flex-direction: column;
            max-width: 85%;
            animation: messageSlide 0.3s ease-out;
        }

        @keyframes messageSlide {
            from { transform: translateY(10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .agente-message.user {
            align-self: flex-end;
        }

        .agente-message.assistant {
            align-self: flex-start;
        }

        .message-bubble {
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .user .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 6px;
        }

        .assistant .message-bubble {
            background: white;
            color: #2d3748;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 6px;
        }

        .message-time {
            font-size: 11px;
            color: #718096;
            margin-top: 4px;
            text-align: right;
        }

        .assistant .message-time {
            text-align: left;
        }

        #agente-input-container {
            padding: 16px;
            border-top: 1px solid #e2e8f0;
            background: white;
            display: flex;
            gap: 10px;
        }

        #agente-input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
        }

        #agente-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        #agente-send {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 50%;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        #agente-send:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        #agente-send:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .agente-typing {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background: white;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            max-width: 85%;
            align-self: flex-start;
            margin-bottom: 12px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #667eea;
            animation: typingAnimation 1.4s infinite ease-in-out;
        }

        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }

        @keyframes typingAnimation {
            0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }

        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .quick-action-btn {
            background: rgba(102, 126, 234, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.2);
            border-radius: 16px;
            padding: 6px 12px;
            font-size: 12px;
            color: #667eea;
            cursor: pointer;
            transition: all 0.2s;
        }

        .quick-action-btn:hover {
            background: rgba(102, 126, 234, 0.2);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <img src="bot.png" id="agente-inteligente-img" alt="Asistente Nexus">

    <div id="agente-inteligente-container">
        <div id="agente-header">
            <h3><i class="fas fa-robot"></i> Asistente Nexus</h3>
            <button id="agente-close">&times;</button>
        </div>
        
        <div id="agente-body">
            <div class="agente-message assistant">
                <div class="message-bubble">
                    ¡Hola! Soy tu asistente de Nexus. Puedo ayudarte con información sobre:
                    <br><br>
                    • Residentes y usuarios<br>
                    • Vehículos registrados<br>
                    • Reservas de áreas<br>
                    • Pagos y facturas<br>
                    • Incidentes reportados<br>
                    • Anuncios del sistema<br>
                    • Visitantes y accesos
                    <br><br>
                    ¿En qué necesitas ayuda?
                </div>
                <div class="message-time" id="welcome-time"></div>
                
                <div class="quick-actions">
                    <button class="quick-action-btn" data-action="residentes">Ver residentes</button>
                    <button class="quick-action-btn" data-action="vehiculos">Ver vehículos</button>
                    <button class="quick-action-btn" data-action="reservas">Ver reservas</button>
                    <button class="quick-action-btn" data-action="pagos">Ver pagos</button>
                    <button class="quick-action-btn" data-action="anuncios">Ver anuncios</button>
                    <button class="quick-action-btn" data-action="incidentes">Ver incidentes</button>
                    <button class="quick-action-btn" data-action="reservas_hoy">Reservas hoy</button>
                    <button class="quick-action-btn" data-action="incidentes_hoy">Incidentes hoy</button>
                </div>
            </div>
        </div>
        
        <div id="agente-input-container">
            <input type="text" id="agente-input" placeholder="Escribe tu pregunta..." maxlength="500">
            <button id="agente-send">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const agenteBtn = document.getElementById('agente-inteligente-img');
            const agenteContainer = document.getElementById('agente-inteligente-container');
            const agenteClose = document.getElementById('agente-close');
            const agenteBody = document.getElementById('agente-body');
            const agenteInput = document.getElementById('agente-input');
            const agenteSend = document.getElementById('agente-send');
            
            document.getElementById('welcome-time').textContent = new Date().toLocaleTimeString('es-ES', { 
                hour: '2-digit', minute: '2-digit' 
            });
            
            agenteBtn.addEventListener('click', () => {
                agenteContainer.style.display = 'flex';
                agenteInput.focus();
            });
            
            agenteClose.addEventListener('click', () => {
                agenteContainer.style.display = 'none';
            });
            
            function enviarMensaje() {
                const mensaje = agenteInput.value.trim();
                if (!mensaje) return;
                
                agregarMensaje(mensaje, 'user');
                agenteInput.value = '';
                
                mostrarTyping();
                procesarConsulta(mensaje);
            }
            
            agenteSend.addEventListener('click', enviarMensaje);
            
            agenteInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    enviarMensaje();
                }
            });
            
            document.querySelectorAll('.quick-action-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    let mensaje = '';
                    
                    switch(action) {
                        case 'residentes': mensaje = '¿Cuántos residentes hay en el sistema?'; break;
                        case 'vehiculos': mensaje = '¿Qué vehículos están registrados?'; break;
                        case 'reservas': mensaje = '¿Cuáles son las reservas activas?'; break;
                        case 'pagos': mensaje = '¿Hay pagos pendientes?'; break;
                        case 'anuncios': mensaje = '¿Qué anuncios hay activos?'; break;
                        case 'incidentes': mensaje = '¿Cuántos incidentes hay reportados?'; break;
                        case 'reservas_hoy': mensaje = '¿Qué reservas hay para hoy?'; break;
                        case 'incidentes_hoy': mensaje = '¿Qué incidentes hay reportados hoy?'; break;
                    }
                    
                    if (mensaje) {
                        agregarMensaje(mensaje, 'user');
                        mostrarTyping();
                        procesarConsulta(mensaje);
                    }
                });
            });
            
            function agregarMensaje(texto, tipo) {
                const mensajeDiv = document.createElement('div');
                mensajeDiv.className = `agente-message ${tipo}`;
                
                const bubble = document.createElement('div');
                bubble.className = 'message-bubble';
                bubble.textContent = texto;
                
                const time = document.createElement('div');
                time.className = 'message-time';
                time.textContent = new Date().toLocaleTimeString('es-ES', { 
                    hour: '2-digit', minute: '2-digit' 
                });
                
                mensajeDiv.appendChild(bubble);
                mensajeDiv.appendChild(time);
                agenteBody.appendChild(mensajeDiv);
                
                agenteBody.scrollTop = agenteBody.scrollHeight;
            }
            
            function mostrarTyping() {
                const typingDiv = document.createElement('div');
                typingDiv.className = 'agente-typing';
                typingDiv.id = 'typing-indicator';
                typingDiv.innerHTML = `
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <span style="margin-left: 8px; color: #718096; font-size: 12px;">Consultando base de datos...</span>
                `;
                agenteBody.appendChild(typingDiv);
                agenteBody.scrollTop = agenteBody.scrollHeight;
            }
            
            function ocultarTyping() {
                const typing = document.getElementById('typing-indicator');
                if (typing) typing.remove();
            }
            
            function procesarConsulta(consulta) {
                agenteSend.disabled = true;
                
                const formData = new FormData();
                formData.append('pregunta', consulta);
                
                fetch('<?php echo basename(__FILE__); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    ocultarTyping();
                    agenteSend.disabled = false;
                    
                    if (data.success) {
                        data.respuesta.forEach(resp => {
                            agregarMensaje(resp, 'assistant');
                        });
                    }
                })
                .catch(error => {
                    ocultarTyping();
                    agenteSend.disabled = false;
                    agregarMensaje('Error de conexión con el servidor', 'assistant');
                });
            }
        });
    </script>
</body>
</html>