<?php
// tecnico/procesos/guardar_comentario.php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 3) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'];

// Obtener datos del POST
$ticket_id = isset($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : 0;
$comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';
$tipo_comentario = isset($_POST['tipo_comentario']) ? trim($_POST['tipo_comentario']) : 'general';
$cambiar_estado = isset($_POST['cambiar_estado']) ? trim($_POST['cambiar_estado']) : '';

// Validar datos de entrada
if ($ticket_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de ticket inválido']);
    exit();
}

if (empty($comentario)) {
    echo json_encode(['success' => false, 'message' => 'El comentario no puede estar vacío']);
    exit();
}

if (strlen($comentario) < 5) {
    echo json_encode(['success' => false, 'message' => 'El comentario debe tener al menos 5 caracteres']);
    exit();
}

if (strlen($comentario) > 2000) {
    echo json_encode(['success' => false, 'message' => 'El comentario es demasiado largo (máximo 2000 caracteres)']);
    exit();
}

// Tipos de comentario válidos
$tipos_validos = ['general', 'progreso', 'problema', 'solucion', 'nota', 'interno'];
if (!in_array($tipo_comentario, $tipos_validos)) {
    $tipo_comentario = 'general';
}

try {
    // Verificar que el ticket pertenece al técnico
    $stmt = $pdo->prepare("
        SELECT id, estado, asunto, numero_ticket, cliente_id
        FROM tickets 
        WHERE id = ? AND tecnico_asignado_id = ?
    ");
    $stmt->execute([$ticket_id, $usuario_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket no encontrado o sin permisos']);
        exit();
    }
    
    // Verificar si el ticket está cerrado
    if ($ticket['estado'] === 'Cerrado' && empty($cambiar_estado)) {
        echo json_encode(['success' => false, 'message' => 'No se pueden agregar comentarios a tickets cerrados']);
        exit();
    }
    
    // Iniciar transacción
    $pdo->beginTransaction();
    
    // Formatear comentario según el tipo
    $comentario_formateado = $comentario;
    $icono_tipo = '';
    
    switch ($tipo_comentario) {
        case 'progreso':
            $icono_tipo = '📈';
            $comentario_formateado = "📈 PROGRESO: " . $comentario;
            break;
        case 'problema':
            $icono_tipo = '⚠️';
            $comentario_formateado = "⚠️ PROBLEMA: " . $comentario;
            break;
        case 'solucion':
            $icono_tipo = '✅';
            $comentario_formateado = "✅ SOLUCIÓN: " . $comentario;
            break;
        case 'nota':
            $icono_tipo = '📝';
            $comentario_formateado = "📝 NOTA: " . $comentario;
            break;
        case 'interno':
            $icono_tipo = '🔒';
            $comentario_formateado = "🔒 NOTA INTERNA: " . $comentario;
            break;
        default:
            $icono_tipo = '💬';
            break;
    }
    
    // Agregar comentario principal
    $stmt = $pdo->prepare("
        INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$ticket_id, $usuario_id, $comentario_formateado]);
    $comentario_id = $pdo->lastInsertId();
    
    // Cambiar estado si se solicitó
    $estado_cambiado = false;
    $estado_anterior = $ticket['estado'];
    $nuevo_estado = $estado_anterior;
    
    if (!empty($cambiar_estado) && $cambiar_estado !== $ticket['estado']) {
        // Validar transición de estado
        $transiciones_validas = [
            'Abierto' => ['En Progreso'],
            'En Progreso' => ['Abierto', 'Cerrado'],
            'Cerrado' => [] // No se puede cambiar desde cerrado
        ];
        
        if (in_array($cambiar_estado, $transiciones_validas[$ticket['estado']])) {
            // Actualizar estado
            $stmt = $pdo->prepare("
                UPDATE tickets 
                SET estado = ?, fecha_actualizacion = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$cambiar_estado, $ticket_id]);
            
            // Agregar comentario automático sobre el cambio de estado
            $comentario_estado = "🔄 Estado cambiado de '{$ticket['estado']}' a '{$cambiar_estado}' por {$usuario_nombre}";
            $stmt = $pdo->prepare("
                INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$ticket_id, $usuario_id, $comentario_estado]);
            
            $estado_cambiado = true;
            $nuevo_estado = $cambiar_estado;
        }
    }
    
    // Actualizar fecha de última actualización del ticket
    $stmt = $pdo->prepare("UPDATE tickets SET fecha_actualizacion = NOW() WHERE id = ?");
    $stmt->execute([$ticket_id]);
    
    // Obtener información del cliente
    $stmt = $pdo->prepare("
        SELECT u.email, u.nombre 
        FROM usuarios u 
        WHERE u.id = ?
    ");
    $stmt->execute([$ticket['cliente_id']]);
    $cliente = $stmt->fetch();
    
    // Obtener el comentario recién creado con información completa
    $stmt = $pdo->prepare("
        SELECT tc.*, u.nombre as usuario_nombre, u.rol
        FROM ticket_comentarios tc
        JOIN usuarios u ON tc.usuario_id = u.id
        WHERE tc.id = ?
    ");
    $stmt->execute([$comentario_id]);
    $comentario_completo = $stmt->fetch();
    
    // Confirmar transacción
    $pdo->commit();
    
    // Preparar respuesta de éxito
    $response = [
        'success' => true,
        'message' => 'Comentario agregado exitosamente',
        'data' => [
            'comentario_id' => $comentario_id,
            'ticket_id' => $ticket_id,
            'numero_ticket' => $ticket['numero_ticket'],
            'tipo_comentario' => $tipo_comentario,
            'icono_tipo' => $icono_tipo,
            'comentario_original' => $comentario,
            'comentario_formateado' => $comentario_formateado,
            'fecha_comentario' => $comentario_completo['fecha_comentario'],
            'usuario_nombre' => $usuario_nombre,
            'estado_cambiado' => $estado_cambiado,
            'estado_anterior' => $estado_anterior,
            'nuevo_estado' => $nuevo_estado,
            'fecha_actualizacion' => date('Y-m-d H:i:s')
        ]
    ];
    
    // Log de la acción para auditoría
    $log_message = "COMENTARIO_AGREGADO: Ticket {$ticket['numero_ticket']} - Comentario tipo '{$tipo_comentario}' por técnico {$usuario_nombre} (ID: {$usuario_id})";
    if ($estado_cambiado) {
        $log_message .= " - Estado cambiado de '{$estado_anterior}' a '{$nuevo_estado}'";
    }
    error_log($log_message);
    
    // Enviar notificación por email si es necesario
    $notificar_cliente = false;
    
    // Notificar al cliente si:
    // 1. El comentario es de tipo 'solucion' o 'progreso'
    // 2. El estado cambió a 'Cerrado'
    // 3. Es un comentario importante (no interno)
    if (($tipo_comentario === 'solucion' || $tipo_comentario === 'progreso' || $nuevo_estado === 'Cerrado') 
        && $tipo_comentario !== 'interno' && $cliente) {
        
        $asunto_email = "Actualización del Ticket {$ticket['numero_ticket']}";
        $mensaje_email = "
        Estimado/a {$cliente['nombre']},
        
        Su ticket #{$ticket['numero_ticket']} - {$ticket['asunto']} ha sido actualizado:
        
        Actualización: {$comentario}
        Técnico: {$usuario_nombre}
        Fecha: " . date('d/m/Y H:i') . "
        ";
        
        if ($estado_cambiado) {
            $mensaje_email .= "
        Estado anterior: {$estado_anterior}
        Nuevo estado: {$nuevo_estado}
            ";
        }
        
        $mensaje_email .= "
        
        Puede ver el detalle completo del ticket iniciando sesión en nuestro sistema.
        
        Mesa de Trabajo
        ";
        
        // Aquí podrías integrar un sistema de envío de emails
        // mail($cliente['email'], $asunto_email, $mensaje_email);
        
        $response['notification_sent'] = true;
        $notificar_cliente = true;
    }
    
    // Estadísticas adicionales
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_comentarios
        FROM ticket_comentarios 
        WHERE ticket_id = ?
    ");
    $stmt->execute([$ticket_id]);
    $stats = $stmt->fetch();
    
    $response['data']['total_comentarios'] = $stats['total_comentarios'];
    $response['data']['notification_sent'] = $notificar_cliente;
    
    echo json_encode($response);
    
} catch(PDOException $e) {
    // Revertir transacción en caso de error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log del error
    error_log("ERROR_GUARDAR_COMENTARIO: " . $e->getMessage());
    
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor al guardar el comentario',
        'error' => $e->getMessage()
    ]);
    
} catch(Exception $e) {
    // Revertir transacción en caso de error general
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log del error
    error_log("ERROR_GENERAL_GUARDAR_COMENTARIO: " . $e->getMessage());
    
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error inesperado al procesar la solicitud',
        'error' => $e->getMessage()
    ]);
}
?>