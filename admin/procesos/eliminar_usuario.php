<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener ID del usuario a eliminar
$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ajax = isset($_GET['ajax']) || isset($_POST['ajax']);

// Validaciones básicas
if ($usuario_id <= 0) {
    $mensaje = "ID de usuario inválido";
    if ($ajax) {
        echo json_encode(['success' => false, 'message' => $mensaje]);
        exit();
    }
    header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje));
    exit();
}

// No permitir que se elimine a sí mismo
if ($usuario_id == $_SESSION['usuario_id']) {
    $mensaje = "No puedes eliminar tu propia cuenta";
    if ($ajax) {
        echo json_encode(['success' => false, 'message' => $mensaje]);
        exit();
    }
    header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje));
    exit();
}

try {
    // Verificar que el usuario existe
    $usuario = obtener_registro("
        SELECT u.*, r.nombre_rol 
        FROM usuarios u 
        INNER JOIN roles r ON u.rol_id = r.id 
        WHERE u.id = $usuario_id
    ");
    
    if (!$usuario) {
        $mensaje = "El usuario no existe";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje));
        exit();
    }
    
    // Verificar si el usuario tiene tickets asociados
    $tickets_como_cliente = contar_registros('tickets', 'usuario_id = ' . $usuario_id);
    $tickets_como_tecnico = contar_registros('tickets', 'tecnico_asignado_id = ' . $usuario_id);
    $comentarios = contar_registros('ticket_comentarios', 'usuario_id = ' . $usuario_id);
    
    // Determinar el tipo de eliminación
    $eliminacion_completa = ($tickets_como_cliente == 0 && $tickets_como_tecnico == 0 && $comentarios == 0);
    
    if ($eliminacion_completa) {
        // Eliminación completa - no tiene datos asociados
        $query = "DELETE FROM usuarios WHERE id = $usuario_id";
        $tipo_operacion = "eliminado completamente";
        
    } else {
        // Eliminación lógica - tiene datos asociados
        $query = "UPDATE usuarios SET activo = 0, fecha_eliminacion = NOW() WHERE id = $usuario_id";
        $tipo_operacion = "desactivado";
        
        // Agregar campo fecha_eliminacion si no existe
        $check_column = obtener_registro("SHOW COLUMNS FROM usuarios LIKE 'fecha_eliminacion'");
        if (!$check_column) {
            ejecutar_consulta("ALTER TABLE usuarios ADD COLUMN fecha_eliminacion DATETIME NULL DEFAULT NULL");
        }
    }
    
    // Ejecutar la operación
    if (ejecutar_consulta($query)) {
        
        // Si es técnico y tiene tickets asignados, manejar la reasignación
        if ($usuario['rol_id'] == 3 && $tickets_como_tecnico > 0) {
            // Obtener tickets pendientes del técnico
            $tickets_pendientes = obtener_registros("
                SELECT id, numero_ticket, asunto 
                FROM tickets 
                WHERE tecnico_asignado_id = $usuario_id 
                AND estado IN ('Abierto', 'En Progreso')
            ");
            
            if (!empty($tickets_pendientes)) {
                // Desasignar tickets pendientes
                $query_desasignar = "
                    UPDATE tickets 
                    SET tecnico_asignado_id = NULL, 
                        estado = 'Abierto',
                        fecha_actualizacion = NOW()
                    WHERE tecnico_asignado_id = $usuario_id 
                    AND estado IN ('Abierto', 'En Progreso')
                ";
                ejecutar_consulta($query_desasignar);
                
                // Agregar comentarios a los tickets desasignados
                foreach ($tickets_pendientes as $ticket) {
                    $comentario = "Ticket desasignado automáticamente debido a la eliminación del técnico " . $usuario['nombre_usuario'] . " por " . $_SESSION['nombre_usuario'];
                    $query_comentario = "
                        INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
                        VALUES (" . $ticket['id'] . ", " . $_SESSION['usuario_id'] . ", '" . limpiar_string($comentario) . "', 1, NOW())
                    ";
                    ejecutar_consulta($query_comentario);
                }
            }
        }
        
        // Log de la operación
        $info_adicional = "";
        if ($tickets_como_cliente > 0) {
            $info_adicional .= " (tenía $tickets_como_cliente tickets como cliente)";
        }
        if ($tickets_como_tecnico > 0) {
            $info_adicional .= " (tenía $tickets_como_tecnico tickets asignados)";
        }
        if ($comentarios > 0) {
            $info_adicional .= " ($comentarios comentarios)";
        }
        
        error_log("Usuario $tipo_operacion: " . $usuario['nombre_usuario'] . " (ID: $usuario_id) - " . $usuario['nombre_rol'] . " - Eliminado por: " . $_SESSION['nombre_usuario'] . $info_adicional . " - " . date('Y-m-d H:i:s'));
        
        // Preparar mensaje de éxito
        $mensaje_exito = "Usuario " . $usuario['nombre_usuario'] . " $tipo_operacion correctamente";
        
        if (!$eliminacion_completa) {
            $detalles = array();
            if ($tickets_como_cliente > 0) {
                $detalles[] = "$tickets_como_cliente tickets como cliente";
            }
            if ($tickets_como_tecnico > 0) {
                $detalles[] = "$tickets_como_tecnico tickets asignados";
                $tickets_desasignados = count($tickets_pendientes ?? []);
                if ($tickets_desasignados > 0) {
                    $detalles[] = "$tickets_desasignados tickets pendientes desasignados";
                }
            }
            if ($comentarios > 0) {
                $detalles[] = "$comentarios comentarios";
            }
            
            if (!empty($detalles)) {
                $mensaje_exito .= ". Datos preservados: " . implode(', ', $detalles);
            }
        }
        
        // Enviar notificación al usuario eliminado (solo si es desactivación)
        if (!$eliminacion_completa && filter_var($usuario['correo_usuario'], FILTER_VALIDATE_EMAIL)) {
            enviarNotificacionEliminacion($usuario);
        }
        
        // Respuesta exitosa
        if ($ajax) {
            echo json_encode([
                'success' => true, 
                'message' => $mensaje_exito,
                'tipo_operacion' => $tipo_operacion,
                'eliminacion_completa' => $eliminacion_completa
            ]);
            exit();
        }
        
        header("Location: ../gestionar_usuarios.php?mensaje=" . urlencode($mensaje_exito) . "&tipo=exito");
        exit();
        
    } else {
        // Error en la operación
        $mensaje = "Error al eliminar el usuario";
        if ($ajax) {
            echo json_encode(['success' => false, 'message' => $mensaje]);
            exit();
        }
        header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje));
        exit();
    }
    
} catch (Exception $e) {
    // Error general
    error_log("Error eliminando usuario: " . $e->getMessage());
    $mensaje = "Error interno del sistema";
    
    if ($ajax) {
        echo json_encode(['success' => false, 'message' => $mensaje]);
        exit();
    }
    
    header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje));
    exit();
}

