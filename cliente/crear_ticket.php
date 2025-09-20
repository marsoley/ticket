<?php
// cliente/crear_ticket.php
session_start();
require_once '../config/conexion.php';
require_once '../config/funciones.php';

// Verificar autenticación y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol_id'] != 2) {
    header("Location: ../index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['nombre_usuario'];

// Obtener departamentos
try {
    $query = "SELECT id, nombre_departamento as nombre, descripcion FROM departamentos WHERE activo = 1 ORDER BY nombre_departamento";
    $departamentos = obtener_registros($query);

    // Obtener técnicos disponibles
    $query = "SELECT u.id, u.nombre_usuario as nombre, COUNT(t.id) as tickets_asignados
              FROM usuarios u
              LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id AND t.estado != 'Resuelto'
              WHERE u.rol_id = 3 AND u.activo = 1
              GROUP BY u.id, u.nombre_usuario
              ORDER BY tickets_asignados ASC, u.nombre_usuario ASC";
    $tecnicos = obtener_registros($query);

} catch(Exception $e) {
    $mensaje_error = "Error al cargar los datos: " . $e->getMessage();
    $departamentos = array();
    $tecnicos = array();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Nuevo Ticket - Mesa de Trabajo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .page-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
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

        .priority-selector {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .priority-option {
            flex: 1;
            min-width: 120px;
        }

        .priority-card {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .priority-card:hover {
            border-color: #28a745;
            transform: translateY(-2px);
        }

        .priority-card.selected {
            border-color: #28a745;
            background: #d4edda;
        }

        .priority-card.alta {
            border-color: #dc3545;
        }

        .priority-card.alta.selected {
            background: #f8d7da;
            border-color: #dc3545;
        }

        .priority-card.media {
            border-color: #ffc107;
        }

        .priority-card.media.selected {
            background: #fff3cd;
            border-color: #ffc107;
        }

        .priority-card.baja {
            border-color: #17a2b8;
        }

        .priority-card.baja.selected {
            background: #d1ecf1;
            border-color: #17a2b8;
        }

        .tech-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .tech-card {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .tech-card:hover {
            border-color: #28a745;
        }

        .tech-card.selected {
            border-color: #28a745;
            background: #d4edda;
        }

        .tech-card.disponible {
            border-color: #28a745;
            background: #f8fff9;
        }

        .file-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: #28a745;
            background: #f8fff9;
        }

        .file-upload-area.dragover {
            border-color: #28a745;
            background: #d4edda;
        }

        .file-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 0.75rem;
            margin-top: 1rem;
            display: none;
        }

        .preview-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .required-field {
            color: #dc3545;
        }

        .form-help {
            background: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 0 6px 6px 0;
        }

        @media (max-width: 768px) {
            .priority-selector {
                flex-direction: column;
            }
            
            .tech-selector {
                grid-template-columns: 1fr;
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
                        <a class="nav-link active" href="crear_ticket.php"><i class="fas fa-plus"></i> Crear Ticket</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mis_tickets.php"><i class="fas fa-list"></i> Mis Tickets</a>
                    </li>
                </ul>
                
                <div class="navbar-nav">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="editar_perfil.php"><i class="fas fa-user-edit"></i> Mi Perfil</a></li>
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
                    <h1><i class="fas fa-plus-circle"></i> Crear Nuevo Ticket</h1>
                    <p class="mb-0">Reporta un problema o solicita ayuda de nuestro equipo técnico</p>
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
        <!-- Ayuda -->
        <div class="form-help">
            <h6><i class="fas fa-info-circle"></i> ¿Cómo crear un buen ticket?</h6>
            <ul class="mb-0">
                <li>Sé específico en el asunto y descripción del problema</li>
                <li>Incluye pasos para reproducir el problema si es posible</li>
                <li>Adjunta archivos relevantes (capturas, documentos, etc.)</li>
                <li>Selecciona la prioridad adecuada según la urgencia</li>
            </ul>
        </div>

        <!-- Formulario -->
        <form action="procesos/procesar_ticket.php" method="POST" enctype="multipart/form-data" id="ticketForm">
            <div class="form-container">
                <!-- Información Básica -->
                <div class="form-section">
                    <h5><i class="fas fa-info-circle"></i> Información Básica</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <label for="asunto" class="form-label">
                                Asunto del Ticket <span class="required-field">*</span>
                            </label>
                            <input type="text" class="form-control" id="asunto" name="asunto" required
                                   placeholder="Ej: Error al acceder al sistema de facturación"
                                   maxlength="200">
                            <div class="form-text">Resumen breve y claro del problema</div>
                        </div>
                        <div class="col-md-6">
                            <label for="departamento_id" class="form-label">
                                Departamento <span class="required-field">*</span>
                            </label>
                            <select class="form-select" id="departamento_id" name="departamento_id" required>
                                <option value="">Seleccionar departamento...</option>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?php echo $depto['id']; ?>" 
                                            title="<?php echo htmlspecialchars($depto['descripcion']); ?>">
                                        <?php echo htmlspecialchars($depto['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Área relacionada con tu consulta</div>
                        </div>
                    </div>
                </div>

                <!-- Prioridad -->
                <div class="form-section">
                    <h5><i class="fas fa-exclamation-triangle"></i> Prioridad</h5>
                    <div class="priority-selector">
                        <div class="priority-option">
                            <div class="priority-card alta" onclick="selectPriority('Alta', this)">
                                <i class="fas fa-fire fa-2x text-danger mb-2"></i>
                                <h6>Alta</h6>
                                <small>Urgente - Afecta operaciones críticas</small>
                            </div>
                        </div>
                        <div class="priority-option">
                            <div class="priority-card media selected" onclick="selectPriority('Media', this)">
                                <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                <h6>Media</h6>
                                <small>Normal - Problema importante</small>
                            </div>
                        </div>
                        <div class="priority-option">
                            <div class="priority-card baja" onclick="selectPriority('Baja', this)">
                                <i class="fas fa-leaf fa-2x text-info mb-2"></i>
                                <h6>Baja</h6>
                                <small>Puede esperar - Consulta general</small>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="prioridad" id="prioridad" value="Media">
                </div>

                <!-- Descripción -->
                <div class="form-section">
                    <h5><i class="fas fa-align-left"></i> Descripción Detallada</h5>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="6" required
                              placeholder="Describe detalladamente el problema o solicitud:&#10;&#10;- ¿Qué estabas intentando hacer?&#10;- ¿Qué pasó exactamente?&#10;- ¿Cuándo ocurrió?&#10;- ¿Has intentado alguna solución?&#10;- ¿Hay algún mensaje de error específico?"></textarea>
                    <div class="form-text">
                        <div class="d-flex justify-content-between">
                            <span>Sé lo más específico posible para una mejor atención</span>
                            <span id="charCount">0 / 2000</span>
                        </div>
                    </div>
                </div>

                <!-- Archivo Adjunto -->
                <div class="form-section">
                    <h5><i class="fas fa-paperclip"></i> Archivo Adjunto (Opcional)</h5>
                    <div class="file-upload-area" id="fileUploadArea">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <h6>Arrastra un archivo aquí o haz clic para seleccionar</h6>
                        <p class="text-muted mb-0">Archivos PDF únicamente - Máximo 10MB</p>
                        <input type="file" class="d-none" id="archivo_adjunto" name="archivo_adjunto" 
                               accept=".pdf" onchange="handleFileSelect(this)">
                    </div>
                    <div class="file-info" id="fileInfo">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-file-pdf text-danger me-2"></i>
                                <span id="fileName"></span>
                                <small class="text-muted ms-2" id="fileSize"></small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFile()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Asignación de Técnico -->
                <div class="form-section">
                    <h5><i class="fas fa-user-cog"></i> Asignación de Técnico (Opcional)</h5>
                    <p class="text-muted">Puedes asignar un técnico específico o dejar que el administrador lo asigne automáticamente.</p>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="asignacion_tipo" id="auto_assign" value="auto" checked>
                        <label class="form-check-label" for="auto_assign">
                            <strong>Asignación automática</strong> (Recomendado)
                            <br><small class="text-muted">El administrador asignará el técnico más apropiado</small>
                        </label>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="asignacion_tipo" id="manual_assign" value="manual">
                        <label class="form-check-label" for="manual_assign">
                            <strong>Seleccionar técnico específico</strong>
                            <br><small class="text-muted">Elige un técnico de la lista disponible</small>
                        </label>
                    </div>

                    <div class="tech-selector" id="techSelector" style="display: none;">
                        <div class="tech-card" onclick="selectTechnician(null, this)">
                            <div class="text-center">
                                <i class="fas fa-random fa-2x text-secondary mb-2"></i>
                                <h6>Sin Asignar</h6>
                                <small class="text-muted">Asignación posterior</small>
                            </div>
                        </div>
                        <?php foreach ($tecnicos as $tecnico): ?>
                            <div class="tech-card <?php echo $tecnico['tickets_asignados'] < 3 ? 'disponible' : ''; ?>" 
                                 onclick="selectTechnician(<?php echo $tecnico['id']; ?>, this)">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($tecnico['nombre']); ?></h6>
                                    <?php if ($tecnico['tickets_asignados'] < 3): ?>
                                        <span class="badge bg-success">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Ocupado</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo $tecnico['tickets_asignados']; ?> tickets activos
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="tecnico_asignado_id" id="tecnico_asignado_id" value="">
                </div>

                <!-- Botones -->
                <div class="text-center">
                    <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Crear Ticket
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary btn-lg ms-3">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </div>

            <!-- Preview -->
            <div class="preview-section" id="previewSection" style="display: none;">
                <h5><i class="fas fa-eye"></i> Vista Previa del Ticket</h5>
                <div id="previewContent"></div>
            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Seleccionar prioridad
        function selectPriority(priority, element) {
            document.querySelectorAll('.priority-card').forEach(card => card.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('prioridad').value = priority;
        }

        // Manejar tipo de asignación
        document.querySelectorAll('input[name="asignacion_tipo"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const techSelector = document.getElementById('techSelector');
                if (this.value === 'manual') {
                    techSelector.style.display = 'grid';
                } else {
                    techSelector.style.display = 'none';
                    document.getElementById('tecnico_asignado_id').value = '';
                    document.querySelectorAll('.tech-card').forEach(card => card.classList.remove('selected'));
                }
            });
        });

        // Seleccionar técnico
        function selectTechnician(techId, element) {
            document.querySelectorAll('.tech-card').forEach(card => card.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('tecnico_asignado_id').value = techId || '';
        }

        // Manejar archivo
        document.getElementById('fileUploadArea').addEventListener('click', function() {
            document.getElementById('archivo_adjunto').click();
        });

        // Manejar selección de archivo
        function handleFileSelect(input) {
            const file = input.files[0];
            const fileInfo = document.getElementById('fileInfo');
            
            if (file) {
                if (file.type !== 'application/pdf') {
                    alert('Solo se permiten archivos PDF');
                    input.value = '';
                    return;
                }
                
                if (file.size > 10 * 1024 * 1024) {
                    alert('El archivo es demasiado grande. Máximo 10MB');
                    input.value = '';
                    return;
                }
                
                document.getElementById('fileName').textContent = file.name;
                document.getElementById('fileSize').textContent = `(${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                fileInfo.style.display = 'block';
            } else {
                fileInfo.style.display = 'none';
            }
        }

        // Remover archivo
        function removeFile() {
            document.getElementById('archivo_adjunto').value = '';
            document.getElementById('fileInfo').style.display = 'none';
        }

        // Contador de caracteres
        document.getElementById('descripcion').addEventListener('input', function() {
            const count = this.value.length;
            document.getElementById('charCount').textContent = `${count} / 2000`;
            
            if (count > 1800) {
                document.getElementById('charCount').className = 'text-warning';
            } else if (count > 2000) {
                document.getElementById('charCount').className = 'text-danger';
            } else {
                document.getElementById('charCount').className = '';
            }
        });

        // Validación del formulario
        document.getElementById('ticketForm').addEventListener('submit', function(e) {
            const asunto = document.getElementById('asunto').value.trim();
            const descripcion = document.getElementById('descripcion').value.trim();
            const departamento = document.getElementById('departamento_id').value;

            if (!asunto || !descripcion || !departamento) {
                e.preventDefault();
                alert('Por favor, completa todos los campos obligatorios');
                return;
            }

            if (descripcion.length < 20) {
                e.preventDefault();
                alert('La descripción debe tener al menos 20 caracteres');
                return;
            }

            // Deshabilitar botón y mostrar loading
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando ticket...';
        });
    </script>
</body>
</html>