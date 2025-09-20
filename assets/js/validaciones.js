// ================================================
// SISTEMA DE VALIDACIONES
// ================================================

class ValidatorSystem {
    constructor() {
        this.rules = new Map();
        this.messages = {
            required: 'Este campo es obligatorio',
            email: 'Ingrese un correo electrónico válido',
            min: 'Debe tener al menos {min} caracteres',
            max: 'No puede tener más de {max} caracteres',
            minLength: 'Debe tener al menos {length} caracteres',
            maxLength: 'No puede tener más de {length} caracteres',
            number: 'Debe ser un número válido',
            integer: 'Debe ser un número entero',
            positive: 'Debe ser un número positivo',
            phone: 'Ingrese un número de teléfono válido',
            match: 'Los campos no coinciden',
            fileSize: 'El archivo es demasiado grande (máximo {size})',
            fileType: 'Tipo de archivo no permitido',
            url: 'Ingrese una URL válida'
        };
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.setupCustomValidators();
    }
    
    bindEvents() {
        // Validación en tiempo real
        document.addEventListener('blur', (e) => {
            if (e.target.matches('input, select, textarea')) {
                this.validateField(e.target);
            }
        }, true);
        
        // Validación en formularios
        document.addEventListener('submit', (e) => {
            if (e.target.matches('form[data-validate]')) {
                if (!this.validateForm(e.target)) {
                    e.preventDefault();
                }
            }
        });
        
        // Validación en tiempo real para confirmación de contraseña
        document.addEventListener('input', (e) => {
            if (e.target.matches('[data-match]')) {
                this.validateMatch(e.target);
            }
        });
    }
    
    setupCustomValidators() {
        // Validador de celular colombiano
        this.addRule('phone-co', (value) => {
            const phoneRegex = /^3[0-9]{9}$/;
            return phoneRegex.test(value.replace(/\s/g, ''));
        }, 'Ingrese un número de celular válido (ej: 3001234567)');
        
        // Validador de cédula colombiana
        this.addRule('cedula-co', (value) => {
            return /^[0-9]{6,10}$/.test(value);
        }, 'Ingrese un número de cédula válido');
        
        // Validador de archivos
        this.addRule('file-size', (file, maxSize) => {
            if (!file) return true;
            return file.size <= maxSize;
        }, 'El archivo excede el tamaño máximo permitido');
        
        this.addRule('file-type', (file, allowedTypes) => {
            if (!file) return true;
            return allowedTypes.includes(file.type);
        }, 'Tipo de archivo no permitido');
    }
    
    addRule(name, validator, message) {
        this.rules.set(name, { validator, message });
    }
    
    validateField(field) {
        const value = field.value;
        const rules = this.getFieldRules(field);
        
        // Limpiar errores previos
        this.clearFieldError(field);
        
        // Validar cada regla
        for (const rule of rules) {
            const result = this.applyRule(rule, value, field);
            if (!result.valid) {
                this.showFieldError(field, result.message);
                return false;
            }
        }
        
        // Mostrar como válido
        this.showFieldSuccess(field);
        return true;
    }
    
