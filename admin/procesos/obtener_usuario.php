<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener ID del usuario
$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

header('Content-Type: application/json');

if ($usuario_id <= 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'ID de usuario inválido'
    ]);
    exit();
}

try {
    // Obtener información del usuario
    $usuario = obtener_registro("
        SELECT u.*, r.nombre_rol,
               COUNT(t1.id) as tickets_como_cliente,
               COUNT(t2.id) as tickets_como_tecnico,
               COUNT(CASE WHEN t1.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes_cliente,
               COUNT(CASE WHEN t2.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes_tecnico
        FROM usuarios u 
        INNER JOIN roles r ON u.rol_id = r.id 
        LEFT JOIN tickets t1 ON u.id = t1.usuario_id
        LEFT JOIN tickets t2 ON u.id = t2.tecnico_asignado_id
        WHERE u.id = $usuario_id
        GROUP BY u.id
    ");
    
    if (!$usuario) {
        echo json_encode([
            'success' => false, 
            'message' => 'Usuario no encontrado'
        ]);
        exit();
    }
    
    // Obtener tickets recientes del usuario
    $tickets_recientes = obtener_registros("
        SELECT t.numero_ticket, t.asunto, t.estado, t.prioridad, t.fecha_creacion,
               d.nombre_departamento,
               CASE 
                   WHEN t.usuario_id = $usuario_id THEN 'Cliente'
                   WHEN t.tecnico_asignado_id = $usuario_id THEN 'Técnico'
               END as tipo_participacion
        FROM tickets t
        INNER JOIN departamentos d ON t.departamento_id = d.id
        WHERE t.usuario_id = $usuario_id OR t.tecnico_asignado_id = $usuario_id
        ORDER BY t.fecha_creacion DESC
        LIMIT 5
    ");
    
    // Generar HTML para el modal
    $html = '
    <div class="user-detail-container">
        <div class="user-header">
            <div class="user-avatar-detail">
                ' . strtoupper(substr($usuario['nombre_usuario'], 0, 1)) . '
            </div>
            <div class="user-basic-info">
                <h2>' . htmlspecialchars($usuario['nombre_usuario']) . '</h2>
                <span class="badge badge-' . strtolower($usuario['nombre_rol']) . '">' . $usuario['nombre_rol'] . '</span>
                <span class="status-badge ' . ($usuario['activo'] ? 'status-active' : 'status-inactive') . '">
                    ' . ($usuario['activo'] ? 'Activo' : 'Inactivo') . '
                </span>
            </div>
        </div>
        
        <div class="user-details-grid">
            <div class="detail-section">
                <h3>Información Personal</h3>
                <div class="detail-item">
                    <label>ID:</label>
                    <span>' . $usuario['id'] . '</span>
                </div>
                <div class="detail-item">
                    <label>Correo:</label>
                    <span>' . htmlspecialchars($usuario['correo_usuario']) . '</span>
                </div>
                <div class="detail-item">
                    <label>Celular:</label>
                    <span>' . htmlspecialchars($usuario['celular_usuario']) . '</span>
                </div>
                <div class="detail-item">
                    <label>Fecha de Registro:</label>
                    <span>' . formatear_fecha($usuario['fecha_registro']) . '</span>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Estadísticas de Tickets</h3>
                <div class="stats-grid">
                    <div class="stat-box">
                        <span class="stat-number">' . $usuario['tickets_como_cliente'] . '</span>
                        <span class="stat-label">Como Cliente</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-number">' . $usuario['tickets_como_tecnico'] . '</span>
                        <span class="stat-label">Como Técnico</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-number">' . ($usuario['tickets_pendientes_cliente'] + $usuario['tickets_pendientes_tecnico']) . '</span>
                        <span class="stat-label">Pendientes</span>
                    </div>
                </div>
            </div>
        </div>';
        
    if (!empty($tickets_recientes)) {
        $html .= '
        <div class="tickets-section">
            <h3>Tickets Recientes</h3>
            <div class="tickets-list">';
        
        foreach ($tickets_recientes as $ticket) {
            $html .= '
                <div class="ticket-item-detail">
                    <div class="ticket-info">
                        <span class="ticket-number">' . htmlspecialchars($ticket['numero_ticket']) . '</span>
                        <span class="ticket-subject">' . htmlspecialchars($ticket['asunto']) . '</span>
                        <small>' . htmlspecialchars($ticket['nombre_departamento']) . '</small>
                    </div>
                    <div class="ticket-badges">
                        <span class="badge badge-' . strtolower($ticket['tipo_participacion']) . '">' . $ticket['tipo_participacion'] . '</span>
                        <span class="badge badge-estado-' . strtolower(str_replace(' ', '-', $ticket['estado'])) . '">' . $ticket['estado'] . '</span>
                        <span class="badge badge-prioridad-' . strtolower($ticket['prioridad']) . '">' . $ticket['prioridad'] . '</span>
                    </div>
                    <small class="ticket-date">' . tiempo_transcurrido($ticket['fecha_creacion']) . '</small>
                </div>';
        }
        
        $html .= '
            </div>
        </div>';
    }
    
    $html .= '</div>
    
    <style>
        .user-detail-container {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .user-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .user-avatar-detail {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 2rem;
        }
        
        .user-basic-info h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .user-basic-info .badge {
            margin-right: 10px;
        }
        
        .user-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .detail-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-item label {
            font-weight: 600;
            color: #7f8c8d;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        
        .stat-box {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.8rem;
        }
        
        .tickets-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .ticket-item-detail {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .ticket-info {
            flex: 1;
        }
        
        .ticket-number {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.9rem;
        }
        
        .ticket-subject {
            display: block;
            color: #2c3e50;
            margin: 3px 0;
        }
        
        .ticket-badges {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .ticket-date {
            color: #7f8c8d;
            font-size: 0.8rem;
        }
        
        .badge-cliente {
            background: #f39c12;
            color: white;
        }
        
        .badge-técnico {
            background: #27ae60;
            color: white;
        }
    </style>';
    
    echo json_encode([
        'success' => true,
        'usuario' => $usuario,
        'html' => $html
    ]);
    
} catch (Exception $e) {
    error_log("Error obteniendo usuario: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error interno del sistema'
    ]);
}
?>