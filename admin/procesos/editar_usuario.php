<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../gestionar_usuarios.php?error=metodo_invalido");
    exit();
}

// Obtener y limpiar datos del formulario
$user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$celular = isset($_POST['celular']) ? trim($_POST['celular']) : '';
$rol_id = isset($_POST['rol_id']) ? (int)$_POST['rol_id'] : 0;
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

// Array para almacenar errores
$errores = array();

// Validaciones
if ($user_id <= 0) {
    $errores[] = "ID de usuario inválido";
}

if (empty($nombre)) {
    $errores[] = "El nombre es obligatorio";
} elseif (strlen($nombre) < 2) {
    $errores[] = "El nombre debe tener al menos 2 caracteres";
} elseif (strlen($nombre) > 100) {
    $errores[] = "El nombre no puede tener más de 100 caracteres";
}

if (empty($correo)) {
    $errores[] = "El correo electrónico es obligatorio";
} elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El formato del correo electrónico no es válido";
} elseif (strlen($correo) > 100) {
    $errores[] = "El correo no puede tener más de 100 caracteres";
}

if (empty($celular)) {
    $errores[] = "El número de celular es obligatorio";
} elseif (strlen($celular) > 20) {
    $errores[] = "El celular no puede tener más de 20 caracteres";
}

if (!in_array($rol_id, [1, 2, 3])) {
    $errores[] = "Rol de usuario no válido";
}

if (!empty($password) && strlen($password) < 6) {
    $errores[] = "La contraseña debe tener al menos 6 caracteres";
}

// Si hay errores, redirigir de vuelta
if (!empty($errores)) {
    $mensaje_error = implode(". ", $errores);
    header("Location: ../gestionar_usuarios.php?error=" . urlencode($mensaje_error));
    exit();
}

try {
    // Verificar que el usuario existe
    $usuario_actual = obtener_registro("SELECT * FROM usuarios WHERE id = $user_id");
    
    if (!$usuario_actual) {
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("El usuario no existe"));
        exit();
    }
    
    // Verificar si el correo ya existe (excepto para el mismo usuario)
    $correo_existente = obtener_registro("SELECT id FROM usuarios WHERE correo_usuario = '" . limpiar_string($correo) . "' AND id != $user_id");
    
    if ($correo_existente) {
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("El correo electrónico ya está registrado por otro usuario"));
        exit();
    }
    
    // Limpiar datos para la base de datos
    $nombre_limpio = limpiar_string($nombre);
    $correo_limpio = limpiar_string($correo);
    $celular_limpio = limpiar_string($celular);
    
    // Construir consulta de actualización
    $query = "UPDATE usuarios SET 
                nombre_usuario = '$nombre_limpio', 
                correo_usuario = '$correo_limpio', 
                celular_usuario = '$celular_limpio', 
                rol_id = $rol_id";
    
    // Agregar contraseña si se proporcionó
    if (!empty($password)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $query .= ", contrasena_usuario = '$password_hash'";
    }
    
    $query .= " WHERE id = $user_id";
    
    if (ejecutar_consulta($query)) {
        // Log de la actualización
        $cambios = array();
        if ($usuario_actual['nombre_usuario'] !== $nombre_limpio) {
            $cambios[] = "nombre: '{$usuario_actual['nombre_usuario']}' → '$nombre_limpio'";
        }
        if ($usuario_actual['correo_usuario'] !== $correo_limpio) {
            $cambios[] = "correo: '{$usuario_actual['correo_usuario']}' → '$correo_limpio'";
        }
        if ($usuario_actual['celular_usuario'] !== $celular_limpio) {
            $cambios[] = "celular: '{$usuario_actual['celular_usuario']}' → '$celular_limpio'";
        }
        if ($usuario_actual['rol_id'] != $rol_id) {
            $cambios[] = "rol_id: {$usuario_actual['rol_id']} → $rol_id";
        }
        if (!empty($password)) {
            $cambios[] = "contraseña actualizada";
        }
        
        if (!empty($cambios)) {
            error_log("Usuario actualizado: ID $user_id - Cambios: " . implode(", ", $cambios) . " - Actualizado por: " . $_SESSION['nombre_usuario'] . " - " . date('Y-m-d H:i:s'));
        }
        
        // Mensaje de éxito
        $mensaje_exito = "Usuario actualizado exitosamente";
        
        // Si se actualizó el usuario actual, actualizar sesión
        if ($user_id == $_SESSION['usuario_id']) {
            $_SESSION['nombre_usuario'] = $nombre_limpio;
            $_SESSION['correo_usuario'] = $correo_limpio;
            $_SESSION['rol_id'] = $rol_id;
            $mensaje_exito .= ". Los cambios se han aplicado a tu sesión";
        }
        
        // Redirigir con mensaje de éxito
        header("Location: ../gestionar_usuarios.php?mensaje=" . urlencode($mensaje_exito) . "&tipo=exito");
        exit();
        
    } else {
        // Error al actualizar en la base de datos
        error_log("Error actualizando usuario: No se pudo actualizar usuario ID $user_id - " . mysqli_error($conexion));
        header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error al actualizar el usuario. Inténtelo nuevamente"));
        exit();
    }
    
} catch (Exception $e) {
    // Error general
    error_log("Error actualizando usuario: " . $e->getMessage());
    header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error interno del sistema"));
    exit();
}

// Si llegamos aquí, algo salió mal
header("Location: ../gestionar_usuarios.php?error=" . urlencode("Error procesando la solicitud"));
exit();
?>