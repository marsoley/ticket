// ================================================
// SISTEMA DE MODALES AVANZADO
// ================================================

class ModalManager {
    constructor() {
        this.modales = new Map();
        this.modalStack = [];
        this.init();
    }
    
    init() {
        this.createModalContainer();
        this.bindEvents();
    }
    
    createModalContainer() {
        if (!document.getElementById('modalContainer')) {
            const container = document.createElement('div');
            container.id = 'modalContainer';
            container.className = 'modal-container';
            document.body.appendChild(container);
        }
    }
    
    bindEvents() {
        // Cerrar con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.modalStack.length > 0) {
                this.cerrarUltimo();
            }
        });
        
        // Delegación de eventos para botones de modal
        document.addEventListener('click', (e) => {
            // Botón abrir modal
            if (e.target.matches('[data-modal-open]')) {
                e.preventDefault();
                const modalId = e.target.getAttribute('data-modal-open');
                this.abrir(modalId);
            }
            
            // Botón cerrar modal
            if (e.target.matches('[data-modal-close]')) {
                e.preventDefault();
                const modalId = e.target.getAttribute('data-modal-close');
                this.cerrar(modalId);
            }
            
            // Cerrar al hacer clic en overlay
            if (e.target.matches('.modal-overlay')) {
                this.cerrar(e.target.id);
            }
        });
    }
    
    crear(config) {
        const modalId = config.id;
        const modal = this.buildModal(config);
        
        // Guardar configuración
        this.modales.set(modalId, config);
        
        // Agregar al container
        const container = document.getElementById('modalContainer');
        container.appendChild(modal);
        
        return modalId;
    }
    
    buildModal(config) {
        const modal = document.createElement('div');
        modal.id = config.id;
        modal.className = `modal-overlay ${config.size || 'modal-medium'}`;
        
        const content = document.createElement('div');
        content.className = 'modal-content';
        
        // Header
        if (config.titulo) {
            const header = this.buildHeader(config);
            content.appendChild(header);
        }
        
        // Body
        const body = document.createElement('div');
        body.className = 'modal-body';
        body.innerHTML = config.contenido || '';
        content.appendChild(body);
        
        // Footer
        if (config.botones && config.botones.length > 0) {
            const footer = this.buildFooter(config.botones);
            content.appendChild(footer);
        }
        
        modal.appendChild(content);
        
        return modal;
    }
    
    buildHeader(config) {
        const header = document.createElement('div');
        header.className = 'modal-header';
        
        const title = document.createElement('h3');
        title.className = 'modal-title';
        title.textContent = config.titulo;
        
        const closeBtn = document.createElement('button');
        closeBtn.className = 'modal-close';
        closeBtn.innerHTML = '&times;';
        closeBtn.setAttribute('data-modal-close', config.id);
        
        header.appendChild(title);
        if (!config.noClose) {
            header.appendChild(closeBtn);
        }
        
        return header;
    }
    
    buildFooter(botones) {
        const footer = document.createElement('div');
        footer.className = 'modal-footer';
        
        botones.forEach(btn => {
            const button = document.createElement('button');
            button.className = `btn ${btn.clase || 'btn-secondary'}`;
            button.textContent = btn.texto;
            
            if (btn.onclick) {
                button.onclick = btn.onclick;
            }
            
            if (btn.cerrar) {
                button.setAttribute('data-modal-close', '');
            }
            
            footer.appendChild(button);
        });
        
        return footer;
    }
    
    abrir(modalId, datos = null) {
        const modal = document.getElementById(modalId);
        
        if (!modal) {
            console.error(`Modal ${modalId} no encontrado`);
            return;
        }
        
        // Ejecutar callback antes de abrir
        const config = this.modales.get(modalId);
        if (config && config.antesDeAbrir) {
            config.antesDeAbrir(datos);
        }
        
        // Actualizar datos si se proporcionan
        if (datos) {
            this.actualizarDatos(modal, datos);
        }
        
        // Agregar a la pila
        this.modalStack.push(modalId);
        
        // Mostrar modal
        modal.classList.add('show');
        document.body.classList.add('modal-open');
        
        // Focus en primer elemento
        setTimeout(() => {
            const firstFocusable = modal.querySelector('input, select, textarea, button');
            if (firstFocusable) {
                firstFocusable.focus();
            }
        }, 100);
        
        // Ejecutar callback después de abrir
        if (config && config.despuesDeAbrir) {
            config.despuesDeAbrir(datos);
        }
    }
    
    cerrar(modalId) {
        if (!modalId && this.modalStack.length > 0) {
            modalId = this.modalStack[this.modalStack.length - 1];
        }
        
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        // Ejecutar callback antes de cerrar
        const config = this.modales.get(modalId);
        if (config && config.antesDeCerrar) {
            const permitirCerrar = config.antesDeCerrar();
            if (permitirCerrar === false) return;
        }
        
        // Remover de la pila
        const index = this.modalStack.indexOf(modalId);
        if (index > -1) {
            this.modalStack.splice(index, 1);
        }
        
        // Ocultar modal
        modal.classList.remove('show');
        
        // Si no hay más modales, remover clase del body
        if (this.modalStack.length === 0) {
            document.body.classList.remove('modal-open');
        }
        
        // Ejecutar callback después de cerrar
        if (config && config.despuesDeCerrar) {
            config.despuesDeCerrar();
        }
    }
    
    cerrarUltimo() {
        if (this.modalStack.length > 0) {
            const ultimoModal = this.modalStack[this.modalStack.length - 1];
            this.cerrar(ultimoModal);
        }
    }
    
    cerrarTodos() {
        while (this.modalStack.length > 0) {
            this.cerrarUltimo();
        }
    }
    
    actualizarDatos(modal, datos) {
        // Actualizar inputs
        Object.keys(datos).forEach(key => {
            const input = modal.querySelector(`[name="${key}"], #${key}`);
            if (input) {
                if (input.type === 'checkbox') {
                    input.checked = datos[key];
                } else {
                    input.value = datos[key];
                }
            }
            
            // Actualizar elementos con data-field
            const elements = modal.querySelectorAll(`[data-field="${key}"]`);
            elements.forEach(el => {
                el.textContent = datos[key];
            });
        });
    }
    
    obtenerDatos(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return {};
        
        const datos = {};
        const inputs = modal.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            if (input.name) {
                if (input.type === 'checkbox') {
                    datos[input.name] = input.checked;
                } else if (input.type === 'radio') {
                    if (input.checked) {
                        datos[input.name] = input.value;
                    }
                } else {
                    datos[input.name] = input.value;
                }
            }
        });
        
        return datos;
    }
}

