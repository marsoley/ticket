<?php
$titulo_pagina = "Crear Técnico";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard', 'url' => 'dashboard.php'),
    array('texto' => 'Crear Técnico')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener departamentos para selección
$departamentos = obtener_registros("SELECT * FROM departamentos WHERE activo = 1 ORDER BY nombre_departamento");

require_once '../includes/header.php';
?>

<style>
/* Estilos para crear técnico */
.create-user-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

.page-header {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 30px;
    margin-bottom: 30px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.header-content h1 {
    color: white;
    font-size: 2.2rem;
    font-weight: 700;
    margin: 0 0 10px 0;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.header-content p {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1rem;
    margin: 0;
}

.btn {
    padding: 12px 24px;
    border-radius: 12px;
    border: none;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.btn-primary {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(79, 70, 229, 0.4);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.6);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
}

.info-section {
    margin-bottom: 30px;
}

.info-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    display: flex;
    align-items: flex-start;
    gap: 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.info-icon {
    font-size: 3rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    width: 80px;
    height: 80px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.info-content h3 {
    color: #1f2937;
    font-size: 1.3rem;
    font-weight: 700;
    margin: 0 0 15px 0;
}

.info-content ul {
    margin: 0;
    padding-left: 20px;
    color: #4b5563;
}

.info-content li {
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.form-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.form-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f3f4f6;
}

.form-header h2 {
    color: #1f2937;
    font-size: 1.6rem;
    font-weight: 700;
    margin: 0 0 8px 0;
}

.form-header p {
    color: #6b7280;
    margin: 0;
    font-size: 0.95rem;
}

.form-section {
    margin-bottom: 35px;
}

.form-section h3 {
    color: #374151;
    font-size: 1.2rem;
    font-weight: 600;
    margin: 0 0 20px 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e7eb;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-weight: 600;
    color: #374151;
    font-size: 0.9rem;
}

.form-control {
    padding: 12px 16px;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    background: white;
}

.form-control:focus {
    outline: none;
    border-color: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

.form-text {
    color: #6b7280;
    font-size: 0.8rem;
    margin-top: 4px;
}

.checkbox-group {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 15px;
    margin-top: 10px;
}

.checkbox-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px;
    background: #f9fafb;
    border-radius: 12px;
    border: 2px solid transparent;
    cursor: pointer;
    transition: all 0.3s ease;
}

.checkbox-item:hover {
    background: #f3f4f6;
    border-color: #d1d5db;
}

.checkbox-item input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin: 0;
    accent-color: #4f46e5;
}

.checkbox-label {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.checkbox-label small {
    color: #6b7280;
    font-size: 0.8rem;
}

.checkbox-container {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    padding: 12px;
    border-radius: 8px;
    transition: background 0.2s ease;
}

.checkbox-container:hover {
    background: #f9fafb;
}

.checkbox-container input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: #4f46e5;
}

.password-strength {
    height: 4px;
    background: #e5e7eb;
    border-radius: 2px;
    margin-top: 8px;
    position: relative;
    overflow: hidden;
}

.password-strength::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    border-radius: 2px;
    transition: all 0.3s ease;
}

.password-strength.weak::after {
    width: 25%;
    background: #ef4444;
}

.password-strength.medium::after {
    width: 50%;
    background: #f59e0b;
}

.password-strength.strong::after {
    width: 75%;
    background: #10b981;
}

.password-strength.very-strong::after {
    width: 100%;
    background: #059669;
}

.form-actions {
    display: flex;
    gap: 15px;
    justify-content: flex-end;
    padding-top: 20px;
    border-top: 2px solid #f3f4f6;
}

.generate-password-btn {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #d1d5db;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 0.8rem;
    margin-top: 8px;
}

.generate-password-btn:hover {
    background: #e5e7eb;
}

.help-panel {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    height: fit-content;
    position: sticky;
    top: 20px;
}

.help-panel h3 {
    color: #1f2937;
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.help-items {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.help-item {
    padding: 15px;
    background: #f9fafb;
    border-radius: 12px;
    border-left: 4px solid #4f46e5;
}

.help-item strong {
    color: #374151;
    font-size: 0.9rem;
    display: block;
    margin-bottom: 5px;
}

.help-item p {
    color: #6b7280;
    font-size: 0.85rem;
    margin: 0;
    line-height: 1.4;
}

.recent-technicians {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.section-header {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f3f4f6;
}

.section-header h2 {
    color: #1f2937;
    font-size: 1.4rem;
    font-weight: 700;
    margin: 0;
}

.technicians-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.technician-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f9fafb;
    border-radius: 15px;
    transition: all 0.3s ease;
}

.technician-item:hover {
    background: #f3f4f6;
    transform: translateY(-2px);
}

.tech-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
}

.tech-info {
    flex: 1;
}

.tech-info h4 {
    color: #1f2937;
    font-size: 1rem;
    font-weight: 600;
    margin: 0 0 4px 0;
}

.tech-info p {
    color: #6b7280;
    font-size: 0.85rem;
    margin: 0 0 4px 0;
}

.tech-info small {
    color: #9ca3af;
    font-size: 0.75rem;
}

.tech-stats {
    display: flex;
    gap: 20px;
}

.stat {
    text-align: center;
}

.stat .number {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #1f2937;
}

.stat .label {
    font-size: 0.7rem;
    color: #6b7280;
    text-transform: uppercase;
    font-weight: 600;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #6b7280;
}

.empty-state p {
    font-size: 1rem;
    margin: 0 0 8px 0;
}

.empty-state small {
    font-size: 0.85rem;
}

.loading-spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #ffffff;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.btn.loading {
    opacity: 0.7;
    pointer-events: none;
}

@media (max-width: 768px) {
    .create-user-container {
        padding: 15px;
    }
    
    .form-container {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .checkbox-group {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .page-header {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<div class="create-user-container">
    <!-- Header -->
    <div class="page-header">
        <div class="header-content">
            <h1>🔧 Crear Nuevo Técnico</h1>
            <p>Agrega un nuevo técnico al sistema de mesa de ayuda</p>
        </div>
        <div class="header-actions">
            <a href="gestionar_usuarios.php" class="btn btn-secondary">
                <span class="btn-icon">👥</span>
                Ver Usuarios
            </a>
        </div>
    </div>

    <!-- Información sobre técnicos -->
    <div class="info-section">
        <div class="info-card">
            <div class="info-icon">🔧</div>
            <div class="info-content">
                <h3>¿Qué puede hacer un técnico?</h3>
                <ul>
                    <li>Ver y gestionar tickets asignados a su nombre</li>
                    <li>Cambiar el estado de los tickets (Abierto → En Progreso → Resuelto)</li>
                    <li>Agregar comentarios y seguimiento detallado a los tickets</li>
                    <li>Consultar historial completo de tickets resueltos</li>
                    <li>Acceder a herramientas y recursos de soporte técnico</li>
                    <li>Generar reportes de su rendimiento y métricas</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Formulario -->
    <div class="form-container">
        <div class="form-card">
            <div class="form-header">
                <h2>Información del Técnico</h2>
                <p>Complete todos los campos marcados con (*) para crear la cuenta</p>
            </div>

            <form id="formCrearTecnico" action="procesos/crear_usuario.php" method="POST">
                <input type="hidden" name="rol_id" value="3">
                <input type="hidden" name="redirect" value="../admin/gestionar_usuarios.php">

                <!-- Información Personal -->
                <div class="form-section">
                    <h3>📋 Información Personal</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre Completo *</label>
                            <input type="text" 
                                   id="nombre" 
                                   name="nombre" 
                                   class="form-control" 
                                   required 
                                   maxlength="100"
                                   placeholder="Ej: Juan Pérez López">
                            <small class="form-text">Nombre que aparecerá en el sistema y reportes</small>
                        </div>

                        <div class="form-group">
                            <label for="correo">Correo Electrónico *</label>
                            <input type="email" 
                                   id="correo" 
                                   name="correo" 
                                   class="form-control" 
                                   required 
                                   maxlength="100"
                                   placeholder="tecnico@empresa.com">
                            <small class="form-text">Será usado para iniciar sesión y recibir notificaciones</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="celular">Número de Celular *</label>
                            <input type="tel" 
                                   id="celular" 
                                   name="celular" 
                                   class="form-control" 
                                   required 
                                   maxlength="20"
                                   placeholder="3001234567">
                            <small class="form-text">Número de contacto para emergencias</small>
                        </div>

                        <div class="form-group">
                            <label for="especialidad">Especialidad (opcional)</label>
                            <select id="especialidad" name="especialidad" class="form-control">
                                <option value="">Seleccione una especialidad...</option>
                                <option value="Hardware">Hardware y Equipos</option>
                                <option value="Software">Software y Aplicaciones</option>
                                <option value="Redes">Redes y Conectividad</option>
                                <option value="Sistemas">Sistemas Operativos</option>
                                <option value="Desarrollo">Desarrollo y Programación</option>
                                <option value="Base de Datos">Base de Datos</option>
                                <option value="Seguridad">Seguridad Informática</option>
                                <option value="General">Soporte General</option>
                            </select>
                            <small class="form-text">Área de especialización principal del técnico</small>
                        </div>
                    </div>
                </div>

                <!-- Credenciales de Acceso -->
                <div class="form-section">
                    <h3>🔐 Credenciales de Acceso</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Contraseña *</label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   required 
                                   minlength="6">
                            <div id="passwordStrength" class="password-strength"></div>
                            <small class="form-text">Mínimo 6 caracteres. Recomendado: incluir mayúsculas, números y símbolos</small>
                        </div>

                        <div class="form-group">
                            <label for="confirmar_password">Confirmar Contraseña *</label>
                            <input type="password" 
                                   id="confirmar_password" 
                                   name="confirmar_password" 
                                   class="form-control" 
                                   required 
                                   minlength="6">
                            <small class="form-text">Debe coincidir exactamente con la contraseña anterior</small>
                        </div>
                    </div>
                </div>

                <!-- Configuración Inicial -->
                <div class="form-section">
                    <h3>⚙️ Configuración Inicial</h3>
                    
                    <div class="form-group">
                        <label>Departamentos de Atención</label>
                        <div class="checkbox-group">
                            <?php foreach ($departamentos as $depto): ?>
                                <label class="checkbox-item">
                                    <input type="checkbox" 
                                           name="departamentos[]" 
                                           value="<?php echo $depto['id']; ?>"
                                           <?php echo in_array($depto['id'], [1, 2]) ? 'checked' : ''; ?>>
                                    <div class="checkbox-label">
                                        <strong><?php echo htmlspecialchars($depto['nombre_departamento']); ?></strong>
                                        <small><?php echo htmlspecialchars($depto['descripcion']); ?></small>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <small class="form-text">Seleccione los departamentos que puede atender este técnico</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="notificar_creacion" value="1" checked>
                                Enviar credenciales por correo electrónico
                            </label>
                            <small class="form-text">Se enviará un correo con las credenciales de acceso</small>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="activo" value="1" checked>
                                Activar cuenta inmediatamente
                            </label>
                            <small class="form-text">El técnico podrá iniciar sesión de inmediato</small>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="limpiarFormulario()">
                        <span class="btn-icon">🔄</span>
                        Limpiar Formulario
                    </button>
                    
                    <button type="submit" class="btn btn-primary" id="btnCrearTecnico">
                        <span class="btn-icon">💾</span>
                        Crear Técnico
                    </button>
                </div>
            </form>
        </div>

        <!-- Panel de ayuda -->
        <div class="help-panel">
            <h3>💡 Consejos y Ayuda</h3>
            <div class="help-items">
                <div class="help-item">
                    <strong>Contraseña segura:</strong>
                    <p>Use al menos 8 caracteres con mayúsculas, números y símbolos especiales para mayor seguridad.</p>
                </div>
                <div class="help-item">
                    <strong>Asignación de departamentos:</strong>
                    <p>Asigne departamentos según la especialidad del técnico para optimizar la eficiencia del soporte.</p>
                </div>
                <div class="help-item">
                    <strong>Notificación por correo:</strong>
                    <p>Se enviará automáticamente las credenciales al correo proporcionado una vez creada la cuenta.</p>
                </div>
                <div class="help-item">
                    <strong>Activación de cuenta:</strong>
                    <p>Puede desactivar la cuenta si prefiere configurar más detalles antes de que el técnico acceda.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Técnicos Recientes -->
    <div class="recent-technicians">
        <div class="section-header">
            <h2>🔧 Técnicos Recientes</h2>
            <a href="gestionar_usuarios.php?rol=3" class="btn btn-sm btn-secondary">Ver todos</a>
        </div>
        <div class="technicians-list">
            <?php
            $tecnicos_recientes = obtener_registros("
                SELECT u.*, 
                       COUNT(t.id) as tickets_asignados,
                       COUNT(CASE WHEN t.estado = 'Resuelto' THEN 1 END) as tickets_resueltos
                FROM usuarios u 
                LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id
                WHERE u.rol_id = 3 AND u.activo = 1
                GROUP BY u.id
                ORDER BY u.fecha_registro DESC 
                LIMIT 3
            ");
            
            if (empty($tecnicos_recientes)): ?>
                <div class="empty-state">
                    <p>👤 No hay técnicos registrados aún</p>
                    <small>Los técnicos creados aparecerán aquí para referencia rápida</small>
                </div>
            <?php else: ?>
                <?php foreach ($tecnicos_recientes as $tecnico): ?>
                    <div class="technician-item">
                        <div class="tech-avatar">
                            <?php echo strtoupper(substr($tecnico['nombre_usuario'], 0, 1)); ?>
                        </div>
                        <div class="tech-info">
                            <h4><?php echo htmlspecialchars($tecnico['nombre_usuario']); ?></h4>
                            <p><?php echo htmlspecialchars($tecnico['correo_usuario']); ?></p>
                            <small>Registrado: <?php echo date('d/m/Y', strtotime($tecnico['fecha_registro'])); ?></small>
                        </div>
                        <div class="tech-stats">
                            <div class="stat">
                                <span class="number"><?php echo $tecnico['tickets_asignados']; ?></span>
                                <span class="label">Asignados</span>
                            </div>
                            <div class="stat">
                                <span class="number"><?php echo $tecnico['tickets_resueltos']; ?></span>
                                <span class="label">Resueltos</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Validación de contraseña en tiempo real
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('passwordStrength');
    
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    strengthBar.className = 'password-strength';
    if (strength === 1) strengthBar.classList.add('weak');
    else if (strength === 2) strengthBar.classList.add('medium');
    else if (strength === 3) strengthBar.classList.add('strong');
    else if (strength >= 4) strengthBar.classList.add('very-strong');
});

// Validación de confirmación de contraseña
document.getElementById('confirmar_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirm = this.value;
    
    if (confirm && password !== confirm) {
        this.style.borderColor = '#ef4444';
    } else {
        this.style.borderColor = '#e5e7eb';
    }
});

function limpiarFormulario() {
    if (confirm('¿Está seguro de que desea limpiar el formulario?')) {
        document.getElementById('formCrearTecnico').reset();
        document.getElementById('passwordStrength').className = 'password-strength';
    }
}

// Generar contraseña segura
function generarPasswordSegura() {
    const length = 12;
    const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
    let password = "";
    
    for (let i = 0; i < length; i++) {
        password += charset.charAt(Math.floor(Math.random() * charset.length));
    }
    
    document.getElementById('password').value = password;
    document.getElementById('confirmar_password').value = password;
    
    // Trigger validation
    document.getElementById('password').dispatchEvent(new Event('input'));
    document.getElementById('confirmar_password').dispatchEvent(new Event('input'));
}

// Validación antes de enviar
document.getElementById('formCrearTecnico').addEventListener('submit', function(e) {
    const btn = document.getElementById('btnCrearTecnico');
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirmar_password').value;
    const email = document.getElementById('correo').value;
    const nombre = document.getElementById('nombre').value;
    
    // Validar campos requeridos
    if (!nombre.trim()) {
        alert('El nombre es requerido');
        e.preventDefault();
        return;
    }
    
    if (!email.trim()) {
        alert('El correo electrónico es requerido');
        e.preventDefault();
        return;
    }
    
    // Validar formato de email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Ingrese un correo electrónico válido');
        e.preventDefault();
        return;
    }
    
    // Validar contraseñas
    if (password.length < 6) {
        alert('La contraseña debe tener al menos 6 caracteres');
        e.preventDefault();
        return;
    }
    
    if (password !== confirmPassword) {
        alert('Las contraseñas no coinciden');
        e.preventDefault();
        return;
    }
    
    // Validar que al menos un departamento esté seleccionado
    const departamentos = document.querySelectorAll('input[name="departamentos[]"]:checked');
    if (departamentos.length === 0) {
        alert('Debe seleccionar al menos un departamento');
        e.preventDefault();
        return;
    }
    
    // Si todo está bien, mostrar loading
    btn.classList.add('loading');
    btn.disabled = true;
    btn.innerHTML = '<span class="loading-spinner"></span> Creando técnico...';
});

// Agregar botón para generar contraseña
document.addEventListener('DOMContentLoaded', function() {
    const passwordGroup = document.querySelector('#password').closest('.form-group');
    const generateBtn = document.createElement('button');
    generateBtn.type = 'button';
    generateBtn.className = 'generate-password-btn';
    generateBtn.innerHTML = '🔑 Generar Contraseña Segura';
    generateBtn.onclick = generarPasswordSegura;
    
    passwordGroup.appendChild(generateBtn);
    
    // Animar entrada de elementos
    const formSections = document.querySelectorAll('.form-section');
    formSections.forEach((section, index) => {
        section.style.opacity = '0';
        section.style.transform = 'translateY(20px)';
        setTimeout(() => {
            section.style.transition = 'all 0.6s ease';
            section.style.opacity = '1';
            section.style.transform = 'translateY(0)';
        }, index * 200);
    });
});

// Validación en tiempo real para email
document.getElementById('correo').addEventListener('blur', function() {
    const email = this.value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (email && !emailRegex.test(email)) {
        this.style.borderColor = '#ef4444';
        
        // Crear mensaje de error si no existe
        let errorMsg = this.parentNode.querySelector('.error-message');
        if (!errorMsg) {
            errorMsg = document.createElement('small');
            errorMsg.className = 'error-message';
            errorMsg.style.color = '#ef4444';
            errorMsg.style.fontSize = '0.8rem';
            this.parentNode.appendChild(errorMsg);
        }
        errorMsg.textContent = 'Formato de correo inválido';
    } else {
        this.style.borderColor = '#e5e7eb';
        const errorMsg = this.parentNode.querySelector('.error-message');
        if (errorMsg) {
            errorMsg.remove();
        }
    }
});

// Validación en tiempo real para nombre
document.getElementById('nombre').addEventListener('input', function() {
    if (this.value.length < 2 && this.value.length > 0) {
        this.style.borderColor = '#ef4444';
    } else {
        this.style.borderColor = '#e5e7eb';
    }
});

// Validación en tiempo real para celular
document.getElementById('celular').addEventListener('input', function() {
    // Solo permitir números
    this.value = this.value.replace(/[^0-9]/g, '');
    
    if (this.value.length < 10 && this.value.length > 0) {
        this.style.borderColor = '#ef4444';
    } else {
        this.style.borderColor = '#e5e7eb';
    }
});

// Función para mostrar/ocultar contraseña
function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
    input.setAttribute('type', type);
}

// Agregar botones para mostrar/ocultar contraseñas
document.addEventListener('DOMContentLoaded', function() {
    ['password', 'confirmar_password'].forEach(id => {
        const input = document.getElementById(id);
        const group = input.closest('.form-group');
        
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'password-toggle';
        toggleBtn.innerHTML = '👁️';
        toggleBtn.style.cssText = `
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        `;
        
        // Hacer el contenedor relativo
        group.style.position = 'relative';
        input.style.paddingRight = '40px';
        
        toggleBtn.onclick = () => togglePasswordVisibility(id);
        group.appendChild(toggleBtn);
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>