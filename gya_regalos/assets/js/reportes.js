document.addEventListener('DOMContentLoaded', () => {
    cargarDatosReporte();

    const btnPdf = document.getElementById('btnDescargarPdf');
    if (btnPdf) {
        btnPdf.addEventListener('click', () => {
            const element = document.querySelector('.reports-wrapper');
            html2pdf().set({
                margin: 8,
                filename: 'Reporte_GYA_Regalos.pdf',
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
            }).from(element).save();
        });
    }
});

async function cargarDatosReporte() {
    try {
        const response = await fetch('obtener_reportes.php');
        if (!response.ok) throw new Error(`HTTP Error: ${response.status}`);

        const data = await response.json();
        if (!data.success) return;

        // KPI Metricas
        const m = data.metricas;
        document.getElementById('kpiTotalVentas').textContent = `Bs. ${m.total_ventas_bs.toFixed(2)}`;
        document.getElementById('kpiTotalTransacciones').textContent = `${m.total_transacciones} transacciones`;
        document.getElementById('kpiVentasHoy').textContent = `Bs. ${m.ventas_hoy_bs.toFixed(2)}`;
        document.getElementById('kpiVentasHoyCount').textContent = `${m.ventas_hoy_count} ventas del día`;
        document.getElementById('kpiValorInv').textContent = `Bs. ${m.valor_inventario_bs.toFixed(2)}`;
        document.getElementById('kpiInsumosActivos').textContent = `${m.insumos_activos} insumos activos`;
        document.getElementById('kpiIgtf').textContent = `Bs. ${m.igtf_recaudado_bs.toFixed(2)}`;

        // Cierre de caja desglosado
        let pmBs = 0, pmCnt = 0;
        let usdEfectivo = 0, usdEfCnt = 0;
        let usdTransf = 0, usdTrCnt = 0;

        data.cierre_caja.forEach(c => {
            const metodo = c.metodo.toLowerCase();
            if (metodo.includes('pago') || metodo.includes('movil') || metodo.includes('pago_movil')) {
                pmBs += parseFloat(c.total_bs);
                pmCnt += parseInt(c.transacciones);
            } else if (metodo.includes('efectivo')) {
                usdEfectivo += parseFloat(c.total_usd);
                usdEfCnt += parseInt(c.transacciones);
            } else if (metodo.includes('transferencia') || metodo.includes('zelle')) {
                usdTransf += parseFloat(c.total_usd);
                usdTrCnt += parseInt(c.transacciones);
            }
        });

        document.getElementById('amtPagoMovil').textContent = `Bs. ${pmBs.toFixed(2)}`;
        document.getElementById('cntPagoMovil').textContent = `${pmCnt} transacciones`;
        document.getElementById('amtUsdEfectivo').textContent = `$${usdEfectivo.toFixed(2)}`;
        document.getElementById('cntUsdEfectivo').textContent = `${usdEfCnt} transacciones`;
        document.getElementById('amtUsdTransf').textContent = `$${usdTransf.toFixed(2)}`;
        document.getElementById('cntUsdTransf').textContent = `${usdTrCnt} transacciones`;
        document.getElementById('amtIgtfCaja').textContent = `Bs. ${m.igtf_recaudado_bs.toFixed(2)}`;
        
        document.getElementById('amtTotalDiaBs').textContent = `Bs. ${m.ventas_hoy_bs.toFixed(2)}`;
        document.getElementById('cntTotalDia').textContent = `${m.ventas_hoy_count} ventas`;

        // Stock bajo
        document.getElementById('cntStockBajo').textContent = data.stock_bajo.length;
        const boxStock = document.getElementById('listStockBajo');
        if (data.stock_bajo.length === 0) {
            boxStock.innerHTML = `<span style="color:#16a34a; font-size:0.85rem;">Todos los insumos superan el punto de reorden.</span>`;
        } else {
            boxStock.innerHTML = data.stock_bajo.map(s => `
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; font-size:0.85rem;">
                    <span>${s.nombre}</span>
                    <span class="badge-stock">${Math.floor(s.stock_actual)} unidad</span>
                </div>
            `).join('');
        }

        // Mermas
        document.getElementById('amtPerdidasTotales').textContent = `Bs. ${data.mermas_totales_bs.toFixed(2)}`;
        document.getElementById('cntIncidentesMermas').textContent = `${data.total_incidentes_mermas} incidentes registrados`;

        const boxMermas = document.getElementById('listMermasRecientes');
        if (data.mermas_recientes.length === 0) {
            boxMermas.innerHTML = `<span style="color:#64748b; font-size:0.85rem;">No hay mermas registradas.</span>`;
        } else {
            boxMermas.innerHTML = data.mermas_recientes.map(mr => `
                <div class="mermas-item">
                    <div>
                        <strong style="font-size:0.85rem; color:#1e293b; display:block;">${mr.item_nombre}</strong>
                        <small style="color:#64748b;">${mr.motivo || 'Pérdida/Dañado'}</small>
                    </div>
                    <span style="font-weight:700; color:#dc2626; font-size:0.85rem;">
                        Bs. ${(parseFloat(mr.cantidad) * parseFloat(mr.costo_unitario_bs)).toFixed(2)}
                    </span>
                </div>
            `).join('');
        }

        // Historial Ventas Día
        const containerVentas = document.getElementById('historialVentasContainer');
        if (data.ventas_dia.length === 0) {
            containerVentas.innerHTML = `
                <div style="text-align:center; padding:30px; color:#94a3b8;">
                    <i class="bi bi-receipt-cutoff" style="font-size:2rem; display:block;"></i>
                    No hay ventas registradas hoy
                </div>`;
        } else {
            containerVentas.innerHTML = data.ventas_dia.map(v => `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:8px;">
                    <div>
                        <strong>Factura ${v.codigo_factura}</strong> (#${v.id_venta})<br>
                        <small style="color:#64748b;">Cliente: ${v.nombre_cliente} (${v.cedula_cliente})</small>
                    </div>
                    <div style="text-align:right;">
                        <strong style="color:#2563eb; font-size:1.1rem;">Bs. ${parseFloat(v.total_bs).toFixed(2)}</strong>
                    </div>
                </div>
            `).join('');
        }

    } catch (e) {
        console.error("Error al cargar datos:", e);
    }
}