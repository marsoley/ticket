<?php
// tecnico/agregar_comentario.php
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

// Procesar el comentario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comentario = trim($_POST['comentario']);
    $tipo_comentario = $_POST['tipo_comentario'];
    $cambiar_estado = isset($_POST['cambiar_estado']) ? $_POST['cambiar_estado'] : null;
    
    if (empty($comentario)) {
        $mensaje_error = "El comentario no puede estar vacío.";
    } else {
        // Verificar que el ticket pertenece al técnico
        $stmt = mysqli_prepare($conexion, "SELECT id, estado, asunto, numero_ticket FROM tickets WHERE id = ? AND tecnico_asignado_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $ticket_actual = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$ticket_actual) {
            $mensaje_error = "No tienes permisos para comentar en este ticket.";
        } else {
            // Iniciar transacción
            mysqli_begin_transaction($conexion);
            $error_transaccion = false;

            // Formatear comentario según el tipo
            $comentario_formateado = $comentario;
            switch ($tipo_comentario) {
                case 'progreso':
                    $comentario_formateado = "📈 PROGRESO: " . $comentario;
                    break;
                case 'problema':
                    $comentario_formateado = "⚠️ PROBLEMA: " . $comentario;
                    break;
                case 'solucion':
                    $comentario_formateado = "✅ SOLUCIÓN: " . $comentario;
                    break;
                case 'nota':
                    $comentario_formateado = "📝 NOTA: " . $comentario;
                    break;
            }

            // Agregar comentario
            $stmt2 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
            mysqli_stmt_bind_param($stmt2, "iis", $ticket_id, $usuario_id, $comentario_formateado);
            if (!mysqli_stmt_execute($stmt2)) $error_transaccion = true;
            mysqli_stmt_close($stmt2);

            // Cambiar estado si se solicitó
            if (!empty($cambiar_estado) && $cambiar_estado !== $ticket_actual['estado']) {
                $stmt3 = mysqli_prepare($conexion, "UPDATE tickets SET estado = ?, fecha_actualizacion = NOW() WHERE id = ?");
                mysqli_stmt_bind_param($stmt3, "si", $cambiar_estado, $ticket_id);
                if (!mysqli_stmt_execute($stmt3)) $error_transaccion = true;
                mysqli_stmt_close($stmt3);

                // Agregar comentario automático sobre el cambio de estado
                $comentario_estado = "Estado cambiado de '{$ticket_actual['estado']}' a '{$cambiar_estado}' por {$usuario_nombre}";
                $stmt4 = mysqli_prepare($conexion, "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) VALUES (?, ?, ?, NOW())");
                mysqli_stmt_bind_param($stmt4, "iis", $ticket_id, $usuario_id, $comentario_estado);
                if (!mysqli_stmt_execute($stmt4)) $error_transaccion = true;
                mysqli_stmt_close($stmt4);
            }

            // Actualizar fecha de última actualización del ticket
            $stmt5 = mysqli_prepare($conexion, "UPDATE tickets SET fecha_actualizacion = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt5, "i", $ticket_id);
            if (!mysqli_stmt_execute($stmt5)) $error_transaccion = true;
            mysqli_stmt_close($stmt5);

            // Confirmar o revertir transacción
            if ($error_transaccion) {
                mysqli_rollback($conexion);
                $mensaje_error = "Error al agregar el comentario.";
            } else {
                mysqli_commit($conexion);
                $mensaje_exito = "Comentario agregado exitosamente.";
                // Redirigir después de 2 segundos
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'detalle_ticket.php?id={$ticket_id}#comentarios';
                    }, 2000);
                </script>";
                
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

    // Obtener últimos comentarios
    $stmt2 = mysqli_prepare($conexion, "SELECT tc.comentario, tc.fecha_comentario, u.nombre as usuario_nombre, u.rol FROM ticket_comentarios tc JOIN usuarios u ON tc.usuario_id = u.id WHERE tc.ticket_id = ? ORDER BY tc.fecha_comentario DESC LIMIT 5");
    mysqli_stmt_bind_param($stmt2, "i", $ticket_id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $ultimos_comentarios = [];
    while ($row = mysqli_fetch_assoc($result2)) {
        $ultimos_comentarios[] = $row;
    }
    mysqli_stmt_close($stmt2);

// Plantillas de comentarios predefinidas
$plantillas_comentarios = [
    'progreso' => [
        'He iniciado el diagnóstico del problema reportado.',
        'Estoy trabajando en la implementación de la solución.',
        'He completado el 50% del trabajo solicitado.',
        'El problema está siendo investigado en detalle.',
        'Progreso actualizado: se ha avanzado significativamente.'
    ],
    'problema' => [
        'Se ha identificado un problema adicional que requiere atención.',
        'El problema es más complejo de lo inicialmente estimado.',
        'Se necesita información adicional del cliente para continuar.',
        'Hay dependencias externas que están causando demoras.',
        'Se encontraron complicaciones técnicas imprevistas.'
    ],
    'solucion' => [
        'Problema resuelto satisfactoriamente.',
        'Se ha implementado la solución solicitada.',
        'El sistema está funcionando correctamente tras las correcciones.',
        'Se han aplicado las configuraciones necesarias.',
        'La solución ha sido probada y validada exitosamente.'
    ],
    'nota' => [
        'Se recomienda hacer seguimiento en los próximos días.',
        'Documentación actualizada para referencia futura.',
        'Se ha coordinado con otros departamentos según sea necesario.',
        'Cliente notificado sobre los cambios realizados.',
        'Ticket listo para revisión y cierre.'
    ]
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Comentario - Mesa de Trabajo</title>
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

        .comment-type-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .comment-type-btn {
            border: 2px solid #dee2e6;
            background: white;
            color: #6c757d;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            min-width: 120px;
        }

        .comment-type-btn:hover {
            border-color: #007bff;
            color: #007bff;
        }

        .comment-type-btn.active {
            background: #007bff;
            border-color: #007bff;
            color: white;
        }

        .comment-type-btn.progreso.active { background: #17a2b8; border-color: #17a2b8; }
        .comment-type-btn.problema.active { background: #ffc107; border-color: #ffc107; color: #000; }
        .comment-type-btn.solucion.active { background: #28a745; border-color: #28a745; }
        .comment-type-btn.nota.active { background: #6f42c1; border-color: #6f42c1; }

        .template-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            display: none;
        }

        .template-section.active {
            display: block;
        }

        .template-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .template-item:hover {
            border-color: #007bff;
            background: #f8f9fc;
        }

        .recent-comments {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
        }

        .comment-item {
            background: white;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border-left: 3px solid #007bff;
        }

        .comment-item.tecnico { border-left-color: #007bff; }
        .comment-item.cliente { border-left-color: #28a745; }
        .comment-item.admin { border-left-color: #dc3545; }

        .status-change-section {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .comment-type-selector {
                justify-content: center;
            }
            
            .comment-type-btn {
                min-width: 100px;
                font-size: 0.875rem;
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
                    <h1><i class="fas fa-comment-plus"></i> Agregar Comentario</h1>
                    <p class="mb-0">Agrega actualizaciones y notas sobre el progreso del ticket</p>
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
                        <p class="mb-0"><strong>Departamento:</strong> <?php echo htmlspecialchars($ticket['nombre_departamento']); ?></p>
                    </div>
                    <div class="col-md-4 text-end">
                        <p class="mb-1"><strong>Estado:</strong></p>
                        <span class="badge fs-6 bg-<?php 
                            echo $ticket['estado'] == 'Abierto' ? 'secondary' : 
                                ($ticket['estado'] == 'En Progreso' ? 'warning text-dark' : 'success'); 
                        ?>">
                            <?php echo $ticket['estado']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Formulario de Comentario -->
            <div class="main-card">
                <h5><i class="fas fa-comment-dots"></i> Nuevo Comentario</h5>
                
                <form method="POST" id="commentForm">
                    <!-- Selector de Tipo de Comentario -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Tipo de comentario:</strong></label>
                        <div class="comment-type-selector">
                            <div class="comment-type-btn progreso" onclick="selectCommentType('progreso')">
                                <i class="fas fa-chart-line"></i><br>
                                <small>Progreso</small>
                            </div>
                            <div class="comment-type-btn problema" onclick="selectCommentType('problema')">
                                <i class="fas fa-exclamation-triangle"></i><br>
                                <small>Problema</small>
                            </div>
                            <div class="comment-type-btn solucion" onclick="selectCommentType('solucion')">
                                <i class="fas fa-check-circle"></i><br>
                                <small>Solución</small>
                            </div>
                            <div class="comment-type-btn nota" onclick="selectCommentType('nota')">
                                <i class="fas fa-sticky-note"></i><br>
                                <small>Nota</small>
                            </div>
                        </div>
                        <input type="hidden" name="tipo_comentario" id="tipo_comentario" value="progreso">
                    </div>

                    <!-- Plantillas de Comentarios -->
                    <?php foreach ($plantillas_comentarios as $tipo => $plantillas): ?>
                        <div class="template-section" id="templates-<?php echo $tipo; ?>">
                            <h6><i class="fas fa-lightbulb"></i> Plantillas sugeridas:</h6>
                            <?php foreach ($plantillas as $plantilla): ?>
                                <div class="template-item" onclick="useTemplate('<?php echo htmlspecialchars($plantilla, ENT_QUOTES); ?>')">
                                    <?php echo htmlspecialchars($plantilla); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Área de Comentario -->
                    <div class="mb-3">
                        <label for="comentario" class="form-label"><strong>Comentario:</strong></label>
                        <textarea class="form-control" id="comentario" name="comentario" rows="5" 
                                  placeholder="Describe el progreso, problemas encontrados, soluciones aplicadas o notas importantes..." required></textarea>
                        <div class="form-text">
                            <i class="fas fa-info-circle"></i> Sé específico y detallado para ayudar al cliente y otros técnicos.
                        </div>
                    </div>

                    <!-- Cambio de Estado (opcional) -->
                    <?php if ($ticket['estado'] !== 'Cerrado'): ?>
                        <div class="status-change-section">
                            <h6><i class="fas fa-exchange-alt"></i> ¿Cambiar estado del ticket? (Opcional)</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="cambiar_estado" value="" id="no_cambiar" checked>
                                <label class="form-check-label" for="no_cambiar">
                                    Mantener estado actual (<?php echo $ticket['estado']; ?>)
                                </label>
                            </div>
                            
                            <?php if ($ticket['estado'] === 'Abierto'): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="cambiar_estado" value="En Progreso" id="en_progreso">
                                    <label class="form-check-label" for="en_progreso">
                                        <i class="fas fa-play text-warning"></i> Cambiar a "En Progreso"
                                    </label>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($ticket['estado'] === 'En Progreso'): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="cambiar_estado" value="Abierto" id="abierto">
                                    <label class="form-check-label" for="abierto">
                                        <i class="fas fa-pause text-secondary"></i> Regresar a "Abierto"
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="cambiar_estado" value="Cerrado" id="cerrado">
                                    <label class="form-check-label" for="cerrado">
                                        <i class="fas fa-check text-success"></i> Marcar como "Cerrado"
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Botones -->
                    <div class="text-center">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-comment-plus"></i> Agregar Comentario
                        </button>
                        <a href="detalle_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-secondary btn-lg ms-3">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>

            <!-- Comentarios Recientes -->
            <?php if (count($ultimos_comentarios) > 0): ?>
                <div class="recent-comments">
                    <h5><i class="fas fa-history"></i> Comentarios Recientes</h5>
                    <?php foreach ($ultimos_comentarios as $comentario): ?>
                        <div class="comment-item <?php echo strtolower($comentario['rol']); ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <strong><?php echo htmlspecialchars($comentario['usuario_nombre']); ?></strong>
                                <span class="badge bg-<?php 
                                    echo $comentario['rol'] == 'Tecnico' ? 'primary' : 
                                        ($comentario['rol'] == 'Cliente' ? 'success' : 'danger'); 
                                ?>">
                                    <?php echo $comentario['rol']; ?>
                                </span>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($comentario['comentario']); ?></p>
                            <small class="text-muted">
                                <i class="fas fa-clock"></i> <?php echo tiempo_transcurrido($comentario['fecha_comentario']); ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-exclamation-triangle fa-4x text-danger mb-3"></i>
                <h4>Ticket no encontrado</h4>
                <p class="text-muted">El ticket solicitado no existe o no tienes permisos para comentar en él.</p>
                <a href="tickets_asignados.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Tickets
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Seleccionar tipo de comentario
        function selectCommentType(type) {
            // Remover clase active de todos los botones
            document.querySelectorAll('.comment-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Agregar clase active al botón seleccionado
            document.querySelector(`.comment-type-btn.${type}`).classList.add('active');
            
            // Actualizar input hidden
            document.getElementById('tipo_comentario').value = type;
            
            // Mostrar plantillas correspondientes
            document.querySelectorAll('.template-section').forEach(section => {
                section.classList.remove('active');
            });
            document.getElementById(`templates-${type}`).classList.add('active');
        }

        // Usar plantilla
        function useTemplate(template) {
            const textarea = document.getElementById('comentario');
            if (textarea.value.trim() === '') {
                textarea.value = template;
            } else {
                if (confirm('¿Reemplazar el contenido actual con esta plantilla?')) {
                    textarea.value = template;
                }
            }
            textarea.focus();
        }

        // Inicializar con tipo progreso
        selectCommentType('progreso');

        // Auto-resize textarea
        const textarea = document.getElementById('comentario');
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        // Confirmar envío
        document.getElementById('commentForm').addEventListener('submit', function(e) {
            const comentario = document.getElementById('comentario').value.trim();
            const tipo = document.getElementById('tipo_comentario').value;
            
            if (comentario.length < 10) {
                e.preventDefault();
                alert('El comentario debe tener al menos 10 caracteres.');
                return;
            }
            
            if (!confirm(`¿Agregar este comentario de tipo "${tipo}"?`)) {
                e.preventDefault();
                return;
            }
            
            // Deshabilitar botón y mostrar loading
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Agregando comentario...';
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