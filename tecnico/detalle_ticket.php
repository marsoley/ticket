<?php
// tecnico/detalle_ticket.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'Tecnico') {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'];

// Obtener ID del ticket
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 3) {
    header("Location: tickets_asignados.php");
    exit();
}

$ticket_id = (int)$_GET['id'];

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_comment') {
            $comentario = trim($_POST['comentario']);
            
            if (!empty($comentario)) {
                // Insertar comentario
                $stmt = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt, "iis", $ticket_id, $usuario_id, $comentario);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Actualizar fecha de última actualización del ticket
                $stmt2 = mysqli_prepare($conexion, "UPDATE tickets SET fecha_actualizacion = NOW() WHERE id = ?");
                mysqli_stmt_bind_param($stmt2, "i", $ticket_id);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);

                $mensaje_exito = "Comentario agregado exitosamente.";
            } else {
                $mensaje_error = "El comentario no puede estar vacío.";
            }
        }
        
        elseif ($_POST['action'] === 'update_status') {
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
                $comentario_auto = "Estado cambiado a: " . $nuevo_estado . " por " . $usuario_nombre;
                $stmt3 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt3, "iis", $ticket_id, $usuario_id, $comentario_auto);
                mysqli_stmt_execute($stmt3);
                mysqli_stmt_close($stmt3);

                $mensaje_exito = "Estado del ticket actualizado correctamente.";
            } else {
                $mensaje_error = "No tienes permisos para modificar este ticket.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Obtener detalles del ticket
$stmt = mysqli_prepare($conexion, "SELECT t.*, u.nombre as cliente_nombre, u.email as cliente_email, u.telefono as cliente_telefono, d.nombre as nombre_departamento, tech.nombre as tecnico_nombre FROM tickets t LEFT JOIN usuarios u ON t.cliente_id = u.id LEFT JOIN departamentos d ON t.departamento_id = d.id LEFT JOIN usuarios tech ON t.tecnico_asignado_id = tech.id WHERE t.id = ? AND t.tecnico_asignado_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$ticket = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$ticket) {
    header("Location: tickets_asignados.php?error=ticket_no_encontrado");
        exit();
    }

    // Obtener comentarios del ticket
    $stmt = $pdo->prepare("
        SELECT tc.*, u.nombre as usuario_nombre, u.rol
        FROM ticket_comentarios tc
        LEFT JOIN usuarios u ON tc.usuario_id = u.id
        WHERE tc.ticket_id = ?
        ORDER BY tc.fecha_comentario ASC
    ");
    // Obtener comentarios
    $stmt2 = mysqli_prepare($conexion, "SELECT * FROM ticket_comentarios WHERE ticket_id = ? ORDER BY fecha_comentario ASC");
    mysqli_stmt_bind_param($stmt2, "i", $ticket_id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $comentarios = [];
    while ($row = mysqli_fetch_assoc($result2)) {
        $comentarios[] = $row;
    }
    mysqli_stmt_close($stmt2);

    // Obtener archivos adjuntos si existen
    $archivos = [];
    if (!empty($ticket['archivo_adjunto'])) {
        $archivos[] = [
            'nombre' => basename($ticket['archivo_adjunto']),
            'ruta' => $ticket['archivo_adjunto']
        ];
    }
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .ticket-header.cerrado { border-left-color: #28a745; }

        .info-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .status-control {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #dee2e6;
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

        .comment-item.tecnico { border-left-color: #007bff; }
        .comment-item.cliente { border-left-color: #28a745; }
        .comment-item.admin { border-left-color: #dc3545; }

        .comment-header {
            display: flex;
            justify-content: between;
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

        .file-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 6px;
            margin-bottom: 0.5rem;
        }

        .file-item i {
            color: #dc3545;
            margin-right: 0.75rem;
            font-size: 1.25rem;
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
            background: #007bff;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #dee2e6;
        }

        .timeline-marker.tecnico { background: #007bff; }
        .timeline-marker.cliente { background: #28a745; }
        .timeline-marker.admin { background: #dc3545; }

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
                        <a class="nav-link" href="tickets_asignados.php"><i class="fas fa-tasks"></i> Mis Tickets</a>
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
                    <h1><i class="fas fa-ticket-alt"></i> Detalle del Ticket</h1>
                    <p class="mb-0">Gestión completa del ticket asignado</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="tickets_asignados.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                    </a>
                </div>
            </div>
        </div>
    </nav>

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
                            <strong>Técnico Asignado:</strong><br>
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Columna Principal -->
                <div class="col-md-8">
                    <!-- Descripción -->
                    <div class="info-card">
                        <h5><i class="fas fa-align-left"></i> Descripción</h5>
                        <p class="mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($ticket['descripcion']); ?></p>
                    </div>

                    <!-- Archivos Adjuntos -->
                    <?php if (count($archivos) > 0): ?>
                        <div class="info-card">
                            <h5><i class="fas fa-paperclip"></i> Archivos Adjuntos</h5>
                            <?php foreach ($archivos as $archivo): ?>
                                <div class="file-item">
                                    <i class="fas fa-file-pdf"></i>
                                    <div class="flex-grow-1">
                                        <strong><?php echo htmlspecialchars($archivo['nombre']); ?></strong>
                                    </div>
                                    <a href="../<?php echo htmlspecialchars($archivo['ruta']); ?>" 
                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download"></i> Descargar
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Control de Estado -->
                    <?php if ($ticket['estado'] !== 'Cerrado'): ?>
                        <div class="status-control">
                            <h5><i class="fas fa-cogs"></i> Control de Estado</h5>
                            <p class="text-muted">Cambia el estado del ticket según el progreso del trabajo.</p>
                            
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if ($ticket['estado'] === 'Abierto'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="status" value="En Progreso">
                                        <button type="submit" class="btn btn-warning" 
                                                onclick="return confirm('¿Cambiar estado a En Progreso?')">
                                            <i class="fas fa-play"></i> Iniciar Trabajo
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($ticket['estado'] === 'En Progreso'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="status" value="Abierto">
                                        <button type="submit" class="btn btn-secondary" 
                                                onclick="return confirm('¿Regresar a estado Abierto?')">
                                            <i class="fas fa-pause"></i> Pausar
                                        </button>
                                    </form>
                                    
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="status" value="Cerrado">
                                        <button type="submit" class="btn btn-success" 
                                                onclick="return confirm('¿Marcar como resuelto? Esta acción cerrará el ticket.')">
                                            <i class="fas fa-check"></i> Marcar como Resuelto
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Sección de Comentarios -->
                    <div class="comment-section">
                        <h5><i class="fas fa-comments"></i> Comentarios y Actividad</h5>
                        
                        <?php if ($ticket['estado'] !== 'Cerrado'): ?>
                            <!-- Agregar Comentario -->
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="action" value="add_comment">
                                <div class="mb-3">
                                    <label for="comentario" class="form-label">Agregar Comentario:</label>
                                    <textarea class="form-control" id="comentario" name="comentario" rows="3" 
                                              placeholder="Describe el progreso, problemas encontrados o soluciones aplicadas..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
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
                                                        <?php echo htmlspecialchars($comentario['usuario_nombre']); ?>
                                                    </span>
                                                    <span class="badge bg-<?php 
                                                        echo $comentario['rol'] == 'Tecnico' ? 'primary' : 
                                                            ($comentario['rol'] == 'Cliente' ? 'success' : 'danger'); 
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
                                <p class="text-muted">Sé el primero en agregar un comentario sobre este ticket.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Columna Lateral -->
                <div class="col-md-4">
                    <!-- Información del Cliente -->
                    <div class="info-card">
                        <h5><i class="fas fa-user"></i> Información del Cliente</h5>
                        <div class="mb-2">
                            <strong>Nombre:</strong><br>
                            <?php echo htmlspecialchars($ticket['cliente_nombre']); ?>
                        </div>
                        <div class="mb-2">
                            <strong>Email:</strong><br>
                            <a href="mailto:<?php echo htmlspecialchars($ticket['cliente_email']); ?>">
                                <?php echo htmlspecialchars($ticket['cliente_email']); ?>
                            </a>
                        </div>
                        <?php if (!empty($ticket['cliente_telefono'])): ?>
                            <div class="mb-2">
                                <strong>Teléfono:</strong><br>
                                <a href="tel:<?php echo htmlspecialchars($ticket['cliente_telefono']); ?>">
                                    <?php echo htmlspecialchars($ticket['cliente_telefono']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <div>
                            <strong>Departamento:</strong><br>
                            <?php echo htmlspecialchars($ticket['nombre_departamento']); ?>
                        </div>
                    </div>

                    <!-- Detalles del Ticket -->
                    <div class="info-card">
                        <h5><i class="fas fa-info-circle"></i> Detalles del Ticket</h5>
                        <div class="mb-2">
                            <strong>Número:</strong><br>
                            <?php echo htmlspecialchars($ticket['numero_ticket']); ?>
                        </div>
                        <div class="mb-2">
                            <strong>Prioridad:</strong><br>
                            <span class="badge bg-<?php 
                                echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                    ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info'); 
                            ?>">
                                <?php echo $ticket['prioridad']; ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong>Estado:</strong><br>
                            <span class="badge bg-<?php 
                                echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                    ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 'success'); 
                            ?>">
                                <?php echo $ticket['estado']; ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong>Creado:</strong><br>
                            <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])); ?>
                        </div>
                        <div>
                            <strong>Última actualización:</strong><br>
                            <?php echo date('d/m/Y H:i', strtotime($ticket['fecha_actualizacion'])); ?>
                        </div>
                    </div>

                    <!-- Acciones -->
                    <div class="info-card">
                        <h5><i class="fas fa-bolt"></i> Acciones Rápidas</h5>
                        <div class="d-grid gap-2">
                            <a href="tickets_asignados.php" class="btn btn-outline-primary">
                                <i class="fas fa-list"></i> Ver Todos mis Tickets
                            </a>
                            <a href="tickets_asignados.php?estado=En Progreso" class="btn btn-outline-warning">
                                <i class="fas fa-tasks"></i> Tickets En Progreso
                            </a>
                            <a href="mailto:<?php echo htmlspecialchars($ticket['cliente_email']); ?>?subject=Re: <?php echo htmlspecialchars($ticket['asunto']); ?>" 
                               class="btn btn-outline-info">
                                <i class="fas fa-envelope"></i> Contactar Cliente
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-4x text-danger mb-3"></i>
                <h4>Ticket no encontrado</h4>
                <p class="text-muted">El ticket solicitado no existe o no tienes permisos para verlo.</p>
                <a href="tickets_asignados.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                </a>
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
            if (form.querySelector('input[name="action"][value="update_status"]')) {
                form.addEventListener('submit', function(e) {
                    var button = form.querySelector('button[type="submit"]');
                    if (button) {
                        button.disabled = true;
                        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
                    }
                });
            }
        });

        // Auto-resize textarea
        const textarea = document.getElementById('comentario');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        }

        // Scroll to comments when comment is added
        <?php if (isset($mensaje_exito) && strpos($mensaje_exito, 'Comentario') !== false): ?>
            document.querySelector('.comment-section').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    </script>
</body>
</html>