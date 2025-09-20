<?php
// Helper de sesión no imprimible: funciones reutilizables para manejo de sesión
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexion.php';

function sesion_activa()
{
    return isset($_SESSION['usuario_id']);
}

function obtener_datos_sesion()
{
    if (!sesion_activa()) return null;
    return array(
        'id' => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['nombre_usuario'] ?? null,
        'correo' => $_SESSION['correo_usuario'] ?? null,
        'rol_id' => $_SESSION['rol_id'] ?? null,
        'rol_nombre' => $_SESSION['nombre_rol'] ?? null,
    );
}

function actualizar_ultimo_acceso()
{
    $_SESSION['ultimo_acceso'] = time();
}

function destruir_sesion()
{
    // Limpia la sesión y destruye
    $_SESSION = array();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function verificar_usuario_en_bd($usuario_id)
{
    $usuario_id = (int)$usuario_id;
    $query = "SELECT id, activo, rol_id FROM usuarios WHERE id = $usuario_id";
    $result = ejecutar_consulta($query);
    if (!$result || mysqli_num_rows($result) == 0) {
        return false;
    }
    $usuario = mysqli_fetch_assoc($result);
    return $usuario;
}

function contar_registros_safe($tabla, $condicion)
{
    // wrapper para contar registros con la funcion existente si existe
    if (function_exists('contar_registros')) {
        return contar_registros($tabla, $condicion);
    }
    // fallback simple
    $q = "SELECT COUNT(*) as c FROM $tabla WHERE $condicion";
    $r = ejecutar_consulta($q);
    if ($r) {
        $row = mysqli_fetch_assoc($r);
        return (int)$row['c'];
    }
    return 0;
}

?>
