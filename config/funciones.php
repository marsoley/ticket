<?php
require_once 'conexion.php';
require_once 'config.php';

// =====================================================
// FUNCIONES DE AUTENTICACIÓN Y SESIONES
// =====================================================

function verificar_sesion() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: ../index.php");
        exit();
    }
    
    // Verificar timeout de sesión
    if (isset($_SESSION['ultimo_acceso'])) {
        if (time() - $_SESSION['ultimo_acceso'] > SESSION_TIMEOUT) {
            session_destroy();
            header("Location: ../index.php?timeout=1");
            exit();
        }
    }
    
    $_SESSION['ultimo_acceso'] = time();
}

function verificar_rol($roles_permitidos = array()) {
    verificar_sesion();
    
    if (!empty($roles_permitidos) && !in_array($_SESSION['rol_id'], $roles_permitidos)) {
        header("Location: ../auth/logout.php");
        exit();
    }
}

function es_admin() {
    return isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 1;
}

function es_cliente() {
    return isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 2;
}

function es_tecnico() {
    return isset($_SESSION['rol_id']) && $_SESSION['rol_id'] == 3;
}

// =====================================================
// FUNCIONES DE USUARIOS
// =====================================================

function obtener_usuario_por_id($id) {
    $id = (int)$id;
    $query = "SELECT u.*, r.nombre_rol 
              FROM usuarios u 
              INNER JOIN roles r ON u.rol_id = r.id 
              WHERE u.id = $id";
    return obtener_registro($query);
}

function obtener_usuarios_por_rol($rol_id) {
    $rol_id = (int)$rol_id;
    $query = "SELECT * FROM usuarios WHERE rol_id = $rol_id AND activo = 1 ORDER BY nombre_usuario";
    return obtener_registros($query);
}

function obtener_tecnicos_activos() {
    return obtener_usuarios_por_rol(3);
}

function crear_usuario($datos) {
    $nombre = limpiar_string($datos['nombre']);
    $correo = limpiar_string($datos['correo']);
    $celular = limpiar_string($datos['celular']);
    $password = password_hash($datos['password'], PASSWORD_DEFAULT);
    $rol_id = (int)$datos['rol_id'];
    
    // Verificar si el correo ya existe
    if (correo_existe($correo)) {
        return false;
    }
    
    $query = "INSERT INTO usuarios (nombre_usuario, correo_usuario, celular_usuario, contrasena_usuario, rol_id) 
              VALUES ('$nombre', '$correo', '$celular', '$password', $rol_id)";
    
    return ejecutar_consulta($query);
}

function correo_existe($correo) {
    $correo = limpiar_string($correo);
    $query = "SELECT id FROM usuarios WHERE correo_usuario = '$correo'";
    $result = obtener_registro($query);
    return $result ? true : false;
}

// =====================================================
// FUNCIONES DE TICKETS
// =====================================================

function crear_ticket($datos) {
    $numero_ticket = generar_numero_ticket();
    $usuario_id = (int)$_SESSION['usuario_id'];
    $departamento_id = (int)$datos['departamento_id'];
    $asunto = limpiar_string($datos['asunto']);
    $descripcion = limpiar_string($datos['descripcion']);
    $prioridad = limpiar_string($datos['prioridad']);
    $tecnico_asignado = !empty($datos['tecnico_asignado']) ? (int)$datos['tecnico_asignado'] : 'NULL';
    
    $query = "INSERT INTO tickets (numero_ticket, usuario_id, departamento_id, asunto, descripcion, prioridad, tecnico_asignado_id) 
              VALUES ('$numero_ticket', $usuario_id, $departamento_id, '$asunto', '$descripcion', '$prioridad', $tecnico_asignado)";
    
    if (ejecutar_consulta($query)) {
        return mysqli_insert_id($GLOBALS['conexion']);
    }
    return false;
}

function obtener_tickets_usuario($usuario_id) {
    $usuario_id = (int)$usuario_id;
    $query = "SELECT t.*, d.nombre_departamento, u.nombre_usuario as tecnico_nombre
              FROM tickets t 
              INNER JOIN departamentos d ON t.departamento_id = d.id 
              LEFT JOIN usuarios u ON t.tecnico_asignado_id = u.id
              WHERE t.usuario_id = $usuario_id 
              ORDER BY t.fecha_creacion DESC";
    return obtener_registros($query);
}

function obtener_tickets_tecnico($tecnico_id) {
    $tecnico_id = (int)$tecnico_id;
    $query = "SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre
              FROM tickets t 
              INNER JOIN departamentos d ON t.departamento_id = d.id 
              INNER JOIN usuarios u ON t.usuario_id = u.id
              WHERE t.tecnico_asignado_id = $tecnico_id 
              ORDER BY t.fecha_creacion DESC";
    return obtener_registros($query);
}

function obtener_todos_los_tickets() {
    $query = "SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre, 
                     ut.nombre_usuario as tecnico_nombre
              FROM tickets t 
              INNER JOIN departamentos d ON t.departamento_id = d.id 
              INNER JOIN usuarios u ON t.usuario_id = u.id
              LEFT JOIN usuarios ut ON t.tecnico_asignado_id = ut.id
              ORDER BY t.fecha_creacion DESC";
    return obtener_registros($query);
}