    validateForm(form) {
        let isValid = true;
        const fields = form.querySelectorAll('input, select, textarea');
        
        fields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    getFieldRules(field) {
        const rules = [];
        
        // Reglas HTML5
        if (field.required) {
            rules.push({ type: 'required' });
        }
        
        if (field.type === 'email') {
            rules.push({ type: 'email' });
        }
        
        if (field.type === 'number') {
            rules.push({ type: 'number' });
        }
        
        if (field.minLength) {
            rules.push({ type: 'minLength', value: field.minLength });
        }
        
        if (field.maxLength) {
            rules.push({ type: 'maxLength', value: field.maxLength });
        }
        
        if (field.min) {
            rules.push({ type: 'min', value: field.min });
        }
        
        if (field.max) {
            rules.push({ type: 'max', value: field.max });
        }
        
        // Reglas personalizadas
        const customRules = field.dataset.validate;
        if (customRules) {
            customRules.split('|').forEach(rule => {
                const [type, value] = rule.split(':');
                rules.push({ type, value });
            });
        }
        
        return rules;
    }
    
    applyRule(rule, value, field) {
        switch (rule.type) {
            case 'required':
                return {
                    valid: value.trim() !== '',
                    message: this.messages.required
                };
                
            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return {
                    valid: !value || emailRegex.test(value),
                    message: this.messages.email
                };
                
            case 'minLength':
                return {
                    valid: !value || value.length >= parseInt(rule.value),
                    message: this.messages.minLength.replace('{length}', rule.value)
                };
                
            case 'maxLength':
                return {
                    valid: !value || value.length <= parseInt(rule.value),
                    message: this.messages.maxLength.replace('{length}', rule.value)
                };
                
            case 'min':
                return {
                    valid: !value || parseFloat(value) >= parseFloat(rule.value),
                    message: this.messages.min.replace('{min}', rule.value)
                };
                
            case 'max':
                return {
                    valid: !value || parseFloat(value) <= parseFloat(rule.value),
                    message: this.messages.max.replace('{max}', rule.value)
                };
                
            case 'number':
                return {
                    valid: !value || !isNaN(parseFloat(value)),
                    message: this.messages.number
                };
                
            case 'integer':
                return {
                    valid: !value || Number.isInteger(parseFloat(value)),
                    message: this.messages.integer
                };
                
            case 'positive':
                return {
                    valid: !value || parseFloat(value) > 0,
                    message: this.messages.positive
                };
                
            case 'phone':
                const phoneRegex = /^[\d\s\-\+\(\)]+$/;
                return {
                    valid: !value || phoneRegex.test(value),
                    message: this.messages.phone
                };
                
            case 'url':
                try {
                    if (!value) return { valid: true };
                    new URL(value);
                    return { valid: true };
                } catch {
                    return {
                        valid: false,
                        message: this.messages.url
                    };
                }
                
            default:
                // Reglas personalizadas
                if (this.rules.has(rule.type)) {
                    const customRule = this.rules.get(rule.type);
                    const valid = customRule.validator(value, rule.value, field);
                    return {
                        valid,
                        message: customRule.message
                    };
                }
                return { valid: true };
        }
    }
    
    validateMatch(field) {
        const matchFieldId = field.dataset.match;
        const matchField = document.getElementById(matchFieldId);
        
        if (matchField) {
            const isValid = field.value === matchField.value;
            
            if (isValid) {
                this.clearFieldError(field);
                this.showFieldSuccess(field);
            } else {
                this.showFieldError(field, this.messages.match);
            }
            
            return isValid;
        }
        
        return true;
    }
    
    clearFieldError(field) {
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.classList.remove('has-error', 'has-success');
            const errorMsg = formGroup.querySelector('.error-message');
            if (errorMsg) {
                errorMsg.remove();
            }
        }
    }
    
    showFieldError(field, message) {
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.classList.add('has-error');
            formGroup.classList.remove('has-success');
            
            // Remover mensaje anterior
            const existingError = formGroup.querySelector('.error-message');
            if (existingError) {
                existingError.remove();
            }
            
            // Agregar nuevo mensaje
            const errorElement = document.createElement('span');
            errorElement.className = 'error-message';
            errorElement.textContent = message;
            field.parentNode.appendChild(errorElement);
        }
    }
    
    showFieldSuccess(field) {
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.classList.add('has-success');
            formGroup.classList.remove('has-error');
        }
    }
}

// Instancia global del validador
const validator = new ValidatorSystem();

// ================================================
// VALIDACIONES ESPECÍFICAS PARA EL SISTEMA
// ================================================

