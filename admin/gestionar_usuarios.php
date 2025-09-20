<?php
$titulo_pagina = "Gestionar Usuarios";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard', 'url' => 'dashboard.php'),
    array('texto' => 'Gestionar Usuarios')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Filtros
$filtro_rol = isset($_GET['rol']) ? (int)$_GET['rol'] : 0;
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : 'todos';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Construir consulta con filtros
$where_conditions = array('1=1');
$params = array();

if ($filtro_rol > 0) {
    $where_conditions[] = 'u.rol_id = ' . $filtro_rol;
}

if ($filtro_estado === 'activos') {
    $where_conditions[] = 'u.activo = 1';
} elseif ($filtro_estado === 'inactivos') {
    $where_conditions[] = 'u.activo = 0';
}

if (!empty($busqueda)) {
    $busqueda_segura = limpiar_string($busqueda);
    $where_conditions[] = "(u.nombre_usuario LIKE '%$busqueda_segura%' OR u.correo_usuario LIKE '%$busqueda_segura%')";
}

$where_clause = implode(' AND ', $where_conditions);

// Paginación
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registros_por_pagina = 15;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Obtener total de registros
$total_registros = contar_registros("usuarios u INNER JOIN roles r ON u.rol_id = r.id", $where_clause);
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Obtener usuarios
$usuarios = obtener_registros("
    SELECT u.*, r.nombre_rol,
           COUNT(t.id) as total_tickets,
           COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes
    FROM usuarios u 
    INNER JOIN roles r ON u.rol_id = r.id 
    LEFT JOIN tickets t ON u.id = t.usuario_id OR u.id = t.tecnico_asignado_id
    WHERE $where_clause
    GROUP BY u.id
    ORDER BY u.fecha_registro DESC
    LIMIT $registros_por_pagina OFFSET $offset
");

// Obtener roles para el filtro
$roles = obtener_registros("SELECT * FROM roles ORDER BY id");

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

        .users-management-container {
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

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        /* Estadísticas */
        .users-stats {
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

        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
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

        .filter-actions {
            display: flex;
            gap: 10px;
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

        /* Vista de Tabla */
        .table-view {
            padding: 0;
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .user-details strong {
            color: #2c3e50;
            display: block;
        }

        .user-details small {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .contact-info div {
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .contact-info small {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-administrador {
            background: #3498db;
            color: white;
        }

        .badge-técnico {
            background: #27ae60;
            color: white;
        }

        .badge-cliente {
            background: #f39c12;
            color: white;
        }

        .tickets-info {
            text-align: center;
        }

        .total-tickets {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }

        .pending-tickets {
            color: #f39c12;
            font-size: 0.8rem;
        }

        .registration-date {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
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

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }

        .btn-error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        /* Vista de Tarjetas */
        .cards-view {
            display: none;
            padding: 30px;
        }

        .cards-view.active {
            display: block;
        }

        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .user-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
        }

        .user-card:hover {
            background: #e3f2fd;
            transform: translateY(-2px);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            position: relative;
        }

        .user-avatar-large {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.5rem;
            margin-right: 15px;
        }

        .status-indicator {
            position: absolute;
            top: 0;
            right: 0;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }

        .status-indicator.active {
            background: #27ae60;
        }

        .status-indicator.inactive {
            background: #e74c3c;
        }

        .card-body h3 {
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .user-email {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .user-phone {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .user-role {
            margin-bottom: 15px;
        }

        .user-stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 15px;
        }

        .stat {
            text-align: center;
        }

        .number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            display: block;
        }

        .number.pending {
            color: #f39c12;
        }

        .label {
            color: #7f8c8d;
            font-size: 0.8rem;
        }

        .card-footer {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        /* Estado vacío */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .empty-state small {
            font-size: 0.9rem;
            color: #95a5a6;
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

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 0;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-large {
            max-width: 800px;
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            color: #2c3e50;
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #95a5a6;
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .filters-form {
                grid-template-columns: 1fr;
            }

            .users-grid {
                grid-template-columns: 1fr;
            }

            .users-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .users-management-container {
                padding: 10px;
            }

            .page-header,
            .filters-section,
            .results-section {
                padding: 20px;
            }

            .users-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="users-management-container">
        <!-- Header -->
        <div class="page-header">
            <div class="header-content">
                <h1>Gestionar Usuarios</h1>
                <p>Administra todos los usuarios del sistema</p>
            </div>
            <div class="header-actions">
                <a href="crear_tecnico.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Crear Técnico
                </a>
                <button class="btn btn-secondary" onclick="exportarUsuarios()">
                    <i class="fas fa-download"></i>
                    Exportar
                </button>
            </div>
        </div>

        <!-- Estadísticas Rápidas -->
        <div class="users-stats">
            <?php
            $stats_usuarios = obtener_estadisticas_admin();
            ?>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats_usuarios['total_usuarios']; ?></span>
                <span class="stat-label">Total Usuarios</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats_usuarios['total_clientes']; ?></span>
                <span class="stat-label">Clientes</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats_usuarios['total_tecnicos']; ?></span>
                <span class="stat-label">Técnicos</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo contar_registros('usuarios', 'activo = 0'); ?></span>
                <span class="stat-label">Inactivos</span>
            </div>
        </div>

        <!-- Filtros y Búsqueda -->
        <div class="filters-section">
            <form method="GET" action="" class="filters-form">
                <div class="filter-group">
                    <label for="rol">Rol:</label>
                    <select id="rol" name="rol" class="form-control">
                        <option value="0">Todos los roles</option>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?php echo $rol['id']; ?>" <?php echo $filtro_rol == $rol['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="estado">Estado:</label>
                    <select id="estado" name="estado" class="form-control">
                        <option value="todos" <?php echo $filtro_estado === 'todos' ? 'selected' : ''; ?>>Todos</option>
                        <option value="activos" <?php echo $filtro_estado === 'activos' ? 'selected' : ''; ?>>Activos</option>
                        <option value="inactivos" <?php echo $filtro_estado === 'inactivos' ? 'selected' : ''; ?>>Inactivos</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="buscar">Buscar:</label>
                    <input type="text" id="buscar" name="buscar" class="form-control" 
                           placeholder="Nombre o correo..." value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="gestionar_usuarios.php" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>

        <!-- Resultados -->
        <div class="results-section">
            <div class="results-header">
                <span class="results-count">
                    Mostrando <?php echo count($usuarios); ?> de <?php echo $total_registros; ?> usuarios
                </span>
                <div class="view-options">
                    <button class="view-btn active" data-view="table">Tabla</button>
                    <button class="view-btn" data-view="cards">Tarjetas</button>
                </div>
            </div>

            <!-- Vista de Tabla -->
            <div class="table-view active" id="tableView">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Contacto</th>
                                <th>Rol</th>
                                <th>Tickets</th>
                                <th>Registro</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <div class="empty-state">
                                            <p>No se encontraron usuarios</p>
                                            <small>Intenta cambiar los filtros de búsqueda</small>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <tr class="user-row" data-user-id="<?php echo $usuario['id']; ?>">
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar">
                                                    <?php echo strtoupper(substr($usuario['nombre_usuario'], 0, 1)); ?>
                                                </div>
                                                <div class="user-details">
                                                    <strong><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></strong>
                                                    <small>ID: <?php echo $usuario['id']; ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="contact-info">
                                                <div><?php echo htmlspecialchars($usuario['correo_usuario']); ?></div>
                                                <small><?php echo htmlspecialchars($usuario['celular_usuario']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower($usuario['nombre_rol']); ?>">
                                                <?php echo $usuario['nombre_rol']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="tickets-info">
                                                <span class="total-tickets"><?php echo $usuario['total_tickets']; ?></span>
                                                <?php if ($usuario['tickets_pendientes'] > 0): ?>
                                                    <small class="pending-tickets"><?php echo $usuario['tickets_pendientes']; ?> pendientes</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="registration-date"><?php echo formatear_fecha($usuario['fecha_registro']); ?></span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $usuario['activo'] ? 'status-active' : 'status-inactive'; ?>">
                                                <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm btn-info" onclick="verUsuario(<?php echo $usuario['id']; ?>)" 
                                                        title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-primary" onclick="editarUsuario(<?php echo $usuario['id']; ?>)" 
                                                        title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($usuario['activo']): ?>
                                                    <button class="btn btn-sm btn-warning" onclick="desactivarUsuario(<?php echo $usuario['id']; ?>)" 
                                                            title="Desactivar">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-success" onclick="activarUsuario(<?php echo $usuario['id']; ?>)" 
                                                            title="Activar">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                                    <button class="btn btn-sm btn-error" onclick="eliminarUsuario(<?php echo $usuario['id']; ?>)" 
                                                            title="Eliminar">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Vista de Tarjetas -->
            <div class="cards-view" id="cardsView">
                <div class="users-grid">
                    <?php foreach ($usuarios as $usuario): ?>
                        <div class="user-card" data-user-id="<?php echo $usuario['id']; ?>">
                            <div class="card-header">
                                <div class="user-avatar-large">
                                    <?php echo strtoupper(substr($usuario['nombre_usuario'], 0, 1)); ?>
                                </div>
                                <span class="status-indicator <?php echo $usuario['activo'] ? 'active' : 'inactive'; ?>"></span>
                            </div>
                            <div class="card-body">
                                <h3><?php echo htmlspecialchars($usuario['nombre_usuario']); ?></h3>
                                <p class="user-email"><?php echo htmlspecialchars($usuario['correo_usuario']); ?></p>
                                <p class="user-phone"><?php echo htmlspecialchars($usuario['celular_usuario']); ?></p>
                                <div class="user-role">
                                    <span class="badge badge-<?php echo strtolower($usuario['nombre_rol']); ?>">
                                        <?php echo $usuario['nombre_rol']; ?>
                                    </span>
                                </div>
                                <div class="user-stats">
                                    <div class="stat">
                                        <span class="number"><?php echo $usuario['total_tickets']; ?></span>
                                        <span class="label">Tickets</span>
                                    </div>
                                    <?php if ($usuario['tickets_pendientes'] > 0): ?>
                                    <div class="stat">
                                        <span class="number pending"><?php echo $usuario['tickets_pendientes']; ?></span>
                                        <span class="label">Pendientes</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <small class="registration-date">Registrado: <?php echo formatear_fecha($usuario['fecha_registro']); ?></small>
                            </div>
                            <div class="card-footer">
                                <button class="btn btn-sm btn-info" onclick="verUsuario(<?php echo $usuario['id']; ?>)">
                                    Ver
                                </button>
                                <button class="btn btn-sm btn-primary" onclick="editarUsuario(<?php echo $usuario['id']; ?>)">
                                    Editar
                                </button>
                                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                    <button class="btn btn-sm btn-error" onclick="eliminarUsuario(<?php echo $usuario['id']; ?>)">
                                        Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <div class="pagination-container">
                <div class="pagination">
                    <?php if ($pagina_actual > 1): ?>
                        <a href="?pagina=1<?php echo $filtro_rol ? '&rol='.$filtro_rol : ''; ?><?php echo $filtro_estado !== 'todos' ? '&estado='.$filtro_estado : ''; ?><?php echo $busqueda ? '&buscar='.urlencode($busqueda) : ''; ?>" class="page-link">««</a>
                        <a href="?pagina=<?php echo $pagina_actual-1; ?><?php echo $filtro_rol ? '&rol='.$filtro_rol : ''; ?><?php echo $filtro_estado !== 'todos' ? '&estado='.$filtro_estado : ''; ?><?php echo $busqueda ? '&buscar='.urlencode($busqueda) : ''; ?>" class="page-link">‹</a>
                    <?php endif; ?>

                    <?php
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);
                    
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                        <a href="?pagina=<?php echo $i; ?><?php echo $filtro_rol ? '&rol='.$filtro_rol : ''; ?><?php echo $filtro_estado !== 'todos' ? '&estado='.$filtro_estado : ''; ?><?php echo $busqueda ? '&buscar='.urlencode($busqueda) : ''; ?>" 
                           class="page-link <?php echo $i == $pagina_actual ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagina_actual < $total_paginas): ?>
                        <a href="?pagina=<?php echo $pagina_actual+1; ?><?php echo $filtro_rol ? '&rol='.$filtro_rol : ''; ?><?php echo $filtro_estado !== 'todos' ? '&estado='.$filtro_estado : ''; ?><?php echo $busqueda ? '&buscar='.urlencode($busqueda) : ''; ?>" class="page-link">›</a>
                        <a href="?pagina=<?php echo $total_paginas; ?><?php echo $filtro_rol ? '&rol='.$filtro_rol : ''; ?><?php echo $filtro_estado !== 'todos' ? '&estado='.$filtro_estado : ''; ?><?php echo $busqueda ? '&buscar='.urlencode($busqueda) : ''; ?>" class="page-link">»»</a>
                    <?php endif; ?>
                </div>
                <div class="pagination-info">
                    Página <?php echo $pagina_actual; ?> de <?php echo $total_paginas; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ver Usuario -->
    <div class="modal-overlay" id="modalVerUsuario">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3>Información del Usuario</h3>
                <button class="modal-close" onclick="closeModal('modalVerUsuario')">&times;</button>
            </div>
            <div class="modal-body" id="modalVerUsuarioContent">
                <!-- Contenido cargado dinámicamente -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('modalVerUsuario')">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- Modal Editar Usuario -->
    <div class="modal-overlay" id="modalEditarUsuario">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Editar Usuario</h3>
                <button class="modal-close" onclick="closeModal('modalEditarUsuario')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formEditarUsuario" action="procesos/editar_usuario.php" method="POST">
                    <input type="hidden" id="editUserId" name="user_id" value="">
                    
                    <div class="form-group">
                        <label for="editNombre">Nombre:</label>
                        <input type="text" id="editNombre" name="nombre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editCorreo">Correo:</label>
                        <input type="email" id="editCorreo" name="correo" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editCelular">Celular:</label>
                        <input type="text" id="editCelular" name="celular" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editRol">Rol:</label>
                        <select id="editRol" name="rol_id" class="form-control" required>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?php echo $rol['id']; ?>"><?php echo htmlspecialchars($rol['nombre_rol']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editPassword">Nueva Contraseña (opcional):</label>
                        <input type="password" id="editPassword" name="password" class="form-control" 
                               placeholder="Dejar vacío para mantener la actual">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('modalEditarUsuario')">Cancelar</button>
                <button class="btn btn-primary" onclick="submitEditarUsuario()">Guardar Cambios</button>
            </div>
        </div>
    </div>

    <script>
        // Cambiar vista
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                
                // Actualizar botones
                document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Cambiar vista
                document.querySelectorAll('.table-view, .cards-view').forEach(v => v.classList.remove('active'));
                document.getElementById(view + 'View').classList.add('active');
            });
        });

        // Ver usuario
        function verUsuario(userId) {
            fetch(`procesos/obtener_usuario.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('modalVerUsuarioContent').innerHTML = data.html;
                        openModal('modalVerUsuario');
                    } else {
                        showAlert('Error al cargar usuario', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error al cargar usuario', 'error');
                });
        }

        // Editar usuario
        function editarUsuario(userId) {
            fetch(`procesos/obtener_usuario.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const usuario = data.usuario;
                        document.getElementById('editUserId').value = usuario.id;
                        document.getElementById('editNombre').value = usuario.nombre_usuario;
                        document.getElementById('editCorreo').value = usuario.correo_usuario;
                        document.getElementById('editCelular').value = usuario.celular_usuario;
                        document.getElementById('editRol').value = usuario.rol_id;
                        document.getElementById('editPassword').value = '';
                        
                        openModal('modalEditarUsuario');
                    } else {
                        showAlert('Error al cargar usuario', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error al cargar usuario', 'error');
                });
        }

        function submitEditarUsuario() {
            const form = document.getElementById('formEditarUsuario');
            form.submit();
        }

        // Activar/Desactivar usuario
        function activarUsuario(userId) {
            if (confirm('¿Está seguro de que desea activar este usuario?')) {
                window.location.href = `procesos/cambiar_estado_usuario.php?id=${userId}&estado=1`;
            }
        }

        function desactivarUsuario(userId) {
            if (confirm('¿Está seguro de que desea desactivar este usuario?')) {
                window.location.href = `procesos/cambiar_estado_usuario.php?id=${userId}&estado=0`;
            }
        }

        // Eliminar usuario
        function eliminarUsuario(userId) {
            if (confirm('¿Está seguro de que desea eliminar este usuario? Esta acción no se puede deshacer.')) {
                window.location.href = `procesos/eliminar_usuario.php?id=${userId}`;
            }
        }

        // Exportar usuarios
        function exportarUsuarios() {
            window.open('procesos/exportar_usuarios.php', '_blank');
        }

        // Funciones de modal
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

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

        // Filtro automático al escribir
        let timeoutBusqueda;
        document.getElementById('buscar').addEventListener('input', function() {
            clearTimeout(timeoutBusqueda);
            timeoutBusqueda = setTimeout(() => {
                this.form.submit();
            }, 500);
        });

        // Mostrar mensajes si existen
        <?php if (isset($_GET['mensaje'])): ?>
            showAlert('<?php echo htmlspecialchars($_GET['mensaje']); ?>', 'success');
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            showAlert('<?php echo htmlspecialchars($_GET['error']); ?>', 'error');
        <?php endif; ?>

        console.log('Gestionar Usuarios cargado correctamente');
    </script>
</body>
</html>

<?php require_once '../includes/footer.php'; ?>