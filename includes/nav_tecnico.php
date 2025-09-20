<?php
// Obtener la página actual para resaltar el menú activo
$pagina_actual = basename($_SERVER['PHP_SELF']);

// Obtener estadísticas del técnico
require_once '../config/funciones.php';
$tickets_asignados = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id']);
$tickets_pendientes = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')");
$tickets_resueltos = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Resuelto'");
?>

<ul class="nav-menu">
    <!-- Dashboard -->
    <li class="nav-item <?php echo ($pagina_actual == 'dashboard.php') ? 'active' : ''; ?>">
        <a href="dashboard.php" class="nav-link">
            <span class="nav-icon">🏠</span>
            <span class="nav-text">Mi Dashboard</span>
        </a>
    </li>
    
    <!-- Tickets Asignados -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['tickets_asignados.php', 'detalle_ticket.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">🎫</span>
            <span class="nav-text">Mis Tickets</span>
            <?php if ($tickets_pendientes > 0): ?>
                <span class="badge badge-warning"><?php echo $tickets_pendientes; ?></span>
            <?php endif; ?>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="tickets_asignados.php" class="dropdown-link">
                <span class="dropdown-icon">📋</span>Todos Asignados
                <span class="dropdown-count"><?php echo $tickets_asignados; ?></span>
            </a></li>
            <li><a href="tickets_asignados.php?estado=Abierto" class="dropdown-link">
                <span class="dropdown-icon">🔓</span>Nuevos
                <?php 
                $nuevos = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado = 'Abierto'");
                if ($nuevos > 0) echo "<span class='dropdown-count badge-new'>$nuevos</span>";
                ?>
            </a></li>
            <li><a href="tickets_asignados.php?estado=En Progreso" class="dropdown-link">
                <span class="dropdown-icon">⏳</span>En Progreso
                <?php 
                $en_progreso = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado = 'En Progreso'");
                if ($en_progreso > 0) echo "<span class='dropdown-count'>$en_progreso</span>";
                ?>
            </a></li>
            <li><a href="tickets_asignados.php?estado=Resuelto" class="dropdown-link">
                <span class="dropdown-icon">✅</span>Resueltos
                <?php if ($tickets_resueltos > 0) echo "<span class='dropdown-count'>$tickets_resueltos</span>"; ?>
            </a></li>
        </ul>
    </li>
    
    <!-- Cambiar Estados -->
    <li class="nav-item <?php echo ($pagina_actual == 'cambiar_estado.php') ? 'active' : ''; ?>">
        <a href="cambiar_estado.php" class="nav-link">
            <span class="nav-icon">🔄</span>
            <span class="nav-text">Actualizar Estados</span>
        </a>
    </li>
    
    <!-- Comentarios -->
    <li class="nav-item <?php echo ($pagina_actual == 'agregar_comentario.php') ? 'active' : ''; ?>">
        <a href="agregar_comentario.php" class="nav-link">
            <span class="nav-icon">💬</span>
            <span class="nav-text">Comentarios</span>
        </a>
    </li>
    
    <!-- Mi Rendimiento -->
    <li class="nav-item dropdown <?php echo (in_array($pagina_actual, ['mi_rendimiento.php', 'historial_tickets.php'])) ? 'active' : ''; ?>">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">📈</span>
            <span class="nav-text">Mi Rendimiento</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="mi_rendimiento.php" class="dropdown-link">
                <span class="dropdown-icon">📊</span>Estadísticas
            </a></li>
            <li><a href="historial_tickets.php" class="dropdown-link">
                <span class="dropdown-icon">📚</span>Historial Completo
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
    
    <!-- Herramientas -->
    <li class="nav-item dropdown">
        <a href="#" class="nav-link dropdown-toggle" onclick="toggleDropdown(this)">
            <span class="nav-icon">🔧</span>
            <span class="nav-text">Herramientas</span>
            <span class="dropdown-arrow">▼</span>
        </a>
        <ul class="dropdown-menu">
            <li><a href="guia_tecnico.php" class="dropdown-link">
                <span class="dropdown-icon">📖</span>Guía Técnica
            </a></li>
            <li><a href="base_conocimiento.php" class="dropdown-link">
                <span class="dropdown-icon">🧠</span>Base de Conocimiento
            </a></li>
            <li><a href="plantillas.php" class="dropdown-link">
                <span class="dropdown-icon">📝</span>Plantillas
            </a></li>
        </ul>
    </li>
</ul>

<!-- Panel de trabajo del técnico -->
<div class="nav-info">
    <div class="tech-workload">
        <h4>Mi Carga de Trabajo</h4>
        <div class="info-cards">
            <div class="info-card total-asignados">
                <span class="info-number"><?php echo $tickets_asignados; ?></span>
                <span class="info-label">Asignados</span>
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
        
        <!-- Indicador de rendimiento -->
        <div class="performance-indicator">
            <?php
            $porcentaje_resueltos = $tickets_asignados > 0 ? round(($tickets_resueltos / $tickets_asignados) * 100) : 0;
            $clase_rendimiento = $porcentaje_resueltos >= 80 ? 'excellent' : ($porcentaje_resueltos >= 60 ? 'good' : 'needs-improvement');
            ?>
            <div class="performance-bar">
                <div class="performance-fill <?php echo $clase_rendimiento; ?>" style="width: <?php echo $porcentaje_resueltos; ?>%"></div>
            </div>
            <span class="performance-text"><?php echo $porcentaje_resueltos; ?>% Resueltos</span>
        </div>
    </div>
    
    <!-- Acciones rápidas -->
    <div class="quick-actions">
        <h4>Acciones Rápidas</h4>
        <div class="quick-buttons">
            <a href="tickets_asignados.php?estado=Abierto" class="quick-btn btn-warning">
                <span class="btn-icon">🆕</span>
                <span class="btn-text">Nuevos</span>
                <?php if ($nuevos > 0): ?>
                    <span class="btn-badge"><?php echo $nuevos; ?></span>
                <?php endif; ?>
            </a>
            <a href="tickets_asignados.php?estado=En Progreso" class="quick-btn btn-info">
                <span class="btn-icon">⏳</span>
                <span class="btn-text">En Progreso</span>
                <?php if ($en_progreso > 0): ?>
                    <span class="btn-badge"><?php echo $en_progreso; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
    
    <!-- Tickets críticos (si los hay) -->
    <?php
    $tickets_criticos = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND prioridad = 'Crítica' AND estado IN ('Abierto', 'En Progreso')");
    if ($tickets_criticos > 0):
    ?>
    <div class="critical-alert">
        <div class="alert alert-critical">
            <span class="alert-icon">🚨</span>
            <span class="alert-text"><?php echo $tickets_criticos; ?> ticket(s) crítico(s)</span>
            <a href="tickets_asignados.php?prioridad=Crítica" class="alert-link">Ver ahora</a>
        </div>
    </div>
    <?php endif; ?>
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

// Auto-actualizar contador de tickets cada 2 minutos
setInterval(function() {
    fetch('../includes/actualizar_contadores.php')
        .then(response => response.json())
        .then(data => {
            if (data.nuevos_tickets > 0) {
                // Mostrar notificación de nuevos tickets
                mostrarNotificacion('Tienes ' + data.nuevos_tickets + ' nuevo(s) ticket(s) asignado(s)', 'info');
            }
        })
        .catch(error => console.log('Error actualizando contadores:', error));
}, 120000); // 2 minutos

function mostrarNotificacion(mensaje, tipo) {
    const notificacion = document.createElement('div');
    notificacion.className = `notification notification-${tipo}`;
    notificacion.innerHTML = `
        <span class="notification-icon">🔔</span>
        <span class="notification-text">${mensaje}</span>
        <button class="notification-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    document.body.appendChild(notificacion);
    
    // Auto-cerrar después de 5 segundos
    setTimeout(() => {
        if (notificacion.parentElement) {
            notificacion.remove();
        }
    }, 5000);
}
</script>