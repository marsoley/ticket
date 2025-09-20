</div> <!-- Cierre de content-container -->
    </main> <!-- Cierre de main-content -->
    
    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Mesa de Ayuda</h4>
                    <p>Sistema de gestión de tickets y soporte técnico</p>
                </div>
                
                <div class="footer-section">
                    <h4>Enlaces Rápidos</h4>
                    <ul class="footer-links">
                        <?php if ($_SESSION['rol_id'] == 1): // Administrador ?>
                            <li><a href="dashboard.php">Panel Administrativo</a></li>
                            <li><a href="ver_todos_tickets.php">Todos los Tickets</a></li>
                            <li><a href="gestionar_usuarios.php">Gestionar Usuarios</a></li>
                            <li><a href="estadisticas.php">Estadísticas</a></li>
                        <?php elseif ($_SESSION['rol_id'] == 2): // Cliente ?>
                            <li><a href="dashboard.php">Mi Dashboard</a></li>
                            <li><a href="crear_ticket.php">Crear Ticket</a></li>
                            <li><a href="mis_tickets.php">Mis Tickets</a></li>
                        <?php else: // Técnico ?>
                            <li><a href="dashboard.php">Mi Dashboard</a></li>
                            <li><a href="tickets_asignados.php">Tickets Asignados</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Información del Sistema</h4>
                    <ul class="footer-info">
                        <li><strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></li>
                        <li><strong>Rol:</strong> <?php echo htmlspecialchars($_SESSION['nombre_rol']); ?></li>
                        <li><strong>Sesión:</strong> <?php echo date('H:i', $_SESSION['ultimo_acceso']); ?></li>
                        <li><strong>Fecha:</strong> <?php echo date('d/m/Y'); ?></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Soporte</h4>
                    <ul class="footer-support">
                        <li>📧 <a href="mailto:<?php echo ADMIN_EMAIL; ?>"><?php echo ADMIN_EMAIL; ?></a></li>
                        <li>📞 +57 (1) 234-5678</li>
                        <li>🕒 Lun - Vie: 8:00 AM - 6:00 PM</li>
                        <li>🕒 Sáb: 9:00 AM - 2:00 PM</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="footer-copyright">
                    <p>&copy; <?php echo date('Y'); ?> Mesa de Ayuda. Todos los derechos reservados.</p>
                    <p>Versión 1.0 | Desarrollado con PHP y MySQL</p>
                </div>
                
                <div class="footer-stats">
                    <?php
                    // Mostrar estadísticas básicas según el rol
                    require_once '../config/funciones.php';
                    
                    if ($_SESSION['rol_id'] == 1): // Solo admin ve estadísticas generales
                        $stats = obtener_estadisticas_admin();
                        echo "<span class='stat-item'>Usuarios: {$stats['total_usuarios']}</span>";
                        echo "<span class='stat-item'>Tickets: {$stats['total_tickets']}</span>";
                        echo "<span class='stat-item'>Abiertos: {$stats['tickets_abiertos']}</span>";
                    elseif ($_SESSION['rol_id'] == 2): // Cliente ve sus tickets
                        $mis_tickets = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id']);
                        $tickets_abiertos = contar_registros('tickets', 'usuario_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')");
                        echo "<span class='stat-item'>Mis Tickets: $mis_tickets</span>";
                        echo "<span class='stat-item'>Pendientes: $tickets_abiertos</span>";
                    else: // Técnico ve sus asignaciones
                        $asignados = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id']);
                        $pendientes = contar_registros('tickets', 'tecnico_asignado_id = ' . $_SESSION['usuario_id'] . " AND estado IN ('Abierto', 'En Progreso')");
                        echo "<span class='stat-item'>Asignados: $asignados</span>";
                        echo "<span class='stat-item'>Pendientes: $pendientes</span>";
                    endif;
                    ?>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Scripts JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/modales.js"></script>
    <script src="../assets/js/validaciones.js"></script>
    
    <!-- Script para timeout de sesión -->
    <script>
        // Verificar timeout de sesión cada 5 minutos
        setInterval(function() {
            fetch('../includes/verificar_sesion.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.sesion_activa) {
                        alert('Su sesión ha expirado. Será redirigido al login.');
                        window.location.href = '../index.php?timeout=1';
                    }
                })
                .catch(error => {
                    console.log('Error verificando sesión:', error);
                });
        }, 300000); // 5 minutos
        
        // Mostrar notificación de actividad
        let ultimaActividad = Date.now();
        
        document.addEventListener('click', function() {
            ultimaActividad = Date.now();
        });
        
        document.addEventListener('keypress', function() {
            ultimaActividad = Date.now();
        });
        
        // Advertir si hay inactividad por 25 minutos
        setInterval(function() {
            const tiempoInactivo = Date.now() - ultimaActividad;
            const veinticincoMinutos = 25 * 60 * 1000;
            
            if (tiempoInactivo > veinticincoMinutos) {
                if (confirm('Ha estado inactivo por mucho tiempo. ¿Desea continuar con la sesión?')) {
                    ultimaActividad = Date.now();
                } else {
                    window.location.href = '../auth/logout.php';
                }
            }
        }, 60000); // Verificar cada minuto
    </script>
    
    <?php if (isset($scripts_adicionales) && is_array($scripts_adicionales)): ?>
        <!-- Scripts adicionales específicos de la página -->
        <?php foreach ($scripts_adicionales as $script): ?>
            <script src="<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (isset($script_inline)): ?>
        <!-- Script inline específico de la página -->
        <script>
            <?php echo $script_inline; ?>
        </script>
    <?php endif; ?>

</body>
</html>