// Instancia global del manager
const modalManager = new ModalManager();

// ================================================
// MODALES PREDEFINIDOS PARA EL SISTEMA
// ================================================

// Modal de confirmación
function crearModalConfirmacion() {
    return modalManager.crear({
        id: 'modalConfirmacion',
        titulo: 'Confirmar Acción',
        size: 'modal-small',
        contenido: `
            <p id="mensajeConfirmacion">¿Está seguro de que desea realizar esta acción?</p>
        `,
        botones: [
            {
                texto: 'Cancelar',
                clase: 'btn-secondary',
                cerrar: true
            },
            {
                texto: 'Confirmar',
                clase: 'btn-primary',
                onclick: function() {
                    if (window.callbackConfirmacion) {
                        window.callbackConfirmacion();
                    }
                    modalManager.cerrar('modalConfirmacion');
                }
            }
        ]
    });
}

// Modal de asignar técnico
function crearModalAsignarTecnico() {
    return modalManager.crear({
        id: 'modalAsignarTecnico',
        titulo: 'Asignar Técnico',
        contenido: `
            <form id="formAsignarTecnico" action="procesos/asignar_ticket.php" method="POST">
                <input type="hidden" id="ticketIdAsignar" name="ticket_id" value="">
                
                <div class="form-group">
                    <label for="tecnicoAsignado">Seleccionar Técnico:</label>
                    <select id="tecnicoAsignado" name="tecnico_id" class="form-control" required>
                        <option value="">Seleccione un técnico...</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="comentarioAsignacion">Comentario (opcional):</label>
                    <textarea id="comentarioAsignacion" name="comentario" class="form-control" rows="3" 
                              placeholder="Agregue un comentario sobre la asignación..."></textarea>
                </div>
            </form>
        `,
        botones: [
            {
                texto: 'Cancelar',
                clase: 'btn-secondary',
                cerrar: true
            },
            {
                texto: 'Asignar',
                clase: 'btn-primary',
                onclick: function() {
                    const form = document.getElementById('formAsignarTecnico');
                    if (form.checkValidity()) {
                        form.submit();
                    }
                }
            }
        ],
        antesDeAbrir: function(datos) {
            if (datos && datos.ticketId) {
                document.getElementById('ticketIdAsignar').value = datos.ticketId;
            }
            cargarTecnicosDisponibles();
        }
    });
}

