<?php
header('Content-Type: application/json');
require_once '../config/conexion.php'; 
session_start();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['carrito']) || empty($input['pagos'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos para procesar la venta.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $tasa_bcv   = $input['tasa_bcv'] ?? 1;
    $id_usuario = $_SESSION['id_usuario'] ?? 1;

    // 1. Calcular Subtotal, IVA e IGTF
    $subtotal_bs = 0;
    foreach ($input['carrito'] as $item) {
        $precio = $item['precioBs'] ?? $item['precio_bs'] ?? 0;
        $subtotal_bs += $precio * $item['cantidad'];
    }

    $porcentaje_iva  = 0.00;
    $porcentaje_igtf = 0.03;
    $iva_bs          = $subtotal_bs * $porcentaje_iva;

    // Calcular IGTF sobre pagos en Efectivo USD
    $igtf_bs = 0;
    foreach ($input['pagos'] as $pago) {
        if (isset($pago['metodo']) && $pago['metodo'] === 'Efectivo USD') {
            $igtf_bs += ($pago['monto_bs'] ?? 0) * $porcentaje_igtf;
        }
    }

    $total_bs       = $subtotal_bs + $iva_bs + $igtf_bs;
    $codigo_factura = 'FAC-' . strtoupper(uniqid());

    // 2. Insertar en la tabla `ventas`
    $stmtVenta = $pdo->prepare("
        INSERT INTO ventas (codigo_factura, nombre_cliente, cedula_cliente, subtotal_bs, iva_bs, igtf_bs, total_bs, id_usuario, tasa_actual_bcv, fecha_hora)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmtVenta->execute([
        $codigo_factura,
        $input['cliente']['nombre'] ?? 'Cliente General',
        $input['cliente']['cedula'] ?? 'V-00000000',
        $subtotal_bs,
        $iva_bs,
        $igtf_bs,
        $total_bs,
        $id_usuario,
        $tasa_bcv
    ]);
    
    $id_venta = $pdo->lastInsertId();

    // 3. Insertar en `pagos` y actualizar `movimientos_banco`
    $stmtPago = $pdo->prepare("
        INSERT INTO pagos (id_venta, metodo, monto_bs, monto_usd, referencia)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmtExisteBanco = $pdo->prepare("SELECT id_movimiento FROM movimientos_banco WHERE referencia = ?");
    $stmtMarcaUsado  = $pdo->prepare("UPDATE movimientos_banco SET usado = 1 WHERE referencia = ?");
    $stmtInsertBanco = $pdo->prepare("INSERT INTO movimientos_banco (referencia, monto_bs, usado, fecha_hora) VALUES (?, ?, 1, NOW())");

    foreach ($input['pagos'] as $pago) {
        $ref      = trim($pago['ref'] ?? $pago['referencia'] ?? '');
        $monto_bs = $pago['monto_bs'] ?? 0.00;

        $stmtPago->execute([
            $id_venta,
            $pago['metodo'],
            $monto_bs,
            $pago['monto_usd'] ?? 0.00,
            $ref
        ]);

        if (!empty($ref)) {
            // Verificar si la referencia existía en movimientos_banco
            $stmtExisteBanco->execute([$ref]);
            if ($stmtExisteBanco->fetch()) {
                // Si existía, marcarla como usada (usado = 1)
                $stmtMarcaUsado->execute([$ref]);
            } else {
                // Si es un pago directo, registrarlo directamente como usado
                $stmtInsertBanco->execute([$ref, $monto_bs]);
            }
        }
    }

    // 4. Detalle de venta y Descuento de Insumos
    $stmtDetalle = $pdo->prepare("
        INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario_bs) 
        VALUES (?, ?, ?, ?)
    ");

    $stmtDescontarInsumo = $pdo->prepare("UPDATE insumos SET stock_actual = stock_actual - ? WHERE id_insumo = ?");
    $stmtBuscarReceta    = $pdo->prepare("SELECT id_insumo, cantidad_usada FROM recetas WHERE id_producto = ?");

    foreach ($input['carrito'] as $item) {
        $id_producto = $item['id'] ?? $item['id_producto'];
        $precio_bs   = $item['precioBs'] ?? $item['precio_bs'] ?? 0.00;
        $cantidad    = $item['cantidad'];

        $stmtDetalle->execute([
            $id_venta,
            $id_producto,
            $cantidad,
            $precio_bs
        ]);

        $stmtBuscarReceta->execute([$id_producto]);
        $recetaItems = $stmtBuscarReceta->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($recetaItems)) {
            foreach ($recetaItems as $receta) {
                $cantidad_total_insumo = $receta['cantidad_usada'] * $cantidad;
                $stmtDescontarInsumo->execute([$cantidad_total_insumo, $receta['id_insumo']]);
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        'success'        => true,
        'id_venta'       => $id_venta,
        'codigo_factura' => $codigo_factura
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Error al procesar la venta: ' . $e->getMessage()
    ]);
}