<?php
$titulo_pagina = "Todos los Tickets";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard', 'url' => 'dashboard.php'),
    array('texto' => 'Todos los Tickets')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Filtros
$filtro_estado = isset($_GET['estado']) ? limpiar_string($_GET['estado']) : '';
$filtro_prioridad = isset($_GET['prioridad']) ? limpiar_string($_GET['prioridad']) : '';
$filtro_departamento = isset($_GET['departamento']) ? (int)$_GET['departamento'] : 0;
$filtro_tecnico = isset($_GET['tecnico']) ? (int)$_GET['tecnico'] : 0;
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';

// Construir consulta con filtros
$where_conditions = array('1=1');

if (!empty($filtro_estado)) {
    $where_conditions[] = "t.estado = '$filtro_estado'";
}

if (!empty($filtro_prioridad)) {
    $where_conditions[] = "t.prioridad = '$filtro_prioridad'";
}

if ($filtro_departamento > 0) {
    $where_conditions[] = "t.departamento_id = $filtro_departamento";
}

if ($filtro_tecnico > 0) {
    $where_conditions[] = "t.tecnico_asignado_id = $filtro_tecnico";
} elseif (isset($_GET['sin_asignar']) && $_GET['sin_asignar'] == '1') {
    $where_conditions[] = "t.tecnico_asignado_id IS NULL";
}

if (!empty($busqueda)) {
    $busqueda_segura = limpiar_string($busqueda);
    $where_conditions[] = "(t.numero_ticket LIKE '%$busqueda_segura%' OR t.asunto LIKE '%$busqueda_segura%' OR t.descripcion LIKE '%$busqueda_segura%' OR u.nombre_usuario LIKE '%$busqueda_segura%')";
}

if (!empty($fecha_desde)) {
    $where_conditions[] = "DATE(t.fecha_creacion) >= '$fecha_desde'";
}

if (!empty($fecha_hasta)) {
    $where_conditions[] = "DATE(t.fecha_creacion) <= '$fecha_hasta'";
}

$where_clause = implode(' AND ', $where_conditions);

// Paginación
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registros_por_pagina = 12;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Ordenamiento
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'fecha_desc';
$order_clause = '';
switch ($orden) {
    case 'fecha_asc':
        $order_clause = 'ORDER BY t.fecha_creacion ASC';
        break;
    case 'fecha_desc':
        $order_clause = 'ORDER BY t.fecha_creacion DESC';
        break;
    case 'prioridad':
        $order_clause = "ORDER BY FIELD(t.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'), t.fecha_creacion DESC";
        break;
    case 'estado':
        $order_clause = "ORDER BY FIELD(t.estado, 'Abierto', 'En Progreso', 'Resuelto', 'Cerrado'), t.fecha_creacion DESC";
        break;
    default:
        $order_clause = 'ORDER BY t.fecha_creacion DESC';
}

