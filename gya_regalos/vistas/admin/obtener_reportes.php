<?php
header('Content-Type: application/json; charset=utf-8');

// Configurar zona horaria local para que el cambio de día ocurra exactamente a medianoche
date_default_timezone_set('America/Caracas');

require_once "../../config/conexion.php";
session_start();

try {
    $fecha_hoy = date('Y-m-d');

    // 1. Total Ventas Histórico
    $stmtTotal = $pdo->query("SELECT COALESCE(SUM(total_bs), 0) AS total_monto, COUNT(id_venta) AS total_count FROM ventas");
    $resTotal = $stmtTotal->fetch(PDO::FETCH_ASSOC);

    // 2. Ventas Hoy (Suma monto total y conteo de transacciones del día actual)
    $stmtHoy = $pdo->prepare("
        SELECT 
            COALESCE(SUM(total_bs), 0) AS total_monto, 
            COUNT(id_venta) AS total_count 
        FROM ventas 
        WHERE DATE(fecha_hora) = ?
    ");
    $stmtHoy->execute([$fecha_hoy]);
    $resHoy = $stmtHoy->fetch(PDO::FETCH_ASSOC);

    // 3. IGTF Recaudado Hoy (Suma del impuesto del 3% pagado en divisas hoy)
    $stmtIgtf = $pdo->prepare("
        SELECT COALESCE(SUM(igtf_bs), 0) AS total_igtf 
        FROM ventas 
        WHERE DATE(fecha_hora) = ?
    ");
    $stmtIgtf->execute([$fecha_hoy]);
    $resIgtf = $stmtIgtf->fetch(PDO::FETCH_ASSOC);

    // Obtener tasa BCV
    $stmtTasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
    $stmtTasa->execute();
    $tasa_bcv = floatval($stmtTasa->fetchColumn() ?: 1.00);

    // Valor Inventario Insumos en Bs.
    $stmtInv = $pdo->query("SELECT COALESCE(SUM(stock_actual * costo_unitario), 0) AS valor_inv_usd, COUNT(id_insumo) AS total_insumos FROM insumos");
    $resInv = $stmtInv->fetch(PDO::FETCH_ASSOC);
    $valor_inv_bs = floatval($resInv['valor_inv_usd']) * $tasa_bcv;

    // Cierre de Caja por Métodos de Pago
    $stmtMetodos = $pdo->prepare("
        SELECT p.metodo, COALESCE(SUM(p.monto_bs), 0) AS total_bs, COALESCE(SUM(p.monto_usd), 0) AS total_usd, COUNT(DISTINCT p.id_venta) as transacciones
        FROM pagos p
        INNER JOIN ventas v ON p.id_venta = v.id_venta
        WHERE DATE(v.fecha_hora) = ?
        GROUP BY p.metodo
    ");
    $stmtMetodos->execute([$fecha_hoy]);
    $metodos = $stmtMetodos->fetchAll(PDO::FETCH_ASSOC);

    // Alertas de Stock Bajo
    $stmtStockBajo = $pdo->query("SELECT nombre, stock_actual, punto_reorden, unidad_medida FROM insumos WHERE stock_actual <= punto_reorden");
    $stockBajo = $stmtStockBajo->fetchAll(PDO::FETCH_ASSOC);

    // Mermas Insumos
    $stmtMermasInsumos = $pdo->query("
        SELECT m.id_merma, m.cantidad, m.costo_unitario_bs, m.motivo, m.fecha_registro, i.nombre AS item_nombre, i.unidad_medida
        FROM mermas m
        JOIN insumos i ON m.id_insumo = i.id_insumo
        ORDER BY m.fecha_registro DESC
    ");
    $mermasInsumos = $stmtMermasInsumos ? $stmtMermasInsumos->fetchAll(PDO::FETCH_ASSOC) : [];

    // Mermas Productos
    $mermasProductos = [];
    try {
        $stmtMermasProductos = $pdo->query("
            SELECT mp.id_merma_producto, mp.cantidad, mp.costo_unitario_bs, mp.motivo, mp.fecha_registro, p.nombre_producto AS item_nombre, 'unidad' AS unidad_medida
            FROM mermas_productos mp
            JOIN productos p ON mp.id_producto = p.id_producto
            ORDER BY mp.fecha_registro DESC
        ");
        if ($stmtMermasProductos) {
            $mermasProductos = $stmtMermasProductos->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $mermasProductos = [];
    }

    $perdida_total_bs = 0;
    $total_incidentes = count($mermasInsumos) + count($mermasProductos);

    foreach ($mermasInsumos as $mi) {
        $perdida_total_bs += (floatval($mi['cantidad']) * floatval($mi['costo_unitario_bs']));
    }
    foreach ($mermasProductos as $mp) {
        $perdida_total_bs += (floatval($mp['cantidad']) * floatval($mp['costo_unitario_bs']));
    }

    $mermasRecientes = array_merge($mermasInsumos, $mermasProductos);
    usort($mermasRecientes, function($a, $b) {
        return strtotime($b['fecha_registro']) - strtotime($a['fecha_registro']);
    });

    // Historial Ventas Día
    $stmtVentasDia = $pdo->prepare("
        SELECT v.id_venta, v.codigo_factura, v.nombre_cliente, v.cedula_cliente, v.total_bs, v.tasa_actual_bcv, v.fecha_hora
        FROM ventas v
        WHERE DATE(v.fecha_hora) = ?
        ORDER BY v.id_venta DESC
    ");
    $stmtVentasDia->execute([$fecha_hoy]);
    $ventasDia = $stmtVentasDia->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'metricas' => [
            'total_ventas_bs' => floatval($resTotal['total_monto']),
            'total_transacciones' => intval($resTotal['total_count']),
            'ventas_hoy_bs' => floatval($resHoy['total_monto']),
            'ventas_hoy_count' => intval($resHoy['total_count']),
            'valor_inventario_bs' => $valor_inv_bs,
            'insumos_activos' => intval($resInv['total_insumos']),
            'igtf_recaudado_bs' => floatval($resIgtf['total_igtf'])
        ],
        'cierre_caja' => $metodos,
        'stock_bajo' => $stockBajo,
        'mermas_totales_bs' => $perdida_total_bs,
        'total_incidentes_mermas' => $total_incidentes,
        'mermas_recientes' => array_slice($mermasRecientes, 0, 5),
        'ventas_dia' => $ventasDia
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>