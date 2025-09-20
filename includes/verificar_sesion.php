<?php
// Verificación de sesión: ahora detecta si fue llamada directamente (API) o incluida (helper)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/session_helper.php';

// Detectar si el archivo se accede directamente por URL
$es_peticion_directa = realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME']);

// Función para enviar respuesta JSON (solo para peticiones directas)
function enviar_respuesta_json($sesion_activa, $mensaje = '', $datos = array()) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(array(
        'sesion_activa' => $sesion_activa,
        'mensaje' => $mensaje,
        'timestamp' => time()
    ), $datos));
    exit();
}

// Cuando se incluye (no es petición directa) no queremos imprimir ni exit
// Sólo validar y actualizar sesión
// Verificar si hay una sesión activa
if (!sesion_activa()) {
    if ($es_peticion_directa) {
        enviar_respuesta_json(false, 'No hay sesión activa');
    }
    return; // al incluir, retornamos y cada página manejará la redirección o lógica
}

// Verificar timeout de sesión
$tiempo_inactivo = 0;
if (isset($_SESSION['ultimo_acceso'])) {
    $tiempo_inactivo = time() - $_SESSION['ultimo_acceso'];
    if ($tiempo_inactivo > SESSION_TIMEOUT) {
        destruir_sesion();
        if ($es_peticion_directa) {
            enviar_respuesta_json(false, 'Sesión expirada por inactividad');
        }
        return;
    }
}

// Verificar usuario en BD
$usuario = verificar_usuario_en_bd($_SESSION['usuario_id']);
if (!$usuario) {
    destruir_sesion();
    if ($es_peticion_directa) {
        enviar_respuesta_json(false, 'Usuario no encontrado');
    }
    return;
}

// Verificar si el usuario está activo
if ($usuario['activo'] != 1) {
    destruir_sesion();
    if ($es_peticion_directa) {
        enviar_respuesta_json(false, 'Usuario desactivado');
    }
    return;
}

// Verificar si el rol ha cambiado
if ($usuario['rol_id'] != $_SESSION['rol_id']) {
    $_SESSION['rol_id'] = $usuario['rol_id'];
    $query_rol = "SELECT nombre_rol FROM roles WHERE id = " . $usuario['rol_id'];
    $result_rol = ejecutar_consulta($query_rol);
    if ($result_rol && mysqli_num_rows($result_rol) > 0) {
        $rol = mysqli_fetch_assoc($result_rol);
        $_SESSION['nombre_rol'] = $rol['nombre_rol'];
    }
    if ($es_peticion_directa) {
        enviar_respuesta_json(true, 'Rol actualizado');
    }
    return;
}

// Actualizar último acceso
actualizar_ultimo_acceso();

// Si es petición directa, manejar las rutas AJAX y devolver JSON apropiado
if ($es_peticion_directa) {
    // info completa
    if (isset($_GET['info']) && $_GET['info'] == 'completa') {
        $estadisticas = array();
        switch ($_SESSION['rol_id']) {
            case 1:
                require_once __DIR__ . '/../config/funciones.php';
                $stats = obtener_estadisticas_admin();
                $estadisticas = array(
                    'total_usuarios' => $stats['total_usuarios'],
                    'total_tickets' => $stats['total_tickets'],
                    'tickets_pendientes' => $stats['tickets_abiertos'] + $stats['tickets_en_progreso'],
                    'tickets_resueltos' => $stats['tickets_resueltos']
                );
                break;
            case 2:
                $estadisticas = array(
                    'mis_tickets' => contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id']),
                    'tickets_pendientes' => contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')"),
                    'tickets_resueltos' => contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Resuelto'")
                );
                break;
            case 3:
                $estadisticas = array(
                    'tickets_asignados' => contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id']),
                    'tickets_pendientes' => contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')"),
                    'tickets_resueltos' => contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Resuelto'")
                );
                break;
        }
        enviar_respuesta_json(true, 'Sesión activa', array(
            'usuario' => obtener_datos_sesion(),
            'estadisticas' => $estadisticas,
            'tiempo_restante' => SESSION_TIMEOUT - $tiempo_inactivo
        ));
    }

    // notificaciones
    if ($_SESSION['rol_id'] == 3 && isset($_GET['notificaciones'])) {
        $hace_5_min = date('Y-m-d H:i:s', strtotime('-5 minutes'));
        $query_nuevos = "SELECT COUNT(*) as nuevos FROM tickets WHERE tecnico_asignado_id = " . $_SESSION['usuario_id'] . " AND fecha_actualizacion >= '$hace_5_min' AND estado = 'Abierto'";
        $result_nuevos = ejecutar_consulta($query_nuevos);
        $nuevos_tickets = 0;
        if ($result_nuevos) {
            $row = mysqli_fetch_assoc($result_nuevos);
            $nuevos_tickets = $row['nuevos'];
        }
        enviar_respuesta_json(true, 'Sesión activa', array('nuevos_tickets' => $nuevos_tickets));
    }

    // respuesta básica
    enviar_respuesta_json(true, 'Sesión activa');
}

// Si llegamos aquí y no es petición directa, simplemente retornamos para que la página incluya el helper y siga ejecutándose.
return;

?>