// Modal de cambiar estado
function crearModalCambiarEstado() {
    return modalManager.crear({
        id: 'modalCambiarEstado',
        titulo: 'Cambiar Estado del Ticket',
        contenido: `
            <form id="formCambiarEstado" action="procesos/actualizar_estado.php" method="POST">
                <input type="hidden" id="ticketIdEstado" name="ticket_id" value="">
                
                <div class="form-group">
                    <label for="nuevoEstado">Nuevo Estado:</label>
                    <select id="nuevoEstado" name="nuevo_estado" class="form-control" required>
                        <option value="">Seleccione un estado...</option>
                        <option value="Abierto">Abierto</option>
                        <option value="En Progreso">En Progreso</option>
                        <option value="Resuelto">Resuelto</option>
                        <option value="Cerrado">Cerrado</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="comentarioEstado">Comentario sobre el cambio:</label>
                    <textarea id="comentarioEstado" name="comentario" class="form-control" rows="3" 
                              placeholder="Explique el motivo del cambio de estado..." required></textarea>
                </div>
            </form>
        `,
        botones: [
            {
                texto: 'Cancelar',
                clase: 'btn-secondary',
                cerrar: true
            },
            {
                texto: 'Cambiar Estado',
                clase: 'btn-primary',
                onclick: function() {
                    const form = document.getElementById('formCambiarEstado');
                    if (form.checkValidity()) {
                        form.submit();
                    }
                }
            }
        ],
        antesDeAbrir: function(datos) {
            if (datos && datos.ticketId) {
                document.getElementById('ticketIdEstado').value = datos.ticketId;
            }
            if (datos && datos.estadoActual) {
                const select = document.getElementById('nuevoEstado');
                // Deshabilitar el estado actual
                Array.from(select.options).forEach(option => {
                    option.disabled = option.value === datos.estadoActual;
                });
            }
        }
    });
}

// Modal de información de usuario
function crearModalInfoUsuario() {
    return modalManager.crear({
        id: 'modalInfoUsuario',
        titulo: 'Información del Usuario',
        contenido: `
            <div class="user-info-modal">
                <div class="user-avatar-large">
                    <span id="userAvatarText"></span>
                </div>
                <div class="user-details">
                    <h4 id="userName"></h4>
                    <p><strong>Correo:</strong> <span id="userEmail"></span></p>
                    <p><strong>Celular:</strong> <span id="userPhone"></span></p>
                    <p><strong>Rol:</strong> <span id="userRole"></span></p>
                    <p><strong>Fecha de registro:</strong> <span id="userRegistered"></span></p>
                    <p><strong>Estado:</strong> <span id="userStatus"></span></p>
                </div>
                <div class="user-stats" id="userStats">
                    <!-- Las estadísticas se cargan dinámicamente -->
                </div>
            </div>
        `,
        botones: [
            {
                texto: 'Cerrar',
                clase: 'btn-secondary',
                cerrar: true
            }
        ]
    });
}

// ================================================
// FUNCIONES DE UTILIDAD PARA MODALES
// ================================================

function confirmar(mensaje, callback) {
    window.callbackConfirmacion = callback;
    document.getElementById('mensajeConfirmacion').textContent = mensaje;
    modalManager.abrir('modalConfirmacion');
}

function confirmarEliminacion(tipo, callback) {
    const mensaje = `¿Está seguro de que desea eliminar este ${tipo}? Esta acción no se puede deshacer.`;
    confirmar(mensaje, callback);
}

