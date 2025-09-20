<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener parámetros
$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$nuevo_estado = isset($_GET['estado']) ? (int)$_GET['estado'] : -1;

// Validaciones básicas
if ($usuario_id <= 0) {
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("ID de usuario inválido"));
    exit();
}

if ($nuevo_estado !== 0 && $nuevo_estado !== 1) {
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("Estado inválido"));
    exit();
}

// No permitir desactivar su propia cuenta
if ($usuario_id == $_SESSION['usuario_id'] && $nuevo_estado == 0) {
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("No puedes desactivar tu propia cuenta"));
    exit();
}

try {
    // Verificar que el usuario existe
    $usuario = obtener_registro("SELECT * FROM usuarios WHERE id = $usuario_id");
    
    if (!$usuario) {
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("El usuario no existe"));
        exit();
    }
    
    // Verificar si ya tiene ese estado
    if ($usuario['activo'] == $nuevo_estado) {
        $estado_texto = $nuevo_estado ? 'activo' : 'inactivo';
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("El usuario ya está $estado_texto"));
        exit();
    }
    
    // Actualizar el estado
    $query = "UPDATE usuarios SET activo = $nuevo_estado WHERE id = $usuario_id";
    
    if (ejecutar_consulta($query)) {
        // Log del cambio de estado
        $accion = $nuevo_estado ? 'activado' : 'desactivado';
        error_log("Usuario $accion: " . $usuario['nombre_usuario'] . " (ID: $usuario_id) - Cambiado por: " . $_SESSION['nombre_usuario'] . " - " . date('Y-m-d H:i:s'));
        
        // Si se desactiva un técnico, manejar sus tickets asignados
        if ($nuevo_estado == 0 && $usuario['rol_id'] == 3) {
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
                    $comentario = "Ticket desasignado automáticamente debido a la desactivación del técnico " . $usuario['nombre_usuario'] . " por " . $_SESSION['nombre_usuario'];
                    $query_comentario = "
                        INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
                        VALUES (" . $ticket['id'] . ", " . $_SESSION['usuario_id'] . ", '" . limpiar_string($comentario) . "', 1, NOW())
                    ";
                    ejecutar_consulta($query_comentario);
                }
            }
        }
        
        // Preparar mensaje de éxito
        $accion_texto = $nuevo_estado ? 'activado' : 'desactivado';
        $mensaje_exito = "Usuario " . $usuario['nombre_usuario'] . " $accion_texto correctamente";
        
        // Información adicional si es técnico desactivado
        if ($nuevo_estado == 0 && $usuario['rol_id'] == 3 && !empty($tickets_pendientes)) {
            $cantidad_desasignados = count($tickets_pendientes);
            $mensaje_exito .= ". $cantidad_desasignados tickets pendientes han sido desasignados";
        }
        
        header("Location: ../gestionar_usuarios.php?mensaje=" . urlencode($mensaje_exito) . "&tipo=exito");
        exit();
        
    } else {
        // Error al actualizar
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error al cambiar el estado del usuario"));
        exit();
    }
    
} catch (Exception $e) {
    // Error general
    error_log("Error cambiando estado de usuario: " . $e->getMessage());
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error interno del sistema"));
    exit();
}

// Si llegamos aquí, algo salió mal
header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error procesando la solicitud"));
exit();
?>