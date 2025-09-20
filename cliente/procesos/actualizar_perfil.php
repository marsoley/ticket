<?php
// cliente/procesos/actualizar_perfil.php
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
    header("Location: ../editar_perfil.php?error=metodo_invalido");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre_actual = $_SESSION['nombre'];

// Obtener y validar datos del formulario
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : '';
$direccion = isset($_POST['direccion']) ? trim($_POST['direccion']) : '';
$cambiar_password = isset($_POST['cambiar_password']) ? true : false;
$password_actual = isset($_POST['password_actual']) ? $_POST['password_actual'] : '';
$password_nuevo = isset($_POST['password_nuevo']) ? $_POST['password_nuevo'] : '';
$password_confirmacion = isset($_POST['password_confirmacion']) ? $_POST['password_confirmacion'] : '';

// Array para almacenar errores
$errores = [];

// Validaciones básicas
if (empty($nombre)) {
    $errores[] = "El nombre es obligatorio";
} elseif (strlen($nombre) < 2) {
    $errores[] = "El nombre debe tener al menos 2 caracteres";
} elseif (strlen($nombre) > 100) {
    $errores[] = "El nombre no puede exceder 100 caracteres";
} elseif (!preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/", $nombre)) {
    $errores[] = "El nombre solo puede contener letras y espacios";
}

if (empty($email)) {
    $errores[] = "El email es obligatorio";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El formato del email no es válido";
} elseif (strlen($email) > 150) {
    $errores[] = "El email no puede exceder 150 caracteres";
}

// Validar teléfono (opcional)
if (!empty($telefono)) {
    // Limpiar teléfono de caracteres especiales
    $telefono_limpio = preg_replace('/[^0-9+\-\s\(\)]/', '', $telefono);
    if (strlen($telefono_limpio) < 7 || strlen($telefono_limpio) > 20) {
        $errores[] = "El teléfono debe tener entre 7 y 20 caracteres";
    }
    $telefono = $telefono_limpio;
}

// Validar dirección (opcional)
if (!empty($direccion) && strlen($direccion) > 255) {
    $errores[] = "La dirección no puede exceder 255 caracteres";
}

// Verificar si el email ya existe (excepto el del usuario actual)
if (empty($errores)) {
    $stmt = mysqli_prepare($conexion, "SELECT id, email FROM usuarios WHERE email = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, "si", $email, $usuario_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $email_existente = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    if ($email_existente) {
        $errores[] = "El email ya está registrado por otro usuario";
    }
}

// Validaciones de contraseña si se va a cambiar
if ($cambiar_password) {
    if (empty($password_actual)) {
        $errores[] = "Debe ingresar su contraseña actual";
    }
    
    if (empty($password_nuevo)) {
        $errores[] = "Debe ingresar la nueva contraseña";
    } elseif (strlen($password_nuevo) < 6) {
        $errores[] = "La nueva contraseña debe tener al menos 6 caracteres";
    } elseif (strlen($password_nuevo) > 255) {
        $errores[] = "La nueva contraseña es demasiado larga";
    }
    
    if ($password_nuevo !== $password_confirmacion) {
        $errores[] = "La confirmación de contraseña no coincide";
    }
    
    // Verificar contraseña actual si no hay otros errores
    if (empty($errores)) {
        $stmt = mysqli_prepare($conexion, "SELECT password FROM usuarios WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $usuario_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $usuario_actual = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        if (!$usuario_actual || !password_verify($password_actual, $usuario_actual['password'])) {
            $errores[] = "La contraseña actual es incorrecta";
        }
    }
}

// Si hay errores, redirigir con mensaje
if (!empty($errores)) {
    $mensaje_error = implode(", ", $errores);
    header("Location: ../editar_perfil.php?error=" . urlencode($mensaje_error));
    exit();
}

