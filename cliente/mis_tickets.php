<?php
// cliente/mis_tickets.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario']; // Corregido para usar el campo correcto

// Filtros
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_prioridad = isset($_GET['prioridad']) ? $_GET['prioridad'] : '';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'fecha_desc';

// Construir consulta con filtros
$where_conditions = ["t.usuario_id = $usuario_id"]; // Corregido: usuario_id en lugar de cliente_id

if (!empty($filtro_estado)) {
    $filtro_estado_limpio = limpiar_string($filtro_estado);
    $where_conditions[] = "t.estado = '$filtro_estado_limpio'";
}

if (!empty($filtro_prioridad)) {
    $filtro_prioridad_limpio = limpiar_string($filtro_prioridad);
    $where_conditions[] = "t.prioridad = '$filtro_prioridad_limpio'";
}

if (!empty($busqueda)) {
    $busqueda_limpio = limpiar_string($busqueda);
    $where_conditions[] = "(t.numero_ticket LIKE '%$busqueda_limpio%' OR t.asunto LIKE '%$busqueda_limpio%' OR t.descripcion LIKE '%$busqueda_limpio%')";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Definir orden
$order_clause = "ORDER BY ";
switch ($orden) {
    case 'fecha_asc':
        $order_clause .= "t.fecha_creacion ASC";
        break;
    case 'fecha_desc':
        $order_clause .= "t.fecha_creacion DESC";
        break;
    case 'prioridad':
        $order_clause .= "FIELD(t.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'), t.fecha_creacion DESC";
        break;
    case 'estado':
        $order_clause .= "FIELD(t.estado, 'Abierto', 'En Progreso', 'Resuelto', 'Cerrado'), t.fecha_creacion DESC";
        break;
    default:
        $order_clause .= "t.fecha_creacion DESC";
}

try {
    // Obtener tickets con filtros
    $query_tickets = "
        SELECT t.*, 
               d.nombre_departamento as nombre_departamento, 
               tech.nombre_usuario as tecnico_nombre,
               (SELECT COUNT(*) FROM ticket_comentarios tc WHERE tc.ticket_id = t.id) as total_comentarios
        FROM tickets t
        LEFT JOIN departamentos d ON t.departamento_id = d.id
        LEFT JOIN usuarios tech ON t.tecnico_asignado_id = tech.id
        $where_clause
        $order_clause
    ";
    
    $tickets = obtener_registros($query_tickets);

    // Estadísticas rápidas
    $query_estadisticas = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'Abierto' THEN 1 ELSE 0 END) as abiertos,
            SUM(CASE WHEN estado = 'En Progreso' THEN 1 ELSE 0 END) as en_progreso,
            SUM(CASE WHEN estado IN ('Resuelto', 'Cerrado') THEN 1 ELSE 0 END) as cerrados,
            SUM(CASE WHEN prioridad IN ('Alta', 'Crítica') AND estado NOT IN ('Resuelto', 'Cerrado') THEN 1 ELSE 0 END) as urgentes
        FROM tickets 
        WHERE usuario_id = $usuario_id
    ";
    
    $estadisticas = obtener_registro($query_estadisticas);
    
    // Si no hay estadísticas, inicializar valores por defecto
    if (!$estadisticas) {
        $estadisticas = ['total' => 0, 'abiertos' => 0, 'en_progreso' => 0, 'cerrados' => 0, 'urgentes' => 0];
    }

} catch(Exception $e) {
    $mensaje_error = "Error al cargar los tickets: " . $e->getMessage();
    $tickets = [];
    $estadisticas = ['total' => 0, 'abiertos' => 0, 'en_progreso' => 0, 'cerrados' => 0, 'urgentes' => 0];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Tickets - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .stats-row {
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-top: 3px solid;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-card.total { border-top-color: #28a745; }
        .stat-card.abiertos { border-top-color: #6c757d; }
        .stat-card.en-progreso { border-top-color: #ffc107; }
        .stat-card.cerrados { border-top-color: #17a2b8; }
        .stat-card.urgentes { border-top-color: #dc3545; }

        .filters-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .ticket-card {
            background: white;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #28a745;
            transition: all 0.2s;
            overflow: hidden;
        }

        .ticket-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateX(3px);
        }

        .ticket-card.abierto { border-left-color: #6c757d; }
        .ticket-card.en-progreso { border-left-color: #ffc107; }
        .ticket-card.resuelto { border-left-color: #28a745; opacity: 0.95; }
        .ticket-card.cerrado { border-left-color: #17a2b8; opacity: 0.95; }

        .ticket-header {
            padding: 1.25rem 1.5rem 0;
        }

        .ticket-body {
            padding: 0 1.5rem 1.25rem;
        }

        .ticket-footer {
            background: #f8f9fa;
            padding: 1rem 1.5rem;
            border-top: 1px solid #e9ecef;
        }

        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }

        .ticket-actions .btn {
            margin-right: 0.5rem;
            margin-bottom: 0.25rem;
        }

        .no-tickets {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .quick-filters {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .filter-chip {
            background: #e9ecef;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            text-decoration: none;
            color: #495057;
            transition: all 0.2s;
        }

        .filter-chip:hover, .filter-chip.active {
            background: #28a745;
            color: white;
            border-color: #28a745;
        }

        .search-results-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 6px;
            padding: 0.75rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .ticket-footer {
                text-align: center;
            }
            
            .ticket-actions {
                margin-top: 1rem;
            }
            
            .quick-filters {
                justify-content: center;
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
                        <a class="nav-link active" href="mis_tickets.php"><i class="fas fa-list"></i> Mis Tickets</a>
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
                    <h1><i class="fas fa-list-alt"></i> Mis Tickets</h1>
                    <p class="mb-0">Gestiona y da seguimiento a todos tus tickets de soporte</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="crear_ticket.php" class="btn btn-light me-2">
                        <i class="fas fa-plus"></i> Nuevo Ticket
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Mensajes -->
        <?php if (isset($mensaje_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] == 'ticket_creado'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> ¡Ticket creado exitosamente!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row stats-row">
            <div class="col-md-2 col-sm-4 col-6 mb-3">
                <div class="stat-card total">
                    <h3 class="text-success"><?php echo $estadisticas['total']; ?></h3>
                    <small>Total</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6 mb-3">
                <div class="stat-card abiertos">
                    <h3 class="text-secondary"><?php echo $estadisticas['abiertos']; ?></h3>
                    <small>Abiertos</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6 mb-3">
                <div class="stat-card en-progreso">
                    <h3 class="text-warning"><?php echo $estadisticas['en_progreso']; ?></h3>
                    <small>En Progreso</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-4 col-6 mb-3">
                <div class="stat-card cerrados">
                    <h3 class="text-info"><?php echo $estadisticas['cerrados']; ?></h3>
                    <small>Resueltos</small>
                </div>
            </div>
            <div class="col-md-4 col-sm-8 col-12 mb-3">
                <div class="stat-card urgentes">
                    <h3 class="text-danger"><?php echo $estadisticas['urgentes']; ?></h3>
                    <small>Tickets Urgentes Pendientes</small>
                </div>
            </div>
        </div>

        <!-- Filtros Rápidos -->
        <div class="quick-filters">
            <a href="mis_tickets.php" class="filter-chip <?php echo empty($filtro_estado) && empty($filtro_prioridad) ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> Todos
            </a>
            <a href="?estado=Abierto" class="filter-chip <?php echo $filtro_estado === 'Abierto' ? 'active' : ''; ?>">
                <i class="fas fa-folder-open"></i> Abiertos
            </a>
            <a href="?estado=En Progreso" class="filter-chip <?php echo $filtro_estado === 'En Progreso' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> En Progreso
            </a>
            <a href="?prioridad=Alta" class="filter-chip <?php echo $filtro_prioridad === 'Alta' ? 'active' : ''; ?>">
                <i class="fas fa-fire"></i> Urgentes
            </a>
            <a href="?prioridad=Crítica" class="filter-chip <?php echo $filtro_prioridad === 'Crítica' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i> Críticos
            </a>
            <a href="?estado=Resuelto" class="filter-chip <?php echo $filtro_estado === 'Resuelto' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Resueltos
            </a>
        </div>

        <!-- Filtros Avanzados -->
        <div class="filters-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Buscar:</label>
                    <input type="text" class="form-control" name="buscar" 
                           value="<?php echo htmlspecialchars($busqueda); ?>" 
                           placeholder="Número, asunto o descripción...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Estado:</label>
                    <select class="form-select" name="estado">
                        <option value="">Todos</option>
                        <option value="Abierto" <?php echo $filtro_estado === 'Abierto' ? 'selected' : ''; ?>>Abierto</option>
                        <option value="En Progreso" <?php echo $filtro_estado === 'En Progreso' ? 'selected' : ''; ?>>En Progreso</option>
                        <option value="Resuelto" <?php echo $filtro_estado === 'Resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                        <option value="Cerrado" <?php echo $filtro_estado === 'Cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Prioridad:</label>
                    <select class="form-select" name="prioridad">
                        <option value="">Todas</option>
                        <option value="Crítica" <?php echo $filtro_prioridad === 'Crítica' ? 'selected' : ''; ?>>Crítica</option>
                        <option value="Alta" <?php echo $filtro_prioridad === 'Alta' ? 'selected' : ''; ?>>Alta</option>
                        <option value="Media" <?php echo $filtro_prioridad === 'Media' ? 'selected' : ''; ?>>Media</option>
                        <option value="Baja" <?php echo $filtro_prioridad === 'Baja' ? 'selected' : ''; ?>>Baja</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Ordenar por:</label>
                    <select class="form-select" name="orden">
                        <option value="fecha_desc" <?php echo $orden === 'fecha_desc' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="fecha_asc" <?php echo $orden === 'fecha_asc' ? 'selected' : ''; ?>>Más antiguos</option>
                        <option value="prioridad" <?php echo $orden === 'prioridad' ? 'selected' : ''; ?>>Por prioridad</option>
                        <option value="estado" <?php echo $orden === 'estado' ? 'selected' : ''; ?>>Por estado</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="mis_tickets.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Información de resultados -->
        <?php if (!empty($busqueda) || !empty($filtro_estado) || !empty($filtro_prioridad)): ?>
            <div class="search-results-info">
                <i class="fas fa-info-circle"></i>
                Mostrando <?php echo count($tickets); ?> ticket(s) 
                <?php if (!empty($busqueda)): ?>
                    que coinciden con "<?php echo htmlspecialchars($busqueda); ?>"
                <?php endif; ?>
                <?php if (!empty($filtro_estado)): ?>
                    con estado "<?php echo $filtro_estado; ?>"
                <?php endif; ?>
                <?php if (!empty($filtro_prioridad)): ?>
                    con prioridad "<?php echo $filtro_prioridad; ?>"
                <?php endif; ?>
                <a href="mis_tickets.php" class="ms-2">Ver todos</a>
            </div>
        <?php endif; ?>

        <!-- Lista de Tickets -->
        <?php if (count($tickets) > 0): ?>
            <?php foreach ($tickets as $ticket): ?>
                <div class="ticket-card <?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                    <div class="ticket-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <h5 class="mb-0 me-3"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></h5>
                                    <span class="badge bg-<?php 
                                        echo $ticket['prioridad'] == 'Crítica' ? 'danger' :
                                            ($ticket['prioridad'] == 'Alta' ? 'danger' : 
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
                                <h6 class="mb-0"><?php echo htmlspecialchars($ticket['asunto']); ?></h6>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">
                                    <?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="ticket-body">
                        <p class="text-muted mb-2">
                            <?php echo htmlspecialchars(substr($ticket['descripcion'], 0, 150)) . (strlen($ticket['descripcion']) > 150 ? '...' : ''); ?>
                        </p>
                        
                        <div class="row text-sm">
                            <div class="col-md-4">
                                <small class="text-muted">
                                    <i class="fas fa-building"></i> <strong>Departamento:</strong><br>
                                    <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                                </small>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">
                                    <i class="fas fa-user-cog"></i> <strong>Técnico:</strong><br>
                                    <?php if ($ticket['tecnico_nombre']): ?>
                                        <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                                    <?php else: ?>
                                        <span class="text-warning">Sin asignar</span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">
                                    <i class="fas fa-comments"></i> <strong>Comentarios:</strong><br>
                                    <?php echo $ticket['total_comentarios']; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="ticket-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="ticket-actions">
                                <a href="detalle_ticket.php?id=<?php echo $ticket['id']; ?>" 
                                   class="btn btn-sm btn-success">
                                    <i class="fas fa-eye"></i> Ver Detalle
                                </a>
                                
                                <?php if (!in_array($ticket['estado'], ['Resuelto', 'Cerrado'])): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            onclick="confirmarEliminacion(<?php echo $ticket['id']; ?>, '<?php echo htmlspecialchars($ticket['numero_ticket']); ?>')">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="text-end">
                                <?php if ($ticket['fecha_actualizacion'] != $ticket['fecha_creacion']): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-sync-alt"></i> Actualizado: <?php echo tiempo_transcurrido($ticket['fecha_actualizacion']); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-tickets">
                <i class="fas fa-clipboard-list fa-4x mb-3"></i>
                <h4>No se encontraron tickets</h4>
                <p>
                    <?php if (!empty($busqueda) || !empty($filtro_estado) || !empty($filtro_prioridad)): ?>
                        No hay tickets que coincidan con los filtros aplicados.
                        <br><a href="mis_tickets.php">Ver todos los tickets</a>
                    <?php else: ?>
                        Aún no has creado ningún ticket.
                        <br><a href="crear_ticket.php" class="btn btn-success mt-3">
                            <i class="fas fa-plus"></i> Crear mi primer ticket
                        </a>
                    <?php endif; ?>
                </p>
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
                        <strong>Advertencia:</strong> Esta acción no se puede deshacer. Se eliminará el ticket y todos sus comentarios.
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
        function confirmarEliminacion(ticketId, ticketNumber) {
            document.getElementById('ticketId').value = ticketId;
            document.getElementById('ticketNumber').textContent = ticketNumber;
            var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            modal.show();
        }
    </script>
</body>
</html>