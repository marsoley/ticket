<?php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

// Obtener datos del formulario
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validar que los campos no estén vacíos
if (empty($correo) || empty($password)) {
    header("Location: ../index.php?error=campos_vacios");
    exit();
}

// Validar formato de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../index.php?error=correo_invalido");
    exit();
}

// Limpiar el correo para prevenir SQL injection
$correo = limpiar_string($correo);

try {
    // Consultar usuario en la base de datos
    $query = "SELECT u.*, r.nombre_rol 
              FROM usuarios u 
              INNER JOIN roles r ON u.rol_id = r.id 
              WHERE u.correo_usuario = '$correo'";
    
    $result = ejecutar_consulta($query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $usuario = mysqli_fetch_assoc($result);
        
        // Verificar si el usuario está activo
        if ($usuario['activo'] != 1) {
            header("Location: ../index.php?error=usuario_inactivo");
            exit();
        }
        
        // Verificar contraseña
        if (password_verify($password, $usuario['contrasena_usuario'])) {
            
            // Regenerar ID de sesión por seguridad
            session_regenerate_id(true);
            
            // Guardar datos en la sesión
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
            $_SESSION['correo_usuario'] = $usuario['correo_usuario'];
            $_SESSION['celular_usuario'] = $usuario['celular_usuario'];
            $_SESSION['rol_id'] = $usuario['rol_id'];
            $_SESSION['nombre_rol'] = $usuario['nombre_rol'];
            $_SESSION['fecha_registro'] = $usuario['fecha_registro'];
            $_SESSION['ultimo_acceso'] = time();
            $_SESSION['ip_usuario'] = $_SERVER['REMOTE_ADDR'];
            
            // Log de inicio de sesión exitoso (opcional)
            error_log("Login exitoso: Usuario {$usuario['nombre_usuario']} (ID: {$usuario['id']}) - IP: {$_SERVER['REMOTE_ADDR']} - " . date('Y-m-d H:i:s'));
            
            // Redirigir según el rol del usuario
            switch ($usuario['rol_id']) {
                case 1: // Administrador
                    header("Location: ../admin/dashboard.php");
                    break;
                case 2: // Cliente
                    header("Location: ../cliente/dashboard.php");
                    break;
                case 3: // Técnico
                    header("Location: ../tecnico/dashboard.php");
                    break;
                default:
                    // Rol no reconocido
                    session_destroy();
                    header("Location: ../index.php?error=rol_invalido");
                    break;
            }
            exit();
            
        } else {
            // Contraseña incorrecta
            // Log de intento fallido (opcional)
            error_log("Login fallido: Contraseña incorrecta para $correo - IP: {$_SERVER['REMOTE_ADDR']} - " . date('Y-m-d H:i:s'));
            
            header("Location: ../index.php?error=credenciales_incorrectas");
            exit();
        }
        
    } else {
        // Usuario no encontrado
        // Log de intento fallido (opcional)
        error_log("Login fallido: Usuario no encontrado $correo - IP: {$_SERVER['REMOTE_ADDR']} - " . date('Y-m-d H:i:s'));
        
        header("Location: ../index.php?error=credenciales_incorrectas");
        exit();
    }
    
} catch (Exception $e) {
    // Error en la base de datos
    error_log("Error en login: " . $e->getMessage());
    header("Location: ../index.php?error=error_sistema");
    exit();
}

// Si llegamos aquí, algo salió mal
header("Location: ../index.php?error=error_general");
exit();
?>