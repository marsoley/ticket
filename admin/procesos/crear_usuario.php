<?php
session_start();
require_once '../../config/conexion.php';
require_once '../../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../crear_tecnico.php?error=metodo_invalido");
    exit();
}

// Obtener y limpiar datos del formulario
$nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$celular = isset($_POST['celular']) ? trim($_POST['celular']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$rol_id = isset($_POST['rol_id']) ? (int)$_POST['rol_id'] : 2;
$especialidad = isset($_POST['especialidad']) ? trim($_POST['especialidad']) : '';
$departamentos = isset($_POST['departamentos']) ? $_POST['departamentos'] : array();
$notificar = isset($_POST['notificar_creacion']) ? true : false;
$activo = isset($_POST['activo']) ? 1 : 0;

// CORRECCIÓN: Usar ruta absoluta para evitar problemas 404
$redirect = '../dashboard.php'; // Cambiar a dashboard por ahora

// Array para almacenar errores
$errores = array();

// Validaciones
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
} elseif (!preg_match('/^3[0-9]{9}$/', str_replace(' ', '', $celular))) {
    $errores[] = "El formato del celular no es válido (debe ser de 10 dígitos)";
} elseif (strlen($celular) > 20) {
    $errores[] = "El celular no puede tener más de 20 caracteres";
}

if (empty($password)) {
    $errores[] = "La contraseña es obligatoria";
} elseif (strlen($password) < 6) {
    $errores[] = "La contraseña debe tener al menos 6 caracteres";
}

// Validar rol
if (!in_array($rol_id, [1, 2, 3])) {
    $errores[] = "Rol de usuario no válido";
}

// Si hay errores, redirigir de vuelta
if (!empty($errores)) {
    $mensaje_error = implode(". ", $errores);
    header("Location: ../crear_tecnico.php?error=" . urlencode($mensaje_error));
    exit();
}

try {
    // Verificar si el correo ya existe
    if (correo_existe($correo)) {
        header("Location: ../crear_tecnico.php?error=" . urlencode("El correo electrónico ya está registrado"));
        exit();
    }
    
    // Limpiar datos para la base de datos
    $nombre_limpio = limpiar_string($nombre);
    $correo_limpio = limpiar_string($correo);
    $celular_limpio = limpiar_string($celular);
    $especialidad_limpia = !empty($especialidad) ? limpiar_string($especialidad) : null;
    
    // Encriptar contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar usuario en la base de datos
    $query = "INSERT INTO usuarios (nombre_usuario, correo_usuario, celular_usuario, contrasena_usuario, rol_id, fecha_registro, activo) 
              VALUES ('$nombre_limpio', '$correo_limpio', '$celular_limpio', '$password_hash', $rol_id, NOW(), $activo)";
    
    if (ejecutar_consulta($query)) {
        $nuevo_usuario_id = mysqli_insert_id($conexion);
        
        // Si es técnico y tiene especialidad, guardarla
        if ($rol_id == 3 && !empty($especialidad_limpia)) {
            // Aquí podrías crear una tabla de especialidades técnicas si lo deseas
            // Por ahora, se podría agregar como comentario en la tabla o crear tabla adicional
        }
        
        // Si tiene departamentos asignados, guardarlos
        if ($rol_id == 3 && !empty($departamentos)) {
            foreach ($departamentos as $dept_id) {
                $dept_id = (int)$dept_id;
                if ($dept_id > 0) {
                    // Aquí podrías crear una tabla de técnicos_departamentos si lo deseas
                    // Por ahora, la asignación se maneja a nivel de tickets
                }
            }
        }
        
        // Log de creación exitosa
        error_log("Usuario creado exitosamente: $nombre_limpio (ID: $nuevo_usuario_id) - Creado por: " . $_SESSION['nombre_usuario'] . " - " . date('Y-m-d H:i:s'));
        
        // Enviar notificación por correo si está habilitada
        if ($notificar) {
            $resultado_email = enviarCredencialesPorCorreo($correo_limpio, $nombre_limpio, $correo_limpio, $password, $rol_id);
            
            if (!$resultado_email) {
                // Si falla el envío del correo, registrar el error pero no fallar la creación
                error_log("Error al enviar credenciales por correo a: $correo_limpio");
            }
        }
        
        // CORRECCIÓN: Redirigir al dashboard que sabemos que existe
        header("Location: $redirect?creado=1");
        exit();
        
    } else {
        // Error al insertar en la base de datos
        error_log("Error creando usuario: No se pudo insertar usuario $correo_limpio - " . mysqli_error($conexion));
        header("Location: ../crear_tecnico.php?error=" . urlencode("Error al crear el usuario. Inténtelo nuevamente"));
        exit();
    }
    
} catch (Exception $e) {
    // Error general
    error_log("Error creando usuario: " . $e->getMessage());
    header("Location: ../crear_tecnico.php?error=" . urlencode("Error interno del sistema"));
    exit();
}

/**
 * Función para enviar credenciales por correo electrónico
 */
function enviarCredencialesPorCorreo($correo, $nombre, $usuario, $password, $rol_id) {
    try {
        // Determinar tipo de usuario
        $tipos_usuario = [
            1 => 'Administrador',
            2 => 'Cliente', 
            3 => 'Técnico'
        ];
        $tipo_usuario = $tipos_usuario[$rol_id] ?? 'Usuario';
        
        // Construir el mensaje
        $asunto = "Bienvenido al Sistema de Mesa de Ayuda";
        
        $mensaje = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #2563eb; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background-color: #f8fafc; }
                .credentials { background-color: #ffffff; padding: 15px; border-radius: 5px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; color: #64748b; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Mesa de Ayuda</h1>
                    <p>Sistema de Gestión de Tickets</p>
                </div>
                <div class='content'>
                    <h2>¡Bienvenido, $nombre!</h2>
                    <p>Se ha creado su cuenta como <strong>$tipo_usuario</strong> en nuestro sistema de Mesa de Ayuda.</p>
                    
                    <div class='credentials'>
                        <h3>Sus credenciales de acceso:</h3>
                        <p><strong>Usuario:</strong> $usuario</p>
                        <p><strong>Contraseña:</strong> $password</p>
                        <p><strong>Enlace de acceso:</strong> <a href='http://localhost/mesa_trabajo/'>http://localhost/mesa_trabajo/</a></p>
                    </div>
                    
                    <p>Por seguridad, le recomendamos cambiar su contraseña después de su primer inicio de sesión.</p>
                    
                    " . ($rol_id == 3 ? "
                    <h3>Como técnico, usted podrá:</h3>
                    <ul>
                        <li>Ver tickets asignados a su nombre</li>
                        <li>Cambiar el estado de los tickets</li>
                        <li>Agregar comentarios y seguimiento</li>
                        <li>Acceder a herramientas de soporte</li>
                    </ul>
                    " : "") . "
                    
                    <p>Si tiene alguna pregunta, no dude en contactar al administrador del sistema.</p>
                </div>
                <div class='footer'>
                    <p>Este es un mensaje automático del Sistema de Mesa de Ayuda</p>
                    <p>Fecha: " . date('d/m/Y H:i') . "</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Headers para correo HTML
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Mesa de Ayuda <admin@mesaayuda.com>' . "\r\n";
        
        // Enviar correo
        return mail($correo, $asunto, $mensaje, $headers);
        
    } catch (Exception $e) {
        error_log("Error enviando correo: " . $e->getMessage());
        return false;
    }
}

// Si llegamos aquí, algo salió mal
header("Location: ../crear_tecnico.php?error=" . urlencode("Error procesando la solicitud"));
exit();
?>