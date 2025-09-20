<?php
// cliente/procesos/procesar_ticket.php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';
require_once '../../config/config.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../../index.php");
    exit();
}

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../crear_ticket.php?error=metodo_invalido");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario'];

// Obtener y validar datos del formulario
$asunto = isset($_POST['asunto']) ? trim($_POST['asunto']) : '';
$descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
$departamento_id = isset($_POST['departamento_id']) ? (int)$_POST['departamento_id'] : 0;
$prioridad = isset($_POST['prioridad']) ? $_POST['prioridad'] : 'Media';
$asignacion_tipo = isset($_POST['asignacion_tipo']) ? $_POST['asignacion_tipo'] : 'auto';
$tecnico_asignado_id = isset($_POST['tecnico_asignado_id']) ? (int)$_POST['tecnico_asignado_id'] : null;

// Validaciones básicas
$errores = [];

if (empty($asunto)) {
    $errores[] = "El asunto es obligatorio";
} elseif (strlen($asunto) < 5) {
    $errores[] = "El asunto debe tener al menos 5 caracteres";
} elseif (strlen($asunto) > 200) {
    $errores[] = "El asunto no puede exceder 200 caracteres";
}

if (empty($descripcion)) {
    $errores[] = "La descripción es obligatoria";
} elseif (strlen($descripcion) < 20) {
    $errores[] = "La descripción debe tener al menos 20 caracteres";
} elseif (strlen($descripcion) > 2000) {
    $errores[] = "La descripción no puede exceder 2000 caracteres";
}

if ($departamento_id <= 0) {
    $errores[] = "Debe seleccionar un departamento válido";
}

if (!in_array($prioridad, ['Alta', 'Media', 'Baja', 'Crítica'])) {
    $prioridad = 'Media';
}

// Validar departamento existe
$query = "SELECT id, nombre_departamento as nombre FROM departamentos WHERE id = $departamento_id AND activo = 1";
$departamento = obtener_registro($query);

if (!$departamento) {
    $errores[] = "El departamento seleccionado no es válido";
}

// Validar técnico si se asignó manualmente
if ($asignacion_tipo === 'manual' && !empty($tecnico_asignado_id)) {
    $query = "SELECT id, nombre_usuario as nombre FROM usuarios WHERE id = $tecnico_asignado_id AND rol_id = 3 AND activo = 1";
    $tecnico = obtener_registro($query);
    
    if (!$tecnico) {
        $errores[] = "El técnico seleccionado no es válido";
    }
} else {
    $tecnico_asignado_id = null; // Asignación automática
}

// Manejar archivo adjunto
$archivo_adjunto = null;

if (isset($_FILES['archivo_adjunto']) && $_FILES['archivo_adjunto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $archivo = $_FILES['archivo_adjunto'];
    
    // Validar errores de upload
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        switch ($archivo['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errores[] = "El archivo es demasiado grande";
                break;
            case UPLOAD_ERR_PARTIAL:
                $errores[] = "El archivo se subió parcialmente";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errores[] = "Falta carpeta temporal";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errores[] = "Error al escribir archivo";
                break;
            default:
                $errores[] = "Error al subir archivo";
        }
    } else {
        // Validar tipo de archivo
        $tipo_archivo = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if ($tipo_archivo !== 'pdf') {
            $errores[] = "Solo se permiten archivos PDF";
        }
        
        // Validar tamaño (10MB máximo)
        if ($archivo['size'] > 10 * 1024 * 1024) {
            $errores[] = "El archivo no puede exceder 10MB";
        }
        
        // Validar tipo MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $archivo['tmp_name']);
        finfo_close($finfo);
        
        if ($mime_type !== 'application/pdf') {
            $errores[] = "El archivo debe ser un PDF válido";
        }
        
        if (empty($errores)) {
            // Crear directorio si no existe
            $upload_dir = '../../uploads/tickets/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $errores[] = "Error al crear directorio de uploads";
                }
            }
            
            if (empty($errores)) {
                // Generar nombre único para el archivo
                $nombre_archivo = uniqid('ticket_') . '_' . time() . '.pdf';
                $ruta_completa = $upload_dir . $nombre_archivo;
                
                // Mover archivo
                if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                    $archivo_adjunto = 'uploads/tickets/' . $nombre_archivo;
                } else {
                    $errores[] = "Error al guardar el archivo";
                }
            }
        }
    }
}

// Si hay errores, redirigir con mensaje
if (!empty($errores)) {
    $mensaje_error = implode(", ", $errores);
    header("Location: ../crear_ticket.php?error=" . urlencode($mensaje_error));
    exit();
}

// Iniciar transacción
mysqli_begin_transaction($conexion);
$error_transaccion = false;

