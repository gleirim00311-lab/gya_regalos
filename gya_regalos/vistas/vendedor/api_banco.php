<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

require_once '../../config/conexion.php';

$action = $_GET['action'] ?? '';

if ($action === 'validar_referencia') {
    $referencia = trim($_GET['referencia'] ?? '');

    if (empty($referencia)) {
        echo json_encode([
            'valido' => false,
            'message' => 'Número de referencia no proporcionado.'
        ]);
        exit;
    }

    try {
        // Consulta adaptada a tu tabla: movimientos_banco
        $stmt = $pdo->prepare("SELECT id_movimiento, referencia, monto_bs, usado FROM movimientos_banco WHERE referencia = :ref LIMIT 1");
        $stmt->execute([':ref' => $referencia]);
        $movimiento = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($movimiento) {
            // Evaluamos la columna 'usado' (1 = usado, 0 = disponible)
            if ((int)$movimiento['usado'] === 1) {
                echo json_encode([
                    'valido' => false,
                    'message' => 'Esta referencia ya fue procesada anteriormente.'
                ]);
            } else {
                echo json_encode([
                    'valido' => true,
                    'message' => 'Pago verificado exitosamente con el banco.',
                    'monto_bs' => floatval($movimiento['monto_bs'])
                ]);
            }
        } else {
            echo json_encode([
                'valido' => false,
                'message' => 'Referencia no encontrada en la cuenta bancaria.'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'valido' => false,
            'message' => 'Error en la base de datos: ' . $e->getMessage()
        ]);
    }
    exit;
}

if ($action === 'obtener_ultimos') {
    try {
        // Consulta los últimos pagos registrados en la tabla 'pagos' que tengan una referencia asignada
        $stmt = $pdo->query("
            SELECT p.referencia, p.monto_bs, v.fecha_hora 
            FROM pagos p
            INNER JOIN ventas v ON p.id_venta = v.id_venta
            WHERE p.referencia IS NOT NULL AND p.referencia != ''
            ORDER BY p.id_pago DESC 
            LIMIT 5
        ");
        $movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data'    => $movimientos
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'data'    => []
        ]);
    }
    exit;
}
echo json_encode([
    'valido' => false,
    'message' => 'Acción no válida.'
]);