// Validación de formulario de login
function validarLogin() {
    const correo = document.getElementById('correo');
    const password = document.getElementById('password');
    
    let valido = true;
    
    if (!correo.value.trim()) {
        validator.showFieldError(correo, 'El correo es obligatorio');
        valido = false;
    } else if (!validator.applyRule({ type: 'email' }, correo.value).valid) {
        validator.showFieldError(correo, 'Ingrese un correo válido');
        valido = false;
    }
    
    if (!password.value.trim()) {
        validator.showFieldError(password, 'La contraseña es obligatoria');
        valido = false;
    }
    
    return valido;
}

// Validación de formulario de registro
function validarRegistro() {
    const form = document.getElementById('formRegistro');
    if (!form) return true;
    
    const nombre = document.getElementById('nombre');
    const correo = document.getElementById('correo');
    const celular = document.getElementById('celular');
    const password = document.getElementById('password');
    const confirmarPassword = document.getElementById('confirmar_password');
    const terminos = document.getElementById('terminos');
    
    let valido = true;
    
    // Validar nombre
    if (!nombre.value.trim()) {
        validator.showFieldError(nombre, 'El nombre es obligatorio');
        valido = false;
    } else if (nombre.value.trim().length < 2) {
        validator.showFieldError(nombre, 'El nombre debe tener al menos 2 caracteres');
        valido = false;
    }
    
    // Validar correo
    if (!correo.value.trim()) {
        validator.showFieldError(correo, 'El correo es obligatorio');
        valido = false;
    } else if (!validator.applyRule({ type: 'email' }, correo.value).valid) {
        validator.showFieldError(correo, 'Ingrese un correo válido');
        valido = false;
    }
    
    // Validar celular
    if (!celular.value.trim()) {
        validator.showFieldError(celular, 'El celular es obligatorio');
        valido = false;
    } else if (!/^3[0-9]{9}$/.test(celular.value.replace(/\s/g, ''))) {
        validator.showFieldError(celular, 'Ingrese un celular válido (ej: 3001234567)');
        valido = false;
    }
    
    // Validar contraseña
    if (!password.value) {
        validator.showFieldError(password, 'La contraseña es obligatoria');
        valido = false;
    } else if (password.value.length < 6) {
        validator.showFieldError(password, 'La contraseña debe tener al menos 6 caracteres');
        valido = false;
    }
    
    // Validar confirmación de contraseña
    if (!confirmarPassword.value) {
        validator.showFieldError(confirmarPassword, 'Debe confirmar la contraseña');
        valido = false;
    } else if (password.value !== confirmarPassword.value) {
        validator.showFieldError(confirmarPassword, 'Las contraseñas no coinciden');
        valido = false;
    }
    
    // Validar términos
    if (!terminos.checked) {
        validator.showFieldError(terminos, 'Debe aceptar los términos y condiciones');
        valido = false;
    }
    
    return valido;
}

// Validación de formulario de ticket
function validarFormularioTicket() {
    const asunto = document.getElementById('asunto');
    const descripcion = document.getElementById('descripcion');
    const departamento = document.getElementById('departamento_id');
    const prioridad = document.getElementById('prioridad');
    
    let valido = true;
    
    // Validar asunto
    if (!asunto.value.trim()) {
        validator.showFieldError(asunto, 'El asunto es obligatorio');
        valido = false;
    } else if (asunto.value.trim().length < 5) {
        validator.showFieldError(asunto, 'El asunto debe tener al menos 5 caracteres');
        valido = false;
    } else if (asunto.value.trim().length > 200) {
        validator.showFieldError(asunto, 'El asunto no puede tener más de 200 caracteres');
        valido = false;
    }
    
    // Validar descripción
    if (!descripcion.value.trim()) {
        validator.showFieldError(descripcion, 'La descripción es obligatoria');
        valido = false;
    } else if (descripcion.value.trim().length < 10) {
        validator.showFieldError(descripcion, 'La descripción debe tener al menos 10 caracteres');
        valido = false;
    }
    
    // Validar departamento
    if (!departamento.value) {
        validator.showFieldError(departamento, 'Debe seleccionar un departamento');
        valido = false;
    }
    
    // Validar prioridad
    if (!prioridad.value) {
        validator.showFieldError(prioridad, 'Debe seleccionar una prioridad');
        valido = false;
    }
    
    // Validar archivos adjuntos (si los hay)
    const fileInput = document.getElementById('archivo_adjunto');
    if (fileInput && fileInput.files.length > 0) {
        if (!validarArchivos(fileInput.files)) {
            valido = false;
        }
    }
    
    return valido;
}

