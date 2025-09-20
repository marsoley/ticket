<?php
session_start();

// Si ya está logueado, redirigir según su rol
if (isset($_SESSION['usuario_id'])) {
    switch ($_SESSION['rol_id']) {
        case 1: // Administrador
            header("Location: admin/dashboard.php");
            break;
        case 2: // Cliente
            header("Location: cliente/dashboard.php");
            break;
        case 3: // Técnico
            header("Location: tecnico/dashboard.php");
            break;
        default:
            session_destroy();
            break;
    }
    exit();
}

// Procesar login si se envió el formulario
if ($_POST) {
    require_once 'config/conexion.php';
    
    $correo = mysqli_real_escape_string($conexion, $_POST['correo']);
    $password = $_POST['password'];
    
    if (!empty($correo) && !empty($password)) {
        $query = "SELECT u.*, r.nombre_rol 
                  FROM usuarios u 
                  INNER JOIN roles r ON u.rol_id = r.id 
                  WHERE u.correo_usuario = '$correo' AND u.activo = 1";
        
        $result = mysqli_query($conexion, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $usuario = mysqli_fetch_assoc($result);
            
            // Verificar contraseña
            if (password_verify($password, $usuario['contrasena_usuario'])) {
                // Iniciar sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
                $_SESSION['correo_usuario'] = $usuario['correo_usuario'];
                $_SESSION['rol_id'] = $usuario['rol_id'];
                $_SESSION['nombre_rol'] = $usuario['nombre_rol'];
                
                // Redirigir según rol
                switch ($usuario['rol_id']) {
                    case 1: // Administrador
                        header("Location: admin/dashboard.php");
                        break;
                    case 2: // Cliente
                        header("Location: cliente/dashboard.php");
                        break;
                    case 3: // Técnico
                        header("Location: tecnico/dashboard.php");
                        break;
                }
                exit();
            } else {
                $error = "Credenciales incorrectas";
            }
        } else {
            $error = "Usuario no encontrado o inactivo";
        }
    } else {
        $error = "Por favor complete todos los campos";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesa de Ayuda - Login</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Mesa de Ayuda</h1>
                <p>Sistema de Gestión de Tickets</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="form-group">
                    <label for="correo">Correo Electrónico:</label>
                    <input type="email" 
                           id="correo" 
                           name="correo" 
                           required 
                           value="<?php echo isset($_POST['correo']) ? htmlspecialchars($_POST['correo']) : ''; ?>"
                           placeholder="ejemplo@correo.com">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           placeholder="••••••••">
                </div>
                
                <button type="submit" class="btn-login">
                    Iniciar Sesión
                </button>
            </form>
            
            <div class="login-footer">
                <p>¿No tienes cuenta? <a href="auth/registro.php">Regístrate aquí</a></p>
                
                <div class="demo-accounts">
                    <h3>Cuentas de Demostración:</h3>
                    <div class="demo-list">
                        <div class="demo-item">
                            <strong>Administrador:</strong><br>
                            <small>admin@admin.com</small>
                        </div>
                        <div class="demo-item">
                            <strong>Cliente:</strong><br>
                            <small>juanda@gmail.com</small>
                        </div>
                        <div class="demo-item">
                            <strong>Técnico:</strong><br>
                            <small>pauladotor67@gmail.com</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/validaciones.js"></script>
</body>
</html>