// Obtener total de registros
$total_registros = contar_registros("tickets t INNER JOIN usuarios u ON t.usuario_id = u.id", $where_clause);
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Obtener tickets
$tickets = obtener_registros("
    SELECT t.*, d.nombre_departamento, u.nombre_usuario as cliente_nombre, 
           u.correo_usuario as cliente_correo, ut.nombre_usuario as tecnico_nombre
    FROM tickets t 
    INNER JOIN departamentos d ON t.departamento_id = d.id 
    INNER JOIN usuarios u ON t.usuario_id = u.id
    LEFT JOIN usuarios ut ON t.tecnico_asignado_id = ut.id
    WHERE $where_clause
    $order_clause
    LIMIT $registros_por_pagina OFFSET $offset
");

// Obtener datos para filtros
$departamentos = obtener_departamentos_activos();
$tecnicos = obtener_tecnicos_activos();

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?> - Mesa de Trabajo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .tickets-management-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header-content h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-content p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        /* Estadísticas Rápidas */
        .tickets-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        /* Filtros */
        .filters-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .filters-header h3 {
            color: #2c3e50;
            font-size: 1.5rem;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
        }

        .filters-actions {
            margin-top: 20px;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        /* Resultados */
        .results-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            overflow: hidden;
        }

        .results-header {
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .results-count {
            color: #2c3e50;
            font-weight: 600;
        }

        .view-options {
            display: flex;
            gap: 10px;
        }

        .view-btn {
            padding: 8px 16px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .view-btn.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        /* Vista de Tarjetas */
        .cards-view {
            padding: 30px;
        }

        .tickets-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }

        .ticket-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .ticket-card:hover {
            background: #e3f2fd;
            transform: translateY(-2px);
        }

        .ticket-card.estado-en-progreso {
            border-left-color: #f39c12;
        }

        .ticket-card.estado-resuelto {
            border-left-color: #27ae60;
        }

        .ticket-card.estado-cerrado {
            border-left-color: #95a5a6;
        }

        .ticket-card.prioridad-crítica {
            border-left-color: #e74c3c;
            border-left-width: 6px;
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .ticket-meta {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .ticket-number {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .ticket-date {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .ticket-priority {
            text-align: right;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-prioridad-crítica {
            background: #721c24;
            color: white;
        }

        .badge-prioridad-alta {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-prioridad-media {
            background: #fff3cd;
            color: #856404;
        }

        .badge-prioridad-baja {
            background: #d4edda;
            color: #155724;
        }

        .ticket-title {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .ticket-description {
            color: #7f8c8d;
            font-size: 0.9rem;
            line-height: 1.4;
            margin-bottom: 15px;
        }

        .ticket-info {
            margin-bottom: 15px;
        }

        .info-item {
            display: flex;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .info-label {
            font-weight: 600;
            color: #7f8c8d;
            width: 100px;
        }

        .info-value {
            color: #2c3e50;
        }

        .ticket-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .ticket-status {
            display: flex;
            gap: 8px;
        }

        .badge-estado-abierto {
            background: #fff3cd;
            color: #856404;
        }

        .badge-estado-en-progreso {
            background: #d4edda;
            color: #155724;
        }

        .badge-estado-resuelto {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-estado-cerrado {
            background: #d6d8db;
            color: #383d41;
        }

        .ticket-actions {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .btn-info {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        /* Vista de Tabla */
        .table-view {
            display: none;
            padding: 0;
        }

        .table-view.active {
            display: block;
        }

        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        /* Estado vacío */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #bdc3c7;
        }

        .empty-state h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        /* Paginación */
        .pagination-container {
            padding: 25px 30px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .pagination {
            display: flex;
            gap: 5px;
        }

        .page-link {
            padding: 8px 12px;
            border: 1px solid #ddd;
            background: white;
            color: #3498db;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: #3498db;
            color: white;
        }

        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .pagination-info {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .tickets-grid {
                grid-template-columns: 1fr;
            }

            .tickets-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .tickets-management-container {
                padding: 10px;
            }

            .page-header,
            .filters-section,
            .results-section {
                padding: 20px;
            }

            .tickets-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="tickets-management-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1>Todos los Tickets</h1>
                <p>Gestiona y supervisa todos los tickets del sistema</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="exportarTickets()">
                    <i class="fas fa-download"></i>
                    Exportar
                </button>
                <a href="asignar_tickets.php" class="btn btn-warning">
                    <i class="fas fa-user-cog"></i>
                    Asignar Tickets
                </a>
            </div>
        </div>

        <!-- Estadísticas Rápidas -->
        <div class="tickets-stats">
            <?php
            $stats = obtener_estadisticas_admin();
            $sin_asignar = contar_registros('tickets', 'tecnico_asignado_id IS NULL AND estado != "Cerrado"');
            ?>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['total_tickets']; ?></span>
                <span class="stat-label">Total</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['tickets_abiertos']; ?></span>
                <span class="stat-label">Abiertos</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['tickets_en_progreso']; ?></span>
                <span class="stat-label">En Progreso</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['tickets_resueltos']; ?></span>
                <span class="stat-label">Resueltos</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $sin_asignar; ?></span>
                <span class="stat-label">Sin Asignar</span>
            </div>
        </div>

        <!-- Filtros Avanzados -->
        <div class="filters-section">
            <div class="filters-header">
                <h3>Filtros</h3>
                <button class="btn btn-sm btn-secondary" onclick="limpiarFiltros()">Limpiar</button>
            </div>
            
            <form method="GET" action="" class="filters-form">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="estado">Estado:</label>
                        <select id="estado" name="estado" class="form-control">
                            <option value="">Todos los estados</option>
                            <option value="Abierto" <?php echo $filtro_estado === 'Abierto' ? 'selected' : ''; ?>>Abierto</option>
                            <option value="En Progreso" <?php echo $filtro_estado === 'En Progreso' ? 'selected' : ''; ?>>En Progreso</option>
                            <option value="Resuelto" <?php echo $filtro_estado === 'Resuelto' ? 'selected' : ''; ?>>Resuelto</option>
                            <option value="Cerrado" <?php echo $filtro_estado === 'Cerrado' ? 'selected' : ''; ?>>Cerrado</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="prioridad">Prioridad:</label>
                        <select id="prioridad" name="prioridad" class="form-control">
                            <option value="">Todas las prioridades</option>
                            <option value="Crítica" <?php echo $filtro_prioridad === 'Crítica' ? 'selected' : ''; ?>>Crítica</option>
                            <option value="Alta" <?php echo $filtro_prioridad === 'Alta' ? 'selected' : ''; ?>>Alta</option>
                            <option value="Media" <?php echo $filtro_prioridad === 'Media' ? 'selected' : ''; ?>>Media</option>
                            <option value="Baja" <?php echo $filtro_prioridad === 'Baja' ? 'selected' : ''; ?>>Baja</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="departamento">Departamento:</label>
                        <select id="departamento" name="departamento" class="form-control">
                            <option value="0">Todos los departamentos</option>
                            <?php foreach ($departamentos as $depto): ?>
                                <option value="<?php echo $depto['id']; ?>" <?php echo $filtro_departamento == $depto['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($depto['nombre_departamento']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="tecnico">Técnico:</label>
                        <select id="tecnico" name="tecnico" class="form-control">
                            <option value="0">Todos los técnicos</option>
                            <option value="sin_asignar" <?php echo isset($_GET['sin_asignar']) ? 'selected' : ''; ?>>Sin asignar</option>
                            <?php foreach ($tecnicos as $tecnico): ?>
                                <option value="<?php echo $tecnico['id']; ?>" <?php echo $filtro_tecnico == $tecnico['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tecnico['nombre_usuario']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="fecha_desde">Desde:</label>
                        <input type="date" id="fecha_desde" name="fecha_desde" class="form-control" value="<?php echo $fecha_desde; ?>">
                    </div>

                    <div class="filter-group">
                        <label for="fecha_hasta">Hasta:</label>
                        <input type="date" id="fecha_hasta" name="fecha_hasta" class="form-control" value="<?php echo $fecha_hasta; ?>">
                    </div>

                    <div class="filter-group">
                        <label for="buscar">Buscar:</label>
                        <input type="text" id="buscar" name="buscar" class="form-control" 
                               placeholder="Número, asunto, descripción..." value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>

                    <div class="filter-group">
                        <label for="orden">Ordenar por:</label>
                        <select id="orden" name="orden" class="form-control">
                            <option value="fecha_desc" <?php echo $orden === 'fecha_desc' ? 'selected' : ''; ?>>Fecha (más reciente)</option>
                            <option value="fecha_asc" <?php echo $orden === 'fecha_asc' ? 'selected' : ''; ?>>Fecha (más antiguo)</option>
                            <option value="prioridad" <?php echo $orden === 'prioridad' ? 'selected' : ''; ?>>Prioridad</option>
                            <option value="estado" <?php echo $orden === 'estado' ? 'selected' : ''; ?>>Estado</option>
                        </select>
                    </div>
                </div>

                <div class="filters-actions">
                    <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
                </div>
            </form>
        </div>

        <!-- Resultados -->
        <div class="results-section">
            <div class="results-header">
                <span class="results-count">
                    Mostrando <?php echo count($tickets); ?> de <?php echo $total_registros; ?> tickets
                </span>
                <div class="view-options">
                    <button class="view-btn active" data-view="cards">Tarjetas</button>
                    <button class="view-btn" data-view="table">Tabla</button>
                </div>
            </div>

            <!-- Vista de Tarjetas -->
            <div class="cards-view active" id="cardsView">
                <?php if (empty($tickets)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🎫</div>
                        <h3>No se encontraron tickets</h3>
                        <p>No hay tickets que coincidan con los filtros seleccionados</p>
                        <button class="btn btn-secondary" onclick="limpiarFiltros()">Limpiar filtros</button>
                    </div>
                <?php else: ?>
                    <div class="tickets-grid">
                        <?php foreach ($tickets as $ticket): ?>
                            <div class="ticket-card <?php echo 'estado-' . strtolower(str_replace(' ', '-', $ticket['estado'])); ?> prioridad-<?php echo strtolower($ticket['prioridad']); ?>" 
                                 onclick="verTicket(<?php echo $ticket['id']; ?>)">
                                
                                <div class="ticket-header">
                                    <div class="ticket-meta">
                                        <span class="ticket-number"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></span>
                                        <span class="ticket-date"><?php echo tiempo_transcurrido($ticket['fecha_creacion']); ?></span>
                                    </div>
                                    <div class="ticket-priority">
                                        <span class="badge badge-prioridad-<?php echo strtolower($ticket['prioridad']); ?>">
                                            <?php echo $ticket['prioridad']; ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="ticket-body">
                                    <h3 class="ticket-title"><?php echo htmlspecialchars($ticket['asunto']); ?></h3>
                                    <p class="ticket-description">
                                        <?php echo htmlspecialchars(substr($ticket['descripcion'], 0, 120)) . (strlen($ticket['descripcion']) > 120 ? '...' : ''); ?>
                                    </p>
                                    
                                    <div class="ticket-info">
                                        <div class="info-item">
                                            <span class="info-label">Cliente:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($ticket['cliente_nombre']); ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Departamento:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($ticket['nombre_departamento']); ?></span>
                                        </div>
                                        <?php if ($ticket['tecnico_nombre']): ?>
                                            <div class="info-item">
                                                <span class="info-label">Técnico:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($ticket['tecnico_nombre']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="ticket-footer">
                                    <div class="ticket-status">
                                        <span class="badge badge-estado-<?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                                            <?php echo $ticket['estado']; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="ticket-actions" onclick="event.stopPropagation()">
                                        <?php if (!$ticket['tecnico_asignado_id']): ?>
                                            <button class="btn btn-sm btn-warning" onclick="abrirAsignarTecnico(<?php echo $ticket['id']; ?>)" title="Asignar técnico">
                                                <i class="fas fa-user"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-sm btn-info" onclick="verTicket(<?php echo $ticket['id']; ?>)" title="Ver detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <button class="btn btn-sm btn-primary" onclick="abrirCambiarEstado(<?php echo $ticket['id']; ?>, '<?php echo $ticket['estado']; ?>')" title="Cambiar estado">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Vista de Tabla -->
            <div class="table-view" id="tableView">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Asunto</th>
                                <th>Cliente</th>
                                <th>Departamento</th>
                                <th>Técnico</th>
                                <th>Estado</th>
                                <th>Prioridad</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tickets)): ?>
                                <tr>
                                    <td colspan="9" class="text-center">
                                        <div class="empty-state">
                                            <p>No se encontraron tickets</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr class="ticket-row">
                                        <td>
                                            <span class="ticket-number"><?php echo htmlspecialchars($ticket['numero_ticket']); ?></span>
                                        </td>
                                        <td>
                                            <div class="ticket-subject">
                                                <?php echo htmlspecialchars(substr($ticket['asunto'], 0, 50)) . (strlen($ticket['asunto']) > 50 ? '...' : ''); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($ticket['cliente_nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($ticket['nombre_departamento']); ?></td>
                                        <td>
                                            <?php if ($ticket['tecnico_nombre']): ?>
                                                <?php echo htmlspecialchars($ticket['tecnico_nombre']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Sin asignar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-estado-<?php echo strtolower(str_replace(' ', '-', $ticket['estado'])); ?>">
                                                <?php echo $ticket['estado']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-prioridad-<?php echo strtolower($ticket['prioridad']); ?>">
                                                <?php echo $ticket['prioridad']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatear_fecha($ticket['fecha_creacion']); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if (!$ticket['tecnico_asignado_id']): ?>
                                                    <button class="btn btn-sm btn-warning" onclick="abrirAsignarTecnico(<?php echo $ticket['id']; ?>)" title="Asignar">
                                                        <i class="fas fa-user"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-info" onclick="verTicket(<?php echo $ticket['id']; ?>)" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-primary" onclick="abrirCambiarEstado(<?php echo $ticket['id']; ?>, '<?php echo $ticket['estado']; ?>')" title="Estado">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <div class="pagination-container">
                <div class="pagination">
                    <?php
                    $url_params = http_build_query(array_filter([
                        'estado' => $filtro_estado,
                        'prioridad' => $filtro_prioridad,
                        'departamento' => $filtro_departamento ?: null,
                        'tecnico' => $filtro_tecnico ?: null,
                        'buscar' => $busqueda,
                        'fecha_desde' => $fecha_desde,
                        'fecha_hasta' => $fecha_hasta,
                        'orden' => $orden
                    ]));
                    ?>
                    
                    <?php if ($pagina_actual > 1): ?>
                        <a href="?pagina=1<?php echo $url_params ? '&'.$url_params : ''; ?>" class="page-link">««</a>
                        <a href="?pagina=<?php echo $pagina_actual-1; ?><?php echo $url_params ? '&'.$url_params : ''; ?>" class="page-link">‹</a>
                    <?php endif; ?>

                    <?php
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);
                    
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                        <a href="?pagina=<?php echo $i; ?><?php echo $url_params ? '&'.$url_params : ''; ?>" 
                           class="page-link <?php echo $i == $pagina_actual ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagina_actual < $total_paginas): ?>
                        <a href="?pagina=<?php echo $pagina_actual+1; ?><?php echo $url_params ? '&'.$url_params : ''; ?>" class="page-link">›</a>
                        <a href="?pagina=<?php echo $total_paginas; ?><?php echo $url_params ? '&'.$url_params : ''; ?>" class="page-link">»»</a>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">
                    Página <?php echo $pagina_actual; ?> de <?php echo $total_paginas; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Cambiar vista
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                document.querySelectorAll('.cards-view, .table-view').forEach(v => v.classList.remove('active'));
                document.getElementById(view + 'View').classList.add('active');
            });
        });

        // Ver ticket
        function verTicket(ticketId) {
            window.open(`../cliente/detalle_ticket.php?id=${ticketId}`, '_blank');
        }

        // Asignar técnico
        function abrirAsignarTecnico(ticketId) {
            // Redirigir a la página de asignar tickets con el ticket específico
            window.location.href = `asignar_tickets.php?ticket=${ticketId}`;
        }

        // Cambiar estado
        function abrirCambiarEstado(ticketId, estadoActual) {
            const estados = ['Abierto', 'En Progreso', 'Resuelto', 'Cerrado'];
            const nuevoEstado = prompt(`Estado actual: ${estadoActual}\n\nSeleccione nuevo estado:\n1. Abierto\n2. En Progreso\n3. Resuelto\n4. Cerrado\n\nIngrese el número:`);
            
            if (nuevoEstado && nuevoEstado >= 1 && nuevoEstado <= 4) {
                const estadoSeleccionado = estados[nuevoEstado - 1];
                if (confirm(`¿Cambiar estado del ticket a "${estadoSeleccionado}"?`)) {
                    window.location.href = `procesos/cambiar_estado_ticket.php?id=${ticketId}&estado=${encodeURIComponent(estadoSeleccionado)}`;
                }
            }
        }

        // Exportar tickets
        function exportarTickets() {
            const params = new URLSearchParams(window.location.search);
            window.open('procesos/exportar_tickets.php?' + params.toString(), '_blank');
        }

        // Limpiar filtros
        function limpiarFiltros() {
            window.location.href = 'ver_todos_tickets.php';
        }

        // Auto-submit en cambio de filtros
        document.querySelectorAll('#estado, #prioridad, #departamento, #tecnico, #orden').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        // Búsqueda con delay
        let timeoutBusqueda;
        document.getElementById('buscar').addEventListener('input', function() {
            clearTimeout(timeoutBusqueda);
            timeoutBusqueda = setTimeout(() => {
                this.form.submit();
            }, 800);
        });

        // Función para mostrar alertas
        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 2000;
                max-width: 400px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            `;
            
            switch(type) {
                case 'success':
                    alertDiv.style.background = 'linear-gradient(135deg, #27ae60, #2ecc71)';
                    break;
                case 'error':
                    alertDiv.style.background = 'linear-gradient(135deg, #e74c3c, #c0392b)';
                    break;
                case 'warning':
                    alertDiv.style.background = 'linear-gradient(135deg, #f39c12, #e67e22)';
                    break;
                default:
                    alertDiv.style.background = 'linear-gradient(135deg, #3498db, #2980b9)';
            }
            
            alertDiv.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span>${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
            `;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        // Mostrar mensaje de éxito si existe
        <?php if (isset($_GET['mensaje'])): ?>
            showAlert('<?php echo htmlspecialchars($_GET['mensaje']); ?>', 'success');
        <?php endif; ?>

        // Mostrar mensaje de error si existe
        <?php if (isset($_GET['error'])): ?>
            showAlert('<?php echo htmlspecialchars($_GET['error']); ?>', 'error');
        <?php endif; ?>

        console.log('Ver Todos los Tickets cargado correctamente');
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>