// Validación de archivos
function validarArchivos(files) {
    const maxSize = 5 * 1024 * 1024; // 5MB
    const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
        'image/jpeg',
        'image/png',
        'image/gif'
    ];
    
    let valido = true;
    
    Array.from(files).forEach((file, index) => {
        // Validar tamaño
        if (file.size > maxSize) {
            showAlert(`El archivo "${file.name}" es demasiado grande. Máximo 5MB.`, 'error');
            valido = false;
        }
        
        // Validar tipo
        if (!allowedTypes.includes(file.type)) {
            showAlert(`El tipo de archivo "${file.name}" no está permitido.`, 'error');
            valido = false;
        }
    });
    
    return valido;
}

// Validación de formulario de usuario
function validarFormularioUsuario() {
    const nombre = document.getElementById('nombre');
    const correo = document.getElementById('correo');
    const celular = document.getElementById('celular');
    const password = document.getElementById('password');
    const rol = document.getElementById('rol_id');
    
    let valido = true;
    
    // Validar nombre
    if (!nombre.value.trim()) {
        validator.showFieldError(nombre, 'El nombre es obligatorio');
        valido = false;
    } else if (nombre.value.trim().length < 2) {
        validator.showFieldError(nombre, 'El nombre debe tener al menos 2 caracteres');
        valido = false;
    }
    
    // Validar correo
    if (!correo.value.trim()) {
        validator.showFieldError(correo, 'El correo es obligatorio');
        valido = false;
    } else if (!validator.applyRule({ type: 'email' }, correo.value).valid) {
        validator.showFieldError(correo, 'Ingrese un correo válido');
        valido = false;
    }
    
    // Validar celular
    if (!celular.value.trim()) {
        validator.showFieldError(celular, 'El celular es obligatorio');
        valido = false;
    } else if (!/^3[0-9]{9}$/.test(celular.value.replace(/\s/g, ''))) {
        validator.showFieldError(celular, 'Ingrese un celular válido');
        valido = false;
    }
    
    // Validar contraseña (solo si es un nuevo usuario)
    if (password && password.value !== undefined) {
        if (password.value.length > 0 && password.value.length < 6) {
            validator.showFieldError(password, 'La contraseña debe tener al menos 6 caracteres');
            valido = false;
        }
    }
    
    // Validar rol
    if (!rol.value) {
        validator.showFieldError(rol, 'Debe seleccionar un rol');
        valido = false;
    }
    
    return valido;
}

// ================================================
// VALIDACIONES EN TIEMPO REAL
// ================================================

// Formatear número de celular mientras se escribe
function formatearCelular(input) {
    let value = input.value.replace(/\D/g, '');
    
    if (value.length > 10) {
        value = value.substring(0, 10);
    }
    
    if (value.length >= 3) {
        value = value.substring(0, 3) + ' ' + value.substring(3);
    }
    if (value.length >= 7) {
        value = value.substring(0, 7) + ' ' + value.substring(7);
    }
    
    input.value = value;
}

