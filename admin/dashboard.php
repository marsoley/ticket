<?php
$titulo_pagina = "Dashboard Administrativo";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener estadísticas usando MySQLi
$stats = obtener_estadisticas_admin();

// Obtener tickets recientes
$tickets_recientes = obtener_registros("
    SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre, 
           ut.nombre_usuario as tecnico_nombre
    FROM tickets t 
    INNER JOIN departamentos d ON t.departamento_id = d.id 
    INNER JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN usuarios ut ON t.tecnico_asignado_id = ut.id
    ORDER BY t.fecha_creacion DESC 
    LIMIT 5
");

// Obtener usuarios recientes
$usuarios_recientes = obtener_registros("
    SELECT u.*, r.nombre_rol 
    FROM usuarios u 
    INNER JOIN roles r ON u.rol_id = r.id 
    WHERE u.activo = 1 
    ORDER BY u.fecha_registro DESC 
    LIMIT 5
");

// Obtener tickets sin asignar
$tickets_sin_asignar = obtener_registros("
    SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre
    FROM tickets t 
    INNER JOIN departamentos d ON t.departamento_id = d.id 
    INNER JOIN usuarios u ON t.usuario_id = u.id
    WHERE t.tecnico_asignado_id IS NULL AND t.estado != 'Cerrado'
    ORDER BY t.prioridad DESC, t.fecha_creacion ASC
");

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?> - Mesa de Trabajo</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header del Dashboard */
        .dashboard-header {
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

        .dashboard-title h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .dashboard-title p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .dashboard-actions {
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
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #1f4e79);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #7f8c8d, #6c7b7d);
            transform: translateY(-2px);
        }

        /* Tarjetas de Estadísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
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
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2980b9);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(31, 38, 135, 0.5);
        }

        .stat-card.stat-users::before { background: linear-gradient(90deg, #3498db, #2980b9); }
        .stat-card.stat-tickets::before { background: linear-gradient(90deg, #e74c3c, #c0392b); }
        .stat-card.stat-open::before { background: linear-gradient(90deg, #f39c12, #e67e22); }
        .stat-card.stat-progress::before { background: linear-gradient(90deg, #9b59b6, #8e44ad); }
        .stat-card.stat-resolved::before { background: linear-gradient(90deg, #27ae60, #2ecc71); }
        .stat-card.stat-unassigned::before { background: linear-gradient(90deg, #e67e22, #d35400); }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 20px;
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
            margin-bottom: 5px;
        }

        .stat-content small {
            color: #95a5a6;
            font-size: 0.9rem;
        }

        .stat-action {
            margin-left: auto;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 12px;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #3498db;
            color: #3498db;
        }

        .btn-outline:hover {
            background: #3498db;
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }

        .btn-error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        /* Contenido Principal */
        .dashboard-content {
            display: grid;
            gap: 30px;
        }

        .dashboard-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .dashboard-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            overflow: hidden;
        }

        .section-header {
            padding: 25px 30px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
            margin-bottom: 0;
        }

        .section-header h2 {
            color: #2c3e50;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .section-content {
            padding: 20px 30px 30px;
        }

        /* Tickets List */
        .tickets-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .ticket-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
        }

        .ticket-item:hover {
            background: #e3f2fd;
            transform: translateX(5px);
        }

        .ticket-item.estado-en-progreso {
            border-left-color: #f39c12;
        }

        .ticket-item.estado-resuelto {
            border-left-color: #27ae60;
        }

        .ticket-item.estado-cerrado {
            border-left-color: #95a5a6;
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

        .ticket-date {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .ticket-body h4 {
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 1rem;
        }

        .ticket-client {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .ticket-department {
            color: #95a5a6;
            font-size: 0.8rem;
            margin-bottom: 10px;
        }

        .ticket-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-estado-abierto {
            background: #fff3cd;
            color: #856404;
        }

        .badge-estado-en-progreso {
            background: #d4edda;
            color: #155724;
        }

        .badge-estado-resuelto {
            background: #d1ecf1;
            color: #0c5460;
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

        .badge-prioridad-crítica {
            background: #721c24;
            color: white;
        }

        /* Users List */
        .users-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .user-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .user-item:hover {
            background: #e3f2fd;
        }

        .user-avatar {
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

        .user-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .user-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .user-info small {
            color: #95a5a6;
            font-size: 0.8rem;
        }

        .user-role {
            margin-left: auto;
        }

        .badge-administrador {
            background: #3498db;
            color: white;
        }

        .badge-técnico {
            background: #27ae60;
            color: white;
        }

        .badge-cliente {
            background: #f39c12;
            color: white;
        }

        /* Acciones Rápidas */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .quick-action-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            text-align: center;
        }

        .quick-action-card:hover {
            background: #e3f2fd;
            transform: translateY(-5px);
        }

        .action-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #3498db;
        }

        .quick-action-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .quick-action-card p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .empty-state small {
            font-size: 0.9rem;
            color: #95a5a6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .dashboard-row {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                flex-direction: column;
                text-align: center;
            }

            .dashboard-actions {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .dashboard-container {
                padding: 10px;
            }

            .dashboard-header {
                padding: 20px;
            }

            .stat-card {
                padding: 20px;
            }

            .section-content {
                padding: 15px 20px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header del Dashboard -->
        <div class="dashboard-header">
            <div class="dashboard-title">
                <h1>Dashboard Administrativo</h1>
                <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></p>
            </div>
            <div class="dashboard-actions">
                <a href="crear_tecnico.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Crear Técnico
                </a>
                <a href="ver_todos_tickets.php" class="btn btn-secondary">
                    <i class="fas fa-ticket-alt"></i>
                    Ver Todos los Tickets
                </a>
            </div>
        </div>

        <!-- Tarjetas de Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card stat-users">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_usuarios']; ?></h3>
                    <p>Total Usuarios</p>
                    <small><?php echo $stats['total_clientes']; ?> clientes, <?php echo $stats['total_tecnicos']; ?> técnicos</small>
                </div>
                <div class="stat-action">
                    <a href="gestionar_usuarios.php" class="btn btn-sm btn-outline">Ver todos</a>
                </div>
            </div>

            <div class="stat-card stat-tickets">
                <div class="stat-icon">🎫</div>
                <div class="stat-content">
                    <h3><?php echo $stats['total_tickets']; ?></h3>
                    <p>Total Tickets</p>
                    <small><?php echo $stats['tickets_abiertos'] + $stats['tickets_en_progreso']; ?> pendientes</small>
                </div>
                <div class="stat-action">
                    <a href="ver_todos_tickets.php" class="btn btn-sm btn-outline">Ver todos</a>
                </div>
            </div>

            <div class="stat-card stat-open">
                <div class="stat-icon">📂</div>
                <div class="stat-content">
                    <h3><?php echo $stats['tickets_abiertos']; ?></h3>
                    <p>Tickets Abiertos</p>
                    <small>Nuevos por atender</small>
                </div>
                <div class="stat-action">
                    <a href="ver_todos_tickets.php?estado=Abierto" class="btn btn-sm btn-warning">Ver</a>
                </div>
            </div>

            <div class="stat-card stat-progress">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <h3><?php echo $stats['tickets_en_progreso']; ?></h3>
                    <p>En Progreso</p>
                    <small>Siendo atendidos</small>
                </div>
                <div class="stat-action">
                    <a href="ver_todos_tickets.php?estado=En Progreso" class="btn btn-sm btn-info">Ver</a>
                </div>
            </div>

            <div class="stat-card stat-resolved">
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <h3><?php echo $stats['tickets_resueltos']; ?></h3>
                    <p>Resueltos</p>
                    <small>Completados</small>
                </div>
                <div class="stat-action">
                    <a href="ver_todos_tickets.php?estado=Resuelto" class="btn btn-sm btn-success">Ver</a>
                </div>
            </div>

            <div class="stat-card stat-unassigned">
                <div class="stat-icon">❗</div>
                <div class="stat-content">
                    <h3><?php echo count($tickets_sin_asignar); ?></h3>
                    <p>Sin Asignar</p>
                    <small>Requieren atención</small>
                </div>
                <div class="stat-action">
                    <a href="asignar_tickets.php" class="btn btn-sm btn-error">Asignar</a>
                </div>
            </div>
        </div>

        <!-- Contenido Principal -->
        <div class="dashboard-content">
            <div class="dashboard-row">
                <!-- Tickets Recientes -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Tickets Recientes</h2>
                        <a href="ver_todos_tickets.php" class="btn btn-sm btn-secondary">Ver todos</a>
                    </div>
                    <div class="section-content">
                        <?php if (empty($tickets_recientes)): ?>
                            <div class="empty-state">
                                <p>No hay tickets registrados aún</p>
                                <small>Los nuevos tickets aparecerán aquí</small>
                            </div>
                        <?php else: ?>
                            <div class="tickets-list">
                                <?php foreach ($tickets_recientes as $ticket): ?>
                                    <div class="ticket-item <?php echo 'estado-' . strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                                        <div class="ticket-header">
                                            <span class="ticket-number"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></span>
                                            <span class="ticket-date"><?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?></span>
                                        </div>
                                        <div class="ticket-body">
                                            <h4><?php echo htmlspecialchars($ticket['asunto']); ?></h4>
                                            <p class="ticket-client">Cliente: <?php echo htmlspecialchars($ticket['cliente_nombre']); ?></p>
                                            <p class="ticket-department"><?php echo htmlspecialchars($ticket['nombre_departamento']); ?></p>
                                        </div>
                                        <div class="ticket-footer">
                                            <span class="badge badge-estado-<?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                                                <?php echo $ticket['estado']; ?>
                                            </span>
                                            <span class="badge badge-prioridad-<?php echo strtolower($ticket['prioridad']); ?>">
                                                <?php echo $ticket['prioridad']; ?>
                                            </span>
                                            <?php if ($ticket['tecnico_nombre']): ?>
                                                <small>Asignado a: <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?></small>
                                            <?php else: ?>
                                                <small class="text-warning">Sin asignar</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Usuarios Recientes -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Usuarios Recientes</h2>
                        <a href="gestionar_usuarios.php" class="btn btn-sm btn-secondary">Ver todos</a>
                    </div>
                    <div class="section-content">
                        <?php if (empty($usuarios_recientes)): ?>
                            <div class="empty-state">
                                <p>No hay usuarios registrados recientemente</p>
                            </div>
                        <?php else: ?>
                            <div class="users-list">
                                <?php foreach ($usuarios_recientes as $usuario): ?>
                                    <div class="user-item">
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($usuario['nombre_usuario'], 0, 1)); ?>
                                        </div>
                                        <div class="user-info">
                                            <h4><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></h4>
                                            <p><?php echo htmlspecialchars($usuario['correo_usuario']); ?></p>
                                            <small><?php echo tiempo_transcurrido($usuario['fecha_registro']); ?></small>
                                        </div>
                                        <div class="user-role">
                                            <span class="badge badge-<?php echo strtolower($usuario['nombre_rol']); ?>">
                                                <?php echo $usuario['nombre_rol']; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tickets Sin Asignar (Si los hay) -->
            <?php if (!empty($tickets_sin_asignar)): ?>
            <div class="dashboard-section alert-section">
                <div class="section-header">
                    <h2>⚠️ Tickets Sin Asignar</h2>
                    <a href="asignar_tickets.php" class="btn btn-sm btn-warning">Asignar Todos</a>
                </div>
                <div class="section-content">
                    <div class="unassigned-tickets">
                        <?php foreach (array_slice($tickets_sin_asignar, 0, 3) as $ticket): ?>
                            <div class="ticket-item priority-<?php echo strtolower($ticket['prioridad']); ?>">
                                <div class="ticket-header">
                                    <span class="ticket-number"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></span>
                                    <span class="badge badge-prioridad-<?php echo strtolower($ticket['prioridad']); ?>">
                                        <?php echo $ticket['prioridad']; ?>
                                    </span>
                                </div>
                                <div class="ticket-body">
                                    <h4><?php echo htmlspecialchars($ticket['asunto']); ?></h4>
                                    <p class="ticket-client">Cliente: <?php echo htmlspecialchars($ticket['cliente_nombre']); ?></p>
                                    <p class="ticket-department"><?php echo htmlspecialchars($ticket['nombre_departamento']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Acciones Rápidas -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>Acciones Rápidas</h2>
                </div>
                <div class="section-content">
                    <div class="quick-actions-grid">
                        <a href="crear_tecnico.php" class="quick-action-card">
                            <div class="action-icon">👤</div>
                            <h3>Crear Técnico</h3>
                            <p>Agregar nuevo técnico al sistema</p>
                        </a>
                        
                        <a href="gestionar_usuarios.php" class="quick-action-card">
                            <div class="action-icon">👥</div>
                            <h3>Gestionar Usuarios</h3>
                            <p>Ver y administrar todos los usuarios</p>
                        </a>
                        
                        <a href="asignar_tickets.php" class="quick-action-card">
                            <div class="action-icon">🎯</div>
                            <h3>Asignar Tickets</h3>
                            <p>Asignar tickets pendientes a técnicos</p>
                        </a>
                        
                        <a href="estadisticas.php" class="quick-action-card">
                            <div class="action-icon">📊</div>
                            <h3>Ver Estadísticas</h3>
                            <p>Reportes y métricas del sistema</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Actualizar estadísticas cada 2 minutos
        setInterval(function() {
            fetch('procesos/actualizar_estadisticas.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar números en las tarjetas de estadísticas
                        document.querySelector('.stat-users .stat-content h3').textContent = data.total_usuarios;
                        document.querySelector('.stat-tickets .stat-content h3').textContent = data.total_tickets;
                        document.querySelector('.stat-open .stat-content h3').textContent = data.tickets_abiertos;
                        document.querySelector('.stat-progress .stat-content h3').textContent = data.tickets_en_progreso;
                        document.querySelector('.stat-resolved .stat-content h3').textContent = data.tickets_resueltos;
                        document.querySelector('.stat-unassigned .stat-content h3').textContent = data.tickets_sin_asignar;
                    }
                })
                .catch(error => console.log('Error actualizando estadísticas:', error));
        }, 120000);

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
                z-index: 1000;
                animation: slideInRight 0.3s ease-out;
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
            
            // Auto-remove después de 5 segundos
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        // Auto-refresh de la página cada 5 minutos
        setTimeout(() => {
            showAlert('Actualizando datos...', 'info');
            setTimeout(() => location.reload(), 1000);
        }, 300000);

        console.log('Dashboard Administrativo cargado correctamente');
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>