/**
 * Función para enviar notificación de eliminación de cuenta
 */
function enviarNotificacionEliminacion($usuario) {
    try {
        $asunto = "Cuenta desactivada - Sistema de Mesa de Ayuda";
        
        $mensaje = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #ef4444; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background-color: #fef2f2; }
                .info-box { background-color: #ffffff; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ef4444; }
                .footer { text-align: center; padding: 20px; color: #64748b; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Cuenta Desactivada</h1>
                    <p>Sistema de Mesa de Ayuda</p>
                </div>
                <div class='content'>
                    <h2>Estimado/a " . htmlspecialchars($usuario['nombre_usuario']) . ",</h2>
                    
                    <div class='info-box'>
                        <h3>Notificación Importante</h3>
                        <p>Le informamos que su cuenta en el Sistema de Mesa de Ayuda ha sido <strong>desactivada</strong> por el administrador del sistema.</p>
                        
                        <p><strong>Detalles de la cuenta:</strong></p>
                        <ul>
                            <li><strong>Usuario:</strong> " . htmlspecialchars($usuario['correo_usuario']) . "</li>
                            <li><strong>Rol:</strong> " . htmlspecialchars($usuario['nombre_rol']) . "</li>
                            <li><strong>Fecha de desactivación:</strong> " . date('d/m/Y H:i') . "</li>
                        </ul>
                    </div>
                    
                    <div class='info-box'>
                        <h3>¿Qué significa esto?</h3>
                        <ul>
                            <li>Ya no podrá acceder al sistema con sus credenciales actuales</li>
                            <li>Sus datos y historial se mantienen en el sistema</li>
                            <li>Si cree que esto es un error, contacte al administrador</li>
                        </ul>
                    </div>
                    
                    <p>Si tiene alguna pregunta sobre esta desactivación, por favor contacte al administrador del sistema.</p>
                    
                    <p>Gracias por haber utilizado nuestro sistema.</p>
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
        
        // Enviar correo
        return mail($usuario['correo_usuario'], $asunto, $mensaje, $headers);
        
    } catch (Exception $e) {
        error_log("Error enviando notificación de eliminación: " . $e->getMessage());
        return false;
    }
}

// Si llegamos aquí, algo salió mal
if ($ajax) {
    echo json_encode(['success' => false, 'message' => 'Error procesando la solicitud']);
} else {
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error procesando la solicitud"));
}
exit();
?>