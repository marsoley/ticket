<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener filtros de la URL si existen
$filtro_rol = isset($_GET['rol']) ? (int)$_GET['rol'] : 0;
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Construir consulta con filtros
$where_conditions = array('1=1');

if ($filtro_rol > 0) {
    $where_conditions[] = 'u.rol_id = ' . $filtro_rol;
}

if ($filtro_estado === 'activos') {
    $where_conditions[] = 'u.activo = 1';
} elseif ($filtro_estado === 'inactivos') {
    $where_conditions[] = 'u.activo = 0';
}

if (!empty($busqueda)) {
    $busqueda_segura = limpiar_string($busqueda);
    $where_conditions[] = "(u.nombre_usuario LIKE '%$busqueda_segura%' OR u.correo_usuario LIKE '%$busqueda_segura%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Obtener usuarios para exportar
$usuarios = obtener_registros("
    SELECT u.*, r.nombre_rol,
           COUNT(t.id) as total_tickets,
           COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes
    FROM usuarios u 
    INNER JOIN roles r ON u.rol_id = r.id 
    LEFT JOIN tickets t ON u.id = t.usuario_id OR u.id = t.tecnico_asignado_id
    WHERE $where_clause
    GROUP BY u.id
    ORDER BY u.fecha_registro DESC
");

// Generar nombre del archivo
$fecha = date('Y-m-d_H-i-s');
$nombre_archivo = "usuarios_export_$fecha.csv";

// Headers para descarga CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// Crear el output
$output = fopen('php://output', 'w');

// BOM para UTF-8 (para que Excel abra correctamente los acentos)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Headers del CSV
$headers = array(
    'ID',
    'Nombre',
    'Correo',
    'Celular',
    'Rol',
    'Estado',
    'Total Tickets',
    'Tickets Pendientes',
    'Fecha Registro'
);

fputcsv($output, $headers, ';');

// Datos
foreach ($usuarios as $usuario) {
    $fila = array(
        $usuario['id'],
        $usuario['nombre_usuario'],
        $usuario['correo_usuario'],
        $usuario['celular_usuario'],
        $usuario['nombre_rol'],
        $usuario['activo'] ? 'Activo' : 'Inactivo',
        $usuario['total_tickets'],
        $usuario['tickets_pendientes'],
        formatear_fecha($usuario['fecha_registro'])
    );
    
    fputcsv($output, $fila, ';');
}

// Agregar información del reporte al final
fputcsv($output, array(), ';'); // Línea vacía
fputcsv($output, array('INFORMACIÓN DEL REPORTE'), ';');
fputcsv($output, array('Generado por:', $_SESSION['nombre_usuario']), ';');
fputcsv($output, array('Fecha de generación:', date('d/m/Y H:i:s')), ';');
fputcsv($output, array('Total de registros:', count($usuarios)), ';');

// Información de filtros aplicados
if ($filtro_rol > 0 || $filtro_estado !== 'todos' || !empty($busqueda)) {
    fputcsv($output, array(), ';'); // Línea vacía
    fputcsv($output, array('FILTROS APLICADOS'), ';');
    
    if ($filtro_rol > 0) {
        $nombre_rol = obtener_registro("SELECT nombre_rol FROM roles WHERE id = $filtro_rol");
        fputcsv($output, array('Rol filtrado:', $nombre_rol['nombre_rol']), ';');
    }
    
    if ($filtro_estado !== 'todos') {
        fputcsv($output, array('Estado filtrado:', ucfirst($filtro_estado)), ';');
    }
    
    if (!empty($busqueda)) {
        fputcsv($output, array('Búsqueda:', $busqueda), ';');
    }
}

fclose($output);

// Log de la exportación
error_log("Exportación de usuarios realizada por: " . $_SESSION['nombre_usuario'] . " - " . count($usuarios) . " registros - " . date('Y-m-d H:i:s'));

exit();
?>