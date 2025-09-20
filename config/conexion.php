<?php
// Configuración de la base de datos para XAMPP
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'usuarios_db');

// Crear conexión
$conexion = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar conexión
if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Establecer charset UTF-8 para caracteres especiales
mysqli_set_charset($conexion, "utf8mb4");

// Función para cerrar la conexión
function cerrar_conexion() {
    global $conexion;
    if ($conexion) {
        mysqli_close($conexion);
    }
}

// Función para ejecutar consultas de forma segura
function ejecutar_consulta($query) {
    global $conexion;
    $result = mysqli_query($conexion, $query);
    
    if (!$result) {
        error_log("Error en consulta SQL: " . mysqli_error($conexion));
        return false;
    }
    
    return $result;
}

// Función para obtener un solo registro
function obtener_registro($query) {
    $result = ejecutar_consulta($query);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Función para obtener múltiples registros
function obtener_registros($query) {
    $result = ejecutar_consulta($query);
    $registros = array();
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $registros[] = $row;
        }
    }
    
    return $registros;
}

// Función para escapar strings y prevenir SQL injection
function limpiar_string($string) {
    global $conexion;
    return mysqli_real_escape_string($conexion, trim($string));
}

// Función para contar registros
function contar_registros($tabla, $condicion = "1=1") {
    $query = "SELECT COUNT(*) as total FROM $tabla WHERE $condicion";
    $result = obtener_registro($query);
    return $result ? $result['total'] : 0;
}
?>