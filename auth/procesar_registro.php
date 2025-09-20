<?php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: registro.php");
    exit();
}

// Obtener y limpiar datos del formulario
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$celular = isset($_POST['celular']) ? trim($_POST['celular']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirmar_password = isset($_POST['confirmar_password']) ? $_POST['confirmar_password'] : '';
$rol_id = isset($_POST['rol_id']) ? (int)$_POST['rol_id'] : 2; // Por defecto Cliente
$terminos = isset($_POST['terminos']) ? true : false;

// Guardar datos en sesión para mantenerlos en caso de error
$_SESSION['form_data'] = array(
    'nombre' => $nombre,
    'correo' => $correo,
    'celular' => $celular,
    'rol_id' => $rol_id
);

// Array para almacenar errores
$errores = array();

// Validaciones básicas
if (empty($nombre)) {
    $errores[] = "El nombre es obligatorio";
}

if (empty($correo)) {
    $errores[] = "El correo electrónico es obligatorio";
} elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El formato del correo electrónico no es válido";
}

if (empty($celular)) {
    $errores[] = "El número de celular es obligatorio";
} elseif (!preg_match('/^[0-9]{10,}$/', $celular)) {
    $errores[] = "El número de celular debe tener al menos 10 dígitos";
}

if (empty($password)) {
    $errores[] = "La contraseña es obligatoria";
} elseif (strlen($password) < 6) {
    $errores[] = "La contraseña debe tener al menos 6 caracteres";
}

if (empty($confirmar_password)) {
    $errores[] = "Debe confirmar la contraseña";
} elseif ($password !== $confirmar_password) {
    $errores[] = "Las contraseñas no coinciden";
}

if (!$terminos) {
    $errores[] = "Debe aceptar los términos y condiciones";
}

// Validar longitud de campos
if (strlen($nombre) > 100) {
    $errores[] = "El nombre no puede tener más de 100 caracteres";
}

if (strlen($correo) > 100) {
    $errores[] = "El correo no puede tener más de 100 caracteres";
}

if (strlen($celular) > 20) {
    $errores[] = "El celular no puede tener más de 20 caracteres";
}

// Validar rol (solo permitir Cliente o Técnico en registro público)
if (!in_array($rol_id, [2, 3])) {
    $errores[] = "Rol de usuario no válido";
}

// Si hay errores, redirigir de vuelta al formulario
if (!empty($errores)) {
    $mensaje_error = implode(". ", $errores);
    header("Location: registro.php?error=" . urlencode($mensaje_error));
    exit();
}

try {
    // Verificar si el correo ya existe
    if (correo_existe($correo)) {
        header("Location: registro.php?mensaje=correo_existe");
        exit();
    }
    
    // Limpiar datos para la base de datos
    $nombre_limpio = limpiar_string($nombre);
    $correo_limpio = limpiar_string($correo);
    $celular_limpio = limpiar_string($celular);
    
    // Encriptar contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario en la base de datos
    $query = "INSERT INTO usuarios (nombre_usuario, correo_usuario, celular_usuario, contrasena_usuario, rol_id, fecha_registro, activo) 
              VALUES ('$nombre_limpio', '$correo_limpio', '$celular_limpio', '$password_hash', $rol_id, NOW(), 1)";
    
    if (ejecutar_consulta($query)) {
        $nuevo_usuario_id = mysqli_insert_id($conexion);
        
        // Log de registro exitoso
        error_log("Registro exitoso: Usuario $nombre_limpio (ID: $nuevo_usuario_id) - Correo: $correo_limpio - Rol: $rol_id - " . date('Y-m-d H:i:s'));
        
        // Limpiar datos del formulario
        unset($_SESSION['form_data']);
        
        // Redirigir con mensaje de éxito
        header("Location: registro.php?mensaje=exito");
        exit();
        
    } else {
        // Error al insertar en la base de datos
        error_log("Error en registro: No se pudo insertar usuario $correo_limpio - " . mysqli_error($conexion));
        header("Location: registro.php?mensaje=error");
        exit();
    }
    
} catch (Exception $e) {
    // Error general
    error_log("Error en registro: " . $e->getMessage());
    header("Location: registro.php?mensaje=error");
    exit();
}

// Si llegamos aquí, algo salió mal
header("Location: registro.php?mensaje=error");
exit();
?>