<?php
require_once "../../includes/auth.php";
require_once "../../config/conexion.php";

date_default_timezone_set('America/Caracas');

if ($_SESSION['rol'] !== 'admin') {
    header("Location: ../vendedor/dashboard.php");
    exit();
}

// 1. Obtener la tasa BCV actual
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv_num = floatval($stmt_tasa->fetchColumn() ?: 1.00);
$tasa_bcv = number_format($tasa_bcv_num, 2, '.', '');

// 2. Alertas de inventario (insumos <= punto_reorden)
$sql_alertas = "SELECT id_insumo, nombre, stock_actual, punto_reorden, unidad_medida 
                FROM insumos 
                WHERE stock_actual <= punto_reorden 
                ORDER BY stock_actual ASC";
$stmt_alertas = $pdo->prepare($sql_alertas);
$stmt_alertas->execute();
$insumos_alerta = $stmt_alertas->fetchAll(PDO::FETCH_ASSOC);
$total_alertas = count($insumos_alerta);

// 3. Totales de Insumos y Productos
$total_insumos = $pdo->query("SELECT COUNT(*) FROM insumos")->fetchColumn() ?: 0;
$total_productos = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn() ?: 0;

// 4. Ventas de Hoy
$fecha_hoy = date('Y-m-d');
$stmt_hoy = $pdo->prepare("
    SELECT COALESCE(SUM(total_bs), 0) AS total_bs, COUNT(id_venta) AS conteo 
    FROM ventas 
    WHERE DATE(fecha_hora) = ?
");
$stmt_hoy->execute([$fecha_hoy]);
$res_hoy = $stmt_hoy->fetch(PDO::FETCH_ASSOC);

$ventas_hoy_cnt = intval($res_hoy['conteo']);
$ventas_hoy_bs = floatval($res_hoy['total_bs']);
$ventas_hoy_usd = $tasa_bcv_num > 0 ? ($ventas_hoy_bs / $tasa_bcv_num) : 0;

// 5. Total Histórico de Ventas
$stmt_total = $pdo->query("
    SELECT COALESCE(SUM(total_bs), 0) AS total_bs, COUNT(id_venta) AS conteo 
    FROM ventas
");
$res_total = $stmt_total->fetch(PDO::FETCH_ASSOC);
$total_ventas_cnt = intval($res_total['conteo']);
$total_ventas_bs = floatval($res_total['total_bs']);

// 6. Top 5 Productos Más Vendidos (Corregido con p.nombre)
$stmt_top = $pdo->query("
    SELECT p.nombre AS nombre_producto, SUM(dv.cantidad) AS total_vendido
    FROM detalle_ventas dv
    INNER JOIN productos p ON dv.id_producto = p.id_producto
    GROUP BY dv.id_producto, p.nombre
    ORDER BY total_vendido DESC
    LIMIT 5
");
$top_productos = $stmt_top->fetchAll(PDO::FETCH_ASSOC);

// 7. Ventas Recientes (Últimas 5)
$stmt_recientes = $pdo->query("
    SELECT id_venta, codigo_factura, nombre_cliente, total_bs, fecha_hora 
    FROM ventas 
    ORDER BY id_venta DESC 
    LIMIT 5
");
$ventas_recientes = $stmt_recientes->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../style.css?v=<?php echo time(); ?>">
</head>
<body class="dashboard-body" style="background-color: #ffffffb7 !important;">

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="brand">
            <img src="../../logo.png" alt="Logo GYA Regalos">
            <div class="brand-text">
                <h2>GYA Regalos</h2>
                <p>Control de Ventas e Inventario</p>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li class="active">
                <a href="dashboard.php"><i class="bi bi-grid-fill"></i> Dashboard / Resumen</a>
            </li>
            <li>
                <a href="insumos_vista.php"><i class="bi bi-box-seam"></i> Inventario de Insumos</a>
            </li>
            <li>
                <a href="productos_vista.php"><i class="bi bi-box"></i> Catálogo de Productos</a>
            </li>
            <li>
                <a href="pos.php"><i class="bi bi-cart"></i> Punto de Venta / Facturación</a>
            </li>
            <li>
                <a href="reportes.php"><i class="bi bi-bar-chart-line"></i> Reportes</a>
            </li>
            <li>
                <a href="usuarios.php"><i class="bi bi-person"></i> Usuarios</a>
            </li>
            <li>
                <a href="tasa_bcv.php"><i class="bi bi-gear"></i> Tasa BCV</a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            &copy; 2026 GYA Regalos • <br> Todos los derechos reservados
        </div>
    </aside>

    <main class="main-content" style="background-color: #ffffff !important;">
        <header class="top-header">
            <div class="header-status">
                <div class="bcv-box">
                    <span>Tasa BCV</span>
                    <strong>Bs. <?php echo htmlspecialchars($tasa_bcv); ?></strong>
                </div>
            </div>
            <div class="header-user">
                <div class="user-badge">
                    <i class="bi bi-person"></i>
                    <div>
                        <strong><?php echo $_SESSION['username'] ?? 'admin'; ?></strong><br>
                        <small style="color:#6b7280;">Admin</small>
                    </div>
                </div>
                <button><a href="/gya_regalos/index.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Salir</a></button>
            </div>
        </header>

        <section class="page-container">
            <div class="page-title">
                <h1>Dashboard / Resumen</h1>
                <p>Visión general del estado del negocio</p>
            </div>

            <!-- Métricas KPI -->
            <div class="kpi-grid">
                <div class="kpi-card blue">
                    <div class="kpi-header">
                        <span>Ventas de Hoy</span>
                        <i class="bi bi-graph-up-arrow text-primary"></i>
                    </div>
                    <div class="kpi-value"><?php echo $ventas_hoy_cnt; ?></div>
                    <div class="kpi-subtext">Bs. <?php echo number_format($ventas_hoy_bs, 2); ?> • $<?php echo number_format($ventas_hoy_usd, 2); ?></div>
                </div>

                <div class="kpi-card pink">
                    <div class="kpi-header">
                        <span>Total de Ventas</span>
                        <i class="bi bi-currency-dollar text-danger"></i>
                    </div>
                    <div class="kpi-value"><?php echo $total_ventas_cnt; ?></div>
                    <div class="kpi-subtext">Bs. <?php echo number_format($total_ventas_bs, 2); ?></div>
                </div>

                <div class="kpi-card orange">
                    <div class="kpi-header">
                        <span>Alertas de Inventario</span>
                        <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                    </div>
                    <div class="kpi-value orange" style="color: #d97706;"><?php echo $total_alertas; ?></div>
                    <div class="kpi-subtext">Insumos en punto de reorden</div>
                </div>

                <div class="kpi-card green">
                    <div class="kpi-header">
                        <span>Productos Activos</span>
                        <i class="bi bi-box-seam-fill text-success"></i>
                    </div>
                    <div class="kpi-value"><?php echo $total_productos; ?></div>
                    <div class="kpi-subtext"><?php echo $total_insumos; ?> insumos registrados</div>
                </div>
            </div>

            <!-- Alertas de Inventario -->
            <div class="alert-section">
                <div class="alert-section-header">
                    <i class="bi bi-exclamation-triangle-fill"></i> Alertas de Inventario
                </div>
                <p style="margin:0 0 15px 0; font-size: 0.85rem; color:#92400e;">Los siguientes insumos han llegado al punto de reorden</p>

                <?php if (count($insumos_alerta) > 0): ?>
                    <?php foreach ($insumos_alerta as $insumo): ?>
                        <div class="alert-item">
                            <div>
                                <p class="alert-title" style="margin:0; font-weight: bold; font-size: 1rem; color: #1f2937;">
                                    <?php echo htmlspecialchars($insumo['nombre']); ?>
                                </p>
                                <p class="alert-subtitle" style="margin:2px 0 0 0; font-size: 0.85rem; color: #6b7280;">
                                    Stock actual: <strong><?php echo floatval($insumo['stock_actual']); ?> <?php echo htmlspecialchars($insumo['unidad_medida']); ?></strong> • 
                                    Punto de reorden: <strong><?php echo floatval($insumo['punto_reorden']); ?> <?php echo htmlspecialchars($insumo['unidad_medida']); ?></strong>
                                </p>
                            </div>
                            <a href="insumos_vista.php?ajustar_id=<?php echo $insumo['id_insumo']; ?>" class="btn-reorden" style="text-decoration: none; display: inline-block; text-align: center;">
                                ¡Reordenar!
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="font-size: 0.9rem; color: #059669; margin: 10px 0;">No hay insumos en punto de reorden en este momento.</p>
                <?php endif; ?>
            </div>

            <!-- Tablas de Estadísticas -->
            <div class="bottom-grid">
                <!-- Top 5 Productos -->
                <div class="dashboard-card">
                    <h3 style="font-size:1rem; margin:0 0 5px 0;"><i class="bi bi-trophy text-warning"></i> Top 5 Productos Más Vendidos</h3>
                    <p style="font-size:0.8rem; color:#6b7280; margin:0 0 15px 0;">Ranking de productos por unidades vendidas</p>
                    
                    <?php if (count($top_productos) > 0): ?>
                        <ul style="list-style:none; padding:0; margin:10px 0;">
                            <?php foreach ($top_productos as $index => $item): ?>
                                <li style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; border-bottom:1px solid #f1f5f9;">
                                    <span><strong>#<?php echo $index + 1; ?></strong> <?php echo htmlspecialchars($item['nombre_producto']); ?></span>
                                    <span style="background:#e0e7ff; color:#4338ca; padding:2px 8px; border-radius:12px; font-weight:600; font-size:0.85rem;">
                                        <?php echo floatval($item['total_vendido']); ?> unids.
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="card-empty-state">
                            <i class="bi bi-trophy"></i>
                            <p style="margin:0; font-weight:600;">No hay datos de ventas</p>
                            <small>Realiza algunas ventas para ver las estadísticas</small>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Ventas Recientes -->
                <div class="dashboard-card">
                    <h3 style="font-size:1rem; margin:0 0 5px 0;">Ventas Recientes</h3>
                    <p style="font-size:0.8rem; color:#6b7280; margin:0 0 15px 0;">Últimas transacciones registradas</p>
                    
                    <?php if (count($ventas_recientes) > 0): ?>
                        <ul style="list-style:none; padding:0; margin:10px 0;">
                            <?php foreach ($ventas_recientes as $v): ?>
                                <li style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; border-bottom:1px solid #f1f5f9;">
                                    <div>
                                        <strong style="color:#1e293b;"><?php echo htmlspecialchars($v['codigo_factura'] ?: '#'.$v['id_venta']); ?></strong><br>
                                        <small style="color:#64748b;"><?php echo htmlspecialchars($v['nombre_cliente'] ?: 'Cliente General'); ?> • <?php echo $v['fecha_hora']; ?></small>
                                    </div>
                                    <span style="font-weight:700; color:#16a34a;">Bs. <?php echo number_format($v['total_bs'], 2); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="card-empty-state">
                            <i class="bi bi-currency-dollar"></i>
                            <p style="margin:0; font-weight:600;">No hay ventas registradas</p>
                            <small>Las ventas aparecerán aquí una vez que se registren</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </section>
    </main>
</div>

</body>
</html>