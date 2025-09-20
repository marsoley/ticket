<?php
// cliente/dashboard.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario'];

// Obtener estadísticas del cliente
try {
    // Tickets totales del cliente
    $query = "SELECT COUNT(*) as total FROM tickets WHERE usuario_id = $usuario_id";
    $result = obtener_registro($query);
    $total_tickets = $result ? $result['total'] : 0;

    // Tickets por estado
    $query = "SELECT estado, COUNT(*) as cantidad FROM tickets WHERE usuario_id = $usuario_id GROUP BY estado";
    $tickets_estado = obtener_registros($query);
    
    $tickets_abiertos = 0;
    $tickets_en_progreso = 0;
    $tickets_cerrados = 0;
    
    foreach ($tickets_estado as $estado) {
        switch ($estado['estado']) {
            case 'Abierto':
                $tickets_abiertos = $estado['cantidad'];
                break;
            case 'En Progreso':
                $tickets_en_progreso = $estado['cantidad'];
                break;
            case 'Resuelto':
                $tickets_cerrados = $estado['cantidad'];
                break;
        }
    }

    // Tickets por prioridad (solo activos)
    $query = "SELECT prioridad, COUNT(*) as cantidad FROM tickets WHERE usuario_id = $usuario_id AND estado != 'Resuelto' GROUP BY prioridad";
    $tickets_prioridad = obtener_registros($query);
    
    $tickets_alta = 0;
    $tickets_media = 0;
    $tickets_baja = 0;
    
    foreach ($tickets_prioridad as $prioridad) {
        switch ($prioridad['prioridad']) {
            case 'Alta':
                $tickets_alta = $prioridad['cantidad'];
                break;
            case 'Media':
                $tickets_media = $prioridad['cantidad'];
                break;
            case 'Baja':
                $tickets_baja = $prioridad['cantidad'];
                break;
        }
    }

    // Últimos tickets creados
    $query = "SELECT t.*, d.nombre_departamento, tech.nombre_usuario as tecnico_nombre,
                     CASE 
                         WHEN t.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 'Nuevo'
                         WHEN t.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 3 DAY) THEN 'Reciente'
                         ELSE 'Antiguo'
                     END as antiguedad
              FROM tickets t
              LEFT JOIN departamentos d ON t.departamento_id = d.id
              LEFT JOIN usuarios tech ON t.tecnico_asignado_id = tech.id
              WHERE t.usuario_id = $usuario_id
              ORDER BY t.fecha_creacion DESC
              LIMIT 8";
    $ultimos_tickets = obtener_registros($query);

    // Técnicos disponibles
    $query = "SELECT u.id, u.nombre_usuario as nombre, 
                     COUNT(t.id) as tickets_asignados
              FROM usuarios u
              LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id AND t.estado != 'Resuelto'
              WHERE u.rol_id = 3 AND u.activo = 1
              GROUP BY u.id, u.nombre_usuario
              ORDER BY tickets_asignados ASC
              LIMIT 5";
    $tecnicos_disponibles = obtener_registros($query);

} catch(Exception $e) {
    $error = "Error en la consulta: " . $e->getMessage();
    $total_tickets = 0;
    $tickets_abiertos = 0;
    $tickets_en_progreso = 0;
    $tickets_cerrados = 0;
    $tickets_alta = 0;
    $tickets_media = 0;
    $tickets_baja = 0;
    $ultimos_tickets = array();
    $tecnicos_disponibles = array();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: 1px solid #e3e6f0;
            transition: transform 0.2s, box-shadow 0.2s;
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            font-weight: 600;
            opacity: 0.8;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.3;
            position: absolute;
            top: 1rem;
            right: 1rem;
        }

        .ticket-card {
            background: white;
            border-radius: 8px;
            border-left: 4px solid #28a745;
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.2s;
        }

        .ticket-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateX(3px);
        }

        .ticket-card.abierto { border-left-color: #6c757d; }
        .ticket-card.en-progreso { border-left-color: #ffc107; }
        .ticket-card.resuelto { border-left-color: #28a745; opacity: 0.9; }

        .quick-action-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.2s;
            border: 2px solid transparent;
            cursor: pointer;
        }

        .quick-action-card:hover {
            border-color: #28a745;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .quick-action-card .icon {
            font-size: 3rem;
            color: #28a745;
            margin-bottom: 1rem;
        }

        .tech-card {
            background: white;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid #e3e6f0;
        }

        .tech-available {
            background: #d4edda;
            border-color: #c3e6cb;
        }

        .priority-chart {
            display: flex;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 1rem;
        }

        .priority-segment {
            transition: all 0.3s;
        }

        .priority-alta { background: #dc3545; }
        .priority-media { background: #ffc107; }
        .priority-baja { background: #17a2b8; }

        .welcome-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid #dee2e6;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1rem 0;
            }
            
            .stat-card {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-user-circle me-2"></i>Mesa de Trabajo - Cliente
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="crear_ticket.php"><i class="fas fa-plus"></i> Crear Ticket</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mis_tickets.php"><i class="fas fa-list"></i> Mis Tickets</a>
                    </li>
                </ul>
                
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="editar_perfil.php"><i class="fas fa-user-edit"></i> Mi Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-tachometer-alt"></i> Panel de Cliente</h1>
                    <p class="mb-0">Bienvenido, <?php echo htmlspecialchars($usuario_nombre); ?>. Gestiona tus tickets de soporte.</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="text-white">
                        <h5><?php echo date('d/m/Y'); ?></h5>
                        <p class="mb-0"><?php echo date('H:i'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Mensaje de Bienvenida -->
        <?php if ($total_tickets == 0): ?>
            <div class="welcome-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h4><i class="fas fa-star text-warning"></i> ¡Bienvenido al Sistema de Soporte!</h4>
                        <p class="mb-2">Este es tu panel de control donde podrás crear y gestionar tickets de soporte.</p>
                        <p class="mb-0">¿Tienes algún problema o necesitas ayuda? <strong>Crea tu primer ticket</strong> para comenzar.</p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="crear_ticket.php" class="btn btn-success btn-lg">
                            <i class="fas fa-plus"></i> Crear Primer Ticket
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-primary position-relative">
                    <div class="stat-number"><?php echo $total_tickets; ?></div>
                    <div class="stat-label">Total Tickets</div>
                    <i class="fas fa-clipboard-list stat-icon"></i>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-secondary position-relative">
                    <div class="stat-number"><?php echo $tickets_abiertos; ?></div>
                    <div class="stat-label">Abiertos</div>
                    <i class="fas fa-folder-open stat-icon"></i>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-warning position-relative">
                    <div class="stat-number"><?php echo $tickets_en_progreso; ?></div>
                    <div class="stat-label">En Progreso</div>
                    <i class="fas fa-cog stat-icon"></i>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-success position-relative">
                    <div class="stat-number"><?php echo $tickets_cerrados; ?></div>
                    <div class="stat-label">Resueltos</div>
                    <i class="fas fa-check-circle stat-icon"></i>
                </div>
            </div>
        </div>

        <!-- Acciones Rápidas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <a href="crear_ticket.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="icon"><i class="fas fa-plus-circle"></i></div>
                        <h5>Crear Nuevo Ticket</h5>
                        <p class="text-muted mb-0">Reporta un problema o solicita ayuda</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="mis_tickets.php" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="icon"><i class="fas fa-list-alt"></i></div>
                        <h5>Ver Mis Tickets</h5>
                        <p class="text-muted mb-0">Consulta el estado de tus solicitudes</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="mis_tickets.php?estado=En Progreso" class="text-decoration-none">
                    <div class="quick-action-card">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <h5>Tickets en Proceso</h5>
                        <p class="text-muted mb-0">Revisa el progreso de tus tickets</p>
                    </div>
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Panel de Tickets Recientes -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-history"></i> Mis Últimos Tickets</h5>
                        <a href="mis_tickets.php" class="btn btn-sm btn-success">Ver Todos</a>
                    </div>
                    <div class="card-body">
                        <?php if (count($ultimos_tickets) > 0): ?>
                            <?php foreach ($ultimos_tickets as $ticket): ?>
                                <div class="ticket-card <?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <h6 class="mb-0 me-2"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></h6>
                                                <span class="badge bg-<?php 
                                                    echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                                        ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info'); 
                                                ?> me-2">
                                                    <?php echo $ticket['prioridad']; ?>
                                                </span>
                                                <span class="badge bg-<?php 
                                                    echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                                        ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 'success'); 
                                                ?>">
                                                    <?php echo $ticket['estado']; ?>
                                                </span>
                                            </div>
                                            <h6><?php echo htmlspecialchars($ticket['asunto']); ?></h6>
                                            <p class="text-muted mb-1">
                                                <strong>Departamento:</strong> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                                                <?php if ($ticket['tecnico_nombre']): ?>
                                                    | <strong>Técnico:</strong> <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                                                <?php else: ?>
                                                    | <span class="text-warning">Sin asignar</span>
                                                <?php endif; ?>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> <?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <a href="detalle_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clipboard-list fa-3x text-muted"></i>
                                <h5 class="mt-3">No has creado tickets aún</h5>
                                <p class="text-muted">Cuando crees tickets aparecerán aquí.</p>
                                <a href="crear_ticket.php" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Crear Primer Ticket
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Panel Lateral -->
            <div class="col-md-4">
                <!-- Distribución por Prioridad -->
                <?php if ($total_tickets > 0): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6><i class="fas fa-chart-pie"></i> Tickets por Prioridad</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <small>Alta: <?php echo $tickets_alta; ?></small>
                                <small>Media: <?php echo $tickets_media; ?></small>
                                <small>Baja: <?php echo $tickets_baja; ?></small>
                            </div>
                            <div class="priority-chart">
                                <?php 
                                $total_activos = $tickets_alta + $tickets_media + $tickets_baja;
                                if ($total_activos > 0):
                                    $porcentaje_alta = ($tickets_alta / $total_activos) * 100;
                                    $porcentaje_media = ($tickets_media / $total_activos) * 100;
                                    $porcentaje_baja = ($tickets_baja / $total_activos) * 100;
                                ?>
                                    <div class="priority-segment priority-alta" style="width: <?php echo $porcentaje_alta; ?>%"></div>
                                    <div class="priority-segment priority-media" style="width: <?php echo $porcentaje_media; ?>%"></div>
                                    <div class="priority-segment priority-baja" style="width: <?php echo $porcentaje_baja; ?>%"></div>
                                <?php else: ?>
                                    <div class="text-center small text-muted py-2">No hay tickets activos</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Técnicos Disponibles -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6><i class="fas fa-users"></i> Técnicos Disponibles</h6>
                    </div>
                    <div class="card-body">
                        <?php if (count($tecnicos_disponibles) > 0): ?>
                            <?php foreach ($tecnicos_disponibles as $tecnico): ?>
                                <div class="tech-card <?php echo $tecnico['tickets_asignados'] < 3 ? 'tech-available' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($tecnico['nombre']); ?></strong>
                                            <br><small class="text-muted"><?php echo $tecnico['tickets_asignados']; ?> tickets activos</small>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($tecnico['tickets_asignados'] < 3): ?>
                                                <span class="badge bg-success">Disponible</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Ocupado</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center">
                                <small class="text-muted">No hay técnicos disponibles</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Información del Cliente -->
                <div class="card">
                    <div class="card-header">
                        <h6><i class="fas fa-user"></i> Mi Información</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($usuario_nombre); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['correo_usuario']); ?></p>
                        <p><strong>Rol:</strong> <span class="badge bg-success">Cliente</span></p>
                        <p><strong>Miembro desde:</strong> 
                        <?php 
                        $query = "SELECT fecha_registro FROM usuarios WHERE id = " . $usuario_id;
                        $user_info = obtener_registro($query);
                        echo $user_info ? date('d/m/Y', strtotime($user_info['fecha_registro'])) : 'No disponible';
                        ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Actualizar hora cada minuto
        setInterval(function() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('es-ES', {
                hour: '2-digit',
                minute: '2-digit'
            });
            const timeElement = document.querySelector('.dashboard-header .col-md-4 p');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }, 60000);

        // Navegación con teclado básica
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'crear_ticket.php';
            }
        });
    </script>
</body>
</html>