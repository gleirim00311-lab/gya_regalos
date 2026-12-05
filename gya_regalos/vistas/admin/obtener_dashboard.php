<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Caracas');

require_once "../../config/conexion.php";
session_start();

try {
    $fecha_hoy = date('Y-m-d');

    // 1. Obtener Tasa BCV
    $stmtTasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
    $stmtTasa->execute();
    $tasa_bcv = floatval($stmtTasa->fetchColumn() ?: 1.00);

    // 2. Ventas de Hoy (Monto total Bs, Monto USD equivalente y Conteo)
    $stmtHoy = $pdo->prepare("
        SELECT 
            COALESCE(SUM(total_bs), 0) AS total_bs, 
            COUNT(id_venta) AS conteo 
        FROM ventas 
        WHERE DATE(fecha_hora) = ?
    ");
    $stmtHoy->execute([$fecha_hoy]);
    $resHoy = $stmtHoy->fetch(PDO::FETCH_ASSOC);
    
    $ventas_hoy_bs = floatval($resHoy['total_bs']);
    $ventas_hoy_usd = $tasa_bcv > 0 ? ($ventas_hoy_bs / $tasa_bcv) : 0;
    $ventas_hoy_cnt = intval($resHoy['conteo']);

    // 3. Total de Ventas Histórico (Monto total Bs y Conteo)
    $stmtTotal = $pdo->query("
        SELECT 
            COALESCE(SUM(total_bs), 0) AS total_bs, 
            COUNT(id_venta) AS conteo 
        FROM ventas
    ");
    $resTotal = $stmtTotal->fetch(PDO::FETCH_ASSOC);
    $total_ventas_bs = floatval($resTotal['total_bs']);
    $total_ventas_cnt = intval($resTotal['conteo']);

    // 4. Top 5 Productos Más Vendidos
    $stmtTop = $pdo->query("
        SELECT 
            p.nombre_producto, 
            SUM(dv.cantidad) AS total_vendido
        FROM detalle_ventas dv
        INNER JOIN productos p ON dv.id_producto = p.id_producto
        GROUP BY dv.id_producto
        ORDER BY total_vendido DESC
        LIMIT 5
    ");
    $top_productos = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

    // 5. Ventas Recientes (Últimas 5 transacciones)
    $stmtRecientes = $pdo->query("
        SELECT 
            id_venta, 
            codigo_factura, 
            nombre_cliente, 
            total_bs, 
            fecha_hora 
        FROM ventas 
        ORDER BY id_venta DESC 
        LIMIT 5
    ");
    $ventas_recientes = $stmtRecientes->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'ventas_hoy' => [
            'conteo' => $ventas_hoy_cnt,
            'total_bs' => $ventas_hoy_bs,
            'total_usd' => $ventas_hoy_usd
        ],
        'total_ventas' => [
            'conteo' => $total_ventas_cnt,
            'total_bs' => $total_ventas_bs
        ],
        'top_productos' => $top_productos,
        'ventas_recientes' => $ventas_recientes
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>