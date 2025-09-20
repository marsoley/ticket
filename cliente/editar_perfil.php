<?php
// cliente/editar_perfil.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// Obtener datos del usuario
$query = "SELECT u.*, r.nombre_rol 
          FROM usuarios u 
          LEFT JOIN roles r ON u.rol_id = r.id 
          WHERE u.id = $usuario_id AND u.activo = 1";
$usuario = obtener_registro($query);

if (!$usuario) {
    header("Location: ../auth/logout.php");
    exit();
}

// Procesar formulario si se envía
$mensaje_exito = '';
$mensaje_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        // Actualizar información del perfil
        $nombre = trim($_POST['nombre_usuario']);
        $email = trim($_POST['correo_usuario']);
        $celular = trim($_POST['celular_usuario']);
        
        $errores = [];
        
        // Validaciones
        if (empty($nombre)) {
            $errores[] = "El nombre es obligatorio";
        } elseif (strlen($nombre) < 2) {
            $errores[] = "El nombre debe tener al menos 2 caracteres";
        }
        
        if (empty($email)) {
            $errores[] = "El email es obligatorio";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = "El email no tiene un formato válido";
        }
        
        if (!empty($celular) && !preg_match('/^[0-9+\-\s()]+$/', $celular)) {
            $errores[] = "El teléfono solo puede contener números, espacios y los caracteres +, -, ()";
        }
        
        // Verificar si el email ya existe (pero no es el del usuario actual)
        if (empty($errores)) {
            $email_limpio = limpiar_string($email);
            $query_check = "SELECT id FROM usuarios WHERE correo_usuario = '$email_limpio' AND id != $usuario_id";
            $email_existe = obtener_registro($query_check);
            
            if ($email_existe) {
                $errores[] = "El email ya está siendo usado por otro usuario";
            }
        }
        
        if (empty($errores)) {
            // Actualizar datos
            $nombre_limpio = limpiar_string($nombre);
            $email_limpio = limpiar_string($email);
            $celular_limpio = limpiar_string($celular);
            
            $query_update = "UPDATE usuarios SET 
                            nombre_usuario = '$nombre_limpio',
                            correo_usuario = '$email_limpio',
                            celular_usuario = '$celular_limpio'
                            WHERE id = $usuario_id";
            
            if (ejecutar_consulta($query_update)) {
                // Actualizar session
                $_SESSION['nombre_usuario'] = $nombre;
                $mensaje_exito = "Perfil actualizado exitosamente";
                
                // Recargar datos del usuario
                $usuario = obtener_registro($query);
            } else {
                $mensaje_error = "Error al actualizar el perfil";
            }
        } else {
            $mensaje_error = implode(", ", $errores);
        }
        
    } elseif ($action === 'change_password') {
        // Cambiar contraseña
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errores = [];
        
        // Validaciones
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $errores[] = "Todos los campos de contraseña son obligatorios";
        }
        
        if ($new_password !== $confirm_password) {
            $errores[] = "Las nuevas contraseñas no coinciden";
        }
        
        if (strlen($new_password) < 6) {
            $errores[] = "La nueva contraseña debe tener al menos 6 caracteres";
        }
        
        // Verificar contraseña actual
        if (empty($errores)) {
            if (!password_verify($current_password, $usuario['contrasena_usuario'])) {
                $errores[] = "La contraseña actual es incorrecta";
            }
        }
        
        if (empty($errores)) {
            // Actualizar contraseña
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $query_update = "UPDATE usuarios SET contrasena_usuario = '$new_password_hash' WHERE id = $usuario_id";
            
            if (ejecutar_consulta($query_update)) {
                $mensaje_exito = "Contraseña actualizada exitosamente";
            } else {
                $mensaje_error = "Error al actualizar la contraseña";
            }
        } else {
            $mensaje_error = implode(", ", $errores);
        }
    }
}

// Obtener estadísticas del usuario
$query_stats = "SELECT 
                COUNT(*) as total_tickets,
                SUM(CASE WHEN estado = 'Abierto' THEN 1 ELSE 0 END) as tickets_abiertos,
                SUM(CASE WHEN estado = 'En Progreso' THEN 1 ELSE 0 END) as tickets_progreso,
                SUM(CASE WHEN estado IN ('Resuelto', 'Cerrado') THEN 1 ELSE 0 END) as tickets_resueltos
                FROM tickets WHERE usuario_id = $usuario_id";
$estadisticas = obtener_registro($query_stats);

