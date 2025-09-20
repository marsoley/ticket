<?php
// tecnico/dashboard.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 3) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario'];

// Obtener estadísticas del técnico
try {
    // Tickets asignados total
    $query = "SELECT COUNT(*) as total FROM tickets WHERE tecnico_asignado_id = $usuario_id";
    $result = obtener_registro($query);
    $total_tickets = $result ? $result['total'] : 0;

    // Tickets pendientes
    $query = "SELECT COUNT(*) as pendientes FROM tickets WHERE tecnico_asignado_id = $usuario_id AND estado IN ('Abierto', 'En Progreso')";
    $result = obtener_registro($query);
    $tickets_pendientes = $result ? $result['pendientes'] : 0;

    // Tickets resueltos
    $query = "SELECT COUNT(*) as resueltos FROM tickets WHERE tecnico_asignado_id = $usuario_id AND estado = 'Resuelto'";
    $result = obtener_registro($query);
    $tickets_resueltos = $result ? $result['resueltos'] : 0;

    // Tickets urgentes
    $query = "SELECT COUNT(*) as urgentes FROM tickets WHERE tecnico_asignado_id = $usuario_id AND prioridad = 'Alta' AND estado != 'Resuelto'";
    $result = obtener_registro($query);
    $tickets_urgentes = $result ? $result['urgentes'] : 0;

    // Últimos tickets asignados
    $query = "SELECT t.*, u.nombre_usuario as cliente_nombre, d.nombre_departamento,
                     CASE 
                         WHEN t.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 'Nuevo'
                         WHEN t.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 3 DAY) THEN 'Reciente'
                         ELSE 'Antiguo'
                     END as antiguedad
              FROM tickets t
              LEFT JOIN usuarios u ON t.usuario_id = u.id
              LEFT JOIN departamentos d ON t.departamento_id = d.id
              WHERE t.tecnico_asignado_id = $usuario_id
              ORDER BY t.fecha_creacion DESC
              LIMIT 10";
    $ultimos_tickets = obtener_registros($query);

} catch(Exception $e) {
    $error = "Error en la consulta: " . $e->getMessage();
    $total_tickets = 0;
    $tickets_pendientes = 0;
    $tickets_resueltos = 0;
    $tickets_urgentes = 0;
    $ultimos_tickets = array();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Técnico - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

        .ticket-card {
            background: white;
            border-radius: 8px;
            border-left: 4px solid #007bff;
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.2s;
        }

        .ticket-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateX(3px);
        }

        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .no-tickets {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tools me-2"></i>Mesa de Trabajo - Técnico
            </a>
            
            <div class="navbar-nav ms-auto">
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
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-tachometer-alt"></i> Panel de Técnico</h1>
                    <p class="mb-0">Bienvenido, <?php echo htmlspecialchars($usuario_nombre); ?>. Gestiona tus tickets asignados.</p>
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
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card text-primary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $total_tickets; ?></div>
                            <div class="stat-label">Total Asignados</div>
                        </div>
                        <i class="fas fa-clipboard-list fa-3x" style="opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $tickets_pendientes; ?></div>
                            <div class="stat-label">Pendientes</div>
                        </div>
                        <i class="fas fa-clock fa-3x" style="opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $tickets_resueltos; ?></div>
                            <div class="stat-label">Resueltos</div>
                        </div>
                        <i class="fas fa-check-circle fa-3x" style="opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-danger">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $tickets_urgentes; ?></div>
                            <div class="stat-label">Urgentes</div>
                        </div>
                        <i class="fas fa-exclamation-triangle fa-3x" style="opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Panel de Tickets Recientes -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-list"></i> Últimos Tickets Asignados</h5>
                        <a href="tickets_asignados.php" class="btn btn-sm btn-primary">Ver Todos</a>
                    </div>
                    <div class="card-body">
                        <?php if (count($ultimos_tickets) > 0): ?>
                            <?php foreach ($ultimos_tickets as $ticket): ?>
                                <div class="ticket-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <h6 class="mb-0 me-2"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></h6>
                                                <span class="badge bg-<?php 
                                                    echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                                        ($ticket['prioridad'] == 'Media' ? 'warning' : 'info'); 
                                                ?> priority-badge me-2">
                                                    <?php echo $ticket['prioridad']; ?>
                                                </span>
                                                <span class="badge bg-<?php 
                                                    echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                                        ($ticket['estado'] == 'En Progreso' ? 'warning' : 'success'); 
                                                ?>">
                                                    <?php echo $ticket['estado']; ?>
                                                </span>
                                            </div>
                                            <h6><?php echo htmlspecialchars($ticket['asunto']); ?></h6>
                                            <p class="text-muted mb-1">
                                                <strong>Cliente:</strong> <?php echo htmlspecialchars($ticket['cliente_nombre']); ?> | 
                                                <strong>Depto:</strong> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> <?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <a href="detalle_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-tickets">
                                <i class="fas fa-clipboard-list fa-3x text-muted"></i>
                                <h5 class="mt-3">No tienes tickets asignados</h5>
                                <p class="text-muted">Los tickets que te asignen aparecerán aquí.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Panel Lateral -->
            <div class="col-md-4">
                <!-- Acciones Rápidas -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt"></i> Acciones Rápidas</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="tickets_asignados.php" class="btn btn-primary">
                                <i class="fas fa-tasks"></i> Ver Mis Tickets
                            </a>
                            <a href="tickets_asignados.php?estado=En Progreso" class="btn btn-warning">
                                <i class="fas fa-spinner"></i> En Progreso
                            </a>
                            <a href="tickets_asignados.php?prioridad=Alta" class="btn btn-danger">
                                <i class="fas fa-exclamation-circle"></i> Tickets Urgentes
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Información del Técnico -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-cog"></i> Mi Información</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($usuario_nombre); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['correo_usuario']); ?></p>
                        <p><strong>Rol:</strong> <span class="badge bg-primary">Técnico</span></p>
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

        // Notificación simple para tickets urgentes
        <?php if ($tickets_urgentes > 0): ?>
            setTimeout(function() {
                alert("Tienes <?php echo $tickets_urgentes; ?> ticket(s) urgente(s) pendiente(s)");
            }, 2000);
        <?php endif; ?>
    </script>
</body>
</html>