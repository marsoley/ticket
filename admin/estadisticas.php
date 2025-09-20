<?php
$titulo_pagina = "Estadísticas del Sistema";
$mostrar_breadcrumb = true;
$breadcrumb_items = array(
    array('texto' => 'Dashboard', 'url' => 'dashboard.php'),
    array('texto' => 'Estadísticas')
);

require_once '../includes/verificar_sesion.php';
require_once '../config/funciones.php';

// Verificar que sea administrador
verificar_rol([1]);

// Obtener estadísticas generales
$stats = obtener_estadisticas_admin();

// Estadísticas por período
$fecha_desde = isset($_GET['desde']) ? $_GET['desde'] : date('Y-m-01');
$fecha_hasta = isset($_GET['hasta']) ? $_GET['hasta'] : date('Y-m-d');

// Tickets por estado en el período
$tickets_por_estado = obtener_registros("
    SELECT estado, COUNT(*) as cantidad
    FROM tickets 
    WHERE DATE(fecha_creacion) BETWEEN '$fecha_desde' AND '$fecha_hasta'
    GROUP BY estado
    ORDER BY cantidad DESC
");

// Tickets por prioridad
$tickets_por_prioridad = obtener_registros("
    SELECT prioridad, COUNT(*) as cantidad
    FROM tickets 
    WHERE DATE(fecha_creacion) BETWEEN '$fecha_desde' AND '$fecha_hasta'
    GROUP BY prioridad
    ORDER BY FIELD(prioridad, 'Crítica', 'Alta', 'Media', 'Baja')
");

// Tickets por departamento
$tickets_por_departamento = obtener_registros("
    SELECT d.nombre_departamento, COUNT(t.id) as cantidad
    FROM departamentos d
    LEFT JOIN tickets t ON d.id = t.departamento_id 
        AND DATE(t.fecha_creacion) BETWEEN '$fecha_desde' AND '$fecha_hasta'
    WHERE d.activo = 1
    GROUP BY d.id, d.nombre_departamento
    ORDER BY cantidad DESC
");

// Rendimiento de técnicos
$rendimiento_tecnicos = obtener_registros("
    SELECT u.nombre_usuario,
           COUNT(t.id) as tickets_asignados,
           COUNT(CASE WHEN t.estado = 'Resuelto' THEN 1 END) as tickets_resueltos,
           COUNT(CASE WHEN t.estado IN ('Abierto', 'En Progreso') THEN 1 END) as tickets_pendientes,
           ROUND(AVG(CASE 
               WHEN t.fecha_resolucion IS NOT NULL 
               THEN TIMESTAMPDIFF(HOUR, t.fecha_creacion, t.fecha_resolucion) 
               END), 2) as tiempo_promedio_resolucion
    FROM usuarios u
    LEFT JOIN tickets t ON u.id = t.tecnico_asignado_id 
        AND DATE(t.fecha_creacion) BETWEEN '$fecha_desde' AND '$fecha_hasta'
    WHERE u.rol_id = 3 AND u.activo = 1
    GROUP BY u.id, u.nombre_usuario
    ORDER BY tickets_resueltos DESC
");

// Tickets por día (últimos 30 días)
$tickets_por_dia = obtener_registros("
    SELECT DATE(fecha_creacion) as fecha, COUNT(*) as cantidad
    FROM tickets
    WHERE fecha_creacion >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(fecha_creacion)
    ORDER BY fecha ASC
");

require_once '../includes/header.php';
?>

<style>
/* Estilos para la página de estadísticas */
.statistics-container {
    max-width: 1400px;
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
    font-size: 2.5rem;
    font-weight: 700;
    margin: 0 0 10px 0;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.header-content p {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.1rem;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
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

.period-filter {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.period-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.period-inputs {
    display: flex;
    gap: 20px;
    align-items: end;
    flex-wrap: wrap;
}

.input-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.input-group label {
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
}

.form-control:focus {
    outline: none;
    border-color: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

.period-presets {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.preset-btn {
    padding: 8px 16px;
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.85rem;
}

.preset-btn:hover {
    background: #e5e7eb;
    border-color: #9ca3af;
}

.stats-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 30px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.5);
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    font-size: 3rem;
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
}

.stat-content h3 {
    font-size: 2.5rem;
    font-weight: 700;
    margin: 0 0 5px 0;
    color: #1f2937;
}

.stat-content p {
    font-size: 1.1rem;
    font-weight: 600;
    color: #4b5563;
    margin: 0 0 5px 0;
}

.stat-content small {
    color: #6b7280;
    font-size: 0.85rem;
}

.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
}

.chart-container {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.5);
}

.chart-container.wide {
    grid-column: 1 / -1;
}

.chart-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f3f4f6;
}

.chart-header h3 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #1f2937;
    margin: 0 0 5px 0;
}

.chart-header small {
    color: #6b7280;
    font-size: 0.9rem;
}

.chart-content {
    height: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chart-data {
    margin-top: 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.data-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.badge-estado-abierto { background: #fef3c7; color: #92400e; }
.badge-estado-en-progreso { background: #dbeafe; color: #1e40af; }
.badge-estado-resuelto { background: #d1fae5; color: #065f46; }
.badge-estado-cerrado { background: #f3f4f6; color: #374151; }

.badge-prioridad-crítica { background: #fecaca; color: #991b1b; }
.badge-prioridad-alta { background: #fed7aa; color: #9a3412; }
.badge-prioridad-media { background: #fef3c7; color: #92400e; }
.badge-prioridad-baja { background: #d1fae5; color: #065f46; }

.badge-success { background: #d1fae5; color: #065f46; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-error { background: #fecaca; color: #991b1b; }

.data-value {
    font-weight: 700;
    color: #1f2937;
    background: #e5e7eb;
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 0.85rem;
}

.table-container {
    overflow-x: auto;
    margin-top: 20px;
}

.table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.table thead {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.table th {
    padding: 15px 12px;
    color: white;
    font-weight: 600;
    text-align: left;
    font-size: 0.9rem;
}

.table td {
    padding: 12px;
    border-bottom: 1px solid #f3f4f6;
    color: #374151;
    font-size: 0.9rem;
}

.table tbody tr:hover {
    background: #f9fafb;
}

.additional-metrics {
    margin-top: 40px;
}

.metrics-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 25px;
}

.metric-card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.5);
}

.metric-card h4 {
    font-size: 1.1rem;
    font-weight: 600;
    color: #374151;
    margin: 0 0 15px 0;
}

.metric-value {
    font-size: 2.2rem;
    font-weight: 700;
    margin: 10px 0;
}

.metric-value.critical { color: #dc2626; }
.metric-value.warning { color: #d97706; }
.metric-value.success { color: #059669; }

.metric-content {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.client-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    background: #f9fafb;
    border-radius: 8px;
    font-size: 0.9rem;
}

.client-name {
    font-weight: 600;
    color: #374151;
}

.client-tickets {
    background: #e5e7eb;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
}

.department-name {
    font-weight: 600;
    color: #374151;
}

@media (max-width: 768px) {
    .statistics-container {
        padding: 15px;
    }
    
    .page-header {
        flex-direction: column;
        text-align: center;
    }
    
    .header-content h1 {
        font-size: 2rem;
    }
    
    .period-inputs {
        flex-direction: column;
        align-items: stretch;
    }
    
    .charts-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-overview {
        grid-template-columns: 1fr;
    }
    
    .metrics-row {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="statistics-container">
    <!-- Header -->
    <div class="page-header">
        <div class="header-content">
            <h1>📊 Estadísticas del Sistema</h1>
            <p>Panel de control y métricas del sistema de mesa de ayuda</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="exportarEstadisticas()">
                <span class="btn-icon">📋</span>
                Exportar Reporte
            </button>
            <button class="btn btn-primary" onclick="actualizarEstadisticas()">
                <span class="btn-icon">🔄</span>
                Actualizar
            </button>
        </div>
    </div>

    <!-- Filtros de Período -->
    <div class="period-filter">
        <form method="GET" action="" class="period-form">
            <div class="period-inputs">
                <div class="input-group">
                    <label for="desde">📅 Fecha desde:</label>
                    <input type="date" id="desde" name="desde" value="<?php echo $fecha_desde; ?>" class="form-control">
                </div>
                <div class="input-group">
                    <label for="hasta">📅 Fecha hasta:</label>
                    <input type="date" id="hasta" name="hasta" value="<?php echo $fecha_hasta; ?>" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
            </div>
            <div class="period-presets">
                <button type="button" class="preset-btn" onclick="setPeriod('today')">Hoy</button>
                <button type="button" class="preset-btn" onclick="setPeriod('week')">Esta Semana</button>
                <button type="button" class="preset-btn" onclick="setPeriod('month')">Este Mes</button>
                <button type="button" class="preset-btn" onclick="setPeriod('quarter')">Trimestre</button>
                <button type="button" class="preset-btn" onclick="setPeriod('year')">Este Año</button>
            </div>
        </form>
    </div>

    <!-- Métricas Generales -->
    <div class="stats-overview">
        <div class="stat-card total">
            <div class="stat-icon">🎫</div>
            <div class="stat-content">
                <h3><?php echo $stats['total_tickets']; ?></h3>
                <p>Total de Tickets</p>
                <small>Desde el inicio del sistema</small>
            </div>
        </div>
        
        <div class="stat-card usuarios">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3><?php echo $stats['total_usuarios']; ?></h3>
                <p>Usuarios Activos</p>
                <small><?php echo $stats['total_clientes']; ?> clientes • <?php echo $stats['total_tecnicos']; ?> técnicos</small>
            </div>
        </div>
        
        <div class="stat-card resolucion">
            <div class="stat-icon">⚡</div>
            <div class="stat-content">
                <h3><?php 
                $resueltos_total = contar_registros('tickets', 'estado = "Resuelto"');
                $porcentaje = $stats['total_tickets'] > 0 ? round(($resueltos_total / $stats['total_tickets']) * 100, 1) : 0;
                echo $porcentaje . '%';
                ?></h3>
                <p>Tasa de Resolución</p>
                <small><?php echo $resueltos_total; ?> tickets resueltos</small>
            </div>
        </div>
        
        <div class="stat-card tiempo">
            <div class="stat-icon">⏱️</div>
            <div class="stat-content">
                <h3><?php
                $tiempo_promedio = obtener_registro("
                    SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, fecha_creacion, fecha_resolucion)), 1) as promedio
                    FROM tickets 
                    WHERE estado = 'Resuelto' AND fecha_resolucion IS NOT NULL
                ");
                echo $tiempo_promedio['promedio'] ?: '0';
                ?>h</h3>
                <p>Tiempo Promedio</p>
                <small>De resolución de tickets</small>
            </div>
        </div>
    </div>

    <!-- Gráficos y Tablas -->
    <div class="charts-grid">
        <!-- Tickets por Estado -->
        <div class="chart-container">
            <div class="chart-header">
                <h3>📊 Tickets por Estado</h3>
                <small>Período: <?php echo date('d/m/Y', strtotime($fecha_desde)); ?> - <?php echo date('d/m/Y', strtotime($fecha_hasta)); ?></small>
            </div>
            <div class="chart-content">
                <canvas id="chartEstados" width="400" height="200"></canvas>
            </div>
            <div class="chart-data">
                <?php foreach ($tickets_por_estado as $estado): ?>
                    <div class="data-item">
                        <span class="badge badge-estado-<?php echo strtolower(str_replace(' ', '-', $estado['estado'])); ?>">
                            <?php echo $estado['estado']; ?>
                        </span>
                        <span class="data-value"><?php echo $estado['cantidad']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tickets por Prioridad -->
        <div class="chart-container">
            <div class="chart-header">
                <h3>🚨 Tickets por Prioridad</h3>
                <small>Distribución en el período seleccionado</small>
            </div>
            <div class="chart-content">
                <canvas id="chartPrioridades" width="400" height="200"></canvas>
            </div>
            <div class="chart-data">
                <?php foreach ($tickets_por_prioridad as $prioridad): ?>
                    <div class="data-item">
                        <span class="badge badge-prioridad-<?php echo strtolower($prioridad['prioridad']); ?>">
                            <?php echo $prioridad['prioridad']; ?>
                        </span>
                        <span class="data-value"><?php echo $prioridad['cantidad']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Rendimiento de Técnicos -->
        <div class="chart-container wide">
            <div class="chart-header">
                <h3>🔧 Rendimiento de Técnicos</h3>
                <small>Tickets asignados, resueltos y tiempo promedio de resolución</small>
            </div>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>👤 Técnico</th>
                            <th>📥 Asignados</th>
                            <th>✅ Resueltos</th>
                            <th>⏳ Pendientes</th>
                            <th>📊 % Resolución</th>
                            <th>⏱️ Tiempo Promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rendimiento_tecnicos as $tecnico): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tecnico['nombre_usuario']); ?></td>
                                <td><?php echo $tecnico['tickets_asignados']; ?></td>
                                <td><?php echo $tecnico['tickets_resueltos']; ?></td>
                                <td><?php echo $tecnico['tickets_pendientes']; ?></td>
                                <td>
                                    <?php 
                                    $porcentaje = $tecnico['tickets_asignados'] > 0 ? 
                                        round(($tecnico['tickets_resueltos'] / $tecnico['tickets_asignados']) * 100, 1) : 0;
                                    echo $porcentaje . '%';
                                    ?>
                                </td>
                                <td>
                                    <?php echo $tecnico['tiempo_promedio_resolucion'] ? $tecnico['tiempo_promedio_resolucion'] . 'h' : 'N/A'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tickets por Departamento -->
        <div class="chart-container">
            <div class="chart-header">
                <h3>🏢 Tickets por Departamento</h3>
                <small>Volumen de trabajo por área</small>
            </div>
            <div class="chart-content">
                <canvas id="chartDepartamentos" width="400" height="200"></canvas>
            </div>
            <div class="chart-data">
                <?php foreach ($tickets_por_departamento as $depto): ?>
                    <div class="data-item">
                        <span class="department-name"><?php echo htmlspecialchars($depto['nombre_departamento']); ?></span>
                        <span class="data-value"><?php echo $depto['cantidad']; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tendencia de Tickets -->
        <div class="chart-container wide">
            <div class="chart-header">
                <h3>📈 Tendencia de Tickets</h3>
                <small>Evolución en los últimos 30 días</small>
            </div>
            <div class="chart-content">
                <canvas id="chartTendencia" width="800" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Métricas Adicionales -->
    <div class="additional-metrics">
        <div class="metrics-row">
            <div class="metric-card">
                <h4>🚨 Tickets Críticos Pendientes</h4>
                <div class="metric-value critical">
                    <?php echo contar_registros('tickets', 'prioridad = "Crítica" AND estado IN ("Abierto", "En Progreso")'); ?>
                </div>
                <small>Requieren atención inmediata</small>
            </div>
            
            <div class="metric-card">
                <h4>⚠️ Tickets Sin Asignar</h4>
                <div class="metric-value warning">
                    <?php echo contar_registros('tickets', 'tecnico_asignado_id IS NULL AND estado != "Cerrado"'); ?>
                </div>
                <small>Necesitan asignación de técnico</small>
            </div>
            
            <div class="metric-card">
                <h4>👥 Clientes Más Activos</h4>
                <div class="metric-content">
                    <?php
                    $clientes_activos = obtener_registros("
                        SELECT u.nombre_usuario, COUNT(t.id) as tickets
                        FROM usuarios u
                        INNER JOIN tickets t ON u.id = t.usuario_id
                        WHERE u.rol_id = 2 AND DATE(t.fecha_creacion) BETWEEN '$fecha_desde' AND '$fecha_hasta'
                        GROUP BY u.id
                        ORDER BY tickets DESC
                        LIMIT 3
                    ");
                    
                    foreach ($clientes_activos as $cliente): ?>
                        <div class="client-item">
                            <span class="client-name"><?php echo htmlspecialchars($cliente['nombre_usuario']); ?></span>
                            <span class="client-tickets"><?php echo $cliente['tickets']; ?> tickets</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="metric-card">
                <h4>😊 Satisfacción General</h4>
                <div class="metric-value success">
                    <?php
                    $satisfaccion = $stats['total_tickets'] > 0 ? 
                        round((contar_registros('tickets', 'estado = "Resuelto"') / $stats['total_tickets']) * 100) : 0;
                    echo $satisfaccion . '%';
                    ?>
                </div>
                <small>Basado en tasa de resolución</small>
            </div>
        </div>
    </div>
</div>

<!-- Scripts para gráficos -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
// Configuración de colores modernos
const colors = {
    primary: '#667eea',
    secondary: '#764ba2',
    success: '#10b981',
    warning: '#f59e0b',
    error: '#ef4444',
    info: '#3b82f6',
    light: '#f8fafc'
};

// Gráfico de Estados
const ctxEstados = document.getElementById('chartEstados').getContext('2d');
const chartEstados = new Chart(ctxEstados, {
    type: 'doughnut',
    data: {
        labels: [<?php echo "'" . implode("','", array_column($tickets_por_estado, 'estado')) . "'"; ?>],
        datasets: [{
            data: [<?php echo implode(',', array_column($tickets_por_estado, 'cantidad')); ?>],
            backgroundColor: [
                colors.primary,
                colors.warning,
                colors.success,
                '#9ca3af'
            ],
            borderWidth: 3,
            borderColor: '#ffffff',
            hoverBorderWidth: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                borderColor: colors.primary,
                borderWidth: 1,
                cornerRadius: 8
            }
        },
        cutout: '65%'
    }
});

// Gráfico de Prioridades
const ctxPrioridades = document.getElementById('chartPrioridades').getContext('2d');
const chartPrioridades = new Chart(ctxPrioridades, {
    type: 'bar',
    data: {
        labels: [<?php echo "'" . implode("','", array_column($tickets_por_prioridad, 'prioridad')) . "'"; ?>],
        datasets: [{
            data: [<?php echo implode(',', array_column($tickets_por_prioridad, 'cantidad')); ?>],
            backgroundColor: [
                colors.error,
                '#f97316',
                colors.warning,
                colors.success
            ],
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                cornerRadius: 8
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    color: '#6b7280'
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#6b7280'
                }
            }
        }
    }
});

// Gráfico de Departamentos
const ctxDepartamentos = document.getElementById('chartDepartamentos').getContext('2d');
const chartDepartamentos = new Chart(ctxDepartamentos, {
    type: 'bar',
    data: {
        labels: [<?php echo "'" . implode("','", array_column($tickets_por_departamento, 'nombre_departamento')) . "'"; ?>],
        datasets: [{
            data: [<?php echo implode(',', array_column($tickets_por_departamento, 'cantidad')); ?>],
            backgroundColor: colors.info,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                cornerRadius: 8
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    color: '#6b7280'
                }
            },
            y: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#6b7280'
                }
            }
        }
    }
});

// Gráfico de Tendencia
const ctxTendencia = document.getElementById('chartTendencia').getContext('2d');
const chartTendencia = new Chart(ctxTendencia, {
    type: 'line',
    data: {
        labels: [<?php echo "'" . implode("','", array_map(function($item) { return date('d/m', strtotime($item['fecha'])); }, $tickets_por_dia)) . "'"; ?>],
        datasets: [{
            label: 'Tickets Creados',
            data: [<?php echo implode(',', array_column($tickets_por_dia, 'cantidad')); ?>],
            borderColor: colors.primary,
            backgroundColor: colors.primary + '20',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: colors.primary,
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                labels: {
                    color: '#6b7280',
                    usePointStyle: true,
                    padding: 20
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                titleColor: '#ffffff',
                bodyColor: '#ffffff',
                cornerRadius: 8
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    color: '#6b7280'
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#6b7280'
                }
            }
        }
    }
});

// Funciones de período
function setPeriod(period) {
    const today = new Date();
    let desde, hasta;
    
    switch(period) {
        case 'today':
            desde = hasta = today.toISOString().split('T')[0];
            break;
        case 'week':
            const startOfWeek = new Date(today.setDate(today.getDate() - today.getDay()));
            desde = startOfWeek.toISOString().split('T')[0];
            hasta = new Date().toISOString().split('T')[0];
            break;
        case 'month':
            desde = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
            hasta = new Date().toISOString().split('T')[0];
            break;
        case 'quarter':
            const quarter = Math.floor((today.getMonth() + 3) / 3);
            desde = new Date(today.getFullYear(), (quarter - 1) * 3, 1).toISOString().split('T')[0];
            hasta = new Date().toISOString().split('T')[0];
            break;
        case 'year':
            desde = new Date(today.getFullYear(), 0, 1).toISOString().split('T')[0];
            hasta = new Date().toISOString().split('T')[0];
            break;
    }
    
    document.getElementById('desde').value = desde;
    document.getElementById('hasta').value = hasta;
    document.querySelector('.period-form').submit();
}

// Exportar estadísticas
function exportarEstadisticas() {
    const params = new URLSearchParams({
        desde: '<?php echo $fecha_desde; ?>',
        hasta: '<?php echo $fecha_hasta; ?>'
    });
    
    // Crear tabla temporal para exportar
    const data = [
        ['Estadísticas del Sistema - ' + new Date().toLocaleString()],
        [''],
        ['Período:', '<?php echo date('d/m/Y', strtotime($fecha_desde)); ?>', 'a', '<?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>'],
        [''],
        ['Resumen General'],
        ['Total Tickets:', '<?php echo $stats['total_tickets']; ?>'],
        ['Usuarios Activos:', '<?php echo $stats['total_usuarios']; ?>'],
        ['Tasa Resolución:', '<?php echo $porcentaje; ?>%'],
        [''],
        ['Tickets por Estado']
        <?php foreach ($tickets_por_estado as $estado): ?>,
        ['<?php echo $estado['estado']; ?>:', '<?php echo $estado['cantidad']; ?>']
        <?php endforeach; ?>
    ];
    
    // Crear CSV
    const csvContent = data.map(row => row.join(',')).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'estadisticas_' + new Date().toISOString().split('T')[0] + '.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

// Actualizar estadísticas
function actualizarEstadisticas() {
    // Mostrar indicador de carga
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(btn => {
        if (btn.textContent.includes('Actualizar')) {
            btn.innerHTML = '<span class="btn-icon">⏳</span> Actualizando...';
            btn.disabled = true;
        }
    });
    
    setTimeout(() => {
        location.reload();
    }, 1000);
}

// Auto-actualizar cada 5 minutos
setInterval(actualizarEstadisticas, 300000);

// Animaciones de entrada
document.addEventListener('DOMContentLoaded', function() {
    // Animar las tarjetas de estadísticas
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Animar las gráficas
    const chartContainers = document.querySelectorAll('.chart-container');
    chartContainers.forEach((container, index) => {
        container.style.opacity = '0';
        container.style.transform = 'translateY(30px)';
        setTimeout(() => {
            container.style.transition = 'all 0.8s ease';
            container.style.opacity = '1';
            container.style.transform = 'translateY(0)';
        }, 500 + (index * 150));
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>