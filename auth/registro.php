<?php
session_start();

// Si ya está logueado, redirigir al dashboard correspondiente
if (isset($_SESSION['usuario_id'])) {
    switch ($_SESSION['rol_id']) {
        case 1: header("Location: ../admin/dashboard.php"); break;
        case 2: header("Location: ../cliente/dashboard.php"); break;
        case 3: header("Location: ../tecnico/dashboard.php"); break;
    }
    exit();
}

require_once '../config/conexion.php';
require_once '../config/funciones.php';

$mensaje = '';
$tipo_mensaje = '';

// Verificar si hay mensajes en la URL
if (isset($_GET['mensaje'])) {
    switch ($_GET['mensaje']) {
        case 'exito':
            $mensaje = 'Usuario registrado exitosamente. Ya puedes iniciar sesión.';
            $tipo_mensaje = 'exito';
            break;
        case 'error':
            $mensaje = 'Error al registrar el usuario. Inténtalo nuevamente.';
            $tipo_mensaje = 'error';
            break;
        case 'correo_existe':
            $mensaje = 'El correo electrónico ya está registrado.';
            $tipo_mensaje = 'error';
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Mesa de Ayuda</title>
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box registro-box">
            <div class="login-header">
                <h1>Crear Cuenta</h1>
                <p>Sistema de Mesa de Ayuda</p>
            </div>
            
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="procesar_registro.php" class="login-form" id="formRegistro">
                <div class="form-group">
                    <label for="nombre">Nombre Completo: *</label>
                    <input type="text" 
                           id="nombre" 
                           name="nombre" 
                           required 
                           maxlength="100"
                           placeholder="Ingresa tu nombre completo"
                           value="<?php echo isset($_SESSION['form_data']['nombre']) ? htmlspecialchars($_SESSION['form_data']['nombre']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="correo">Correo Electrónico: *</label>
                    <input type="email" 
                           id="correo" 
                           name="correo" 
                           required 
                           maxlength="100"
                           placeholder="ejemplo@correo.com"
                           value="<?php echo isset($_SESSION['form_data']['correo']) ? htmlspecialchars($_SESSION['form_data']['correo']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="celular">Número de Celular: *</label>
                    <input type="tel" 
                           id="celular" 
                           name="celular" 
                           required 
                           maxlength="20"
                           placeholder="3001234567"
                           pattern="[0-9]{10,}"
                           value="<?php echo isset($_SESSION['form_data']['celular']) ? htmlspecialchars($_SESSION['form_data']['celular']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña: *</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           minlength="6"
                           placeholder="Mínimo 6 caracteres">
                    <small class="form-text">La contraseña debe tener al menos 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="confirmar_password">Confirmar Contraseña: *</label>
                    <input type="password" 
                           id="confirmar_password" 
                           name="confirmar_password" 
                           required 
                           minlength="6"
                           placeholder="Repite tu contraseña">
                </div>
                
                <div class="form-group">
                    <label for="rol_id">Tipo de Usuario:</label>
                    <select id="rol_id" name="rol_id" class="form-select">
                        <option value="2" <?php echo (isset($_SESSION['form_data']['rol_id']) && $_SESSION['form_data']['rol_id'] == 2) ? 'selected' : 'selected'; ?>>
                            Cliente (Por defecto)
                        </option>
                        <option value="3" <?php echo (isset($_SESSION['form_data']['rol_id']) && $_SESSION['form_data']['rol_id'] == 3) ? 'selected' : ''; ?>>
                            Técnico
                        </option>
                    </select>
                    <small class="form-text">Los clientes pueden crear tickets. Los técnicos pueden resolverlos.</small>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-container">
                        <input type="checkbox" id="terminos" name="terminos" required>
                        <span class="checkmark"></span>
                        Acepto los términos y condiciones del servicio
                    </label>
                </div>
                
                <button type="submit" class="btn-login" id="btnRegistro">
                    Crear Cuenta
                </button>
            </form>
            
            <div class="login-footer">
                <p>¿Ya tienes cuenta? <a href="../index.php">Inicia sesión aquí</a></p>
                
                <div class="info-roles">
                    <h4>Información sobre los roles:</h4>
                    <div class="roles-info">
                        <div class="rol-item">
                            <strong>Cliente:</strong> Puede crear tickets y hacer seguimiento a sus solicitudes.
                        </div>
                        <div class="rol-item">
                            <strong>Técnico:</strong> Puede recibir asignaciones de tickets y resolverlos.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/validaciones.js"></script>
    <script>
        // Validación de contraseñas coincidentes
        document.getElementById('confirmar_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmar = this.value;
            
            if (password !== confirmar) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Validación de celular (solo números)
        document.getElementById('celular').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>

<?php
// Limpiar datos del formulario de la sesión
if (isset($_SESSION['form_data'])) {
    unset($_SESSION['form_data']);
}
?>