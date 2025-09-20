// ================================================
// FUNCIONES PRINCIPALES DEL SISTEMA
// ================================================

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar funcionalidades
    initializeDropdowns();
    initializeModals();
    initializeFileUploads();
    initializeTables();
    initializeAlerts();
    initializeTooltips();
    initializeSessionCheck();
});

// ================================================
// MANEJO DE DROPDOWNS
// ================================================

function initializeDropdowns() {
    // Cerrar dropdowns al hacer clic fuera
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.dropdown')) {
            closeAllDropdowns();
        }
    });
    
    // Manejar tecla ESC para cerrar dropdowns
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeAllDropdowns();
        }
    });
}

function toggleDropdown(element) {
    const dropdown = element.closest('.dropdown');
    const isOpen = dropdown.classList.contains('show');
    
    // Cerrar todos los dropdowns
    closeAllDropdowns();
    
    // Si no estaba abierto, abrirlo
    if (!isOpen) {
        dropdown.classList.add('show');
    }
}

function closeAllDropdowns() {
    document.querySelectorAll('.dropdown.show').forEach(dropdown => {
        dropdown.classList.remove('show');
    });
}

// ================================================
// MANEJO DE MODALES
// ================================================

function initializeModals() {
    // Cerrar modales con ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });
    
    // Cerrar modales al hacer clic en el overlay
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            closeModal(event.target);
        }
    });
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // Focus en el primer elemento focuseable
        const focusableElement = modal.querySelector('input, select, textarea, button');
        if (focusableElement) {
            setTimeout(() => focusableElement.focus(), 100);
        }
    }
}

function closeModal(modal) {
    if (typeof modal === 'string') {
        modal = document.getElementById(modal);
    }
    
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

function closeAllModals() {
    document.querySelectorAll('.modal-overlay.show').forEach(modal => {
        closeModal(modal);
    });
}

// ================================================
// MANEJO DE ARCHIVOS
// ================================================

function initializeFileUploads() {
    const fileAreas = document.querySelectorAll('.file-upload-area');
    
    fileAreas.forEach(area => {
        const input = area.querySelector('input[type="file"]');
        
        if (input) {
            // Eventos de drag and drop
            area.addEventListener('dragover', handleDragOver);
            area.addEventListener('dragleave', handleDragLeave);
            area.addEventListener('drop', handleFileDrop);
            
            // Click para seleccionar archivos
            area.addEventListener('click', () => input.click());
            
            // Cambio en el input
            input.addEventListener('change', handleFileSelect);
        }
    });
}

function handleDragOver(event) {
    event.preventDefault();
    event.currentTarget.classList.add('dragover');
}

function handleDragLeave(event) {
    event.preventDefault();
    event.currentTarget.classList.remove('dragover');
}

function handleFileDrop(event) {
    event.preventDefault();
    const area = event.currentTarget;
    area.classList.remove('dragover');
    
    const files = event.dataTransfer.files;
    const input = area.querySelector('input[type="file"]');
    
    if (input && files.length > 0) {
        input.files = files;
        displaySelectedFiles(files, area);
    }
}

function handleFileSelect(event) {
    const files = event.target.files;
    const area = event.target.closest('.file-upload-area');
    displaySelectedFiles(files, area);
}

function displaySelectedFiles(files, container) {
    const fileList = container.querySelector('.file-list') || createFileList(container);
    fileList.innerHTML = '';
    
    Array.from(files).forEach((file, index) => {
        const fileItem = createFileItem(file, index);
        fileList.appendChild(fileItem);
    });
}

function createFileList(container) {
    const fileList = document.createElement('div');
    fileList.className = 'file-list';
    container.appendChild(fileList);
    return fileList;
}

function createFileItem(file, index) {
    const item = document.createElement('div');
    item.className = 'file-item';
    
    const sizeText = formatFileSize(file.size);
    const icon = getFileIcon(file.type);
    
    item.innerHTML = `
        <div class="file-info">
            <span class="file-icon">${icon}</span>
            <div>
                <div class="file-name">${file.name}</div>
                <div class="file-size">${sizeText}</div>
            </div>
        </div>
        <button type="button" class="file-remove" onclick="removeFile(${index})">
            ×
        </button>
    `;
    
    return item;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function getFileIcon(fileType) {
    if (fileType.startsWith('image/')) return '🖼️';
    if (fileType.includes('pdf')) return '📄';
    if (fileType.includes('word')) return '📝';
    if (fileType.includes('excel')) return '📊';
    if (fileType.includes('text')) return '📄';
    return '📎';
}

function removeFile(index) {
    // Esta función debe ser implementada según el contexto específico
    console.log('Removing file at index:', index);
}

// ================================================
// MANEJO DE TABLAS
// ================================================

function initializeTables() {
    // Ordenamiento de tablas
    const sortableHeaders = document.querySelectorAll('.table th[data-sort]');
    
    sortableHeaders.forEach(header => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', () => sortTable(header));
    });
    
    // Filtros de tabla
    const tableFilters = document.querySelectorAll('.table-filter');
    tableFilters.forEach(filter => {
        filter.addEventListener('input', filterTable);
    });
}

function sortTable(header) {
    const table = header.closest('table');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    const column = header.cellIndex;
    const currentOrder = header.dataset.order || 'asc';
    const newOrder = currentOrder === 'asc' ? 'desc' : 'asc';
    
    // Limpiar indicadores de ordenamiento
    table.querySelectorAll('th').forEach(th => {
        th.classList.remove('sort-asc', 'sort-desc');
        delete th.dataset.order;
    });
    
    // Establecer nuevo orden
    header.dataset.order = newOrder;
    header.classList.add(`sort-${newOrder}`);
    
    // Ordenar filas
    rows.sort((a, b) => {
        const aValue = a.cells[column].textContent.trim();
        const bValue = b.cells[column].textContent.trim();
        
        // Detectar si son números
        const aNum = parseFloat(aValue);
        const bNum = parseFloat(bValue);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return newOrder === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Ordenamiento alfabético
        return newOrder === 'asc' 
            ? aValue.localeCompare(bValue)
            : bValue.localeCompare(aValue);
    });
    
    // Reordenar en el DOM
    rows.forEach(row => tbody.appendChild(row));
}

function filterTable(event) {
    const filter = event.target;
    const table = document.querySelector(filter.dataset.target);
    const searchText = filter.value.toLowerCase();
    
    if (table) {
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchText) ? '' : 'none';
        });
    }
}

