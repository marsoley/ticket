<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        exit();
    }
    header("Location: ../dashboard.php?error=metodo_invalido");
    exit();
}

// Obtener datos del formulario
$ticket_id = isset($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : 0;
$tecnico_id = isset($_POST['tecnico_id']) ? (int)$_POST['tecnico_id'] : 0;
$comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';
$notificar = isset($_POST['notificar']) ? true : false;
$ajax = isset($_POST['ajax']) || isset($_GET['ajax']);

// Validaciones básicas
$errores = array();

if ($ticket_id <= 0) {
    $errores[] = "ID de ticket inválido";
}

if ($tecnico_id <= 0) {
    $errores[] = "Debe seleccionar un técnico";
}

// Si hay errores y es AJAX
if (!empty($errores) && $ajax) {
    echo json_encode([
        'success' => false, 
        'message' => implode(". ", $errores)
    ]);
    exit();
}

// Si hay errores y no es AJAX
if (!empty($errores)) {
    $mensaje_error = implode(". ", $errores);
    header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje_error));
    exit();
}

try {
    // Verificar que el ticket existe y no está cerrado
    $ticket = obtener_registro("
        SELECT t.*, u.nombre_usuario as cliente_nombre, u.correo_usuario as cliente_correo,
               d.nombre_departamento
        FROM tickets t
        INNER JOIN usuarios u ON t.usuario_id = u.id
        INNER JOIN departamentos d ON t.departamento_id = d.id
        WHERE t.id = $ticket_id
    ");
    
    if (!$ticket) {
        $mensaje = "El ticket no existe";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Verificar que el ticket no esté cerrado
    if ($ticket['estado'] === 'Cerrado') {
        $mensaje = "No se puede asignar un ticket cerrado";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Verificar que el técnico existe y está activo
    $tecnico = obtener_registro("
        SELECT * FROM usuarios 
        WHERE id = $tecnico_id AND rol_id = 3 AND activo = 1
    ");
    
    if (!$tecnico) {
        $mensaje = "El técnico seleccionado no existe o no está activo";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Verificar si el ticket ya está asignado al mismo técnico
    if ($ticket['tecnico_asignado_id'] == $tecnico_id) {
        $mensaje = "El ticket ya está asignado a este técnico";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Realizar la asignación
    $comentario_limpio = !empty($comentario) ? limpiar_string($comentario) : '';
    $nuevo_estado = $ticket['estado'] === 'Abierto' ? 'En Progreso' : $ticket['estado'];
    
    // Actualizar el ticket
    $query_update = "
        UPDATE tickets 
        SET tecnico_asignado_id = $tecnico_id, 
            estado = '$nuevo_estado',
            fecha_actualizacion = NOW()
        WHERE id = $ticket_id
    ";
    
    if (!ejecutar_consulta($query_update)) {
        $mensaje = "Error al asignar el ticket";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Agregar comentario si se proporcionó
    if (!empty($comentario_limpio)) {
        $query_comentario = "
            INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
            VALUES ($ticket_id, " . $_SESSION['usuario_id'] . ", '$comentario_limpio', 1, NOW())
        ";
        ejecutar_consulta($query_comentario);
    }
    
    // Agregar comentario del sistema sobre la asignación
    $comentario_sistema = "Ticket asignado a " . $tecnico['nombre_usuario'] . " por " . $_SESSION['nombre_usuario'];
    $query_comentario_sistema = "
        INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
        VALUES ($ticket_id, " . $_SESSION['usuario_id'] . ", '$comentario_sistema', 1, NOW())
    ";
    ejecutar_consulta($query_comentario_sistema);
    
    // Log de la asignación
    error_log("Ticket asignado: Ticket #" . $ticket['numero_ticket'] . " asignado a " . $tecnico['nombre_usuario'] . " por " . $_SESSION['nombre_usuario'] . " - " . date('Y-m-d H:i:s'));
    
    // Enviar notificación por correo si está habilitada
    if ($notificar) {
        $resultado_email = enviarNotificacionAsignacion($ticket, $tecnico, $comentario_limpio);
        
        if (!$resultado_email) {
            error_log("Error al enviar notificación de asignación a: " . $tecnico['correo_usuario']);
        }
    }
    
    // Respuesta exitosa
    $mensaje_exito = "Ticket asignado correctamente a " . $tecnico['nombre_usuario'];
    
    if ($ajax) {
        echo json_encode([
            'success' => true, 
            'message' => $mensaje_exito,
            'ticket_id' => $ticket_id,
            'tecnico_id' => $tecnico_id,
            'tecnico_nombre' => $tecnico['nombre_usuario']
        ]);
        exit();
    }
    
    // Redirigir según el origen
    $redirect = isset($_POST['redirect']) ? $_POST['redirect'] : '../asignar_tickets.php';
    header("Location: $redirect?mensaje=" . urlencode($mensaje_exito) . "&tipo=exito");
    exit();
    
} catch (Exception $e) {
    // Error general
    error_log("Error asignando ticket: " . $e->getMessage());
    $mensaje = "Error interno del sistema";
    
    if ($ajax) {
        echo json_encode(['success' => false, 'message' => $mensaje]);
        exit();
    }
    
    header("Location: ../asignar_tickets.php?error=" . urlencode($mensaje));
    exit();
}

/**
 * Función para enviar notificación de asignación por correo
 */
function enviarNotificacionAsignacion($ticket, $tecnico, $comentario = '') {
    try {
        $asunto = "Nuevo ticket asignado: " . $ticket['numero_ticket'];
        
        $mensaje = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #2563eb; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background-color: #f8fafc; }
                .ticket-info { background-color: #ffffff; padding: 15px; border-radius: 5px; margin: 20px 0; }
                .priority-" . strtolower($ticket['prioridad']) . " { 
                    border-left: 4px solid " . obtener_color_prioridad($ticket['prioridad']) . "; 
                }
                .footer { text-align: center; padding: 20px; color: #64748b; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Nuevo Ticket Asignado</h1>
                    <p>Sistema de Mesa de Ayuda</p>
                </div>
                <div class='content'>
                    <h2>Hola, " . htmlspecialchars($tecnico['nombre_usuario']) . "</h2>
                    <p>Se te ha asignado un nuevo ticket que requiere tu atención:</p>
                    
                    <div class='ticket-info priority-" . strtolower($ticket['prioridad']) . "'>
                        <h3>Información del Ticket</h3>
                        <p><strong>Número:</strong> " . htmlspecialchars($ticket['numero_ticket']) . "</p>
                        <p><strong>Asunto:</strong> " . htmlspecialchars($ticket['asunto']) . "</p>
                        <p><strong>Cliente:</strong> " . htmlspecialchars($ticket['cliente_nombre']) . "</p>
                        <p><strong>Departamento:</strong> " . htmlspecialchars($ticket['nombre_departamento']) . "</p>
                        <p><strong>Prioridad:</strong> <span style='color: " . obtener_color_prioridad($ticket['prioridad']) . ";'>" . $ticket['prioridad'] . "</span></p>
                        <p><strong>Estado:</strong> " . $ticket['estado'] . "</p>
                        <p><strong>Fecha de creación:</strong> " . date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])) . "</p>
                    </div>
                    
                    <div class='ticket-info'>
                        <h3>Descripción del Problema</h3>
                        <p>" . nl2br(htmlspecialchars($ticket['descripcion'])) . "</p>
                    </div>
                    
                    " . (!empty($comentario) ? "
                    <div class='ticket-info'>
                        <h3>Comentario del Administrador</h3>
                        <p>" . nl2br(htmlspecialchars($comentario)) . "</p>
                    </div>
                    " : "") . "
                    
                    <p>
                        <a href='" . SITE_URL . "tecnico/dashboard.php' 
                           style='background-color: #2563eb; color: white; padding: 10px 20px; 
                                  text-decoration: none; border-radius: 5px; display: inline-block;'>
                            Ver Ticket en el Sistema
                        </a>
                    </p>
                    
                    <p><strong>Recordatorio:</strong> Por favor, revisa el ticket lo antes posible y actualiza su estado según corresponda.</p>
                </div>
                <div class='footer'>
                    <p>Este es un mensaje automático del Sistema de Mesa de Ayuda</p>
                    <p>Fecha: " . date('d/m/Y H:i') . "</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Headers para correo HTML
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Mesa de Ayuda <' . ADMIN_EMAIL . '>' . "\r\n";
        
        // Enviar correo al técnico
        $resultado_tecnico = mail($tecnico['correo_usuario'], $asunto, $mensaje, $headers);
        
        // También notificar al cliente (opcional)
        if ($resultado_tecnico) {
            $asunto_cliente = "Tu ticket " . $ticket['numero_ticket'] . " ha sido asignado";
            $mensaje_cliente = "
            <html>
            <body>
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
                    <h2>Actualización de tu ticket</h2>
                    <p>Hola " . htmlspecialchars($ticket['cliente_nombre']) . ",</p>
                    <p>Te informamos que tu ticket <strong>" . htmlspecialchars($ticket['numero_ticket']) . "</strong> 
                       ha sido asignado a nuestro técnico " . htmlspecialchars($tecnico['nombre_usuario']) . ".</p>
                    <p>En breve recibirás actualizaciones sobre el progreso de tu solicitud.</p>
                    <p>Gracias por tu paciencia.</p>
                    <hr>
                    <p><small>Sistema de Mesa de Ayuda - " . date('d/m/Y H:i') . "</small></p>
                </div>
            </body>
            </html>
            ";
            
            mail($ticket['cliente_correo'], $asunto_cliente, $mensaje_cliente, $headers);
        }
        
        return $resultado_tecnico;
        
    } catch (Exception $e) {
        error_log("Error enviando notificación de asignación: " . $e->getMessage());
        return false;
    }
}

// Si llegamos aquí, algo salió mal
if ($ajax) {
    echo json_encode(['success' => false, 'message' => 'Error procesando la solicitud']);
} else {
    header("Location: ../asignar_tickets.php?error=" . urlencode("Error procesando la solicitud"));
}
exit();
?>