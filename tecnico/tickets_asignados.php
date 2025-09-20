<?php
// tecnico/tickets_asignados.php
session_start();
require_once '../config/conexion.php';
// Usar $conexion en vez de $pdo
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 3) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'];

// Procesar cambio de estado si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $ticket_id = (int)$_POST['ticket_id'];
        $nuevo_estado = $_POST['status'];
        
        // Verificar que el ticket pertenece al técnico
        $stmt = mysqli_prepare($conexion, "SELECT id FROM tickets WHERE id = ? AND tecnico_asignado_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            // Actualizar estado
            $stmt2 = mysqli_prepare($conexion, "UPDATE tickets SET estado = ?, fecha_actualizacion = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "si", $nuevo_estado, $ticket_id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);

            // Agregar comentario automático
            $comentario = "Estado cambiado a: " . $nuevo_estado;
            $stmt3 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
            mysqli_stmt_bind_param($stmt3, "iis", $ticket_id, $usuario_id, $comentario);
            mysqli_stmt_execute($stmt3);
            mysqli_stmt_close($stmt3);

            $mensaje_exito = "Estado del ticket actualizado correctamente.";
        } else {
            $mensaje_error = "No tienes permisos para modificar este ticket.";
        }
        mysqli_stmt_close($stmt);
    }
}

// Filtros
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_prioridad = isset($_GET['prioridad']) ? $_GET['prioridad'] : '';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Construir consulta con filtros
$where_conditions = ["t.tecnico_asignado_id = ?"];
$params = [$usuario_id];

if (!empty($filtro_estado)) {
    $where_conditions[] = "t.estado = ?";
    $params[] = $filtro_estado;
}

if (!empty($filtro_prioridad)) {
    $where_conditions[] = "t.prioridad = ?";
    $params[] = $filtro_prioridad;
}

