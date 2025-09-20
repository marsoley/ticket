<?php
// Obtener la página actual para resaltar el menú activo
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>

<ul class="nav-menu">
    <!-- Dashboard -->
    <li class="nav-item <?php echo ($pagina_actual == 'dashboard.php') ? 'active' : ''; ?>">
        <a href="dashboard.php" class="nav-link">
            <span class="nav-icon">🏠</span>
            <span class="nav-text">Dashboard</span>
        </a>
    </li>
    
    <!-- Gestión de Tickets -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['ver_todos_tickets.php', 'asignar_tickets.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">🎫</span>
            <span class="nav-text">Tickets</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="ver_todos_tickets.php" class="dropdown-link">
                <span class="dropdown-icon">📋</span>Todos los Tickets
            </a></li>
            <li><a href="asignar_tickets.php" class="dropdown-link">
                <span class="dropdown-icon">👥</span>Asignar Tickets
            </a></li>
        </ul>
    </li>
    
    <!-- Gestión de Usuarios -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['gestionar_usuarios.php', 'crear_tecnico.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">👥</span>
            <span class="nav-text">Usuarios</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="gestionar_usuarios.php" class="dropdown-link">
                <span class="dropdown-icon">👤</span>Gestionar Usuarios
            </a></li>
            <li><a href="crear_tecnico.php" class="dropdown-link">
                <span class="dropdown-icon">🔧</span>Crear Técnico
            </a></li>
        </ul>
    </li>
    
    <!-- Reportes y Estadísticas -->
    <li class="nav-item <?php echo ($pagina_actual == 'estadisticas.php') ? 'active' : ''; ?>">
        <a href="estadisticas.php" class="nav-link">
            <span class="nav-icon">📊</span>
            <span class="nav-text">Estadísticas</span>
        </a>
    </li>
    


<!-- Información rápida del admin -->
<div class="nav-info">
    <?php
    require_once '../config/funciones.php';
    $stats = obtener_estadisticas_admin();
    ?>
    <div class="info-cards">
        <div class="info-card tickets-pendientes">
            <span class="info-number"><?php echo $stats['tickets_abiertos'] + $stats['tickets_en_progreso']; ?></span>
            <span class="info-label">Pendientes</span>
        </div>
        <div class="info-card usuarios-activos">
            <span class="info-number"><?php echo $stats['total_usuarios']; ?></span>
            <span class="info-label">Usuarios</span>
        </div>
        <div class="info-card tecnicos-disponibles">
            <span class="info-number"><?php echo $stats['total_tecnicos']; ?></span>
            <span class="info-label">Técnicos</span>
        </div>
    </div>
</div>

<script>
function toggleDropdown(element) {
    event.preventDefault();
    
    // Cerrar todos los otros dropdowns
    const allDropdowns = document.querySelectorAll('.nav-item.dropdown');
    allDropdowns.forEach(dropdown => {
        if (dropdown !== element.parentElement) {
            dropdown.classList.remove('show');
        }
    });
    
    // Toggle el dropdown actual
    element.parentElement.classList.toggle('show');
}

// Cerrar dropdowns cuando se hace clic fuera
document.addEventListener('click', function(event) {
    if (!event.target.closest('.nav-item.dropdown')) {
        const allDropdowns = document.querySelectorAll('.nav-item.dropdown');
        allDropdowns.forEach(dropdown => {
            dropdown.classList.remove('show');
        });
    }
});
</script>