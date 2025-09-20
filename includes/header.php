<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

// Obtener información del usuario actual
$usuario_actual = $_SESSION['nombre_usuario'];
$rol_actual = $_SESSION['nombre_rol'];
$correo_actual = $_SESSION['correo_usuario'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($titulo_pagina) ? $titulo_pagina . ' - ' : ''; ?>Mesa de Ayuda</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/tickets.css">
    
    <!-- Meta tags adicionales -->
    <meta name="description" content="Sistema de Mesa de Ayuda - Gestión de Tickets">
    <meta name="author" content="Mesa de Ayuda">
    
    <!-- Favicon (opcional) -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
    
    <!-- Prevenir caché de páginas sensibles -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>
<body>
    <!-- Header principal -->
    <header class="main-header">
        <div class="header-container">
            <!-- Logo y título -->
            <div class="header-brand">
                <img src="../assets/images/logo.png" alt="Logo" class="logo" onerror="this.style.display='none'">
                <h1>Mesa de Ayuda</h1>
            </div>
            
            <!-- Información del usuario -->
            <div class="header-user">
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($usuario_actual); ?></span>
                    <span class="user-role"><?php echo htmlspecialchars($rol_actual); ?></span>
                </div>
                
                <!-- Menú de usuario -->
                <div class="user-menu">
                    <button class="user-menu-btn" onclick="toggleUserMenu()">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($usuario_actual, 0, 1)); ?>
                        </div>
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <strong><?php echo htmlspecialchars($usuario_actual); ?></strong>
                            <small><?php echo htmlspecialchars($correo_actual); ?></small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item" onclick="editarPerfil()">
                            <span class="icon">👤</span> Editar Perfil
                        </a>
                        <a href="#" class="dropdown-item" onclick="cambiarPassword()">
                            <span class="icon">🔑</span> Cambiar Contraseña
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="../auth/logout.php" class="dropdown-item logout-item" onclick="return confirmarLogout()">
                            <span class="icon">🚪</span> Cerrar Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Navegación principal -->
    <nav class="main-nav">
        <div class="nav-container">
            <?php
            // Incluir navegación específica según el rol
            switch ($_SESSION['rol_id']) {
                case 1: // Administrador
                    include 'nav_admin.php';
                    break;
                case 2: // Cliente
                    include 'nav_cliente.php';
                    break;
                case 3: // Técnico
                    include 'nav_tecnico.php';
                    break;
            }
            ?>
        </div>
    </nav>
    
    <!-- Área de mensajes/alertas -->
    <div id="alertContainer" class="alert-container">
        <?php
        // Mostrar mensajes de la URL
        if (isset($_GET['mensaje'])) {
            $tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'info';
            echo "<div class='alert alert-$tipo' id='alertMessage'>";
            echo "<span class='alert-close' onclick='cerrarAlerta()'>&times;</span>";
            echo htmlspecialchars(urldecode($_GET['mensaje']));
            echo "</div>";
        }
        
        // Mostrar errores de la URL
        if (isset($_GET['error'])) {
            echo "<div class='alert alert-error' id='alertMessage'>";
            echo "<span class='alert-close' onclick='cerrarAlerta()'>&times;</span>";
            echo htmlspecialchars(urldecode($_GET['error']));
            echo "</div>";
        }
        ?>
    </div>
    
    <!-- Contenido principal -->
    <main class="main-content">
        <div class="content-container">
            <?php if (isset($mostrar_breadcrumb) && $mostrar_breadcrumb): ?>
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="dashboard.php">Inicio</a>
                <?php if (isset($breadcrumb_items) && is_array($breadcrumb_items)): ?>
                    <?php foreach ($breadcrumb_items as $item): ?>
                        <?php if (isset($item['url'])): ?>
                            <span class="breadcrumb-separator">></span>
                            <a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['texto']); ?></a>
                        <?php else: ?>
                            <span class="breadcrumb-separator">></span>
                            <span class="breadcrumb-current"><?php echo htmlspecialchars($item['texto']); ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

<script>
// Función para toggle del menú de usuario
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('show');
}

// Cerrar menú cuando se hace clic fuera
document.addEventListener('click', function(event) {
    const userMenu = document.querySelector('.user-menu');
    const dropdown = document.getElementById('userDropdown');
    
    if (!userMenu.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});

// Confirmar logout
function confirmarLogout() {
    return confirm('¿Estás seguro de que deseas cerrar sesión?');
}

// Cerrar alerta
function cerrarAlerta() {
    const alert = document.getElementById('alertMessage');
    if (alert) {
        alert.style.display = 'none';
    }
}

// Auto-cerrar alertas después de 5 segundos
setTimeout(function() {
    const alert = document.getElementById('alertMessage');
    if (alert && !alert.classList.contains('alert-error')) {
        alert.style.opacity = '0';
        setTimeout(() => alert.style.display = 'none', 300);
    }
}, 5000);

// Funciones del menú de usuario (placeholders)
function editarPerfil() {
    // Implementar según el rol
    <?php if ($_SESSION['rol_id'] == 1): ?>
        window.location.href = 'editar_perfil.php';
    <?php elseif ($_SESSION['rol_id'] == 2): ?>
        window.location.href = 'editar_perfil.php';
    <?php else: ?>
        window.location.href = 'editar_perfil.php';
    <?php endif; ?>
}

function cambiarPassword() {
    // Implementar cambio de contraseña
    window.location.href = 'cambiar_password.php';
}
</script>