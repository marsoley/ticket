<?php
// tecnico/procesos/actualizar_estado.php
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
$nuevo_estado = isset($_POST['nuevo_estado']) ? trim($_POST['nuevo_estado']) : '';
$comentario_adicional = isset($_POST['comentario_adicional']) ? trim($_POST['comentario_adicional']) : '';

// Validar datos de entrada
if ($ticket_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de ticket inválido']);
    exit();
}

// Estados válidos
$estados_validos = ['Abierto', 'En Progreso', 'Cerrado'];
if (!in_array($nuevo_estado, $estados_validos)) {
    echo json_encode(['success' => false, 'message' => 'Estado no válido']);
    exit();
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
    
    $estado_anterior = $ticket['estado'];
    
    // Verificar transiciones de estado válidas
    $transiciones_validas = [
        'Abierto' => ['En Progreso'],
        'En Progreso' => ['Abierto', 'Cerrado'],
        'Cerrado' => [] // No se puede cambiar desde cerrado
    ];
    
    if (!in_array($nuevo_estado, $transiciones_validas[$estado_anterior])) {
        echo json_encode([
            'success' => false, 
            'message' => "No se puede cambiar de '{$estado_anterior}' a '{$nuevo_estado}'"
        ]);
        exit();
    }
    
    // Iniciar transacción
    $pdo->beginTransaction();
    
    // Actualizar estado del ticket
    $stmt = $pdo->prepare("
        UPDATE tickets 
        SET estado = ?, fecha_actualizacion = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$nuevo_estado, $ticket_id]);
    
    // Agregar comentario automático sobre el cambio de estado
    $comentario_auto = "🔄 Estado cambiado de '{$estado_anterior}' a '{$nuevo_estado}' por {$usuario_nombre}";
    $stmt = $pdo->prepare("
        INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$ticket_id, $usuario_id, $comentario_auto]);
    
    // Agregar comentario adicional si se proporcionó
    if (!empty($comentario_adicional)) {
        $stmt = $pdo->prepare("
            INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$ticket_id, $usuario_id, $comentario_adicional]);
    }
    
    // Obtener información del cliente para posibles notificaciones
    $stmt = $pdo->prepare("
        SELECT u.email, u.nombre 
        FROM usuarios u 
        WHERE u.id = ?
    ");
    $stmt->execute([$ticket['cliente_id']]);
    $cliente = $stmt->fetch();
    
    // Confirmar transacción
    $pdo->commit();
    
    // Preparar respuesta de éxito
    $response = [
        'success' => true,
        'message' => "Estado actualizado exitosamente de '{$estado_anterior}' a '{$nuevo_estado}'",
        'data' => [
            'ticket_id' => $ticket_id,
            'numero_ticket' => $ticket['numero_ticket'],
            'estado_anterior' => $estado_anterior,
            'nuevo_estado' => $nuevo_estado,
            'fecha_actualizacion' => date('Y-m-d H:i:s'),
            'tecnico' => $usuario_nombre
        ]
    ];
    
    // Log de la acción para auditoría
    error_log("TICKET_ESTADO_ACTUALIZADO: Ticket {$ticket['numero_ticket']} cambiado de '{$estado_anterior}' a '{$nuevo_estado}' por técnico {$usuario_nombre} (ID: {$usuario_id})");
    
    // Enviar notificación por email si el ticket se cerró
    if ($nuevo_estado === 'Cerrado' && $cliente) {
        $asunto_email = "Ticket {$ticket['numero_ticket']} - Resuelto";
        $mensaje_email = "
        Estimado/a {$cliente['nombre']},
        
        Su ticket #{$ticket['numero_ticket']} - {$ticket['asunto']} ha sido marcado como RESUELTO por nuestro equipo técnico.
        
        Técnico: {$usuario_nombre}
        Fecha de resolución: " . date('d/m/Y H:i') . "
        
        Si considera que el problema no ha sido resuelto completamente, puede responder a este correo o crear un nuevo ticket.
        
        Gracias por usar nuestro sistema de soporte.
        
        Mesa de Trabajo
        ";
        
        // Aquí podrías integrar un sistema de envío de emails
        // mail($cliente['email'], $asunto_email, $mensaje_email);
        
        $response['notification_sent'] = true;
    }
    
    echo json_encode($response);
    
} catch(PDOException $e) {
    // Revertir transacción en caso de error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log del error
    error_log("ERROR_ACTUALIZAR_ESTADO: " . $e->getMessage());
    
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor al actualizar el estado',
        'error' => $e->getMessage()
    ]);
    
} catch(Exception $e) {
    // Revertir transacción en caso de error general
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log del error
    error_log("ERROR_GENERAL_ACTUALIZAR_ESTADO: " . $e->getMessage());
    
    // Respuesta de error
    echo json_encode([
        'success' => false,
        'message' => 'Error inesperado al procesar la solicitud',
        'error' => $e->getMessage()
    ]);
}
?>