if (!$estadisticas) {
    $estadisticas = ['total_tickets' => 0, 'tickets_abiertos' => 0, 'tickets_progreso' => 0, 'tickets_resueltos' => 0];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e9ecef;
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .form-section h5 {
            color: #28a745;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-top: 4px solid;
            margin-bottom: 1rem;
        }

        .stat-card.total { border-top-color: #28a745; }
        .stat-card.abiertos { border-top-color: #6c757d; }
        .stat-card.progreso { border-top-color: #ffc107; }
        .stat-card.resueltos { border-top-color: #17a2b8; }

        .info-card {
            background: #f8f9fa;
            border-left: 4px solid #28a745;
            border-radius: 0 8px 8px 0;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .password-strength {
            margin-top: 0.5rem;
        }

        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }

        .security-tip {
            background: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0 6px 6px 0;
        }

        @media (max-width: 768px) {
            .profile-card {
                padding: 1rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-user-circle me-2"></i>Mesa de Trabajo - Cliente
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="crear_ticket.php"><i class="fas fa-plus"></i> Crear Ticket</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mis_tickets.php"><i class="fas fa-list"></i> Mis Tickets</a>
                    </li>
                </ul>
                
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario['nombre_usuario']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="editar_perfil.php"><i class="fas fa-user-edit"></i> Mi Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-user-edit"></i> Mi Perfil</h1>
                    <p class="mb-0">Gestiona tu información personal y configuración de cuenta</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver al Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Mensajes -->
        <?php if (!empty($mensaje_exito)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensaje_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Columna Principal -->
            <div class="col-lg-8">
                <!-- Información Personal -->
                <div class="profile-card">
                    <div class="form-section">
                        <h5><i class="fas fa-user"></i> Información Personal</h5>
                        <form method="POST" id="formPerfil">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nombre_usuario" class="form-label">
                                        <i class="fas fa-user"></i> Nombre Completo <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="nombre_usuario" name="nombre_usuario" 
                                           value="<?php echo htmlspecialchars($usuario['nombre_usuario']); ?>" 
                                           required maxlength="100">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="correo_usuario" class="form-label">
                                        <i class="fas fa-envelope"></i> Correo Electrónico <span class="text-danger">*</span>
                                    </label>
                                    <input type="email" class="form-control" id="correo_usuario" name="correo_usuario" 
                                           value="<?php echo htmlspecialchars($usuario['correo_usuario']); ?>" 
                                           required maxlength="100">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="celular_usuario" class="form-label">
                                        <i class="fas fa-phone"></i> Teléfono/Celular
                                    </label>
                                    <input type="tel" class="form-control" id="celular_usuario" name="celular_usuario" 
                                           value="<?php echo htmlspecialchars($usuario['celular_usuario']); ?>" 
                                           placeholder="Ej: +57 300 123 4567" maxlength="20">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-user-tag"></i> Rol
                                    </label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo htmlspecialchars($usuario['nombre_rol']); ?>" 
                                           readonly>
                                    <div class="form-text">Tu rol no puede ser modificado</div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Cambiar Contraseña -->
                    <div class="form-section">
                        <h5><i class="fas fa-lock"></i> Cambiar Contraseña</h5>
                        <form method="POST" id="formPassword">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">
                                    <i class="fas fa-key"></i> Contraseña Actual <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="current_password" 
                                           name="current_password" required>
                                    <button class="btn btn-outline-secondary" type="button" 
                                            onclick="togglePassword('current_password')">
                                        <i class="fas fa-eye" id="current_password_icon"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="new_password" class="form-label">
                                        <i class="fas fa-lock"></i> Nueva Contraseña <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" 
                                               name="new_password" required minlength="6">
                                        <button class="btn btn-outline-secondary" type="button" 
                                                onclick="togglePassword('new_password')">
                                            <i class="fas fa-eye" id="new_password_icon"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength" id="passwordStrength"></div>
                                    <div class="form-text">Mínimo 6 caracteres</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-lock"></i> Confirmar Nueva Contraseña <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" 
                                               name="confirm_password" required minlength="6">
                                        <button class="btn btn-outline-secondary" type="button" 
                                                onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye" id="confirm_password_icon"></i>
                                        </button>
                                    </div>
                                    <div id="passwordMatch" class="form-text"></div>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning" id="btnChangePassword">
                                    <i class="fas fa-shield-alt"></i> Cambiar Contraseña
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Columna Lateral -->
            <div class="col-lg-4">
                <!-- Información de la Cuenta -->
                <div class="info-card">
                    <h6><i class="fas fa-info-circle"></i> Información de la Cuenta</h6>
                    <hr>
                    <p><strong>ID de Usuario:</strong> #<?php echo $usuario['id']; ?></p>
                    <p><strong>Fecha de Registro:</strong><br>
                       <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></small>
                    </p>
                    <p><strong>Estado:</strong><br>
                       <span class="badge bg-<?php echo $usuario['activo'] ? 'success' : 'danger'; ?>">
                           <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                       </span>
                    </p>
                </div>

                <!-- Estadísticas del Usuario -->
                <div class="stat-card total">
                    <h4 class="text-success mb-1"><?php echo $estadisticas['total_tickets']; ?></h4>
                    <small>Total de Tickets</small>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="stat-card abiertos">
                            <h5 class="text-secondary mb-1"><?php echo $estadisticas['tickets_abiertos']; ?></h5>
                            <small>Abiertos</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card progreso">
                            <h5 class="text-warning mb-1"><?php echo $estadisticas['tickets_progreso']; ?></h5>
                            <small>En Progreso</small>
                        </div>
                    </div>
                </div>

                <div class="stat-card resueltos">
                    <h5 class="text-info mb-1"><?php echo $estadisticas['tickets_resueltos']; ?></h5>
                    <small>Resueltos/Cerrados</small>
                </div>

                <!-- Consejos de Seguridad -->
                <div class="security-tip">
                    <h6><i class="fas fa-shield-alt"></i> Consejos de Seguridad</h6>
                    <ul class="small mb-0">
                        <li>Usa una contraseña fuerte y única</li>
                        <li>No compartas tus credenciales</li>
                        <li>Cierra sesión en equipos compartidos</li>
                        <li>Mantén tu información actualizada</li>
                    </ul>
                </div>

                <!-- Acciones Rápidas -->
                <div class="d-grid gap-2">
                    <a href="crear_ticket.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Crear Nuevo Ticket
                    </a>
                    <a href="mis_tickets.php" class="btn btn-outline-success">
                        <i class="fas fa-list"></i> Ver Mis Tickets
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para mostrar/ocultar contraseñas
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(fieldId + '_icon');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Validar fortaleza de contraseña
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 8) strength++;
            else feedback.push('al menos 8 caracteres');
            
            if (/[A-Z]/.test(password)) strength++;
            else feedback.push('una mayúscula');
            
            if (/[a-z]/.test(password)) strength++;
            else feedback.push('una minúscula');
            
            if (/[0-9]/.test(password)) strength++;
            else feedback.push('un número');
            
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            else feedback.push('un símbolo');
            
            let strengthText = '';
            let strengthClass = '';
            
            if (strength < 2) {
                strengthText = 'Débil';
                strengthClass = 'strength-weak';
            } else if (strength < 4) {
                strengthText = 'Media';
                strengthClass = 'strength-medium';
            } else {
                strengthText = 'Fuerte';
                strengthClass = 'strength-strong';
            }
            
            strengthDiv.innerHTML = `<small class="${strengthClass}">Fortaleza: ${strengthText}</small>`;
            
            if (feedback.length > 0 && strength < 4) {
                strengthDiv.innerHTML += `<br><small class="text-muted">Falta: ${feedback.join(', ')}</small>`;
            }
        });

        // Validar coincidencia de contraseñas
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('btnChangePassword');
            
            if (confirmPassword.length === 0) {
                matchDiv.innerHTML = '';
                submitBtn.disabled = false;
                return;
            }
            
            if (newPassword === confirmPassword) {
                matchDiv.innerHTML = '<small class="text-success"><i class="fas fa-check"></i> Las contraseñas coinciden</small>';
                submitBtn.disabled = false;
            } else {
                matchDiv.innerHTML = '<small class="text-danger"><i class="fas fa-times"></i> Las contraseñas no coinciden</small>';
                submitBtn.disabled = true;
            }
        });

        // Validación de formularios
        document.getElementById('formPerfil').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre_usuario').value.trim();
            const email = document.getElementById('correo_usuario').value.trim();
            
            if (nombre.length < 2) {
                e.preventDefault();
                alert('El nombre debe tener al menos 2 caracteres');
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                alert('Por favor ingresa un email válido');
                return;
            }
        });

        document.getElementById('formPassword').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('current_password').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (!currentPassword || !newPassword || !confirmPassword) {
                e.preventDefault();
                alert('Todos los campos de contraseña son obligatorios');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Las nuevas contraseñas no coinciden');
                return;
            }
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('La nueva contraseña debe tener al menos 6 caracteres');
                return;
            }
            
            if (!confirm('¿Estás seguro de que quieres cambiar tu contraseña?')) {
                e.preventDefault();
            }
        });

        // Función para validar email
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Auto-dismiss alerts
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Limpiar formulario de contraseña si fue exitoso
        <?php if ($mensaje_exito && strpos($mensaje_exito, 'Contraseña') !== false): ?>
        document.getElementById('formPassword').reset();
        document.getElementById('passwordStrength').innerHTML = '';
        document.getElementById('passwordMatch').innerHTML = '';
        <?php endif; ?>
    </script>
</body>
</html>

<?php
// Cerrar conexión
cerrar_conexion();
?>