// ================================================
// MANEJO DE ALERTAS
// ================================================

function initializeAlerts() {
    // Auto-cerrar alertas después de 5 segundos (excepto errores)
    const alerts = document.querySelectorAll('.alert:not(.alert-error)');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            fadeOutAlert(alert);
        }, 5000);
    });
}

function showAlert(message, type = 'info', duration = 5000) {
    const alertContainer = document.getElementById('alertContainer') || createAlertContainer();
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.innerHTML = `
        <span class="alert-close" onclick="closeAlert(this)">&times;</span>
        ${message}
    `;
    
    alertContainer.appendChild(alert);
    
    // Auto-cerrar si no es un error
    if (type !== 'error' && duration > 0) {
        setTimeout(() => fadeOutAlert(alert), duration);
    }
    
    return alert;
}

function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alertContainer';
    container.className = 'alert-container';
    document.body.appendChild(container);
    return container;
}

function closeAlert(element) {
    const alert = element.closest('.alert');
    fadeOutAlert(alert);
}

function fadeOutAlert(alert) {
    if (alert) {
        alert.style.opacity = '0';
        alert.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 300);
    }
}

// ================================================
// TOOLTIPS
// ================================================

function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(event) {
    const element = event.target;
    const text = element.dataset.tooltip;
    
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = text;
    tooltip.id = 'active-tooltip';
    
    document.body.appendChild(tooltip);
    
    // Posicionar tooltip
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
}

function hideTooltip() {
    const tooltip = document.getElementById('active-tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// ================================================
// VERIFICACIÓN DE SESIÓN
// ================================================

function initializeSessionCheck() {
    // Verificar sesión cada 5 minutos
    setInterval(checkSession, 300000);
    
    // Verificar al cambiar de pestaña/ventana
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkSession();
        }
    });
}

function checkSession() {
    fetch('../includes/verificar_sesion.php')
        .then(response => response.json())
        .then(data => {
            if (!data.sesion_activa) {
                showSessionExpiredModal();
            }
        })
        .catch(error => {
            console.log('Error verificando sesión:', error);
        });
}