// Iniciar transacción
mysqli_begin_transaction($conexion);
$error_transaccion = false;
// Obtener datos actuales del usuario para comparar cambios
// Usar los nombres de columna correctos
$stmt = mysqli_prepare($conexion, "SELECT nombre_usuario, correo_usuario, celular_usuario, direccion FROM usuarios WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$datos_anteriores = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
// Preparar consulta de actualización
if ($cambiar_password) {
    $password_hash = password_hash($password_nuevo, PASSWORD_DEFAULT);
    $stmt2 = mysqli_prepare($conexion, "UPDATE usuarios SET nombre_usuario = ?, correo_usuario = ?, celular_usuario = ?, direccion = ?, password = ?, fecha_actualizacion = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt2, "sssssi", $nombre, $correo, $celular, $direccion, $password_hash, $usuario_id);
    if (!mysqli_stmt_execute($stmt2)) $error_transaccion = true;
    mysqli_stmt_close($stmt2);
} else {
    $stmt2 = mysqli_prepare($conexion, "UPDATE usuarios SET nombre_usuario = ?, correo_usuario = ?, celular_usuario = ?, direccion = ?, fecha_actualizacion = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt2, "ssssi", $nombre, $correo, $celular, $direccion, $usuario_id);
    if (!mysqli_stmt_execute($stmt2)) $error_transaccion = true;
    mysqli_stmt_close($stmt2);
}
// Verificar que se actualizó
$afectadas = mysqli_affected_rows($conexion);
if ($afectadas === 0 && $cambiar_password === false) {
    $datos_iguales = (
        $datos_anteriores['nombre'] === $nombre &&
        $datos_anteriores['email'] === $email &&
        $datos_anteriores['telefono'] === $telefono &&
        $datos_anteriores['direccion'] === $direccion
    );
    if (!$datos_iguales) {
        mysqli_rollback($conexion);
        header("Location: ../editar_perfil.php?error=" . urlencode("No se pudo actualizar el perfil"));
        exit();
    }
}
// Actualizar datos de sesión si cambió el nombre
if ($datos_anteriores['nombre'] !== $nombre) {
    $_SESSION['nombre'] = $nombre;
}
if ($error_transaccion) {
    mysqli_rollback($conexion);
    header("Location: ../editar_perfil.php?error=" . urlencode("Error interno del servidor al actualizar el perfil"));
    exit();
}
mysqli_commit($conexion);
$cambios = [];
if ($datos_anteriores['nombre'] !== $nombre) {
    $cambios[] = "Nombre: '{$datos_anteriores['nombre']}' → '{$nombre}'";
}
if ($datos_anteriores['email'] !== $email) {
    $cambios[] = "Email: '{$datos_anteriores['email']}' → '{$email}'";
}
if ($datos_anteriores['telefono'] !== $telefono) {
    $telefono_anterior = $datos_anteriores['telefono'] ?: '(vacío)';
    $telefono_nuevo = $telefono ?: '(vacío)';
    $cambios[] = "Teléfono: '{$telefono_anterior}' → '{$telefono_nuevo}'";
}
if ($datos_anteriores['direccion'] !== $direccion) {
    $direccion_anterior = $datos_anteriores['direccion'] ?: '(vacía)';
    $direccion_nueva = $direccion ?: '(vacía)';
    $cambios[] = "Dirección: '{$direccion_anterior}' → '{$direccion_nueva}'";
}
if ($cambiar_password) {
    $cambios[] = "Contraseña actualizada";
}
if (!empty($cambios)) {
    $log_cambios = implode(", ", $cambios);
    error_log("PERFIL_ACTUALIZADO: Usuario {$nombre} (ID: {$usuario_id}) - Cambios: {$log_cambios}");
}
try {
    if ($datos_anteriores['email'] !== $email || $cambiar_password) {
        enviar_notificacion_cambio_seguridad($email, $nombre, $cambiar_password, $datos_anteriores['email'] !== $email);
    }
} catch(Exception $e) {
    error_log("Error enviando notificación de cambio de perfil para usuario {$usuario_id}: " . $e->getMessage());
}
$mensaje_exito = "Perfil actualizado exitosamente";
if ($cambiar_password) {
    $mensaje_exito .= " (incluyendo contraseña)";
}
header("Location: ../editar_perfil.php?mensaje=" . urlencode($mensaje_exito));
exit();

// Función para enviar notificación de cambios de seguridad
function enviar_notificacion_cambio_seguridad($email, $nombre, $cambio_password, $cambio_email) {
    $asunto = "Cambios en tu cuenta - Mesa de Trabajo";
    
    $mensaje = "Hola {$nombre},\n\n";
    $mensaje .= "Se han realizado cambios importantes en tu cuenta:\n\n";
    
    if ($cambio_email) {
        $mensaje .= "• Tu dirección de email ha sido actualizada\n";
    }
    
    if ($cambio_password) {
        $mensaje .= "• Tu contraseña ha sido cambiada\n";
    }
    
    $mensaje .= "\nFecha del cambio: " . date('d/m/Y H:i') . "\n";
    $mensaje .= "\nSi no realizaste estos cambios, contacta inmediatamente con el administrador del sistema.\n\n";
    $mensaje .= "Mesa de Trabajo\n";
    
    // Aquí implementarías el envío real de email
    // mail($email, $asunto, $mensaje);
    
    // Por ahora solo log
    error_log("NOTIFICACION_SEGURIDAD: Cambios en cuenta de {$nombre} - Email: {$email}");
}

// Función para validar fortaleza de contraseña
function validar_fortaleza_password($password) {
    $errores = [];
    
    if (strlen($password) < 8) {
        $errores[] = "Debe tener al menos 8 caracteres";
    }
    
    if (!preg_match("/[a-z]/", $password)) {
        $errores[] = "Debe contener al menos una letra minúscula";
    }
    
    if (!preg_match("/[A-Z]/", $password)) {
        $errores[] = "Debe contener al menos una letra mayúscula";
    }
    
    if (!preg_match("/[0-9]/", $password)) {
        $errores[] = "Debe contener al menos un número";
    }
    
    if (!preg_match("/[^a-zA-Z0-9]/", $password)) {
        $errores[] = "Debe contener al menos un carácter especial";
    }
    
    return $errores;
}

// Función para generar token de verificación de email
function generar_token_verificacion($usuario_id, $email_nuevo) {
    global $pdo;
    
    $token = bin2hex(random_bytes(32));
    $expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Guardar token en tabla temporal (necesitarías crear esta tabla)
    /*
    $stmt = $pdo->prepare("
        INSERT INTO tokens_verificacion (usuario_id, token, email_nuevo, fecha_expiracion) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        token = VALUES(token), 
        email_nuevo = VALUES(email_nuevo), 
        fecha_expiracion = VALUES(fecha_expiracion)
    ");
    $stmt->execute([$usuario_id, $token, $email_nuevo, $expiracion]);
    */
    
    return $token;
}

// Función para limpiar tokens expirados
function limpiar_tokens_expirados() {
    global $pdo;
    
    try {
        /*
        $stmt = $pdo->prepare("DELETE FROM tokens_verificacion WHERE fecha_expiracion < NOW()");
        $stmt->execute();
        $tokens_eliminados = $stmt->rowCount();
        
        if ($tokens_eliminados > 0) {
            error_log("TOKENS_LIMPIADOS: {$tokens_eliminados} tokens de verificación expirados eliminados");
        }
        */
    } catch(PDOException $e) {
        error_log("ERROR_LIMPIAR_TOKENS: " . $e->getMessage());
    }
}

// Ejecutar limpieza ocasional de tokens
if (rand(1, 100) <= 2) { // 2% de probabilidad
    limpiar_tokens_expirados();
}
?>