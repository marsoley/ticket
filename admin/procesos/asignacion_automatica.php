<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Obtener parámetros
$criterio = isset($_POST['criterio']) ? $_POST['criterio'] : 'carga_equilibrada';
$notificar = isset($_POST['notificar']) ? (bool)$_POST['notificar'] : true;

try {
    // Obtener tickets sin asignar
    $tickets_sin_asignar = obtener_registros("
        SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre, u.correo_usuario as cliente_correo
        FROM tickets t 
        INNER JOIN departamentos d ON t.departamento_id = d.id 
        INNER JOIN usuarios u ON t.usuario_id = u.id
        WHERE t.tecnico_asignado_id IS NULL AND t.estado != 'Cerrado'
        ORDER BY 
            FIELD(t.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'),
            t.fecha_creacion ASC
    ");
    
    if (empty($tickets_sin_asignar)) {
        echo json_encode([
            'success' => true, 
            'message' => 'No hay tickets sin asignar',
            'asignados' => 0
        ]);
        exit();
    }
    
    // Obtener técnicos disponibles
    $tecnicos_disponibles = obtener_registros("
        SELECT u.*, 
               COUNT(t.id) as tickets_asignados,
               COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes
        FROM usuarios u 
        LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id
        WHERE u.rol_id = 3 AND u.activo = 1
        GROUP BY u.id
        ORDER BY tickets_pendientes ASC, tickets_asignados ASC
    ");
    
    if (empty($tecnicos_disponibles)) {
        echo json_encode([
            'success' => false, 
            'message' => 'No hay técnicos disponibles'
        ]);
        exit();
    }
    
    // Aplicar algoritmo de asignación según el criterio
    $asignaciones = array();
    
    switch ($criterio) {
        case 'carga_equilibrada':
            $asignaciones = asignarPorCargaEquilibrada($tickets_sin_asignar, $tecnicos_disponibles);
            break;
        case 'por_prioridad':
            $asignaciones = asignarPorPrioridad($tickets_sin_asignar, $tecnicos_disponibles);
            break;
        case 'aleatorio':
            $asignaciones = asignarAleatorio($tickets_sin_asignar, $tecnicos_disponibles);
            break;
        default:
            $asignaciones = asignarPorCargaEquilibrada($tickets_sin_asignar, $tecnicos_disponibles);
    }
    
    // Ejecutar las asignaciones
    $tickets_asignados = 0;
    $errores = array();
    
    foreach ($asignaciones as $asignacion) {
        $ticket_id = $asignacion['ticket_id'];
        $tecnico_id = $asignacion['tecnico_id'];
        $ticket_info = $asignacion['ticket_info'];
        $tecnico_info = $asignacion['tecnico_info'];
        
        // Actualizar el ticket
        $nuevo_estado = $ticket_info['estado'] === 'Abierto' ? 'En Progreso' : $ticket_info['estado'];
        
        $query_update = "
            UPDATE tickets 
            SET tecnico_asignado_id = $tecnico_id, 
                estado = '$nuevo_estado',
                fecha_actualizacion = NOW()
            WHERE id = $ticket_id
        ";
        
        if (ejecutar_consulta($query_update)) {
            // Agregar comentario del sistema
            $comentario_sistema = "Ticket asignado automáticamente a " . $tecnico_info['nombre_usuario'] . " por " . $_SESSION['nombre_usuario'] . " (Criterio: $criterio)";
            $query_comentario = "
                INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
                VALUES ($ticket_id, " . $_SESSION['usuario_id'] . ", '" . limpiar_string($comentario_sistema) . "', 1, NOW())
            ";
            ejecutar_consulta($query_comentario);
            
            $tickets_asignados++;
            
            // Enviar notificación si está habilitada
            if ($notificar) {
                enviarNotificacionAsignacionAutomatica($ticket_info, $tecnico_info);
            }
            
            // Log de la asignación
            error_log("Asignación automática: Ticket #" . $ticket_info['numero_ticket'] . " asignado a " . $tecnico_info['nombre_usuario'] . " - " . date('Y-m-d H:i:s'));
            
        } else {
            $errores[] = "Error asignando ticket #" . $ticket_info['numero_ticket'];
        }
    }
    
    // Respuesta final
    $mensaje = "Asignación automática completada: $tickets_asignados tickets asignados";
    if (!empty($errores)) {
        $mensaje .= ". Errores: " . implode(", ", $errores);
    }
    
    echo json_encode([
        'success' => true,
        'message' => $mensaje,
        'asignados' => $tickets_asignados,
        'errores' => count($errores),
        'criterio' => $criterio
    ]);
    
} catch (Exception $e) {
    error_log("Error en asignación automática: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error interno del sistema'
    ]);
}

/**
 * Asignación por carga equilibrada
 */
function asignarPorCargaEquilibrada($tickets, $tecnicos) {
    $asignaciones = array();
    $carga_tecnicos = array();
    
    // Inicializar carga de técnicos
    foreach ($tecnicos as $tecnico) {
        $carga_tecnicos[$tecnico['id']] = $tecnico['tickets_pendientes'];
    }
    
    foreach ($tickets as $ticket) {
        // Encontrar técnico con menor carga
        $tecnico_menor_carga = null;
        $menor_carga = PHP_INT_MAX;
        
        foreach ($tecnicos as $tecnico) {
            if ($carga_tecnicos[$tecnico['id']] < $menor_carga) {
                $menor_carga = $carga_tecnicos[$tecnico['id']];
                $tecnico_menor_carga = $tecnico;
            }
        }
        
        if ($tecnico_menor_carga) {
            $asignaciones[] = array(
                'ticket_id' => $ticket['id'],
                'tecnico_id' => $tecnico_menor_carga['id'],
                'ticket_info' => $ticket,
                'tecnico_info' => $tecnico_menor_carga
            );
            
            // Incrementar carga del técnico asignado
            $carga_tecnicos[$tecnico_menor_carga['id']]++;
        }
    }
    
    return $asignaciones;
}

/**
 * Asignación por prioridad
 */
function asignarPorPrioridad($tickets, $tecnicos) {
    $asignaciones = array();
    $carga_tecnicos = array();
    
    // Inicializar carga de técnicos
    foreach ($tecnicos as $tecnico) {
        $carga_tecnicos[$tecnico['id']] = $tecnico['tickets_pendientes'];
    }
    
    // Separar por prioridad
    $tickets_criticos = array_filter($tickets, function($t) { return $t['prioridad'] === 'Crítica'; });
    $tickets_altos = array_filter($tickets, function($t) { return $t['prioridad'] === 'Alta'; });
    $tickets_medios = array_filter($tickets, function($t) { return $t['prioridad'] === 'Media'; });
    $tickets_bajos = array_filter($tickets, function($t) { return $t['prioridad'] === 'Baja'; });
    
    // Ordenar técnicos por experiencia (menos carga = más eficiente)
    $tecnicos_ordenados = $tecnicos;
    usort($tecnicos_ordenados, function($a, $b) {
        return $a['tickets_pendientes'] - $b['tickets_pendientes'];
    });
    
    // Asignar tickets críticos a técnicos más eficientes
    $indice_tecnico = 0;
    foreach ($tickets_criticos as $ticket) {
        $tecnico = $tecnicos_ordenados[$indice_tecnico % count($tecnicos_ordenados)];
        $asignaciones[] = array(
            'ticket_id' => $ticket['id'],
            'tecnico_id' => $tecnico['id'],
            'ticket_info' => $ticket,
            'tecnico_info' => $tecnico
        );
        $indice_tecnico++;
    }
    
    // Asignar resto de tickets por carga equilibrada
    $tickets_restantes = array_merge($tickets_altos, $tickets_medios, $tickets_bajos);
    foreach ($tickets_restantes as $ticket) {
        // Encontrar técnico con menor carga
        $tecnico_menor_carga = null;
        $menor_carga = PHP_INT_MAX;
        
        foreach ($tecnicos as $tecnico) {
            if ($carga_tecnicos[$tecnico['id']] < $menor_carga) {
                $menor_carga = $carga_tecnicos[$tecnico['id']];
                $tecnico_menor_carga = $tecnico;
            }
        }
        
        if ($tecnico_menor_carga) {
            $asignaciones[] = array(
                'ticket_id' => $ticket['id'],
                'tecnico_id' => $tecnico_menor_carga['id'],
                'ticket_info' => $ticket,
                'tecnico_info' => $tecnico_menor_carga
            );
            
            $carga_tecnicos[$tecnico_menor_carga['id']]++;
        }
    }
    
    return $asignaciones;
}

/**
 * Asignación aleatoria
 */
function asignarAleatorio($tickets, $tecnicos) {
    $asignaciones = array();
    
    foreach ($tickets as $ticket) {
        $tecnico_aleatorio = $tecnicos[array_rand($tecnicos)];
        
        $asignaciones[] = array(
            'ticket_id' => $ticket['id'],
            'tecnico_id' => $tecnico_aleatorio['id'],
            'ticket_info' => $ticket,
            'tecnico_info' => $tecnico_aleatorio
        );
    }
    
    return $asignaciones;
}

/**
 * Enviar notificación de asignación automática
 */
function enviarNotificacionAsignacionAutomatica($ticket, $tecnico) {
    try {
        $asunto = "Ticket asignado automáticamente: " . $ticket['numero_ticket'];
        
        $mensaje = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #2563eb; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background-color: #f8fafc; }
                .ticket-info { background-color: #ffffff; padding: 15px; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; color: #64748b; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Ticket Asignado Automáticamente</h1>
                    <p>Sistema de Mesa de Ayuda</p>
                </div>
                <div class='content'>
                    <h2>Hola, " . htmlspecialchars($tecnico['nombre_usuario']) . "</h2>
                    <p>Se te ha asignado automáticamente un nuevo ticket:</p>
                    
                    <div class='ticket-info'>
                        <p><strong>Número:</strong> " . htmlspecialchars($ticket['numero_ticket']) . "</p>
                        <p><strong>Asunto:</strong> " . htmlspecialchars($ticket['asunto']) . "</p>
                        <p><strong>Cliente:</strong> " . htmlspecialchars($ticket['cliente_nombre']) . "</p>
                        <p><strong>Prioridad:</strong> " . $ticket['prioridad'] . "</p>
                        <p><strong>Departamento:</strong> " . htmlspecialchars($ticket['nombre_departamento']) . "</p>
                    </div>
                    
                    <p>Por favor, revisa el ticket en el sistema y actualiza su estado.</p>
                    
                    <p>
                        <a href='" . SITE_URL . "tecnico/dashboard.php' 
                           style='background-color: #2563eb; color: white; padding: 10px 20px; 
                                  text-decoration: none; border-radius: 5px; display: inline-block;'>
                            Ver en el Sistema
                        </a>
                    </p>
                </div>
                <div class='footer'>
                    <p>Asignación automática - " . date('d/m/Y H:i') . "</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Mesa de Ayuda <' . ADMIN_EMAIL . '>' . "\r\n";
        
        return mail($tecnico['correo_usuario'], $asunto, $mensaje, $headers);
        
    } catch (Exception $e) {
        error_log("Error enviando notificación automática: " . $e->getMessage());
        return false;
    }
}
?>