function showSessionExpiredModal() {
    const modal = `
        <div class="modal-overlay show" id="sessionExpiredModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Sesión Expirada</h3>
                </div>
                <div class="modal-body">
                    <p>Su sesión ha expirado por seguridad. Por favor, inicie sesión nuevamente.</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary" onclick="redirectToLogin()">
                        Ir al Login
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modal);
}

function redirectToLogin() {
    window.location.href = '../index.php?timeout=1';
}

// ================================================
// UTILIDADES GENERALES
// ================================================

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP'
    }).format(amount);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    }
}

// ================================================
// FUNCIONES DE CONFIRMACIÓN
// ================================================

function confirmarAccion(mensaje, callback) {
    if (confirm(mensaje)) {
        callback();
    }
}

function confirmarEliminacion(tipo, callback) {
    const mensaje = `¿Está seguro de que desea eliminar este ${tipo}? Esta acción no se puede deshacer.`;
    confirmarAccion(mensaje, callback);
}

// ================================================
// MANEJO DE FORMULARIOS
// ================================================

function submitForm(formId, loadingButton = null) {
    const form = document.getElementById(formId);
    
    if (loadingButton) {
        loadingButton.classList.add('loading');
        loadingButton.disabled = true;
    }
    
    // Aquí se puede agregar validación adicional
    
    form.submit();
}

function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        
        // Limpiar errores de validación
        form.querySelectorAll('.has-error').forEach(group => {
            group.classList.remove('has-error');
        });
        
        form.querySelectorAll('.error-message').forEach(msg => {
            msg.remove();
        });
    }
}

// ================================================
// EXPORTAR FUNCIONES GLOBALES
// ================================================

window.MesaAyuda = {
    // Modales
    openModal,
    closeModal,
    closeAllModals,
    
    // Dropdowns
    toggleDropdown,
    closeAllDropdowns,
    
    // Alertas
    showAlert,
    closeAlert,
    
    // Formularios
    submitForm,
    resetForm,
    
    // Confirmaciones
    confirmarAccion,
    confirmarEliminacion,
    
    // Utilidades
    formatDate,
    formatCurrency,
    debounce,
    throttle,
    
    // Sesión
    checkSession,
    redirectToLogin
};

// ================================================
// FUNCIONES ESPECÍFICAS PARA TICKETS
// ================================================

function filtrarTickets() {
    const estado = document.getElementById('filtroEstado')?.value;
    const prioridad = document.getElementById('filtroPrioridad')?.value;
    const departamento = document.getElementById('filtroDepartamento')?.value;
    const busqueda = document.getElementById('busquedaTickets')?.value.toLowerCase();
    
    const tickets = document.querySelectorAll('.ticket-card');
    
    tickets.forEach(ticket => {
        let mostrar = true;
        
        // Filtro por estado
        if (estado && !ticket.classList.contains(`estado-${estado.toLowerCase().replace(' ', '-')}`)) {
            mostrar = false;
        }
        
        // Filtro por prioridad
        if (prioridad && !ticket.dataset.prioridad?.includes(prioridad)) {
            mostrar = false;
        }
        
        // Filtro por departamento
        if (departamento && !ticket.dataset.departamento?.includes(departamento)) {
            mostrar = false;
        }
        
        // Filtro por búsqueda
        if (busqueda && !ticket.textContent.toLowerCase().includes(busqueda)) {
            mostrar = false;
        }
        
        ticket.style.display = mostrar ? 'block' : 'none';
    });
    
    // Actualizar contador de resultados
    actualizarContadorResultados();
}

function actualizarContadorResultados() {
    const tickets = document.querySelectorAll('.ticket-card');
    const ticketsVisibles = document.querySelectorAll('.ticket-card[style="display: block"], .ticket-card:not([style*="display: none"])');
    const contador = document.getElementById('contadorResultados');
    
    if (contador) {
        contador.textContent = `Mostrando ${ticketsVisibles.length} de ${tickets.length} tickets`;
    }
}

function limpiarFiltros() {
    // Limpiar todos los campos de filtro
    document.getElementById('filtroEstado')?.selectedIndex && (document.getElementById('filtroEstado').selectedIndex = 0);
    document.getElementById('filtroPrioridad')?.selectedIndex && (document.getElementById('filtroPrioridad').selectedIndex = 0);
    document.getElementById('filtroDepartamento')?.selectedIndex && (document.getElementById('filtroDepartamento').selectedIndex = 0);
    if (document.getElementById('busquedaTickets')) {
        document.getElementById('busquedaTickets').value = '';
    }
    
    // Mostrar todos los tickets
    document.querySelectorAll('.ticket-card').forEach(ticket => {
        ticket.style.display = 'block';
    });
    
    actualizarContadorResultados();
}

function verTicket(ticketId) {
    window.location.href = `detalle_ticket.php?id=${ticketId}`;
}

function editarTicket(ticketId) {
    window.location.href = `editar_ticket.php?id=${ticketId}`;
}

function eliminarTicket(ticketId) {
    confirmarEliminacion('ticket', () => {
        window.location.href = `procesos/eliminar_ticket.php?id=${ticketId}`;
    });
}

function asignarTecnico(ticketId) {
    openModal('modalAsignarTecnico');
    
    // Establecer el ID del ticket en el formulario
    const ticketIdInput = document.getElementById('ticketIdAsignar');
    if (ticketIdInput) {
        ticketIdInput.value = ticketId;
    }
}

function cambiarEstadoTicket(ticketId, nuevoEstado) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'procesos/actualizar_estado.php';
    
    const ticketInput = document.createElement('input');
    ticketInput.type = 'hidden';
    ticketInput.name = 'ticket_id';
    ticketInput.value = ticketId;
    
    const estadoInput = document.createElement('input');
    estadoInput.type = 'hidden';
    estadoInput.name = 'nuevo_estado';
    estadoInput.value = nuevoEstado;
    
    form.appendChild(ticketInput);
    form.appendChild(estadoInput);
    document.body.appendChild(form);
    
    form.submit();
}

// ================================================
// VALIDACIONES DE FORMULARIOS
// ================================================

function validarFormularioTicket() {
    const asunto = document.getElementById('asunto')?.value.trim();
    const descripcion = document.getElementById('descripcion')?.value.trim();
    const departamento = document.getElementById('departamento_id')?.value;
    
    let valido = true;
    
    // Limpiar errores previos
    document.querySelectorAll('.form-group').forEach(group => {
        group.classList.remove('has-error');
    });
    document.querySelectorAll('.error-message').forEach(msg => {
        msg.remove();
    });
    
    // Validar asunto
    if (!asunto) {
        mostrarErrorCampo('asunto', 'El asunto es obligatorio');
        valido = false;
    } else if (asunto.length < 5) {
        mostrarErrorCampo('asunto', 'El asunto debe tener al menos 5 caracteres');
        valido = false;
    }
    
    // Validar descripción
    if (!descripcion) {
        mostrarErrorCampo('descripcion', 'La descripción es obligatoria');
        valido = false;
    } else if (descripcion.length < 10) {
        mostrarErrorCampo('descripcion', 'La descripción debe tener al menos 10 caracteres');
        valido = false;
    }
    
    // Validar departamento
    if (!departamento) {
        mostrarErrorCampo('departamento_id', 'Debe seleccionar un departamento');
        valido = false;
    }
    
    return valido;
}

function mostrarErrorCampo(campoId, mensaje) {
    const campo = document.getElementById(campoId);
    const formGroup = campo?.closest('.form-group');
    
    if (formGroup) {
        formGroup.classList.add('has-error');
        
        const errorMsg = document.createElement('span');
        errorMsg.className = 'error-message';
        errorMsg.textContent = mensaje;
        
        campo.parentNode.appendChild(errorMsg);
        campo.focus();
    }
}

function validarFormularioUsuario() {
    const nombre = document.getElementById('nombre')?.value.trim();
    const correo = document.getElementById('correo')?.value.trim();
    const celular = document.getElementById('celular')?.value.trim();
    const password = document.getElementById('password')?.value;
    
    let valido = true;
    
    // Limpiar errores previos
    document.querySelectorAll('.form-group').forEach(group => {
        group.classList.remove('has-error');
    });
    document.querySelectorAll('.error-message').forEach(msg => {
        msg.remove();
    });
    
    // Validar nombre
    if (!nombre) {
        mostrarErrorCampo('nombre', 'El nombre es obligatorio');
        valido = false;
    }
    
    // Validar correo
    if (!correo) {
        mostrarErrorCampo('correo', 'El correo es obligatorio');
        valido = false;
    } else if (!validarEmail(correo)) {
        mostrarErrorCampo('correo', 'El formato del correo no es válido');
        valido = false;
    }
    
    // Validar celular
    if (!celular) {
        mostrarErrorCampo('celular', 'El celular es obligatorio');
        valido = false;
    } else if (!/^\d{10,}$/.test(celular)) {
        mostrarErrorCampo('celular', 'El celular debe tener al menos 10 dígitos');
        valido = false;
    }
    
    // Validar contraseña (solo si se está creando usuario)
    if (password !== undefined && password.length < 6) {
        mostrarErrorCampo('password', 'La contraseña debe tener al menos 6 caracteres');
        valido = false;
    }
    
    return valido;
}

function validarEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

// ================================================
// FUNCIONES DE COMENTARIOS
// ================================================

function agregarComentario(ticketId) {
    const comentario = document.getElementById('nuevoComentario')?.value.trim();
    const esInterno = document.getElementById('comentarioInterno')?.checked;
    
    if (!comentario) {
        showAlert('Debe escribir un comentario', 'error');
        return;
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'procesos/guardar_comentario.php';
    
    const inputs = [
        { name: 'ticket_id', value: ticketId },
        { name: 'comentario', value: comentario },
        { name: 'es_interno', value: esInterno ? '1' : '0' }
    ];
    
    inputs.forEach(inputData => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = inputData.name;
        input.value = inputData.value;
        form.appendChild(input);
    });
    
    document.body.appendChild(form);
    form.submit();
}

function toggleComentarioInterno() {
    const checkbox = document.getElementById('comentarioInterno');
    const label = document.querySelector('label[for="comentarioInterno"]');
    
    if (checkbox && label) {
        if (checkbox.checked) {
            label.style.color = '#f59e0b';
            label.style.fontWeight = '600';
        } else {
            label.style.color = '';
            label.style.fontWeight = '';
        }
    }
}

// ================================================
// FUNCIONES DE ESTADÍSTICAS Y DASHBOARDS
// ================================================

function actualizarEstadisticas() {
    fetch('../includes/verificar_sesion.php?info=completa')
        .then(response => response.json())
        .then(data => {
            if (data.sesion_activa && data.estadisticas) {
                actualizarContadores(data.estadisticas);
            }
        })
        .catch(error => {
            console.log('Error actualizando estadísticas:', error);
        });
}

function actualizarContadores(estadisticas) {
    Object.keys(estadisticas).forEach(key => {
        const elemento = document.getElementById(`contador-${key}`);
        if (elemento) {
            animarContador(elemento, estadisticas[key]);
        }
    });
}

function animarContador(elemento, valorFinal) {
    const valorInicial = parseInt(elemento.textContent) || 0;
    const incremento = (valorFinal - valorInicial) / 20;
    let valorActual = valorInicial;
    
    const interval = setInterval(() => {
        valorActual += incremento;
        
        if ((incremento > 0 && valorActual >= valorFinal) || 
            (incremento < 0 && valorActual <= valorFinal)) {
            valorActual = valorFinal;
            clearInterval(interval);
        }
        
        elemento.textContent = Math.round(valorActual);
    }, 50);
}

// ================================================
// EVENTOS GLOBALES
// ================================================

// Actualizar estadísticas cada 2 minutos
setInterval(actualizarEstadisticas, 120000);

// Aplicar filtros en tiempo real
document.addEventListener('input', function(event) {
    if (event.target.matches('#busquedaTickets')) {
        debounce(filtrarTickets, 300)();
    }
});

document.addEventListener('change', function(event) {
    if (event.target.matches('#filtroEstado, #filtroPrioridad, #filtroDepartamento')) {
        filtrarTickets();
    }
    
    if (event.target.matches('#comentarioInterno')) {
        toggleComentarioInterno();
    }
});

// Confirmaciones automáticas para enlaces de eliminación
document.addEventListener('click', function(event) {
    if (event.target.matches('.btn-eliminar, .link-eliminar')) {
        event.preventDefault();
        const href = event.target.href;
        const tipo = event.target.dataset.tipo || 'elemento';
        
        confirmarEliminacion(tipo, () => {
            window.location.href = href;
        });
    }
});

// ================================================
// INICIALIZACIÓN FINAL
// ================================================

// Exponer funciones específicas globalmente
window.filtrarTickets = filtrarTickets;
window.limpiarFiltros = limpiarFiltros;
window.verTicket = verTicket;
window.editarTicket = editarTicket;
window.eliminarTicket = eliminarTicket;
window.asignarTecnico = asignarTecnico;
window.cambiarEstadoTicket = cambiarEstadoTicket;
window.agregarComentario = agregarComentario;
window.validarFormularioTicket = validarFormularioTicket;
window.validarFormularioUsuario = validarFormularioUsuario;