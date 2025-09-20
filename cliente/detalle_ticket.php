<?php
// cliente/detalle_ticket.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario']; // Ajustado al nombre del campo en tu BD

// Obtener ID del ticket
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: mis_tickets.php");
    exit();
}

$ticket_id = (int)$_GET['id'];

// Procesar comentario si se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_comment') {
        $comentario = trim($_POST['comentario']);
        
        if (!empty($comentario)) {
            // Escapar datos para evitar inyección SQL
            $comentario_escaped = limpiar_string($comentario);
            
            $query = "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
                     VALUES ($ticket_id, $usuario_id, '$comentario_escaped', NOW())";
            
            if (ejecutar_consulta($query)) {
                // Actualizar fecha de última actualización del ticket
                $update_query = "UPDATE tickets SET fecha_actualizacion = NOW() WHERE id = $ticket_id";
                ejecutar_consulta($update_query);
                
                $mensaje_exito = "Comentario agregado exitosamente.";
            } else {
                $mensaje_error = "Error al agregar comentario.";
            }
        } else {
            $mensaje_error = "El comentario no puede estar vacío.";
        }
    }
}

// Obtener detalles del ticket
$query = "SELECT t.*, 
                 d.nombre_departamento,
                 tech.nombre_usuario as tecnico_nombre, tech.correo_usuario as tecnico_email
          FROM tickets t
          LEFT JOIN departamentos d ON t.departamento_id = d.id
          LEFT JOIN usuarios tech ON t.tecnico_asignado_id = tech.id
          WHERE t.id = $ticket_id AND t.usuario_id = $usuario_id";

$ticket = obtener_registro($query);

if (!$ticket) {
    header("Location: mis_tickets.php?error=ticket_no_encontrado");
    exit();
}

// Obtener comentarios del ticket
$query_comentarios = "SELECT tc.*, u.nombre_usuario, r.nombre_rol as rol
                     FROM ticket_comentarios tc
                     LEFT JOIN usuarios u ON tc.usuario_id = u.id
                     LEFT JOIN roles r ON u.rol_id = r.id
                     WHERE tc.ticket_id = $ticket_id
                     ORDER BY tc.fecha_comentario ASC";

$comentarios = obtener_registros($query_comentarios);

// Obtener otros tickets del cliente (relacionados)
$query_relacionados = "SELECT id, numero_ticket, asunto, estado, fecha_creacion
                      FROM tickets 
                      WHERE usuario_id = $usuario_id AND id != $ticket_id AND departamento_id = " . $ticket['departamento_id'] . "
                      ORDER BY fecha_creacion DESC
                      LIMIT 3";