// Validar fuerza de contraseña
function validarFuerzaPassword(password) {
    const minLength = 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumbers = /\d/.test(password);
    const hasSymbols = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    let score = 0;
    let feedback = [];
    
    if (password.length >= minLength) {
        score += 1;
    } else {
        feedback.push(`Mínimo ${minLength} caracteres`);
    }
    
    if (hasUpperCase) score += 1;
    else feedback.push('Una mayúscula');
    
    if (hasLowerCase) score += 1;
    else feedback.push('Una minúscula');
    
    if (hasNumbers) score += 1;
    else feedback.push('Un número');
    
    if (hasSymbols) score += 1;
    else feedback.push('Un símbolo');
    
    return {
        score,
        strength: score <= 2 ? 'débil' : score <= 3 ? 'media' : score <= 4 ? 'fuerte' : 'muy fuerte',
        feedback
    };
}

function mostrarFuerzaPassword(inputId, indicatorId) {
    const input = document.getElementById(inputId);
    const indicator = document.getElementById(indicatorId);
    
    if (!input || !indicator) return;
    
    input.addEventListener('input', function() {
        const result = validarFuerzaPassword(this.value);
        
        indicator.className = `password-strength ${result.strength}`;
        indicator.innerHTML = `
            <div class="strength-bar">
                <div class="strength-fill" style="width: ${(result.score / 5) * 100}%"></div>
            </div>
            <span class="strength-text">Seguridad: ${result.strength}</span>
            ${result.feedback.length > 0 ? `<small>Falta: ${result.feedback.join(', ')}</small>` : ''}
        `;
    });
}

// ================================================
// VALIDACIONES DE ARCHIVOS ESPECÍFICAS
// ================================================

function validarArchivoImagen(file) {
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    const maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!allowedTypes.includes(file.type)) {
        return {
            valid: false,
            message: 'Solo se permiten imágenes (JPG, PNG, GIF, WebP)'
        };
    }
    
    if (file.size > maxSize) {
        return {
            valid: false,
            message: 'La imagen no puede ser mayor a 2MB'
        };
    }
    
    return { valid: true };
}

function validarArchivoPDF(file) {
    if (file.type !== 'application/pdf') {
        return {
            valid: false,
            message: 'Solo se permiten archivos PDF'
        };
    }
    
    const maxSize = 10 * 1024 * 1024; // 10MB
    if (file.size > maxSize) {
        return {
            valid: false,
            message: 'El PDF no puede ser mayor a 10MB'
        };
    }
    
    return { valid: true };
}

// ================================================
// EVENTOS Y INICIALIZACIÓN
// ================================================

document.addEventListener('DOMContentLoaded', function() {
    // Formatear celulares automáticamente
    const celularInputs = document.querySelectorAll('input[type="tel"], input[name*="celular"]');
    celularInputs.forEach(input => {
        input.addEventListener('input', function() {
            formatearCelular(this);
        });
    });
    
    // Validar fuerza de contraseñas
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    passwordInputs.forEach(input => {
        const indicatorId = input.dataset.strength;
        mostrarFuerzaPassword(input.id, indicatorId);
    });
    
    // Validar confirmación de contraseña en tiempo real
    const confirmPasswordInputs = document.querySelectorAll('input[data-match]');
    confirmPasswordInputs.forEach(input => {
        const originalInput = document.getElementById(input.dataset.match);
        
        function validatePasswordMatch() {
            if (input.value && originalInput.value) {
                if (input.value === originalInput.value) {
                    validator.clearFieldError(input);
                    validator.showFieldSuccess(input);
                } else {
                    validator.showFieldError(input, 'Las contraseñas no coinciden');
                }
            }
        }
        
        input.addEventListener('input', validatePasswordMatch);
        originalInput.addEventListener('input', validatePasswordMatch);
    });
    
    // Prevenir envío de formularios con errores
    const formsWithValidation = document.querySelectorAll('form[data-validate]');
    formsWithValidation.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitButton = form.querySelector('button[type="submit"]');
            
            // Agregar clase de loading
            if (submitButton) {
                submitButton.classList.add('loading');
                submitButton.disabled = true;
            }
            
            // Si la validación falla, restaurar el botón
            if (!validator.validateForm(form)) {
                e.preventDefault();
                if (submitButton) {
                    submitButton.classList.remove('loading');
                    submitButton.disabled = false;
                }
            }
        });
    });
    
    // Limpiar errores al cambiar valores
    document.addEventListener('input', function(e) {
        if (e.target.matches('input, select, textarea')) {
            const formGroup = e.target.closest('.form-group');
            if (formGroup && formGroup.classList.contains('has-error')) {
                // Limpiar error después de un pequeño delay
                setTimeout(() => {
                    validator.validateField(e.target);
                }, 300);
            }
        }
    });
});

