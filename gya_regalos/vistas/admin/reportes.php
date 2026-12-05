<?php
session_start();

require_once "../../config/conexion.php";

// Obtener la tasa BCV actual desde la base de datos
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv = $stmt_tasa->fetchColumn() ?: '0.00';

if ($_SESSION['rol'] !== 'admin') {
    header("Location: ../vendedor/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Reportes y Métricas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../style.css?v=<?php echo time(); ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body class="dashboard-body" style="background-color: #f8fafc !important;">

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
            <li>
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
            <li class="active">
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

    <main class="main-content" style="background-color: #f8fafc !important;">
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

        <div class="reports-wrapper">
            <div class="reports-header">
                <div>
                    <h2 style="margin:0;"><i class="bi bi-bar-chart-line-fill"></i> Reportes y Métricas</h2>
                    <p style="margin:4px 0 0 0; color:#64748b;">Panel administrativo integral de GYA Regalos</p>
                </div>
                <button id="btnDescargarPdf" style="background:#6366f1; color:white; border:none; padding:10px 18px; border-radius:8px; cursor:pointer; font-weight:600;">
                    <i class="bi bi-download"></i> Descargar Reporte PDF
                </button>
            </div>

            <!-- Grid Superior (4 Tarjetas KPI) -->
            <div class="metrics-grid-4">
                <div class="kpi-card card-blue">
                    <div class="card-header"><span>Total Ventas</span> <i class="bi bi-credit-card"></i></div>
                    <div class="card-value" id="kpiTotalVentas">Bs. 0.00</div>
                    <div class="card-subtext" id="kpiTotalTransacciones">0 transacciones</div>
                </div>
                <div class="kpi-card card-green">
                    <div class="card-header"><span>Ventas Hoy</span> <i class="bi bi-cart-check"></i></div>
                    <div class="card-value" id="kpiVentasHoy">Bs. 0.00</div>
                    <div class="card-subtext" id="kpiVentasHoyCount">0 ventas del día</div>
                </div>
                <div class="kpi-card card-purple">
                    <div class="card-header"><span>Valor Inventario</span> <i class="bi bi-box"></i></div>
                    <div class="card-value" id="kpiValorInv">Bs. 0.00</div>
                    <div class="card-subtext" id="kpiInsumosActivos">0 insumos activos</div>
                </div>
                <div class="kpi-card card-yellow">
                    <div class="card-header"><span>IGTF Recaudado</span> <i class="bi bi-currency-dollar"></i></div>
                    <div class="card-value" id="kpiIgtf">Bs. 0.00</div>
                    <div class="card-subtext">Impuesto 3% divisas</div>
                </div>
            </div>

            <!-- Grilla Principal Split -->
            <div class="split-dashboard">
                <!-- Izquierda: Cierre de Caja -->
                <div class="section-box">
                    <h3 class="section-title"><i class="bi bi-wallet2"></i> Cierre de Caja - Hoy</h3>
                    <p class="section-desc">Detalle de ingresos por método de pago</p>

                    <div class="payment-methods-stack">
                        <div class="pay-card pay-pago-movil">
                            <div class="pay-info">
                                <span class="pay-title">Pago Móvil (Bs)</span>
                                <span class="pay-sub" id="cntPagoMovil">0 transacciones</span>
                            </div>
                            <span class="pay-amount" id="amtPagoMovil">Bs. 0.00</span>
                        </div>

                        <div class="pay-card pay-usd-efectivo">
                            <div class="pay-info">
                                <span class="pay-title">USD Efectivo</span>
                                <span class="pay-sub" id="cntUsdEfectivo">0 transacciones</span>
                            </div>
                            <span class="pay-amount" id="amtUsdEfectivo">$0.00</span>
                        </div>

                        <div class="pay-card pay-usd-transf">
                            <div class="pay-info">
                                <span class="pay-title">USD Transferencia</span>
                                <span class="pay-sub" id="cntUsdTransf">0 transacciones</span>
                            </div>
                            <span class="pay-amount" id="amtUsdTransf">$0.00</span>
                        </div>

                        <div class="pay-card pay-igtf">
                            <div class="pay-info">
                                <span class="pay-title">IGTF Acumulado</span>
                                <span class="pay-sub">Impuesto 3%</span>
                            </div>
                            <span class="pay-amount" id="amtIgtfCaja">Bs. 0.00</span>
                        </div>

                        <div class="pay-card pay-total-dia">
                            <div class="pay-info">
                                <span class="pay-title">Total del Día</span>
                                <span class="pay-sub" id="cntTotalDia">0 ventas</span>
                            </div>
                            <div style="text-align:right;">
                                <div class="pay-amount" id="amtTotalDiaBs">Bs. 0.00</div>
                                <small id="amtTotalDiaUsd" style="opacity:0.9;">$0.00</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Derecha: Alertas y Mermas -->
                <div class="section-box">
                    <h3 class="section-title"><i class="bi bi-exclamation-triangle"></i> Alertas y Mermas</h3>
                    <p class="section-desc">Stock bajo y pérdidas recientes</p>

                    <!-- Cuadro Stock Bajo -->
                    <div class="alert-box-warning">
                        <strong style="color:#c2410c; display:block; margin-bottom:8px;">
                            <i class="bi bi-exclamation-triangle-fill"></i> Stock Bajo (<span id="cntStockBajo">0</span>)
                        </strong>
                        <div id="listStockBajo"></div>
                    </div>

                    <!-- Cuadro Pérdidas Totales -->
                    <div class="loss-box-danger">
                        <div>
                            <strong style="color:#b91c1c; display:block;">📉 Pérdidas Totales</strong>
                            <small id="cntIncidentesMermas" style="color:#dc2626;">0 incidentes registrados</small>
                        </div>
                        <span id="amtPerdidasTotales" style="font-size:1.4rem; font-weight:700; color:#b91c1c;">Bs. 0.00</span>
                    </div>

                    <!-- Mermas Recientes -->
                    <strong style="font-size:0.9rem; color:#475569;">Mermas Recientes</strong>
                    <div id="listMermasRecientes" style="margin-top:8px;"></div>
                </div>
            </div>

            <!-- Tabla de Historial Ventas Día -->
            <div class="section-box">
                <h3 class="section-title"><i class="bi bi-journal-text"></i> Historial de Ventas del Día</h3>
                <p class="section-desc">Registro completo de todas las transacciones del día con detalles</p>
                <div id="historialVentasContainer"></div>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    cargarReportes();

    function cargarReportes() {
        fetch('obtener_reportes.php')
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    console.error('Error al obtener reportes:', data.message);
                    return;
                }

                const m = data.metricas;
                const tasa = <?php echo floatval($tasa_bcv) ?: 1; ?>;

                // 1. Llenar Tarjetas KPI
                document.getElementById('kpiTotalVentas').textContent = 'Bs. ' + parseFloat(m.total_ventas_bs).toFixed(2);
                document.getElementById('kpiTotalTransacciones').textContent = m.total_transacciones + ' transacciones';

                document.getElementById('kpiVentasHoy').textContent = 'Bs. ' + parseFloat(m.ventas_hoy_bs).toFixed(2);
                document.getElementById('kpiVentasHoyCount').textContent = m.ventas_hoy_count + ' ventas del día';

                document.getElementById('kpiValorInv').textContent = 'Bs. ' + parseFloat(m.valor_inventario_bs).toFixed(2);
                document.getElementById('kpiInsumosActivos').textContent = m.insumos_activos + ' insumos activos';

                document.getElementById('kpiIgtf').textContent = 'Bs. ' + parseFloat(m.igtf_recaudado_bs).toFixed(2);
                document.getElementById('amtIgtfCaja').textContent = 'Bs. ' + parseFloat(m.igtf_recaudado_bs).toFixed(2);

                // 2. Cierre de Caja por Métodos
                let pmBs = 0, pmCnt = 0;
                let usdEf = 0, usdEfCnt = 0;
                let usdTr = 0, usdTrCnt = 0;

                data.cierre_caja.forEach(item => {
                    const met = (item.metodo || '').toLowerCase();
                    if (met.includes('pago_movil') || met.includes('pago móvil') || met.includes('bolivares')) {
                        pmBs += parseFloat(item.total_bs);
                        pmCnt += parseInt(item.transacciones);
                    } else if (met.includes('efectivo') || met.includes('usd_efectivo')) {
                        usdEf += parseFloat(item.total_usd);
                        usdEfCnt += parseInt(item.transacciones);
                    } else if (met.includes('transferencia') || met.includes('zelle') || met.includes('usd_transferencia')) {
                        usdTr += parseFloat(item.total_usd);
                        usdTrCnt += parseInt(item.transacciones);
                    }
                });

                document.getElementById('amtPagoMovil').textContent = 'Bs. ' + pmBs.toFixed(2);
                document.getElementById('cntPagoMovil').textContent = pmCnt + ' transacciones';

                document.getElementById('amtUsdEfectivo').textContent = '$' + usdEf.toFixed(2);
                document.getElementById('cntUsdEfectivo').textContent = usdEfCnt + ' transacciones';

                document.getElementById('amtUsdTransf').textContent = '$' + usdTr.toFixed(2);
                document.getElementById('cntUsdTransf').textContent = usdTrCnt + ' transacciones';

                document.getElementById('amtTotalDiaBs').textContent = 'Bs. ' + parseFloat(m.ventas_hoy_bs).toFixed(2);
                document.getElementById('amtTotalDiaUsd').textContent = '$' + (parseFloat(m.ventas_hoy_bs) / tasa).toFixed(2);
                document.getElementById('cntTotalDia').textContent = m.ventas_hoy_count + ' ventas';

                // 3. Stock Bajo
                document.getElementById('cntStockBajo').textContent = data.stock_bajo.length;
                const containerStock = document.getElementById('listStockBajo');
                if (data.stock_bajo.length === 0) {
                    containerStock.innerHTML = '<p style="color:#16a34a; margin:0; font-size:0.85rem;">✓ No hay insumos en stock crítico.</p>';
                } else {
                    let htmlStock = '<ul style="padding-left:18px; margin:4px 0; font-size:0.85rem; color:#9a3412;">';
                    data.stock_bajo.forEach(item => {
                        htmlStock += `<li><strong>${item.nombre}</strong>: ${item.stock_actual} / Mín: ${item.punto_reorden} (${item.unidad_medida})</li>`;
                    });
                    htmlStock += '</ul>';
                    containerStock.innerHTML = htmlStock;
                }

                // 4. Mermas y Pérdidas
                document.getElementById('amtPerdidasTotales').textContent = 'Bs. ' + parseFloat(data.mermas_totales_bs).toFixed(2);
                document.getElementById('cntIncidentesMermas').textContent = data.total_incidentes_mermas + ' incidentes registrados';

                const containerMermas = document.getElementById('listMermasRecientes');
                if (data.mermas_recientes.length === 0) {
                    containerMermas.innerHTML = '<p style="color:#64748b; font-size:0.85rem;">No hay mermas registradas.</p>';
                } else {
                    let htmlMermas = '<ul style="padding-left:18px; margin:4px 0; font-size:0.85rem; color:#475569;">';
                    data.mermas_recientes.forEach(item => {
                        const subtotalBs = (parseFloat(item.cantidad) * parseFloat(item.costo_unitario_bs)).toFixed(2);
                        htmlMermas += `<li><strong>${item.item_nombre}</strong>: ${item.cantidad} ${item.unidad_medida} - Bs. ${subtotalBs} (${item.motivo})</li>`;
                    });
                    htmlMermas += '</ul>';
                    containerMermas.innerHTML = htmlMermas;
                }

                // 5. Historial de Ventas del Día (Tabla)
                const containerTabla = document.getElementById('historialVentasContainer');
                if (data.ventas_dia.length === 0) {
                    containerTabla.innerHTML = '<p style="color:#64748b; margin-top:10px;">No se han realizado ventas el día de hoy.</p>';
                } else {
                    let htmlTabla = `
                        <table style="width:100%; border-collapse:collapse; margin-top:10px; font-size:0.9rem;">
                            <thead>
                                <tr style="background:#f1f5f9; text-align:left; border-bottom:2px solid #e2e8f0;">
                                    <th style="padding:10px;">Factura</th>
                                    <th style="padding:10px;">Cliente</th>
                                    <th style="padding:10px;">Cédula/RIF</th>
                                    <th style="padding:10px;">Fecha y Hora</th>
                                    <th style="padding:10px; text-align:right;">Total Bs.</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    data.ventas_dia.forEach(v => {
                        htmlTabla += `
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <td style="padding:10px; font-weight:600;">${v.codigo_factura || '#'+v.id_venta}</td>
                                <td style="padding:10px;">${v.nombre_cliente || 'Cliente General'}</td>
                                <td style="padding:10px;">${v.cedula_cliente || 'N/A'}</td>
                                <td style="padding:10px;">${v.fecha_hora}</td>
                                <td style="padding:10px; text-align:right; font-weight:700; color:#16a34a;">Bs. ${parseFloat(v.total_bs).toFixed(2)}</td>
                            </tr>
                        `;
                    });
                    htmlTabla += '</tbody></table>';
                    containerTabla.innerHTML = htmlTabla;
                }
            })
            .catch(err => console.error('Error procesando respuesta JSON:', err));
    }

    // Botón para exportar a PDF con html2pdf
    document.getElementById('btnDescargarPdf').addEventListener('click', function() {
        const elemento = document.querySelector('.reports-wrapper');
        const opciones = {
            margin:       0.5,
            filename:     'Reporte_GYA_Regalos_' + new Date().toISOString().slice(0,10) + '.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };
        html2pdf().set(opciones).from(elemento).save();
    });
});
</script>
</body>
</html>