function obtener_ticket_por_id($id) {
    $id = (int)$id;
    $query = "SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre, 
                     u.correo_usuario as cliente_correo, ut.nombre_usuario as tecnico_nombre
              FROM tickets t 
              INNER JOIN departamentos d ON t.departamento_id = d.id 
              INNER JOIN usuarios u ON t.usuario_id = u.id
              LEFT JOIN usuarios ut ON t.tecnico_asignado_id = ut.id
              WHERE t.id = $id";
    return obtener_registro($query);
}

function actualizar_estado_ticket($ticket_id, $estado) {
    $ticket_id = (int)$ticket_id;
    $estado = limpiar_string($estado);
    
    $fecha_resolucion = ($estado == 'Resuelto' || $estado == 'Cerrado') ? ", fecha_resolucion = NOW()" : "";
    
    $query = "UPDATE tickets SET estado = '$estado' $fecha_resolucion WHERE id = $ticket_id";
    return ejecutar_consulta($query);
}

function asignar_ticket($ticket_id, $tecnico_id) {
    $ticket_id = (int)$ticket_id;
    $tecnico_id = (int)$tecnico_id;
    
    $query = "UPDATE tickets SET tecnico_asignado_id = $tecnico_id, estado = 'En Progreso' WHERE id = $ticket_id";
    return ejecutar_consulta($query);
}

function eliminar_ticket($ticket_id) {
    $ticket_id = (int)$ticket_id;
    $query = "DELETE FROM tickets WHERE id = $ticket_id";
    return ejecutar_consulta($query);
}

// =====================================================
// FUNCIONES DE DEPARTAMENTOS
// =====================================================

function obtener_departamentos_activos() {
    $query = "SELECT * FROM departamentos WHERE activo = 1 ORDER BY nombre_departamento";
    return obtener_registros($query);
}

// =====================================================
// FUNCIONES DE ARCHIVOS
// =====================================================

function subir_archivo($archivo, $carpeta = 'tickets') {
    if (!isset($archivo['tmp_name']) || empty($archivo['tmp_name'])) {
        return false;
    }
    
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    
    if (!es_archivo_permitido($extension)) {
        return false;
    }
    
    if ($archivo['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    $nombre_archivo = uniqid() . '_' . time() . '.' . $extension;
    $ruta_destino = UPLOAD_PATH . $carpeta . '/' . $nombre_archivo;
    
    if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        return $nombre_archivo;
    }
    
    return false;
}

// =====================================================
// FUNCIONES DE UTILIDAD
// =====================================================

function mostrar_alerta($tipo, $mensaje) {
    return "<div class='alert alert-$tipo'>$mensaje</div>";
}

function formatear_fecha($fecha) {
    return date('d/m/Y H:i', strtotime($fecha));
}

function tiempo_transcurrido($fecha) {
    $tiempo = time() - strtotime($fecha);
    
    if ($tiempo < 60) {
        return 'Hace ' . $tiempo . ' segundos';
    } elseif ($tiempo < 3600) {
        return 'Hace ' . round($tiempo/60) . ' minutos';
    } elseif ($tiempo < 86400) {
        return 'Hace ' . round($tiempo/3600) . ' horas';
    } else {
        return 'Hace ' . round($tiempo/86400) . ' días';
    }
}

function redirigir($url) {
    header("Location: $url");
    exit();
}

function obtener_estadisticas_admin() {
    $stats = array();
    $stats['total_usuarios'] = contar_registros('usuarios', 'activo = 1');
    $stats['total_tickets'] = contar_registros('tickets');
    $stats['tickets_abiertos'] = contar_registros('tickets', "estado = 'Abierto'");
    $stats['tickets_en_progreso'] = contar_registros('tickets', "estado = 'En Progreso'");
    $stats['tickets_resueltos'] = contar_registros('tickets', "estado = 'Resuelto'");
    $stats['total_tecnicos'] = contar_registros('usuarios', 'rol_id = 3 AND activo = 1');
    $stats['total_clientes'] = contar_registros('usuarios', 'rol_id = 2 AND activo = 1');
    
    return $stats;
}
// =====================================================
// FUNCIONES ADICIONALES PARA COMENTARIOS
// =====================================================

/**
 * Obtener comentarios de un ticket
 */
function obtener_comentarios_ticket($ticket_id) {
    $ticket_id = (int)$ticket_id;
    $query = "SELECT tc.*, u.nombre_usuario
              FROM ticket_comentarios tc
              INNER JOIN usuarios u ON tc.usuario_id = u.id
              WHERE tc.ticket_id = $ticket_id
              ORDER BY tc.fecha_comentario ASC";
    return obtener_registros($query);
}

/**
 * Agregar comentario a ticket
 */
function agregar_comentario_ticket($ticket_id, $usuario_id, $comentario, $es_interno = false) {
    $ticket_id = (int)$ticket_id;
    $usuario_id = (int)$usuario_id;
    $comentario = limpiar_string($comentario);
    $es_interno = $es_interno ? 1 : 0;
    
    $query = "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, es_interno, fecha_comentario)
              VALUES ($ticket_id, $usuario_id, '$comentario', $es_interno, NOW())";
    
    return ejecutar_consulta($query);
}

?>