if (!empty($busqueda)) {
    $where_conditions[] = "(t.numero_ticket LIKE ? OR t.asunto LIKE ? OR u.nombre LIKE ?)";
    $busqueda_param = "%$busqueda%";
    $params[] = $busqueda_param;
    $params[] = $busqueda_param;
    $params[] = $busqueda_param;
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Obtener tickets con filtros
$query = "SELECT t.*, u.nombre as cliente_nombre, u.email as cliente_email, d.nombre as nombre_departamento, (SELECT COUNT(*) FROM ticket_comentarios tc WHERE tc.ticket_id = t.id) as total_comentarios FROM tickets t LEFT JOIN usuarios u ON t.cliente_id = u.id LEFT JOIN departamentos d ON t.departamento_id = d.id $where_clause ORDER BY FIELD(t.estado, 'Abierto', 'En Progreso', 'Cerrado'), FIELD(t.prioridad, 'Alta', 'Media', 'Baja'), t.fecha_creacion DESC";
$stmt = mysqli_prepare($conexion, $query);

// Construir los tipos para bind_param
$types = str_repeat('s', count($params));
// Si sabes que algunos son int, puedes ajustar manualmente
foreach ($params as $i => $p) {
    if (is_int($p)) {
        $types[$i] = 'i';
    }
}
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$tickets = [];
while ($row = mysqli_fetch_assoc($result)) {
    $tickets[] = $row;
}
mysqli_stmt_close($stmt);

// Estadísticas rápidas
$stmt = mysqli_prepare($conexion, "SELECT COUNT(*) as total, SUM(CASE WHEN estado = 'Abierto' THEN 1 ELSE 0 END) as abiertos, SUM(CASE WHEN estado = 'En Progreso' THEN 1 ELSE 0 END) as en_progreso, SUM(CASE WHEN estado = 'Cerrado' THEN 1 ELSE 0 END) as cerrados, SUM(CASE WHEN prioridad = 'Alta' AND estado != 'Cerrado' THEN 1 ELSE 0 END) as urgentes FROM tickets WHERE tecnico_asignado_id = ?");
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$estadisticas = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Tickets Asignados - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }

        .stat-card.total { border-top-color: #007bff; }
        .stat-card.abiertos { border-top-color: #6c757d; }
        .stat-card.en-progreso { border-top-color: #ffc107; }
        .stat-card.cerrados { border-top-color: #28a745; }
        .stat-card.urgentes { border-top-color: #dc3545; }

        .filters-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .ticket-row {
            background: white;
            border-radius: 8px;
            margin-bottom: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
            transition: all 0.2s;
        }

        .ticket-row:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateX(3px);
        }

        .ticket-row.abierto { border-left-color: #6c757d; }
        .ticket-row.en-progreso { border-left-color: #ffc107; }
        .ticket-row.cerrado { border-left-color: #28a745; opacity: 0.9; }

        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }

        .ticket-actions .btn {
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
        }

        .no-tickets {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .quick-status-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-sm-custom {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }

        @media (max-width: 768px) {
            .ticket-actions {
                margin-top: 1rem;
            }
            
            .quick-status-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-tools me-2"></i>Mesa de Trabajo - Técnico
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
                        <a class="nav-link active" href="tickets_asignados.php"><i class="fas fa-tasks"></i> Mis Tickets</a>
                    </li>
                </ul>
                
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?>
                        </a>
                        <ul class="dropdown-menu">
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
                    <h1><i class="fas fa-tasks"></i> Mis Tickets Asignados</h1>
                    <p class="mb-0">Gestiona todos los tickets que tienes asignados</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver al Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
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

        <!-- Estadísticas -->
        <div class="row stats-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card total">
                    <h3 class="text-primary"><?php echo $estadisticas['total']; ?></h3>
                    <small>Total</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card abiertos">
                    <h3 class="text-secondary"><?php echo $estadisticas['abiertos']; ?></h3>
                    <small>Abiertos</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card en-progreso">
                    <h3 class="text-warning"><?php echo $estadisticas['en_progreso']; ?></h3>
                    <small>En Progreso</small>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card cerrados">
                    <h3 class="text-success"><?php echo $estadisticas['cerrados']; ?></h3>
                    <small>Cerrados</small>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="stat-card urgentes">
                    <h3 class="text-danger"><?php echo $estadisticas['urgentes']; ?></h3>
                    <small>Tickets Urgentes Pendientes</small>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Buscar:</label>
                    <input type="text" class="form-control" name="buscar" 
                           value="<?php echo htmlspecialchars($busqueda); ?>" 
                           placeholder="Ticket, asunto o cliente...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Estado:</label>
                    <select class="form-select" name="estado">
                        <option value="">Todos</option>
                        <option value="Abierto" <?php echo $filtro_estado === 'Abierto' ? 'selected' : ''; ?>>Abierto</option>
                        <option value="En Progreso" <?php echo $filtro_estado === 'En Progreso' ? 'selected' : ''; ?>>En Progreso</option>
                        <option value="Cerrado" <?php echo $filtro_estado === 'Cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Prioridad:</label>
                    <select class="form-select" name="prioridad">
                        <option value="">Todas</option>
                        <option value="Alta" <?php echo $filtro_prioridad === 'Alta' ? 'selected' : ''; ?>>Alta</option>
                        <option value="Media" <?php echo $filtro_prioridad === 'Media' ? 'selected' : ''; ?>>Media</option>
                        <option value="Baja" <?php echo $filtro_prioridad === 'Baja' ? 'selected' : ''; ?>>Baja</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="tickets_asignados.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Accesos rápidos:</label>
                    <div class="d-flex flex-column gap-1">
                        <a href="?estado=En Progreso" class="btn btn-sm btn-warning btn-sm-custom">En Progreso</a>
                        <a href="?prioridad=Alta" class="btn btn-sm btn-danger btn-sm-custom">Urgentes</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lista de Tickets -->
        <?php if (count($tickets) > 0): ?>
            <div class="row">
                <?php foreach ($tickets as $ticket): ?>
                    <div class="col-12">
                        <div class="ticket-row <?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center mb-2">
                                        <h5 class="mb-0 me-3"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></h5>
                                        <span class="badge bg-<?php 
                                            echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                                ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info'); 
                                        ?> priority-badge me-2">
                                            <?php echo $ticket['prioridad']; ?>
                                        </span>
                                        <span class="badge bg-<?php 
                                            echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                                ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 'success'); 
                                        ?> status-badge">
                                            <?php echo $ticket['estado']; ?>
                                        </span>
                                    </div>
                                    
                                    <h6 class="mb-2"><?php echo htmlspecialchars($ticket['asunto']); ?></h6>
                                    
                                    <div class="row text-muted small">
                                        <div class="col-md-6">
                                            <i class="fas fa-user"></i> <strong>Cliente:</strong> <?php echo htmlspecialchars($ticket['cliente_nombre']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <i class="fas fa-building"></i> <strong>Depto:</strong> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row text-muted small mt-1">
                                        <div class="col-md-6">
                                            <i class="fas fa-clock"></i> <?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <i class="fas fa-comments"></i> <?php echo $ticket['total_comentarios']; ?> comentarios
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="ticket-actions text-end">
                                        <a href="detalle_ticket.php?id=<?php echo $ticket['id']; ?>" 
                                           class="btn btn-sm btn-info" title="Ver detalles">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        
                                        <?php if ($ticket['estado'] !== 'Cerrado'): ?>
                                            <div class="quick-status-buttons mt-2">
                                                <?php if ($ticket['estado'] === 'Abierto'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                                        <input type="hidden" name="status" value="En Progreso">
                                                        <button type="submit" class="btn btn-sm btn-warning" 
                                                                onclick="return confirm('¿Cambiar estado a En Progreso?')">
                                                            <i class="fas fa-play"></i> Iniciar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <?php if ($ticket['estado'] === 'En Progreso'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                                        <input type="hidden" name="status" value="Cerrado">
                                                        <button type="submit" class="btn btn-sm btn-success" 
                                                                onclick="return confirm('¿Marcar como resuelto?')">
                                                            <i class="fas fa-check"></i> Resolver
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-tickets">
                <i class="fas fa-clipboard-list fa-4x mb-3"></i>
                <h4>No se encontraron tickets</h4>
                <p>
                    <?php if (!empty($busqueda) || !empty($filtro_estado) || !empty($filtro_prioridad)): ?>
                        No hay tickets que coincidan con los filtros aplicados.
                        <br><a href="tickets_asignados.php">Ver todos los tickets</a>
                    <?php else: ?>
                        Aún no tienes tickets asignados.
                        <br><a href="dashboard.php">Volver al dashboard</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Confirmar cambios de estado
        document.querySelectorAll('form[method="POST"]').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                var button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
                }
            });
        });
    </script>
</body>
</html>