<?php
// Obtener la página actual para resaltar el menú activo
$pagina_actual = basename($_SERVER['PHP_SELF']);

// Obtener estadísticas del cliente
require_once '../config/funciones.php';
$mis_tickets = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id']);
$tickets_pendientes = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')");
$tickets_resueltos = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Resuelto'");
?>

<ul class="nav-menu">
    <!-- Dashboard -->
    <li class="nav-item <?php echo ($pagina_actual == 'dashboard.php') ? 'active' : ''; ?>">
        <a href="dashboard.php" class="nav-link">
            <span class="nav-icon">🏠</span>
            <span class="nav-text">Mi Dashboard</span>
        </a>
    </li>
    
    <!-- Crear Nuevo Ticket -->
    <li class="nav-item <?php echo ($pagina_actual == 'crear_ticket.php') ? 'active' : ''; ?>">
        <a href="crear_ticket.php" class="nav-link">
            <span class="nav-icon">➕</span>
            <span class="nav-text">Crear Ticket</span>
        </a>
    </li>
    
    <!-- Mis Tickets -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['mis_tickets.php', 'detalle_ticket.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">🎫</span>
            <span class="nav-text">Mis Tickets</span>
            <?php if ($tickets_pendientes > 0): ?>
                <span class="badge badge-warning"><?php echo $tickets_pendientes; ?></span>
            <?php endif; ?>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="mis_tickets.php" class="dropdown-link">
                <span class="dropdown-icon">📋</span>Todos mis Tickets
                <span class="dropdown-count"><?php echo $mis_tickets; ?></span>
            </a></li>
            <li><a href="mis_tickets.php?estado=Abierto" class="dropdown-link">
                <span class="dropdown-icon">🔓</span>Tickets Abiertos
                <?php 
                $abiertos = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Abierto'");
                if ($abiertos > 0) echo "<span class='dropdown-count'>$abiertos</span>";
                ?>
            </a></li>
            <li><a href="mis_tickets.php?estado=En Progreso" class="dropdown-link">
                <span class="dropdown-icon">⏳</span>En Progreso
                <?php 
                $en_progreso = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado = 'En Progreso'");
                if ($en_progreso > 0) echo "<span class='dropdown-count'>$en_progreso</span>";
                ?>
            </a></li>
            <li><a href="mis_tickets.php?estado=Resuelto" class="dropdown-link">
                <span class="dropdown-icon">✅</span>Resueltos
                <?php if ($tickets_resueltos > 0) echo "<span class='dropdown-count'>$tickets_resueltos</span>"; ?>
            </a></li>
        </ul>
    </li>
    
    <!-- Mi Perfil -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['editar_perfil.php', 'cambiar_password.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">👤</span>
            <span class="nav-text">Mi Perfil</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="editar_perfil.php" class="dropdown-link">
                <span class="dropdown-icon">✏️</span>Editar Información
            </a></li>
            <li><a href="cambiar_password.php" class="dropdown-link">
                <span class="dropdown-icon">🔐</span>Cambiar Contraseña
            </a></li>
        </ul>
    </li>
    
    <!-- Ayuda -->
    <li class="nav-item dropdown">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">❓</span>
            <span class="nav-text">Ayuda</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="guia_usuario.php" class="dropdown-link">
                <span class="dropdown-icon">📖</span>Guía de Usuario
            </a></li>
            <li><a href="faq.php" class="dropdown-link">
                <span class="dropdown-icon">❔</span>Preguntas Frecuentes
            </a></li>
            <li><a href="contacto.php" class="dropdown-link">
                <span class="dropdown-icon">📞</span>Contactar Soporte
            </a></li>
        </ul>
    </li>
</ul>

<!-- Resumen rápido del cliente -->
<div class="nav-info">
    <div class="client-summary">
        <h4>Resumen de Tickets</h4>
        <div class="info-cards">
            <div class="info-card total-tickets">
                <span class="info-number"><?php echo $mis_tickets; ?></span>
                <span class="info-label">Total</span>
            </div>
            <div class="info-card tickets-pendientes">
                <span class="info-number"><?php echo $tickets_pendientes; ?></span>
                <span class="info-label">Pendientes</span>
            </div>
            <div class="info-card tickets-resueltos">
                <span class="info-number"><?php echo $tickets_resueltos; ?></span>
                <span class="info-label">Resueltos</span>
            </div>
        </div>
    </div>
    
    <!-- Acceso rápido -->
    <div class="quick-actions">
        <h4>Acciones Rápidas</h4>
        <div class="quick-buttons">
            <a href="crear_ticket.php" class="quick-btn btn-primary">
                <span class="btn-icon">➕</span>
                <span class="btn-text">Nuevo Ticket</span>
            </a>
            <a href="mis_tickets.php" class="quick-btn btn-secondary">
                <span class="btn-icon">📋</span>
                <span class="btn-text">Ver Tickets</span>
            </a>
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