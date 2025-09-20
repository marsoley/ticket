<?php
// tecnico/cambiar_estado.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 3) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'];

// Verificar si se proporcionó ID del ticket
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: tickets_asignados.php?error=ticket_invalido");
    exit();
}

$ticket_id = (int)$_GET['id'];

// Procesar el cambio de estado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_estado = $_POST['nuevo_estado'];
    $comentario_adicional = trim($_POST['comentario_adicional']);
    
    // Validar estado
    $estados_validos = ['Abierto', 'En Progreso', 'Cerrado'];
    if (!in_array($nuevo_estado, $estados_validos)) {
        $mensaje_error = "Estado no válido.";
    } else {
        // Verificar que el ticket pertenece al técnico
        $stmt = mysqli_prepare($conexion, "SELECT estado, asunto, numero_ticket FROM tickets WHERE id = ? AND tecnico_asignado_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $ticket_actual = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$ticket_actual) {
            $mensaje_error = "No tienes permisos para modificar este ticket.";
        } else {
            $estado_anterior = $ticket_actual['estado'];

            // Iniciar transacción
            mysqli_begin_transaction($conexion);
            $error_transaccion = false;

            // Actualizar estado del ticket
            $stmt2 = mysqli_prepare($conexion, "UPDATE tickets SET estado = ?, fecha_actualizacion = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "si", $nuevo_estado, $ticket_id);
            if (!mysqli_stmt_execute($stmt2)) $error_transaccion = true;
            mysqli_stmt_close($stmt2);

            // Agregar comentario automático sobre el cambio de estado
            $comentario_auto = "Estado cambiado de '{$estado_anterior}' a '{$nuevo_estado}' por {$usuario_nombre}";
            $stmt3 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
            mysqli_stmt_bind_param($stmt3, "iis", $ticket_id, $usuario_id, $comentario_auto);
            if (!mysqli_stmt_execute($stmt3)) $error_transaccion = true;
            mysqli_stmt_close($stmt3);

            // Agregar comentario adicional si se proporcionó
            if (!empty($comentario_adicional)) {
                $stmt4 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt4, "iis", $ticket_id, $usuario_id, $comentario_adicional);
                if (!mysqli_stmt_execute($stmt4)) $error_transaccion = true;
                mysqli_stmt_close($stmt4);
            }

            // Confirmar o revertir transacción
            if ($error_transaccion) {
                mysqli_rollback($conexion);
                $mensaje_error = "Error al actualizar el estado.";
            } else {
                mysqli_commit($conexion);
                $mensaje_exito = "Estado del ticket actualizado exitosamente de '{$estado_anterior}' a '{$nuevo_estado}'.";
                // Redirigir después de 2 segundos
                echo "<script>setTimeout(function() {window.location.href = 'detalle_ticket.php?id={$ticket_id}';}, 2000);</script>";
            }
        }
    }
}

// Obtener información del ticket