try {
    // Generar número de ticket único
    $numero_ticket = generar_numero_ticket();
    
    // Verificar que el número no exista
    $intentos = 0;
    do {
        $query_check = "SELECT id FROM tickets WHERE numero_ticket = '" . limpiar_string($numero_ticket) . "'";
        $existe = obtener_registro($query_check);
        
        if ($existe) {
            $numero_ticket = generar_numero_ticket();
            $intentos++;
        }
    } while ($existe && $intentos < 10);
    
    if ($intentos >= 10) {
        throw new Exception("No se pudo generar un número de ticket único");
    }
    
    // Limpiar datos
    $asunto_limpio = limpiar_string($asunto);
    $descripcion_limpia = limpiar_string($descripcion);
    $prioridad_limpia = limpiar_string($prioridad);
    $numero_ticket_limpio = limpiar_string($numero_ticket);
    $archivo_limpio = $archivo_adjunto ? limpiar_string($archivo_adjunto) : 'NULL';
    
    // Insertar ticket
    $query_insert = "INSERT INTO tickets (
        numero_ticket, 
        asunto, 
        descripcion, 
        prioridad, 
        estado, 
        usuario_id, 
        departamento_id, 
        tecnico_asignado_id, 
        fecha_creacion, 
        fecha_actualizacion
    ) VALUES (
        '$numero_ticket_limpio', 
        '$asunto_limpio', 
        '$descripcion_limpia', 
        '$prioridad_limpia', 
        'Abierto', 
        $usuario_id, 
        $departamento_id, 
        " . ($tecnico_asignado_id ? $tecnico_asignado_id : 'NULL') . ", 
        NOW(), 
        NOW()
    )";
    
    if (!ejecutar_consulta($query_insert)) {
        throw new Exception("Error al insertar ticket");
    }
    
    $ticket_id = mysqli_insert_id($conexion);
    
    // Agregar comentario inicial automático
    $comentario_inicial = "Ticket creado por " . $usuario_nombre;
    if ($tecnico_asignado_id && isset($tecnico)) {
        $comentario_inicial .= " y asignado a " . $tecnico['nombre'];
    } else {
        $comentario_inicial .= " - Pendiente de asignación";
    }
    
    $comentario_limpio = limpiar_string($comentario_inicial);
    $query_comentario = "INSERT INTO ticket_comentarios (ticket_id, usuario_id, comentario, fecha_comentario) 
                        VALUES ($ticket_id, $usuario_id, '$comentario_limpio', NOW())";
    
    if (!ejecutar_consulta($query_comentario)) {
        throw new Exception("Error al insertar comentario inicial");
    }
    
    // Commit de la transacción
    mysqli_commit($conexion);
    
    // Log de la acción para auditoría
    error_log("TICKET_CREADO: {$numero_ticket} por cliente {$usuario_nombre} (ID: {$usuario_id}) - Prioridad: {$prioridad}, Departamento: {$departamento['nombre']}");
    
    // Enviar notificaciones
    try {
        enviar_notificacion_nuevo_ticket($ticket_id, $numero_ticket, $asunto, $usuario_nombre, $prioridad);
        if ($tecnico_asignado_id && isset($tecnico)) {
            enviar_notificacion_asignacion_tecnico($ticket_id, $numero_ticket, $asunto, $tecnico['nombre']);
        }
    } catch(Exception $e) {
        error_log("Error enviando notificaciones para ticket {$numero_ticket}: " . $e->getMessage());
    }
    
    // Redirigir al detalle del ticket
    header("Location: ../detalle_ticket.php?id={$ticket_id}&mensaje=ticket_creado");
    exit();
    
} catch(Exception $e) {
    // Rollback en caso de error
    mysqli_rollback($conexion);
    
    // Eliminar archivo si se subió
    if ($archivo_adjunto && file_exists('../../' . $archivo_adjunto)) {
        unlink('../../' . $archivo_adjunto);
    }
    
    error_log("ERROR_CREAR_TICKET: " . $e->getMessage());
    header("Location: ../crear_ticket.php?error=" . urlencode("Error interno del servidor: " . $e->getMessage()));
    exit();
}

// Función para enviar notificación de nuevo ticket
function enviar_notificacion_nuevo_ticket($ticket_id, $numero_ticket, $asunto, $cliente_nombre, $prioridad) {
    global $conexion;
    
    // Obtener administradores
    $query = "SELECT correo_usuario as email, nombre_usuario as nombre 
              FROM usuarios 
              WHERE rol_id = 1 AND activo = 1 AND correo_usuario IS NOT NULL";
    $administradores = obtener_registros($query);
    
    $asunto_email = "Nuevo Ticket Creado: {$numero_ticket}";
    $mensaje_email = "
    Se ha creado un nuevo ticket en el sistema:
    
    Número: {$numero_ticket}
    Asunto: {$asunto}
    Cliente: {$cliente_nombre}
    Prioridad: {$prioridad}
    Fecha: " . date('d/m/Y H:i') . "
    
    Acceda al sistema para revisar y asignar el ticket.
    
    Mesa de Trabajo
    ";
    
    foreach ($administradores as $admin) {
        // Aquí implementarías el envío real de email
        // mail($admin['email'], $asunto_email, $mensaje_email);
        
        // Por ahora solo log
        error_log("NOTIFICACION_ADMIN: Nuevo ticket {$numero_ticket} - Admin: {$admin['nombre']}");
    }
}

// Función para notificar asignación a técnico
function enviar_notificacion_asignacion_tecnico($ticket_id, $numero_ticket, $asunto, $tecnico_nombre) {
    global $conexion;
    
    // Obtener email del técnico
    $tecnico_limpio = limpiar_string($tecnico_nombre);
    $query = "SELECT correo_usuario as email 
              FROM usuarios 
              WHERE nombre_usuario = '$tecnico_limpio' AND rol_id = 3 AND activo = 1";
    $tecnico = obtener_registro($query);
    
    if ($tecnico && $tecnico['email']) {
        $asunto_email = "Ticket Asignado: {$numero_ticket}";
        $mensaje_email = "
        Se te ha asignado un nuevo ticket:
        
        Número: {$numero_ticket}
        Asunto: {$asunto}
        Fecha: " . date('d/m/Y H:i') . "
        
        Accede al sistema para comenzar a trabajar en este ticket.
        
        Mesa de Trabajo
        ";
        
        // Aquí implementarías el envío real de email
        // mail($tecnico['email'], $asunto_email, $mensaje_email);
        
        // Por ahora solo log
        error_log("NOTIFICACION_TECNICO: Ticket asignado {$numero_ticket} - Técnico: {$tecnico_nombre}");
    }
}

// Cerrar conexión
?>