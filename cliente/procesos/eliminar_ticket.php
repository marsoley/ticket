<?php
// cliente/procesos/eliminar_ticket.php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../../index.php");
    exit();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../mis_tickets.php?error=metodo_invalido");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre'];

// Obtener ID del ticket
$ticket_id = isset($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : 0;

if ($ticket_id <= 0) {
    header("Location: ../mis_tickets.php?error=ticket_invalido");
    exit();
}

// Verificar que el ticket pertenece al cliente y obtener información
$stmt = mysqli_prepare($conexion, "SELECT t.*, d.nombre as nombre_departamento, tech.nombre as tecnico_nombre FROM tickets t LEFT JOIN departamentos d ON t.departamento_id = d.id LEFT JOIN usuarios tech ON t.tecnico_asignado_id = tech.id WHERE t.id = ? AND t.cliente_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $ticket_id, $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$ticket = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
if (!$ticket) {
    header("Location: ../mis_tickets.php?error=ticket_no_encontrado");
    exit();
}
// Solo se pueden eliminar tickets que estén en estado 'Abierto'
if ($ticket['estado'] !== 'Abierto') {
    header("Location: ../mis_tickets.php?error=no_se_puede_eliminar&estado=" . urlencode($ticket['estado']));
    exit();
}
$fecha_limite = date('Y-m-d H:i:s', strtotime($ticket['fecha_creacion'] . ' +24 hours'));
$ahora = date('Y-m-d H:i:s');
if ($ahora > $fecha_limite) {
    header("Location: ../mis_tickets.php?error=tiempo_limite_excedido");
    exit();
}
mysqli_begin_transaction($conexion);
$error_transaccion = false;
// Eliminar comentarios del ticket
$stmt2 = mysqli_prepare($conexion, "DELETE FROM ticket_comentarios WHERE ticket_id = ?");
mysqli_stmt_bind_param($stmt2, "i", $ticket_id);
if (!mysqli_stmt_execute($stmt2)) $error_transaccion = true;
$comentarios_eliminados = mysqli_stmt_affected_rows($stmt2);
mysqli_stmt_close($stmt2);
// Eliminar archivo adjunto si existe
$archivo_eliminado = false;
if (!empty($ticket['archivo_adjunto'])) {
    $ruta_archivo = '../../' . $ticket['archivo_adjunto'];
    if (file_exists($ruta_archivo)) {
        if (unlink($ruta_archivo)) {
            $archivo_eliminado = true;
        } else {
            error_log("ERROR_ELIMINAR_ARCHIVO: No se pudo eliminar {$ruta_archivo} para ticket {$ticket['numero_ticket']}");
        }
    }
}
// Eliminar el ticket
$stmt3 = mysqli_prepare($conexion, "DELETE FROM tickets WHERE id = ?");
mysqli_stmt_bind_param($stmt3, "i", $ticket_id);
if (!mysqli_stmt_execute($stmt3)) $error_transaccion = true;
if (mysqli_stmt_affected_rows($stmt3) === 0) {
    mysqli_rollback($conexion);
    header("Location: ../mis_tickets.php?error=no_se_pudo_eliminar_ticket");
    exit();
}
mysqli_stmt_close($stmt3);
if ($error_transaccion) {
    mysqli_rollback($conexion);
    header("Location: ../mis_tickets.php?error=error_transaccion");
    exit();
}
mysqli_commit($conexion);
$log_message = "TICKET_ELIMINADO: {$ticket['numero_ticket']} por cliente {$usuario_nombre} (ID: {$usuario_id})";
$log_message .= " - Comentarios eliminados: {$comentarios_eliminados}";
if ($archivo_eliminado) {
        $log_message .= " - Archivo adjunto eliminado";
    }
    error_log($log_message);
    
    // Notificar a administradores y técnico asignado (si había)
    try {
        enviar_notificacion_ticket_eliminado($ticket, $usuario_nombre, $comentarios_eliminados);
    } catch(Exception $e) {
        // Las notificaciones no deben impedir la eliminación
        error_log("Error enviando notificaciones para ticket eliminado {$ticket['numero_ticket']}: " . $e->getMessage());
    }
    
    // Redirigir con mensaje de éxito
    header("Location: ../mis_tickets.php?mensaje=ticket_eliminado&numero=" . urlencode($ticket['numero_ticket']));
    exit();

// Función para enviar notificaciones de ticket eliminado
function enviar_notificacion_ticket_eliminado($ticket, $cliente_nombre, $comentarios_eliminados) {
    global $pdo;
    
    $numero_ticket = $ticket['numero_ticket'];
    $asunto = $ticket['asunto'];
    $estado = $ticket['estado'];
    $tecnico_nombre = $ticket['tecnico_nombre'];
    
    // Notificar a administradores
    $stmt = $pdo->prepare("
        SELECT email, nombre 
        FROM usuarios 
        WHERE rol = 'Admin' AND activo = 1 AND email IS NOT NULL
    ");
    $stmt->execute();
    $administradores = $stmt->fetchAll();
    
    $asunto_email = "Ticket Eliminado: {$numero_ticket}";
    $mensaje_email = "
    Un ticket ha sido eliminado por el cliente:
    
    Número: {$numero_ticket}
    Asunto: {$asunto}
    Cliente: {$cliente_nombre}
    Estado anterior: {$estado}
    Comentarios eliminados: {$comentarios_eliminados}
    Fecha de eliminación: " . date('d/m/Y H:i') . "
    ";
    
    if ($tecnico_nombre) {
        $mensaje_email .= "
    Técnico que tenía asignado: {$tecnico_nombre}
        ";
    }
    
    $mensaje_email .= "
    
    Esta acción no se puede deshacer.
    
    Mesa de Trabajo
    ";
    
    foreach ($administradores as $admin) {
        // Aquí implementarías el envío real de email
        // mail($admin['email'], $asunto_email, $mensaje_email);
        
        // Por ahora solo log
        error_log("NOTIFICACION_ADMIN_ELIMINACION: Ticket eliminado {$numero_ticket} - Admin: {$admin['nombre']}");
    }
    
    // Notificar al técnico si estaba asignado
    if ($tecnico_nombre) {
        $stmt = $pdo->prepare("
            SELECT email 
            FROM usuarios 
            WHERE nombre = ? AND rol = 'Tecnico' AND activo = 1
        ");
        $stmt->execute([$tecnico_nombre]);
        $tecnico = $stmt->fetch();
        
        if ($tecnico && $tecnico['email']) {
            $asunto_email_tecnico = "Ticket Asignado Eliminado: {$numero_ticket}";
            $mensaje_email_tecnico = "
            El cliente ha eliminado un ticket que tenías asignado:
            
            Número: {$numero_ticket}
            Asunto: {$asunto}
            Cliente: {$cliente_nombre}
            Fecha de eliminación: " . date('d/m/Y H:i') . "
            
            Ya no necesitas trabajar en este ticket.
            
            Mesa de Trabajo
            ";
            
            // Aquí implementarías el envío real de email
            // mail($tecnico['email'], $asunto_email_tecnico, $mensaje_email_tecnico);
            
            // Por ahora solo log
            error_log("NOTIFICACION_TECNICO_ELIMINACION: Ticket eliminado {$numero_ticket} - Técnico: {$tecnico_nombre}");
        }
    }
}

// Función para validar si un ticket se puede eliminar
function validar_eliminacion_ticket($ticket) {
    $errores = [];
    
    // Solo tickets abiertos
    if ($ticket['estado'] !== 'Abierto') {
        $errores[] = "Solo se pueden eliminar tickets en estado 'Abierto'";
    }
    
    // Verificar tiempo límite (24 horas)
    $fecha_limite = strtotime($ticket['fecha_creacion'] . ' +24 hours');
    if (time() > $fecha_limite) {
        $errores[] = "Solo se pueden eliminar tickets dentro de las primeras 24 horas";
    }
    
    // Si tiene técnico asignado y está en progreso, no se puede eliminar
    if (!empty($ticket['tecnico_asignado_id']) && $ticket['estado'] === 'En Progreso') {
        $errores[] = "No se puede eliminar un ticket que está siendo trabajado por un técnico";
    }
    
    return $errores;
}

// Función para limpiar archivos huérfanos (función de mantenimiento)
function limpiar_archivos_huerfanos() {
    global $pdo;
    
    $directorio = '../../uploads/tickets/';
    
    if (!is_dir($directorio)) {
        return;
    }
    
    $archivos = scandir($directorio);
    $archivos_eliminados = 0;
    
    foreach ($archivos as $archivo) {
        if ($archivo === '.' || $archivo === '..') {
            continue;
        }
        
        $ruta_completa = $directorio . $archivo;
        
        if (is_file($ruta_completa)) {
            // Verificar si el archivo está referenciado en la base de datos
            $ruta_db = 'uploads/tickets/' . $archivo;
            
            $stmt = $pdo->prepare("SELECT id FROM tickets WHERE archivo_adjunto = ?");
            $stmt->execute([$ruta_db]);
            $ticket_existente = $stmt->fetch();
            
            if (!$ticket_existente) {
                // Archivo huérfano, eliminar si tiene más de 7 días
                $fecha_archivo = filemtime($ruta_completa);
                $hace_una_semana = time() - (7 * 24 * 60 * 60);
                
                if ($fecha_archivo < $hace_una_semana) {
                    if (unlink($ruta_completa)) {
                        $archivos_eliminados++;
                        error_log("ARCHIVO_HUERFANO_ELIMINADO: {$archivo}");
                    }
                }
            }
        }
    }
    
    if ($archivos_eliminados > 0) {
        error_log("LIMPIEZA_ARCHIVOS: {$archivos_eliminados} archivos huérfanos eliminados");
    }
}

// Ejecutar limpieza de archivos huérfanos ocasionalmente
// (se podría ejecutar en un cron job separado)
if (rand(1, 100) <= 5) { // 5% de probabilidad
    try {
        limpiar_archivos_huerfanos();
    } catch(Exception $e) {
        error_log("ERROR_LIMPIEZA_ARCHIVOS: " . $e->getMessage());
    }
}
?>