$tickets_relacionados = obtener_registros($query_relacionados);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Ticket - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .ticket-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid;
        }

        .ticket-header.abierto { border-left-color: #6c757d; }
        .ticket-header.en-progreso { border-left-color: #ffc107; }
        .ticket-header.resuelto { border-left-color: #28a745; }
        .ticket-header.cerrado { border-left-color: #17a2b8; }

        .info-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .comment-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .comment-item {
            border-left: 3px solid #e9ecef;
            padding-left: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
        }

        .comment-item.cliente { border-left-color: #28a745; }
        .comment-item.tecnico { border-left-color: #007bff; }
        .comment-item.administrador { border-left-color: #dc3545; }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .comment-author {
            font-weight: bold;
            color: #495057;
        }

        .comment-date {
            color: #6c757d;
            font-size: 0.875rem;
        }

        .comment-text {
            color: #212529;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .priority-badge {
            font-size: 0.875rem;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
        }

        .status-badge {
            font-size: 0.875rem;
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
        }

        .timeline {
            position: relative;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 1rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }

        .timeline-item {
            position: relative;
            padding-left: 3rem;
            padding-bottom: 1.5rem;
        }

        .timeline-marker {
            position: absolute;
            left: 0.5rem;
            top: 0.5rem;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background: #28a745;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #dee2e6;
        }

        .timeline-marker.cliente { background: #28a745; }
        .timeline-marker.tecnico { background: #007bff; }
        .timeline-marker.administrador { background: #dc3545; }

        .status-timeline {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .status-step {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .status-step:last-child {
            margin-bottom: 0;
        }

        .status-step-icon {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 0.875rem;
        }

        .status-step.completed .status-step-icon {
            background: #28a745;
            color: white;
        }

        .status-step.current .status-step-icon {
            background: #ffc107;
            color: #000;
        }

        .status-step.pending .status-step-icon {
            background: #e9ecef;
            color: #6c757d;
        }

        .related-tickets {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
        }

        .related-ticket-item {
            background: white;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border-left: 3px solid #28a745;
            transition: all 0.2s;
        }

        .related-ticket-item:hover {
            transform: translateX(3px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .actions-panel {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .ticket-header {
                padding: 1rem;
            }
            
            .comment-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-user-circle me-2"></i>Mesa de Trabajo - Cliente
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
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
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-ticket-alt"></i> Detalle del Ticket</h1>
                    <p class="mb-0">Seguimiento completo de tu solicitud de soporte</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="mis_tickets.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <?php if ($ticket): ?>
            <!-- Mensajes -->
            <?php if (isset($mensaje_exito)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($mensaje_error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $mensaje_error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Header del Ticket -->
            <div class="ticket-header <?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                <div class="row">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center mb-3">
                            <h2 class="mb-0 me-3"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></h2>
                            <span class="badge bg-<?php 
                                echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                    ($ticket['prioridad'] == 'Crítica' ? 'danger' :
                                    ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info')); 
                            ?> priority-badge me-2">
                                <?php echo $ticket['prioridad']; ?>
                            </span>
                            <span class="badge bg-<?php 
                                echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                    ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 
                                    ($ticket['estado'] == 'Resuelto' ? 'success' : 'info')); 
                            ?> status-badge">
                                <?php echo $ticket['estado']; ?>
                            </span>
                        </div>
                        <h4><?php echo htmlspecialchars($ticket['asunto']); ?></h4>
                        <p class="text-muted mb-0">
                            Creado <?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?>
                            <?php if ($ticket['fecha_actualizacion'] != $ticket['fecha_creacion']): ?>
                                | Actualizado <?php echo tiempo_transcurrido($ticket['fecha_actualizacion']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="text-muted">
                            <strong>Departamento:</strong><br>
                            <i class="fas fa-building"></i> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                            <br><br>
                            <strong>Técnico Asignado:</strong><br>
                            <?php if ($ticket['tecnico_nombre']): ?>
                                <i class="fas fa-user-cog"></i> <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                            <?php else: ?>
                                <i class="fas fa-clock text-warning"></i> <span class="text-warning">Pendiente de asignación</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Columna Principal -->
                <div class="col-md-8">
                    <!-- Estado del Ticket -->
                    <div class="status-timeline">
                        <h5><i class="fas fa-route"></i> Estado del Ticket</h5>
                        <div class="status-step <?php echo in_array($ticket['estado'], ['Abierto', 'En Progreso', 'Resuelto', 'Cerrado']) ? 'completed' : 'pending'; ?>">
                            <div class="status-step-icon">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <div>
                                <strong>Ticket Creado</strong>
                                <br><small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?></small>
                            </div>
                        </div>
                        
                        <div class="status-step <?php echo in_array($ticket['estado'], ['En Progreso', 'Resuelto', 'Cerrado']) ? 'completed' : ($ticket['estado'] == 'Abierto' && $ticket['tecnico_nombre'] ? 'current' : 'pending'); ?>">
                            <div class="status-step-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div>
                                <strong>En Progreso</strong>
                                <br><small class="text-muted">
                                    <?php if (in_array($ticket['estado'], ['En Progreso', 'Resuelto', 'Cerrado'])): ?>
                                        Técnico trabajando en la solución
                                    <?php elseif ($ticket['tecnico_nombre']): ?>
                                        Asignado a <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                                    <?php else: ?>
                                        Pendiente de asignación
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="status-step <?php echo in_array($ticket['estado'], ['Resuelto', 'Cerrado']) ? 'completed' : 'pending'; ?>">
                            <div class="status-step-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div>
                                <strong>Resuelto</strong>
                                <br><small class="text-muted">
                                    <?php if (in_array($ticket['estado'], ['Resuelto', 'Cerrado'])): ?>
                                        <?php if ($ticket['fecha_resolucion']): ?>
                                            Ticket resuelto el <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_resolucion'])); ?>
                                        <?php else: ?>
                                            Ticket marcado como resuelto
                                        <?php endif; ?>
                                    <?php else: ?>
                                        Pendiente de resolución
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Descripción -->
                    <div class="info-card">
                        <h5><i class="fas fa-align-left"></i> Descripción del Problema</h5>
                        <p class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($ticket['descripcion']); ?></p>
                    </div>

                    <!-- Acciones Disponibles -->
                    <?php if (!in_array($ticket['estado'], ['Resuelto', 'Cerrado'])): ?>
                        <div class="actions-panel">
                            <h6><i class="fas fa-tools"></i> ¿Qué puedes hacer?</h6>
                            <ul class="mb-0">
                                <li>Agregar comentarios con información adicional</li>
                                <li>Responder a las consultas del técnico</li>
                                <li>Hacer seguimiento del progreso</li>
                                <?php if ($ticket['estado'] == 'Abierto'): ?>
                                    <li>Eliminar el ticket si ya no es necesario</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Sección de Comentarios -->
                    <div class="comment-section" id="comentarios">
                        <h5><i class="fas fa-comments"></i> Conversación</h5>
                        
                        <?php if (!in_array($ticket['estado'], ['Resuelto', 'Cerrado'])): ?>
                            <!-- Agregar Comentario -->
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="action" value="add_comment">
                                <div class="mb-3">
                                    <label for="comentario" class="form-label">Agregar comentario:</label>
                                    <textarea class="form-control" id="comentario" name="comentario" rows="3" 
                                              placeholder="Proporciona información adicional, responde preguntas del técnico o haz consultas..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Agregar Comentario
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Lista de Comentarios -->
                        <?php if (count($comentarios) > 0): ?>
                            <div class="timeline">
                                <?php foreach ($comentarios as $comentario): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker <?php echo strtolower($comentario['rol']); ?>"></div>
                                        <div class="comment-item <?php echo strtolower($comentario['rol']); ?>">
                                            <div class="comment-header">
                                                <div>
                                                    <span class="comment-author">
                                                        <?php echo htmlspecialchars($comentario['nombre_usuario']); ?>
                                                    </span>
                                                    <span class="badge bg-<?php 
                                                        echo $comentario['rol'] == 'Cliente' ? 'success' : 
                                                            ($comentario['rol'] == 'Técnico' ? 'primary' : 'danger'); 
                                                    ?> ms-2">
                                                        <?php echo $comentario['rol']; ?>
                                                    </span>
                                                </div>
                                                <span class="comment-date">
                                                    <?php echo tiempo_transcurrido($comentario['fecha_comentario']); ?>
                                                </span>
                                            </div>
                                            <div class="comment-text">
                                                <?php echo htmlspecialchars($comentario['comentario']); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments fa-3x text-muted"></i>
                                <h6 class="mt-3">No hay comentarios aún</h6>
                                <p class="text-muted">La conversación con el equipo técnico aparecerá aquí.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Columna Lateral -->
                <div class="col-md-4">
                    <!-- Información del Técnico -->
                    <?php if ($ticket['tecnico_nombre']): ?>
                        <div class="info-card">
                            <h5><i class="fas fa-user-cog"></i> Tu Técnico Asignado</h5>
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-user-circle fa-3x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($ticket['tecnico_nombre']); ?></h6>
                                    <small class="text-muted">Técnico especializado</small>
                                    <?php if ($ticket['tecnico_email']): ?>
                                        <br><a href="mailto:<?php echo htmlspecialchars($ticket['tecnico_email']); ?>" class="small">
                                            <i class="fas fa-envelope"></i> Contactar
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Detalles del Ticket -->
                    <div class="info-card">
                        <h5><i class="fas fa-info-circle"></i> Detalles</h5>
                        <div class="mb-2">
                            <strong>Número de Ticket:</strong><br>
                            <?php echo htmlspecialchars($ticket['numero_ticket']); ?>
                        </div>
                        <div class="mb-2">
                            <strong>Prioridad:</strong><br>
                            <span class="badge bg-<?php 
                                echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                    ($ticket['prioridad'] == 'Crítica' ? 'danger' :
                                    ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info')); 
                            ?>">
                                <?php echo $ticket['prioridad']; ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong>Estado Actual:</strong><br>
                            <span class="badge bg-<?php 
                                echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                    ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 
                                    ($ticket['estado'] == 'Resuelto' ? 'success' : 'info')); 
                            ?>">
                                <?php echo $ticket['estado']; ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong>Fecha de Creación:</strong><br>
                            <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?>
                        </div>
                        <div>
                            <strong>Última Actualización:</strong><br>
                            <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_actualizacion'])); ?>
                        </div>
                    </div>

                    <!-- Acciones -->
                    <div class="info-card">
                        <h5><i class="fas fa-bolt"></i> Acciones</h5>
                        <div class="d-grid gap-2">
                            <a href="mis_tickets.php" class="btn btn-outline-success">
                                <i class="fas fa-list"></i> Ver Todos mis Tickets
                            </a>
                            <a href="crear_ticket.php" class="btn btn-outline-primary">
                                <i class="fas fa-plus"></i> Crear Nuevo Ticket
                            </a>
                            <?php if (!in_array($ticket['estado'], ['Resuelto', 'Cerrado'])): ?>
                                <button type="button" class="btn btn-outline-danger" 
                                        onclick="confirmarEliminacion(<?php echo $ticket['id']; ?>, '<?php echo htmlspecialchars($ticket['numero_ticket']); ?>')">
                                    <i class="fas fa-trash"></i> Eliminar Ticket
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tickets Relacionados -->
                    <?php if (count($tickets_relacionados) > 0): ?>
                        <div class="related-tickets">
                            <h5><i class="fas fa-link"></i> Otros Tickets Similares</h5>
                            <?php foreach ($tickets_relacionados as $relacionado): ?>
                                <div class="related-ticket-item">
                                    <h6 class="mb-1">
                                        <a href="detalle_ticket.php?id=<?php echo $relacionado['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($relacionado['numero_ticket']); ?>
                                        </a>
                                    </h6>
                                    <p class="mb-1 small"><?php echo htmlspecialchars(substr($relacionado['asunto'], 0, 50)) . '...'; ?></p>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y', strtotime($relacionado['fecha_creacion'])); ?> |
                                        <span class="badge bg-<?php 
                                            echo $relacionado['estado'] == 'Abierto' ? 'secondary' : 
                                                ($relacionado['estado'] == 'En Progreso' ? 'warning text-dark' : 
                                                ($relacionado['estado'] == 'Resuelto' ? 'success' : 'info')); 
                                        ?>"><?php echo $relacionado['estado']; ?></span>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-4x text-danger mb-
                3"></i>
                <h4>Ticket no encontrado</h4>
                <p class="text-muted">El ticket solicitado no existe o no tienes permisos para verlo.</p>
                <a href="mis_tickets.php" class="btn btn-success">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal de Confirmación de Eliminación -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle text-danger"></i> Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar el ticket <strong id="ticketNumber"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i>
                        <strong>Advertencia:</strong> Esta acción no se puede deshacer. Se eliminará el ticket y todos sus comentarios permanentemente.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" action="procesos/eliminar_ticket.php" id="deleteForm" class="d-inline">
                        <input type="hidden" name="ticket_id" id="deleteTicketId">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Sí, Eliminar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Confirmar eliminación
        function confirmarEliminacion(ticketId, ticketNumber) {
            document.getElementById('deleteTicketId').value = ticketId;
            document.getElementById('ticketNumber').textContent = ticketNumber;
            
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }

        // Manejar envío del formulario de eliminación
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Eliminando...';
        });

        // Auto-dismiss alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Auto-resize textarea
        const textarea = document.getElementById('comentario');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        }

        // Validar comentario antes de enviar
        const commentForm = document.querySelector('form[method="POST"]');
        if (commentForm) {
            commentForm.addEventListener('submit', function(e) {
                const comentario = document.getElementById('comentario').value.trim();
                
                if (comentario.length < 5) {
                    e.preventDefault();
                    alert('El comentario debe tener al menos 5 caracteres.');
                    return;
                }
                
                // Deshabilitar botón y mostrar loading
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agregando comentario...';
            });
        }

        // Scroll automático a comentarios si se agregó uno
        <?php if (isset($mensaje_exito) && strpos($mensaje_exito, 'Comentario') !== false): ?>
            document.getElementById('comentarios').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>

        // Función para copiar número de ticket
        function copiarNumeroTicket() {
            const numeroTicket = "<?php echo $ticket['numero_ticket']; ?>";
            navigator.clipboard.writeText(numeroTicket).then(function() {
                // Mostrar mensaje de éxito
                const toast = document.createElement('div');
                toast.className = 'position-fixed top-0 end-0 p-3';
                toast.style.zIndex = '9999';
                toast.innerHTML = `
                    <div class="toast show" role="alert">
                        <div class="toast-header">
                            <i class="fas fa-copy text-success me-2"></i>
                            <strong class="me-auto">Copiado</strong>
                        </div>
                        <div class="toast-body">
                            Número de ticket copiado al portapapeles
                        </div>
                    </div>
                `;
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 3000);
            });
        }

        // Agregar evento click al número de ticket para copiarlo
        document.querySelector('.ticket-header h2').addEventListener('click', copiarNumeroTicket);
        document.querySelector('.ticket-header h2').style.cursor = 'pointer';
        document.querySelector('.ticket-header h2').title = 'Clic para copiar';

        // Navegación con teclado
        document.addEventListener('keydown', function(e) {
            // Escape para cerrar modales
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal.show');
                modals.forEach(modal => {
                    const bsModal = bootstrap.Modal.getInstance(modal);
                    if (bsModal) bsModal.hide();
                });
            }
            
            // Ctrl + Enter para enviar comentario
            if (e.ctrlKey && e.key === 'Enter' && textarea) {
                if (textarea === document.activeElement) {
                    commentForm.submit();
                }
            }
        });

        // Animación de entrada para comentarios
        document.addEventListener('DOMContentLoaded', function() {
            const comments = document.querySelectorAll('.timeline-item');
            comments.forEach((comment, index) => {
                comment.style.opacity = '0';
                comment.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    comment.style.transition = 'all 0.3s ease';
                    comment.style.opacity = '1';
                    comment.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>

<?php
// Cerrar la conexión al final del archivo
cerrar_conexion();
?>