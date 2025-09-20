<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

header('Content-Type: application/json');

try {
    // Obtener estadísticas de asignación
    $estadisticas = array();
    
    // Tickets sin asignar
    $sin_asignar = contar_registros('tickets', 'tecnico_asignado_id IS NULL AND estado != "Cerrado"');
    
    // Tickets críticos sin asignar
    $criticos_sin_asignar = contar_registros('tickets', 'tecnico_asignado_id IS NULL AND estado != "Cerrado" AND prioridad = "Crítica"');
    
    // Técnicos disponibles
    $tecnicos_disponibles = contar_registros('usuarios', 'rol_id = 3 AND activo = 1');
    
    // Carga promedio de técnicos
    $carga_promedio = 0;
    if ($tecnicos_disponibles > 0) {
        $resultado_carga = obtener_registro("
            SELECT AVG(tickets_pendientes) as promedio
            FROM (
                SELECT COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes
                FROM usuarios u 
                LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id
                WHERE u.rol_id = 3 AND u.activo = 1
                GROUP BY u.id
            ) as cargas
        ");
        $carga_promedio = $resultado_carga ? round($resultado_carga['promedio'], 1) : 0;
    }
    
    // Tickets asignados hoy
    $asignados_hoy = contar_registros('tickets', 'tecnico_asignado_id IS NOT NULL AND DATE(fecha_actualizacion) = CURDATE()');
    
    // Distribución por prioridad (tickets sin asignar)
    $por_prioridad = obtener_registros("
        SELECT prioridad, COUNT(*) as cantidad
        FROM tickets 
        WHERE tecnico_asignado_id IS NULL AND estado != 'Cerrado'
        GROUP BY prioridad
        ORDER BY FIELD(prioridad, 'Crítica', 'Alta', 'Media', 'Baja')
    ");
    
    // Distribución por departamento (tickets sin asignar)
    $por_departamento = obtener_registros("
        SELECT d.nombre_departamento, COUNT(t.id) as cantidad
        FROM departamentos d
        LEFT JOIN tickets t ON d.id = t.departamento_id 
            AND t.tecnico_asignado_id IS NULL 
            AND t.estado != 'Cerrado'
        WHERE d.activo = 1
        GROUP BY d.id, d.nombre_departamento
        HAVING cantidad > 0
        ORDER BY cantidad DESC
    ");
    
    // Estado de técnicos (carga de trabajo)
    $estado_tecnicos = obtener_registros("
        SELECT u.nombre_usuario,
               COUNT(t.id) as tickets_asignados,
               COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes,
               CASE 
                   WHEN COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) <= 2 THEN 'disponible'
                   WHEN COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) <= 5 THEN 'ocupado'
                   ELSE 'sobrecargado'
               END as estado_carga
        FROM usuarios u
        LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id
        WHERE u.rol_id = 3 AND u.activo = 1
        GROUP BY u.id, u.nombre_usuario
        ORDER BY tickets_pendientes ASC
    ");
    
    // Tickets antiguos sin asignar (más de 24 horas)
    $tickets_antiguos = contar_registros('tickets', 'tecnico_asignado_id IS NULL AND estado != "Cerrado" AND fecha_creacion < DATE_SUB(NOW(), INTERVAL 24 HOUR)');
    
    // Eficiencia de asignación (tickets asignados vs creados en las últimas 24h)
    $tickets_creados_24h = contar_registros('tickets', 'fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)');
    $tickets_asignados_24h = contar_registros('tickets', 'tecnico_asignado_id IS NOT NULL AND fecha_actualizacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)');
    
    $eficiencia_asignacion = 0;
    if ($tickets_creados_24h > 0) {
        $eficiencia_asignacion = round(($tickets_asignados_24h / $tickets_creados_24h) * 100, 1);
    }
    
    // Preparar respuesta
    $estadisticas = array(
        'sin_asignar' => $sin_asignar,
        'criticos' => $criticos_sin_asignar,
        'tecnicos_disponibles' => $tecnicos_disponibles,
        'carga_promedio' => $carga_promedio,
        'asignados_hoy' => $asignados_hoy,
        'tickets_antiguos' => $tickets_antiguos,
        'eficiencia_asignacion' => $eficiencia_asignacion,
        'por_prioridad' => $por_prioridad,
        'por_departamento' => $por_departamento,
        'estado_tecnicos' => $estado_tecnicos,
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    echo json_encode([
        'success' => true,
        'data' => $estadisticas
    ]);
    
} catch (Exception $e) {
    error_log("Error obteniendo estadísticas de asignación: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del sistema'
    ]);
}
?>