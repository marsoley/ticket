<?php
// Configuraciones generales del sistema
date_default_timezone_set('America/Bogota');

// Configuración del sitio
define('SITE_NAME', 'Mesa de Ayuda');
define('SITE_URL', 'http://localhost/mesa_trabajo/');
define('ADMIN_EMAIL', 'admin@mesadeayuda.com');

// Configuración de archivos
define('UPLOAD_PATH', '../uploads/');
define('TICKETS_PATH', UPLOAD_PATH . 'tickets/');
define('PERFILES_PATH', UPLOAD_PATH . 'perfiles/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', array('pdf', 'doc', 'docx', 'txt', 'jpg', 'png'));

// Configuración de tickets
define('ESTADOS_TICKET', array(
    'Abierto' => 'Abierto',
    'En Progreso' => 'En Progreso',
    'Resuelto' => 'Resuelto',
    'Cerrado' => 'Cerrado'
));

define('PRIORIDADES_TICKET', array(
    'Baja' => 'Baja',
    'Media' => 'Media',
    'Alta' => 'Alta',
    'Crítica' => 'Crítica'
));

// Configuración de roles
define('ROLES', array(
    1 => 'Administrador',
    2 => 'Cliente',
    3 => 'Técnico'
));

// Configuración de sesiones
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos

// Configuración de paginación
define('REGISTROS_POR_PAGINA', 10);

// Configuración de mensajes
define('MENSAJES', array(
    'exito' => array(
        'registro' => 'Usuario registrado exitosamente',
        'login' => 'Sesión iniciada correctamente',
        'ticket_creado' => 'Ticket creado exitosamente',
        'ticket_actualizado' => 'Ticket actualizado correctamente',
        'ticket_eliminado' => 'Ticket eliminado correctamente',
        'usuario_creado' => 'Usuario creado exitosamente',
        'asignacion_exitosa' => 'Ticket asignado correctamente'
    ),
    'error' => array(
        'campos_vacios' => 'Por favor complete todos los campos obligatorios',
        'credenciales_incorrectas' => 'Correo o contraseña incorrectos',
        'usuario_inactivo' => 'Su cuenta está desactivada',
        'acceso_denegado' => 'No tiene permisos para acceder a esta sección',
        'ticket_no_encontrado' => 'El ticket solicitado no existe',
        'archivo_muy_grande' => 'El archivo es demasiado grande (máximo 5MB)',
        'extension_no_permitida' => 'Tipo de archivo no permitido',
        'error_subida' => 'Error al subir el archivo'
    )
));

// Configuración de colores por estado
define('COLORES_ESTADO', array(
    'Abierto' => '#007bff',      // Azul
    'En Progreso' => '#ffc107',  // Amarillo
    'Resuelto' => '#28a745',     // Verde
    'Cerrado' => '#6c757d'       // Gris
));

// Configuración de colores por prioridad
define('COLORES_PRIORIDAD', array(
    'Baja' => '#28a745',     // Verde
    'Media' => '#ffc107',    // Amarillo
    'Alta' => '#fd7e14',     // Naranja
    'Crítica' => '#dc3545'   // Rojo
));

// Funciones de configuración
function obtener_url_base() {
    return SITE_URL;
}

function obtener_ruta_uploads() {
    return UPLOAD_PATH;
}

function es_archivo_permitido($extension) {
    return in_array(strtolower($extension), ALLOWED_EXTENSIONS);
}

function obtener_color_estado($estado) {
    return isset(COLORES_ESTADO[$estado]) ? COLORES_ESTADO[$estado] : '#6c757d';
}

function obtener_color_prioridad($prioridad) {
    return isset(COLORES_PRIORIDAD[$prioridad]) ? COLORES_PRIORIDAD[$prioridad] : '#6c757d';
}

function generar_numero_ticket() {
    return 'TK-' . date('Y') . '-' . rand(1000, 9999);
}

// Crear directorios necesarios si no existen
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

if (!file_exists(TICKETS_PATH)) {
    mkdir(TICKETS_PATH, 0755, true);
}

if (!file_exists(PERFILES_PATH)) {
    mkdir(PERFILES_PATH, 0755, true);
}
?>