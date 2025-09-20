<?php
$titulo_pagina = "Asignar Tickets";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard', 'url' => 'dashboard.php'),
    array('texto' => 'Asignar Tickets')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener tickets sin asignar usando MySQLi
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

// Obtener técnicos disponibles con su carga de trabajo
$tecnicos = obtener_registros("
    SELECT u.*, 
           COUNT(t.id) as tickets_asignados,
           COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes
    FROM usuarios u 
    LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id
    WHERE u.rol_id = 3 AND u.activo = 1
    GROUP BY u.id
    ORDER BY tickets_pendientes ASC, tickets_asignados ASC
");

// Obtener departamentos para filtros
$departamentos = obtener_registros("SELECT * FROM departamentos WHERE activo = 1 ORDER BY nombre_departamento");

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?> - Mesa de Trabajo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .assign-tickets-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header-content h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-content p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        /* Estadísticas de Asignación */
        .assignment-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 3rem;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }

        .stat-content h3 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-content p {
            font-size: 1.1rem;
            color: #7f8c8d;
            font-weight: 600;
        }

        /* Layout de Asignación */
        .assignment-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            overflow: hidden;
        }

        .panel-header {
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-header h2 {
            color: #2c3e50;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .panel-filters {
            display: flex;
            gap: 10px;
        }

        .panel-filters select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        /* Lista de Tickets */
        .tickets-list {
            padding: 20px 30px;
            max-height: 600px;
            overflow-y: auto;
        }

        .ticket-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
            cursor: grab;
            transition: all 0.3s ease;
            position: relative;
        }

        .ticket-item:hover {
            background: #e3f2fd;
            transform: translateX(5px);
        }

        .ticket-item.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
        }

        .ticket-priority {
            position: absolute;
            top: 15px;
            right: 15px;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-prioridad-crítica {
            background: #721c24;
            color: white;
        }

        .badge-prioridad-alta {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-prioridad-media {
            background: #fff3cd;
            color: #856404;
        }

        .badge-prioridad-baja {
            background: #d4edda;
            color: #155724;
        }

        .ticket-content {
            margin-right: 80px;
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .ticket-number {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .ticket-time {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .ticket-subject {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1rem;
            font-weight: 600;
        }

        .ticket-details {
            margin-bottom: 10px;
        }

        .detail-item {
            display: flex;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
            width: 100px;
        }

        .detail-value {
            color: #2c3e50;
        }

        .ticket-description {
            color: #7f8c8d;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .ticket-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .btn-info {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        /* Grid de Técnicos */
        .technicians-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            padding: 20px 30px;
            max-height: 600px;
            overflow-y: auto;
        }

        .technician-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            min-height: 200px;
        }

        .technician-card:hover {
            background: #e3f2fd;
            transform: translateY(-5px);
        }

        .technician-card.drag-over {
            background: #c8e6c9;
            border: 2px dashed #4caf50;
        }

        .tech-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .tech-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .tech-info h3 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .tech-info small {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .workload-indicator {
            position: absolute;
            top: 0;
            right: 0;
        }

        .workload-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .workload-dot.green { background: #27ae60; }
        .workload-dot.yellow { background: #f39c12; }
        .workload-dot.red { background: #e74c3c; }

        .tech-stats {
            display: flex;
            justify-content: space-around;
            margin: 15px 0;
        }

        .stat {
            text-align: center;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-number.pending {
            color: #f39c12;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .tech-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .drop-zone {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(76, 175, 80, 0.9);
            border-radius: 10px;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .drop-message {
            text-align: center;
        }

        .drop-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #bdc3c7;
        }

        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .empty-state p {
            margin-bottom: 5px;
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 0;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            color: #2c3e50;
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #95a5a6;
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .assignment-layout {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .assignment-stats {
                grid-template-columns: 1fr;
            }

            .technicians-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="assign-tickets-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1>Asignar Tickets</h1>
                <p>Asigna tickets pendientes a los técnicos disponibles</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="asignarAutomaticamente()" id="btnAsignarAuto">
                    <i class="fas fa-robot"></i>
                    Asignación Automática
                </button>
                <a href="ver_todos_tickets.php" class="btn btn-secondary">
                    <i class="fas fa-list"></i>
                    Ver Todos los Tickets
                </a>
            </div>
        </div>

        <!-- Estadísticas de Asignación -->
        <div class="assignment-stats">
            <div class="stat-card total-unassigned">
                <div class="stat-icon">📋</div>
                <div class="stat-content">
                    <h3><?php echo count($tickets_sin_asignar); ?></h3>
                    <p>Tickets Sin Asignar</p>
                </div>
            </div>
            
            <div class="stat-card available-technicians">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <h3><?php echo count($tecnicos); ?></h3>
                    <p>Técnicos Disponibles</p>
                </div>
            </div>
            
            <div class="stat-card critical-tickets">
                <div class="stat-icon">🚨</div>
                <div class="stat-content">
                    <h3><?php echo count(array_filter($tickets_sin_asignar, function($t) { return $t['prioridad'] === 'Crítica'; })); ?></h3>
                    <p>Tickets Críticos</p>
                </div>
            </div>
            
            <div class="stat-card avg-workload">
                <div class="stat-icon">⚖️</div>
                <div class="stat-content">
                    <h3><?php echo count($tecnicos) > 0 ? round(array_sum(array_column($tecnicos, 'tickets_pendientes')) / count($tecnicos), 1) : 0; ?></h3>
                    <p>Carga Promedio</p>
                </div>
            </div>
        </div>

        <div class="assignment-layout">
            <!-- Panel de Tickets Sin Asignar -->
            <div class="unassigned-panel panel">
                <div class="panel-header">
                    <h2>Tickets Sin Asignar (<?php echo count($tickets_sin_asignar); ?>)</h2>
                    <div class="panel-filters">
                        <select id="filtrarPorPrioridad" onchange="filtrarTickets()">
                            <option value="">Todas las prioridades</option>
                            <option value="Crítica">Crítica</option>
                            <option value="Alta">Alta</option>
                            <option value="Media">Media</option>
                            <option value="Baja">Baja</option>
                        </select>
                        <select id="filtrarPorDepartamento" onchange="filtrarTickets()">
                            <option value="">Todos los departamentos</option>
                            <?php foreach ($departamentos as $depto): ?>
                                <option value="<?php echo $depto['id']; ?>"><?php echo htmlspecialchars($depto['nombre_departamento']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="tickets-list" id="ticketsList">
                    <?php if (empty($tickets_sin_asignar)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">🎯</div>
                            <h3>¡Excelente!</h3>
                            <p>No hay tickets sin asignar</p>
                            <small>Todos los tickets han sido asignados a técnicos</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tickets_sin_asignar as $ticket): ?>
                            <div class="ticket-item" 
                                 data-ticket-id="<?php echo $ticket['id']; ?>"
                                 data-prioridad="<?php echo $ticket['prioridad']; ?>"
                                 data-departamento="<?php echo $ticket['departamento_id']; ?>"
                                 draggable="true"
                                 ondragstart="dragStart(event)">
                                
                                <div class="ticket-priority">
                                    <span class="badge badge-prioridad-<?php echo strtolower($ticket['prioridad']); ?>">
                                        <?php echo $ticket['prioridad']; ?>
                                    </span>
                                </div>
                                
                                <div class="ticket-content">
                                    <div class="ticket-header">
                                        <span class="ticket-number"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></span>
                                        <span class="ticket-time"><?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?></span>
                                    </div>
                                    
                                    <h4 class="ticket-subject"><?php echo htmlspecialchars($ticket['asunto']); ?></h4>
                                    
                                    <div class="ticket-details">
                                        <div class="detail-item">
                                            <span class="detail-label">Cliente:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($ticket['cliente_nombre']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Departamento:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($ticket['nombre_departamento']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <p class="ticket-description">
                                        <?php echo htmlspecialchars(substr($ticket['descripcion'], 0, 100)) . (strlen($ticket['descripcion']) > 100 ? '...' : ''); ?>
                                    </p>
                                </div>
                                
                                <div class="ticket-actions">
                                    <button class="btn btn-sm btn-info" onclick="verDetalleTicket(<?php echo $ticket['id']; ?>)" title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary" onclick="abrirAsignarTecnico(<?php echo $ticket['id']; ?>)" title="Asignar manualmente">
                                        <i class="fas fa-user"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel de Técnicos -->
            <div class="technicians-panel panel">
                <div class="panel-header">
                    <h2>Técnicos Disponibles (<?php echo count($tecnicos); ?>)</h2>
                    <div class="panel-actions">
                        <button class="btn btn-sm btn-secondary" onclick="actualizarCargaTecnicos()">
                            <i class="fas fa-sync"></i> Actualizar
                        </button>
                    </div>
                </div>
                
                <div class="technicians-grid">
                    <?php if (empty($tecnicos)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">👥</div>
                            <h3>No hay técnicos disponibles</h3>
                            <p>Crea técnicos para poder asignar tickets</p>
                            <a href="crear_tecnico.php" class="btn btn-primary">Crear Técnico</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tecnicos as $tecnico): ?>
                            <div class="technician-card" 
                                 data-tecnico-id="<?php echo $tecnico['id']; ?>"
                                 ondrop="drop(event)" 
                                 ondragover="allowDrop(event)"
                                 ondragenter="dragEnter(event)"
                                 ondragleave="dragLeave(event)">
                                
                                <div class="tech-header">
                                    <div class="tech-avatar">
                                        <?php echo strtoupper(substr($tecnico['nombre_usuario'], 0, 1)); ?>
                                    </div>
                                    <div class="tech-info">
                                        <h3><?php echo htmlspecialchars($tecnico['nombre_usuario']); ?></h3>
                                        <small><?php echo htmlspecialchars($tecnico['correo_usuario']); ?></small>
                                    </div>
                                    <div class="workload-indicator">
                                        <?php
                                        $carga = $tecnico['tickets_pendientes'];
                                        $color = $carga <= 2 ? 'green' : ($carga <= 5 ? 'yellow' : 'red');
                                        ?>
                                        <div class="workload-dot <?php echo $color; ?>" title="Carga: <?php echo $carga; ?> tickets"></div>
                                    </div>
                                </div>
                                
                                <div class="tech-stats">
                                    <div class="stat">
                                        <span class="stat-number"><?php echo $tecnico['tickets_asignados']; ?></span>
                                        <span class="stat-label">Total</span>
                                    </div>
                                    <div class="stat">
                                        <span class="stat-number pending"><?php echo $tecnico['tickets_pendientes']; ?></span>
                                        <span class="stat-label">Pendientes</span>
                                    </div>
                                </div>
                                
                                <div class="tech-actions">
                                    <button class="btn btn-sm btn-info" onclick="verPerfilTecnico(<?php echo $tecnico['id']; ?>)" title="Ver perfil">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary" onclick="asignarManualmente(<?php echo $tecnico['id']; ?>)" title="Asignar ticket">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                
                                <div class="drop-zone" style="display: none;">
                                    <div class="drop-message">
                                        <div class="drop-icon">📥</div>
                                        <div class="drop-text">Soltar aquí para asignar</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para asignación manual -->
    <div class="modal-overlay" id="modalAsignarManual">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Asignar Ticket Manualmente</h3>
                <button class="modal-close" onclick="closeModal('modalAsignarManual')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formAsignarManual" action="procesos/asignar_ticket.php" method="POST">
                    <input type="hidden" id="ticketIdManual" name="ticket_id" value="">
                    
                    <div class="form-group">
                        <label for="tecnicoManual">Seleccionar Técnico:</label>
                        <select id="tecnicoManual" name="tecnico_id" class="form-control" required>
                            <option value="">Seleccione un técnico...</option>
                            <?php foreach ($tecnicos as $tecnico): ?>
                                <option value="<?php echo $tecnico['id']; ?>">
                                    <?php echo htmlspecialchars($tecnico['nombre_usuario']); ?> 
                                    (<?php echo $tecnico['tickets_pendientes']; ?> pendientes)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="comentarioManual">Comentario (opcional):</label>
                        <textarea id="comentarioManual" name="comentario" class="form-control" rows="3" 
                                  placeholder="Motivo de la asignación..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="notificar" value="1" checked>
                            Notificar al técnico por correo
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('modalAsignarManual')">Cancelar</button>
                <button class="btn btn-primary" onclick="submitAsignacionManual()">Asignar Ticket</button>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let draggedTicketId = null;

        // Drag and Drop
        function dragStart(event) {
            draggedTicketId = event.target.dataset.ticketId;
            event.target.classList.add('dragging');
        }

        function allowDrop(event) {
            event.preventDefault();
        }

        function dragEnter(event) {
            event.preventDefault();
            const card = event.currentTarget;
            card.classList.add('drag-over');
            card.querySelector('.drop-zone').style.display = 'flex';
        }

        function dragLeave(event) {
            const card = event.currentTarget;
            if (!card.contains(event.relatedTarget)) {
                card.classList.remove('drag-over');
                card.querySelector('.drop-zone').style.display = 'none';
            }
        }

        function drop(event) {
            event.preventDefault();
            const card = event.currentTarget;
            const tecnicoId = card.dataset.tecnicoId;
            
            card.classList.remove('drag-over');
            card.querySelector('.drop-zone').style.display = 'none';
            
            if (draggedTicketId && tecnicoId) {
                asignarTicketATecnico(draggedTicketId, tecnicoId);
            }
            
            // Limpiar estado
            document.querySelectorAll('.ticket-item').forEach(item => {
                item.classList.remove('dragging');
            });
            draggedTicketId = null;
        }

        // Asignar ticket a técnico
        function asignarTicketATecnico(ticketId, tecnicoId) {
            if (confirm('¿Asignar este ticket al técnico seleccionado?')) {
                mostrarProgreso('Asignando ticket...', 0);
                
                fetch('procesos/asignar_ticket.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `ticket_id=${ticketId}&tecnico_id=${tecnicoId}&ajax=1`
                })
                .then(response => response.json())
                .then(data => {
                    actualizarProgreso(100);
                    
                    setTimeout(() => {
                        ocultarProgreso();
                        
                        if (data.success) {
                            showAlert('Ticket asignado correctamente', 'success');
                            
                            // Remover ticket de la lista
                            const ticketElement = document.querySelector(`[data-ticket-id="${ticketId}"]`);
                            if (ticketElement) {
                                ticketElement.remove();
                            }
                            
                            // Actualizar estadísticas
                            actualizarEstadisticas();
                        } else {
                            showAlert(data.message || 'Error al asignar ticket', 'error');
                        }
                    }, 500);
                })
                .catch(error => {
                    ocultarProgreso();
                    console.error('Error:', error);
                    showAlert('Error al asignar ticket', 'error');
                });
            }
        }

        // Asignación manual
        function abrirAsignarTecnico(ticketId) {
            document.getElementById('ticketIdManual').value = ticketId;
            openModal('modalAsignarManual');
        }

        function submitAsignacionManual() {
            const form = document.getElementById('formAsignarManual');
            const tecnico = document.getElementById('tecnicoManual').value;
            
            if (!tecnico) {
                showAlert('Debe seleccionar un técnico', 'error');
                return;
            }
            
            form.submit();
        }

        // Asignación automática
        function asignarAutomaticamente() {
            if (confirm('¿Ejecutar la asignación automática? Esta acción no se puede deshacer.')) {
                mostrarProgreso('Ejecutando asignación automática...', 0);
                
                fetch('procesos/asignacion_automatica.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'criterio=carga_equilibrada&notificar=1'
                })
                .then(response => response.json())
                .then(data => {
                    actualizarProgreso(100);
                    
                    setTimeout(() => {
                        ocultarProgreso();
                        
                        if (data.success) {
                            showAlert(`${data.asignados} tickets asignados correctamente`, 'success');
                            setTimeout(() => location.reload(), 2000);
                        } else {
                            showAlert(data.message || 'Error en la asignación automática', 'error');
                        }
                    }, 500);
                })
                .catch(error => {
                    ocultarProgreso();
                    console.error('Error:', error);
                    showAlert('Error en la asignación automática', 'error');
                });
            }
        }

        // Filtros
        function filtrarTickets() {
            const prioridad = document.getElementById('filtrarPorPrioridad').value;
            const departamento = document.getElementById('filtrarPorDepartamento').value;
            
            document.querySelectorAll('.ticket-item').forEach(ticket => {
                let mostrar = true;
                
                if (prioridad && ticket.dataset.prioridad !== prioridad) {
                    mostrar = false;
                }
                
                if (departamento && ticket.dataset.departamento !== departamento) {
                    mostrar = false;
                }
                
                ticket.style.display = mostrar ? 'block' : 'none';
            });
        }

        // Funciones auxiliares
        function verDetalleTicket(ticketId) {
            window.open(`../cliente/detalle_ticket.php?id=${ticketId}`, '_blank');
        }

        function verPerfilTecnico(tecnicoId) {
            window.open(`gestionar_usuarios.php?ver=${tecnicoId}`, '_blank');
        }

        function asignarManualmente(tecnicoId) {
            showAlert('Arrastra un ticket al técnico o usa el botón de asignación manual', 'info');
        }

        function actualizarCargaTecnicos() {
            location.reload();
        }

        function actualizarEstadisticas() {
            // Actualizar contadores en tiempo real
            fetch('procesos/obtener_estadisticas_asignacion.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelector('.total-unassigned h3').textContent = data.sin_asignar;
                        document.querySelector('.critical-tickets h3').textContent = data.criticos;
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Función para mostrar alertas
        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 2000;
                max-width: 400px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            
            switch(type) {
                case 'success':
                    alertDiv.style.background = 'linear-gradient(135deg, #27ae60, #2ecc71)';
                    break;
                case 'error':
                    alertDiv.style.background = 'linear-gradient(135deg, #e74c3c, #c0392b)';
                    break;
                case 'warning':
                    alertDiv.style.background = 'linear-gradient(135deg, #f39c12, #e67e22)';
                    break;
                default:
                    alertDiv.style.background = 'linear-gradient(135deg, #3498db, #2980b9)';
            }
            
            alertDiv.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span>${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
            `;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        // Función para abrir modales
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        // Función para cerrar modales
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Función para mostrar progreso
        function mostrarProgreso(mensaje, porcentaje) {
            let progressDiv = document.getElementById('progressIndicator');
            if (!progressDiv) {
                progressDiv = document.createElement('div');
                progressDiv.id = 'progressIndicator';
                progressDiv.style.cssText = `
                    position: fixed;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    background: rgba(255, 255, 255, 0.95);
                    padding: 30px;
                    border-radius: 15px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
                    z-index: 3000;
                    text-align: center;
                    min-width: 300px;
                `;
                document.body.appendChild(progressDiv);
            }
            
            progressDiv.innerHTML = `
                <div style="margin-bottom: 20px; color: #2c3e50; font-weight: 600;">${mensaje}</div>
                <div style="background: #ecf0f1; border-radius: 10px; overflow: hidden; height: 8px;">
                    <div style="background: linear-gradient(90deg, #3498db, #2980b9); height: 100%; width: ${porcentaje}%; transition: width 0.3s ease;"></div>
                </div>
                <div style="margin-top: 10px; color: #7f8c8d; font-size: 14px;">${porcentaje}%</div>
            `;
        }

        // Función para actualizar progreso
        function actualizarProgreso(porcentaje) {
            const progressDiv = document.getElementById('progressIndicator');
            if (progressDiv) {
                const progressBar = progressDiv.querySelector('div > div > div');
                const progressText = progressDiv.querySelector('div:last-child');
                if (progressBar) progressBar.style.width = porcentaje + '%';
                if (progressText) progressText.textContent = porcentaje + '%';
            }
        }

        // Función para ocultar progreso
        function ocultarProgreso() {
            const progressDiv = document.getElementById('progressIndicator');
            if (progressDiv) {
                progressDiv.remove();
            }
        }

        // Actualizar cada 30 segundos
        setInterval(actualizarEstadisticas, 30000);

        console.log('Asignar Tickets cargado correctamente');
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>