$stmt = mysqli_prepare($conexion, "SELECT t.*, u.nombre as cliente_nombre, d.nombre as nombre_departamento FROM tickets t LEFT JOIN usuarios u ON t.cliente_id = u.id LEFT JOIN departamentos d ON t.departamento_id = d.id WHERE t.id = ? AND t.tecnico_asignado_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$ticket = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$ticket) {
    header("Location: tickets_asignados.php?error=ticket_no_encontrado");
    exit();
}

    // Obtener historial de estados
    // Obtener historial de estados
    $stmt2 = mysqli_prepare($conexion, "SELECT tc.comentario, tc.fecha_comentario, u.nombre as usuario_nombre FROM ticket_comentarios tc JOIN usuarios u ON tc.usuario_id = u.id WHERE tc.ticket_id = ? AND tc.comentario LIKE '%Estado cambiado%' ORDER BY tc.fecha_comentario DESC LIMIT 5");
    mysqli_stmt_bind_param($stmt2, "i", $ticket_id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $historial_estados = [];
    while ($row = mysqli_fetch_assoc($result2)) {
        $historial_estados[] = $row;
    }
    mysqli_stmt_close($stmt2);

// Determinar estados disponibles según el estado actual
$estados_disponibles = [];
if ($ticket) {
    switch ($ticket['estado']) {
        case 'Abierto':
            $estados_disponibles = ['En Progreso'];
            break;
        case 'En Progreso':
            $estados_disponibles = ['Abierto', 'Cerrado'];
            break;
        case 'Cerrado':
            // No se puede cambiar desde cerrado
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Estado del Ticket - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .main-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .ticket-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #007bff;
        }

        .status-flow {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 2rem 0;
            flex-wrap: wrap;
        }

        .status-item {
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin: 0.5rem;
            text-align: center;
            min-width: 120px;
            transition: all 0.3s;
        }

        .status-item.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .status-item.available {
            border-color: #28a745;
            cursor: pointer;
        }

        .status-item.available:hover {
            background: #28a745;
            color: white;
        }

        .status-arrow {
            font-size: 1.5rem;
            color: #6c757d;
            margin: 0 1rem;
        }

        .estado-abierto { background-color: #6c757d !important; }
        .estado-en-progreso { background-color: #ffc107 !important; color: #000 !important; }
        .estado-cerrado { background-color: #28a745 !important; }

        .form-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 2rem;
            margin-top: 2rem;
        }

        .history-item {
            background: white;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-left: 3px solid #007bff;
        }

        .btn-state {
            margin: 0.25rem;
            min-width: 150px;
        }

        @media (max-width: 768px) {
            .status-flow {
                flex-direction: column;
            }
            
            .status-arrow {
                transform: rotate(90deg);
                margin: 1rem 0;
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
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-exchange-alt"></i> Cambiar Estado del Ticket</h1>
                    <p class="mb-0">Actualiza el estado del ticket según el progreso del trabajo</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="detalle_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver al Detalle
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Mensajes -->
        <?php if (isset($mensaje_exito)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                <div class="mt-2">
                    <small><i class="fas fa-info-circle"></i> Serás redirigido al detalle del ticket en unos segundos...</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($mensaje_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($ticket): ?>
            <!-- Información del Ticket -->
            <div class="ticket-info">
                <div class="row">
                    <div class="col-md-8">
                        <h4><?php echo htmlspecialchars($ticket['numero_ticket']); ?> - <?php echo htmlspecialchars($ticket['asunto']); ?></h4>
                        <p class="mb-1"><strong>Cliente:</strong> <?php echo htmlspecialchars($ticket['cliente_nombre']); ?></p>
                        <p class="mb-1"><strong>Departamento:</strong> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?></p>
                        <p class="mb-0"><strong>Prioridad:</strong> 
                            <span class="badge bg-<?php 
                                echo $ticket['prioridad'] == 'Alta' ? 'danger' : 
                                    ($ticket['prioridad'] == 'Media' ? 'warning text-dark' : 'info'); 
                            ?>">
                                <?php echo $ticket['prioridad']; ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <p class="mb-1"><strong>Estado Actual:</strong></p>
                        <span class="badge fs-6 estado-<?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                            <?php echo $ticket['estado']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Flujo de Estados -->
            <div class="main-card">
                <h5 class="text-center mb-4"><i class="fas fa-sitemap"></i> Flujo de Estados del Ticket</h5>
                
                <div class="status-flow">
                    <div class="status-item <?php echo $ticket['estado'] == 'Abierto' ? 'active' : ''; ?>">
                        <i class="fas fa-folder-open fa-2x mb-2"></i>
                        <div><strong>Abierto</strong></div>
                        <small>Ticket creado</small>
                    </div>
                    
                    <i class="fas fa-arrow-right status-arrow"></i>
                    
                    <div class="status-item <?php echo $ticket['estado'] == 'En Progreso' ? 'active' : ''; ?>">
                        <i class="fas fa-cog fa-spin fa-2x mb-2"></i>
                        <div><strong>En Progreso</strong></div>
                        <small>Trabajo iniciado</small>
                    </div>
                    
                    <i class="fas fa-arrow-right status-arrow"></i>
                    
                    <div class="status-item <?php echo $ticket['estado'] == 'Cerrado' ? 'active' : ''; ?>">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <div><strong>Cerrado</strong></div>
                        <small>Problema resuelto</small>
                    </div>
                </div>

                <!-- Formulario de Cambio de Estado -->
                <?php if (count($estados_disponibles) > 0 && !isset($mensaje_exito)): ?>
                    <div class="form-section">
                        <h5><i class="fas fa-edit"></i> Cambiar Estado</h5>
                        <p class="text-muted">Selecciona el nuevo estado para este ticket:</p>
                        
                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label"><strong>Nuevo Estado:</strong></label>
                                <div class="d-flex flex-wrap justify-content-center">
                                    <?php foreach ($estados_disponibles as $estado): ?>
                                        <button type="button" class="btn btn-outline-primary btn-state" 
                                                onclick="selectState('<?php echo $estado; ?>')">
                                            <i class="fas fa-<?php 
                                                echo $estado == 'Abierto' ? 'folder-open' : 
                                                    ($estado == 'En Progreso' ? 'cog' : 'check-circle'); 
                                            ?>"></i>
                                            <?php echo $estado; ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="nuevo_estado" id="nuevo_estado" required>
                            </div>

                            <div class="mb-4">
                                <label for="comentario_adicional" class="form-label">
                                    <strong>Comentario adicional:</strong> <small class="text-muted">(Opcional)</small>
                                </label>
                                <textarea class="form-control" id="comentario_adicional" name="comentario_adicional" 
                                          rows="3" placeholder="Describe el progreso, problemas encontrados o soluciones aplicadas..."></textarea>
                                <div class="form-text">
                                    Este comentario se agregará junto con el cambio de estado automático.
                                </div>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-success btn-lg" id="submitBtn" disabled>
                                    <i class="fas fa-save"></i> Confirmar Cambio de Estado
                                </button>
                                <a href="detalle_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-secondary btn-lg ms-3">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>

                <?php elseif ($ticket['estado'] == 'Cerrado'): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle"></i>
                        <strong>Este ticket está cerrado.</strong><br>
                        No se pueden realizar más cambios de estado.
                    </div>

                <?php elseif (isset($mensaje_exito)): ?>
                    <div class="text-center">
                        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                        <h4>Estado actualizado exitosamente</h4>
                        <p class="text-muted">El estado del ticket ha sido cambiado correctamente.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Historial de Estados -->
            <?php if (count($historial_estados) > 0): ?>
                <div class="main-card">
                    <h5><i class="fas fa-history"></i> Historial de Cambios de Estado</h5>
                    <?php foreach ($historial_estados as $historial): ?>
                        <div class="history-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($historial['comentario']); ?></strong>
                                </div>
                                <small class="text-muted">
                                    <?php echo tiempo_transcurrido($historial['fecha_comentario']); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-4x text-danger mb-3"></i>
                <h4>Ticket no encontrado</h4>
                <p class="text-muted">El ticket solicitado no existe o no tienes permisos para modificarlo.</p>
                <a href="tickets_asignados.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectState(estado) {
            // Remover selección anterior
            document.querySelectorAll('.btn-state').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            });
            
            // Agregar selección al botón clickeado
            event.target.classList.remove('btn-outline-primary');
            event.target.classList.add('btn-primary');
            
            // Establecer valor en input hidden
            document.getElementById('nuevo_estado').value = estado;
            
            // Habilitar botón de submit
            document.getElementById('submitBtn').disabled = false;
            
            // Actualizar texto del botón
            const iconos = {
                'Abierto': 'folder-open',
                'En Progreso': 'cog',
                'Cerrado': 'check-circle'
            };
            
            document.getElementById('submitBtn').innerHTML = 
                `<i class="fas fa-save"></i> Cambiar a: ${estado}`;
        }

        // Confirmar antes de enviar
        document.querySelector('form').addEventListener('submit', function(e) {
            const nuevoEstado = document.getElementById('nuevo_estado').value;
            
            if (!confirm(`¿Estás seguro de cambiar el estado a "${nuevoEstado}"?`)) {
                e.preventDefault();
                return;
            }
            
            // Deshabilitar botón y mostrar loading
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando estado...';
        });

        // Auto-dismiss alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                if (!alert.classList.contains('alert-success')) {
                    var bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);
    </script>
</body>
</html>