function abrirAsignarTecnico(ticketId) {
    modalManager.abrir('modalAsignarTecnico', { ticketId: ticketId });
}

function abrirCambiarEstado(ticketId, estadoActual) {
    modalManager.abrir('modalCambiarEstado', { 
        ticketId: ticketId, 
        estadoActual: estadoActual 
    });
}

function mostrarInfoUsuario(usuarioId) {
    // Cargar datos del usuario via AJAX
    fetch(`../includes/obtener_usuario.php?id=${usuarioId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const usuario = data.usuario;
                
                // Actualizar modal con datos del usuario
                document.getElementById('userName').textContent = usuario.nombre;
                document.getElementById('userEmail').textContent = usuario.correo;
                document.getElementById('userPhone').textContent = usuario.celular;
                document.getElementById('userRole').textContent = usuario.rol;
                document.getElementById('userRegistered').textContent = formatDate(usuario.fecha_registro);
                document.getElementById('userStatus').textContent = usuario.activo ? 'Activo' : 'Inactivo';
                document.getElementById('userAvatarText').textContent = usuario.nombre.charAt(0).toUpperCase();
                
                // Cargar estadísticas si están disponibles
                if (data.estadisticas) {
                    mostrarEstadisticasUsuario(data.estadisticas);
                }
                
                modalManager.abrir('modalInfoUsuario');
            } else {
                showAlert('Error al cargar información del usuario', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error al cargar información del usuario', 'error');
        });
}

function mostrarEstadisticasUsuario(stats) {
    const container = document.getElementById('userStats');
    let html = '<h5>Estadísticas</h5><div class="stats-grid">';
    
    Object.keys(stats).forEach(key => {
        const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        html += `
            <div class="stat-item">
                <span class="stat-value">${stats[key]}</span>
                <span class="stat-label">${label}</span>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

async function cargarTecnicosDisponibles() {
    try {
        const response = await fetch('../includes/obtener_tecnicos.php');
        const data = await response.json();
        
        const select = document.getElementById('tecnicoAsignado');
        select.innerHTML = '<option value="">Seleccione un técnico...</option>';
        
        if (data.success) {
            data.tecnicos.forEach(tecnico => {
                const option = document.createElement('option');
                option.value = tecnico.id;
                option.textContent = `${tecnico.nombre} (${tecnico.tickets_asignados} tickets)`;
                select.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error cargando técnicos:', error);
        showAlert('Error al cargar lista de técnicos', 'error');
    }
}

// ================================================
// MODAL DE PROGRESO/LOADING
// ================================================

function crearModalProgreso() {
    return modalManager.crear({
        id: 'modalProgreso',
        titulo: 'Procesando...',
        noClose: true,
        contenido: `
            <div class="progress-modal">
                <div class="loading-spinner large"></div>
                <p id="progressMessage">Por favor espere...</p>
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                </div>
                <p id="progressPercent">0%</p>
            </div>
        `,
        botones: []
    });
}

function mostrarProgreso(mensaje = 'Procesando...', porcentaje = 0) {
    if (!document.getElementById('modalProgreso')) {
        crearModalProgreso();
    }
    
    document.getElementById('progressMessage').textContent = mensaje;
    document.getElementById('progressFill').style.width = porcentaje + '%';
    document.getElementById('progressPercent').textContent = porcentaje + '%';
    
    modalManager.abrir('modalProgreso');
}

function actualizarProgreso(porcentaje, mensaje = null) {
    if (documento.getElementById('modalProgreso')) {
        document.getElementById('progressFill').style.width = porcentaje + '%';
        document.getElementById('progressPercent').textContent = porcentaje + '%';
        
        if (mensaje) {
            document.getElementById('progressMessage').textContent = mensaje;
        }
        
        if (porcentaje >= 100) {
            setTimeout(() => {
                modalManager.cerrar('modalProgreso');
            }, 1000);
        }
    }
}

function ocultarProgreso() {
    modalManager.cerrar('modalProgreso');
}

// ================================================
// MODAL DE VISTA PREVIA DE ARCHIVOS
// ================================================

function crearModalVistaPrevia() {
    return modalManager.crear({
        id: 'modalVistaPrevia',
        titulo: 'Vista Previa de Archivo',
        size: 'modal-large',
        contenido: `
            <div class="file-preview">
                <div class="file-info">
                    <span id="fileName"></span>
                    <span id="fileSize"></span>
                </div>
                <div class="preview-container" id="previewContainer">
                    <!-- El contenido se carga dinámicamente -->
                </div>
            </div>
        `,
        botones: [
            {
                texto: 'Descargar',
                clase: 'btn-primary',
                onclick: function() {
                    const url = document.getElementById('previewContainer').dataset.downloadUrl;
                    if (url) {
                        window.open(url, '_blank');
                    }
                }
            },
            {
                texto: 'Cerrar',
                clase: 'btn-secondary',
                cerrar: true
            }
        ]
    });
}

function previsualizarArchivo(url, nombre, tipo) {
    if (!document.getElementById('modalVistaPrevia')) {
        crearModalVistaPrevia();
    }
    
    document.getElementById('fileName').textContent = nombre;
    
    const container = document.getElementById('previewContainer');
    container.dataset.downloadUrl = url;
    
    // Limpiar contenido previo
    container.innerHTML = '';
    
    if (tipo.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = url;
        img.style.maxWidth = '100%';
        img.style.maxHeight = '500px';
        container.appendChild(img);
    } else if (tipo === 'application/pdf') {
        const iframe = document.createElement('iframe');
        iframe.src = url;
        iframe.style.width = '100%';
        iframe.style.height = '500px';
        iframe.style.border = 'none';
        container.appendChild(iframe);
    } else if (tipo.startsWith('text/')) {
        fetch(url)
            .then(response => response.text())
            .then(text => {
                const pre = document.createElement('pre');
                pre.style.whiteSpace = 'pre-wrap';
                pre.style.maxHeight = '500px';
                pre.style.overflow = 'auto';
                pre.textContent = text;
                container.appendChild(pre);
            })
            .catch(error => {
                container.innerHTML = '<p>Error al cargar el archivo de texto.</p>';
            });
    } else {
        container.innerHTML = `
            <div class="file-icon-large">
                ${getFileIcon(tipo)}
            </div>
            <p>Vista previa no disponible para este tipo de archivo.</p>
            <p>Haga clic en "Descargar" para abrir el archivo.</p>
        `;
    }
    
    modalManager.abrir('modalVistaPrevia');
}

// ================================================
// INICIALIZACIÓN DE MODALES PREDEFINIDOS
// ================================================

document.addEventListener('DOMContentLoaded', function() {
    // Crear modales predefinidos
    crearModalConfirmacion();
    crearModalAsignarTecnico();
    crearModalCambiarEstado();
    crearModalInfoUsuario();
    crearModalProgreso();
    crearModalVistaPrevia();
});

// ================================================
// EXPORTAR FUNCIONES GLOBALES
// ================================================

window.ModalManager = modalManager;
window.confirmar = confirmar;
window.confirmarEliminacion = confirmarEliminacion;
window.abrirAsignarTecnico = abrirAsignarTecnico;
window.abrirCambiarEstado = abrirCambiarEstado;
window.mostrarInfoUsuario = mostrarInfoUsuario;
window.mostrarProgreso = mostrarProgreso;
window.actualizarProgreso = actualizarProgreso;
window.ocultarProgreso = ocultarProgreso;
window.previsualizarArchivo = previsualizarArchivo;

// ================================================
// EVENTOS ESPECÍFICOS PARA TICKETS
// ================================================

// Manejar clicks en botones de asignación
document.addEventListener('click', function(event) {
    if (event.target.matches('.btn-asignar-tecnico')) {
        event.preventDefault();
        const ticketId = event.target.dataset.ticketId;
        if (ticketId) {
            abrirAsignarTecnico(ticketId);
        }
    }
    
    if (event.target.matches('.btn-cambiar-estado')) {
        event.preventDefault();
        const ticketId = event.target.dataset.ticketId;
        const estadoActual = event.target.dataset.estadoActual;
        if (ticketId) {
            abrirCambiarEstado(ticketId, estadoActual);
        }
    }
    
    if (event.target.matches('.btn-info-usuario')) {
        event.preventDefault();
        const usuarioId = event.target.dataset.usuarioId;
        if (usuarioId) {
            mostrarInfoUsuario(usuarioId);
        }
    }
    
    if (event.target.matches('.btn-preview-file')) {
        event.preventDefault();
        const url = event.target.dataset.fileUrl;
        const nombre = event.target.dataset.fileName;
        const tipo = event.target.dataset.fileType;
        if (url && nombre) {
            previsualizarArchivo(url, nombre, tipo);
        }
    }
});

// ================================================
// HELPERS PARA FORMULARIOS EN MODALES
// ================================================

function validarFormularioModal(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    // Limpiar errores previos
    form.querySelectorAll('.form-group').forEach(group => {
        group.classList.remove('has-error');
    });
    form.querySelectorAll('.error-message').forEach(msg => {
        msg.remove();
    });
    
    let valido = true;
    
    // Validar campos requeridos
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            mostrarErrorCampoModal(field, 'Este campo es obligatorio');
            valido = false;
        }
    });
    
    return valido;
}

function mostrarErrorCampoModal(campo, mensaje) {
    const formGroup = campo.closest('.form-group');
    if (formGroup) {
        formGroup.classList.add('has-error');
        
        const errorMsg = document.createElement('span');
        errorMsg.className = 'error-message';
        errorMsg.textContent = mensaje;
        
        campo.parentNode.appendChild(errorMsg);
        campo.focus();
    }
}

function limpiarFormularioModal(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        
        // Limpiar errores
        form.querySelectorAll('.form-group').forEach(group => {
            group.classList.remove('has-error');
        });
        form.querySelectorAll('.error-message').forEach(msg => {
            msg.remove();
        });
    }
}

// ================================================
// MODAL DE NOTIFICACIONES
// ================================================

function crearModalNotificaciones() {
    return modalManager.crear({
        id: 'modalNotificaciones',
        titulo: 'Notificaciones',
        contenido: `
            <div class="notifications-container">
                <div class="notifications-header">
                    <button class="btn btn-sm btn-secondary" onclick="marcarTodasLeidas()">
                        Marcar todas como leídas
                    </button>
                </div>
                <div class="notifications-list" id="notificationsList">
                    <div class="loading-spinner"></div>
                    <p>Cargando notificaciones...</p>
                </div>
            </div>
        `,
        botones: [
            {
                texto: 'Cerrar',
                clase: 'btn-secondary',
                cerrar: true
            }
        ],
        antesDeAbrir: function() {
            cargarNotificaciones();
        }
    });
}

function mostrarNotificaciones() {
    if (!document.getElementById('modalNotificaciones')) {
        crearModalNotificaciones();
    }
    modalManager.abrir('modalNotificaciones');
}

function cargarNotificaciones() {
    const container = document.getElementById('notificationsList');
    
    fetch('../includes/obtener_notificaciones.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.notificaciones.length === 0) {
                    container.innerHTML = '<p class="text-center text-muted">No hay notificaciones</p>';
                } else {
                    container.innerHTML = data.notificaciones.map(notif => `
                        <div class="notification-item ${notif.leida ? '' : 'unread'}">
                            <div class="notification-content">
                                <h6>${notif.titulo}</h6>
                                <p>${notif.mensaje}</p>
                                <small class="text-muted">${formatDate(notif.fecha)}</small>
                            </div>
                            ${!notif.leida ? `
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="marcarLeida(${notif.id})">
                                    Marcar como leída
                                </button>
                            ` : ''}
                        </div>
                    `).join('');
                }
            } else {
                container.innerHTML = '<p class="text-center text-error">Error al cargar notificaciones</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            container.innerHTML = '<p class="text-center text-error">Error al cargar notificaciones</p>';
        });
}

function marcarLeida(notificationId) {
    fetch('../includes/marcar_notificacion_leida.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            cargarNotificaciones(); // Recargar lista
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function marcarTodasLeidas() {
    fetch('../includes/marcar_todas_leidas.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            cargarNotificaciones(); // Recargar lista
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Exponer funciones de notificaciones
window.mostrarNotificaciones = mostrarNotificaciones;
window.marcarLeida = marcarLeida;
window.marcarTodasLeidas = marcarTodasLeidas;