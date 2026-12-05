<?php
require_once '../config/conexion.php';
require_once '../includes/auth.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST['accion'] ?? '';
    $id = intval($_POST['id_insumo'] ?? 0);

    if ($id > 0) {
        if ($accion === 'eliminar') {
            try {
                // Iniciar transacción para garantizar consistencia
                $pdo->beginTransaction();

                // 1. Eliminar referencias en la tabla recetas (si existen)
                $stmtRecetas = $pdo->prepare("DELETE FROM recetas WHERE id_insumo = :id");
                $stmtRecetas->execute(['id' => $id]);

                // 2. Eliminar registros de mermas vinculados (si existen)
                $stmtMermas = $pdo->prepare("DELETE FROM mermas WHERE id_insumo = :id");
                $stmtMermas->execute(['id' => $id]);

                // 3. Finalmente eliminar el insumo
                $stmt = $pdo->prepare("DELETE FROM insumos WHERE id_insumo = :id");
                $stmt->execute(['id' => $id]);

                // Confirmar cambios
                $pdo->commit();
            } catch (Exception $e) {
                // Si ocurre algún fallo, revertir todo
                $pdo->rollBack();
                die("Error al eliminar el insumo: " . $e->getMessage());
            }
        } 
        elseif ($accion === 'ajustar') {
            $nuevo_stock = intval($_POST['nuevo_stock']);
            $stmt = $pdo->prepare("UPDATE insumos SET stock_actual = :stock WHERE id_insumo = :id");
            $stmt->execute(['stock' => $nuevo_stock, 'id' => $id]);
        } 
        elseif ($accion === 'merma') {
            $cantidad_merma = intval($_POST['cantidad_merma'] ?? 1);
            $motivo = trim($_POST['motivo'] ?? '');
            if (empty($motivo)) {
                $motivo = 'Daño / Pérdida';
            }
            $id_usuario = $_SESSION['id_usuario'] ?? $_SESSION['user_id'] ?? null;

            if ($cantidad_merma > 0) {
                // 1. Obtener el costo unitario del insumo
                $stmtInsumo = $pdo->prepare("SELECT costo_unitario FROM insumos WHERE id_insumo = :id");
                $stmtInsumo->execute(['id' => $id]);
                $insumo = $stmtInsumo->fetch(PDO::FETCH_ASSOC);

                $costo_usd = floatval($insumo['costo_unitario'] ?? 0);

                // 2. Obtener la tasa BCV actual
                $stmtTasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
                $stmtTasa->execute();
                $tasa_bcv = floatval($stmtTasa->fetchColumn() ?: 1.00);

                // Calcular costo en Bolívares
                $costo_unitario_bs = $costo_usd * $tasa_bcv;

                // 3. Descontar el stock actual evitando que sea negativo
                $stmtUpdate = $pdo->prepare("UPDATE insumos SET stock_actual = GREATEST(0, CAST(stock_actual AS SIGNED) - :merma) WHERE id_insumo = :id");
                $stmtUpdate->execute(['merma' => $cantidad_merma, 'id' => $id]);

                // 4. Registrar en la tabla mermas
                $stmtInsert = $pdo->prepare("
                    INSERT INTO mermas (id_insumo, cantidad, costo_unitario_bs, motivo, fecha_registro, id_usuario) 
                    VALUES (:id_insumo, :cantidad, :costo_unitario_bs, :motivo, NOW(), :id_usuario)
                ");
                $stmtInsert->execute([
                    'id_insumo' => $id,
                    'cantidad' => $cantidad_merma,
                    'costo_unitario_bs' => $costo_unitario_bs,
                    'motivo' => $motivo,
                    'id_usuario' => $id_usuario
                ]);
            }
        }
    }
}

header("Location: ../vistas/admin/insumos_vista.php");
exit();
?>