// ================================================
// FUNCIONES AUXILIARES
// ================================================

function limpiarValidaciones(form) {
    const formGroups = form.querySelectorAll('.form-group');
    formGroups.forEach(group => {
        group.classList.remove('has-error', 'has-success');
        const errorMsg = group.querySelector('.error-message');
        if (errorMsg) {
            errorMsg.remove();
        }
    });
}

function mostrarErroresFormulario(errores) {
    Object.keys(errores).forEach(campo => {
        const input = document.getElementById(campo) || document.querySelector(`[name="${campo}"]`);
        if (input) {
            validator.showFieldError(input, errores[campo]);
        }
    });
}

function validarFormularioCompleto(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    return validator.validateForm(form);
}

// ================================================
// EXPORTAR FUNCIONES GLOBALES
// ================================================

window.Validator = validator;
window.validarLogin = validarLogin;
window.validarRegistro = validarRegistro;
window.validarFormularioTicket = validarFormularioTicket;
window.validarFormularioUsuario = validarFormularioUsuario;
window.validarArchivos = validarArchivos;
window.validarArchivoImagen = validarArchivoImagen;
window.validarArchivoPDF = validarArchivoPDF;
window.formatearCelular = formatearCelular;
window.validarFuerzaPassword = validarFuerzaPassword;
window.mostrarFuerzaPassword = mostrarFuerzaPassword;
window.limpiarValidaciones = limpiarValidaciones;
window.mostrarErroresFormulario = mostrarErroresFormulario;
window.validarFormularioCompleto = validarFormularioCompleto;

// ================================================
// VALIDACIONES ESPECÍFICAS PARA MODALES
// ================================================

function validarModalAsignarTecnico() {
    const tecnico = document.getElementById('tecnicoAsignado');
    
    if (!tecnico.value) {
        validator.showFieldError(tecnico, 'Debe seleccionar un técnico');
        return false;
    }
    
    return true;
}

function validarModalCambiarEstado() {
    const estado = document.getElementById('nuevoEstado');
    const comentario = document.getElementById('comentarioEstado');
    
    let valido = true;
    
    if (!estado.value) {
        validator.showFieldError(estado, 'Debe seleccionar un estado');
        valido = false;
    }
    
    if (!comentario.value.trim()) {
        validator.showFieldError(comentario, 'Debe agregar un comentario');
        valido = false;
    } else if (comentario.value.trim().length < 5) {
        validator.showFieldError(comentario, 'El comentario debe tener al menos 5 caracteres');
        valido = false;
    }
    
    return valido;
}

function validarModalComentario() {
    const comentario = document.getElementById('nuevoComentario');
    
    if (!comentario.value.trim()) {
        validator.showFieldError(comentario, 'Debe escribir un comentario');
        return false;
    }
    
    if (comentario.value.trim().length < 3) {
        validator.showFieldError(comentario, 'El comentario debe tener al menos 3 caracteres');
        return false;
    }
    
    return true;
}

// Exportar validaciones de modales
window.validarModalAsignarTecnico = validarModalAsignarTecnico;
window.validarModalCambiarEstado = validarModalCambiarEstado;
window.validarModalComentario = validarModalComentario;