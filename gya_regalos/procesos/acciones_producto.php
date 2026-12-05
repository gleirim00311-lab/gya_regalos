<?php
require_once "../includes/auth.php";
require_once "../config/conexion.php";

header('Content-Type: application/json');

$accion = $_GET['accion'] ?? '';
$id = intval($_GET['id'] ?? 0);

if ($accion === 'obtener_detalle' && $id > 0) {
    try {
        // Consultar el producto con los nombres exactos de tu BD
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($producto) {
            // Mapear nombres para que coincidan con la vista
            $producto['precio_venta'] = $producto['precio_venta_bs'];
            $producto['costo'] = $producto['costo_produccion_bs'];
            $producto['imagen_url'] = $producto['url_imagen'];

            // Si es compuesto, consultar sus insumos
            $receta = [];
            if ($producto['tipo'] === 'compuesto') {
                $sql_receta = "SELECT r.id_insumo, r.cantidad, i.nombre, i.costo_unitario 
                               FROM recetas r 
                               JOIN insumos i ON r.id_insumo = i.id_insumo 
                               WHERE r.id_producto = ?";
                $stmt_rec = $pdo->prepare($sql_receta);
                $stmt_rec->execute([$id]);
                $receta = $stmt_rec->fetchAll(PDO::FETCH_ASSOC);
            }
            $producto['receta'] = $receta;

            echo json_encode(['success' => true, 'data' => $producto]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

if ($accion === 'eliminar' && $id > 0) {
    try {
        $pdo->beginTransaction();

        // Eliminar recetas asociadas primero
        $stmt_rec = $pdo->prepare("DELETE FROM recetas WHERE id_producto = ?");
        $stmt_rec->execute([$id]);

        // Eliminar producto
        $stmt_prod = $pdo->prepare("DELETE FROM productos WHERE id_producto = ?");
        $stmt_prod->execute([$id]);

        $pdo->commit();
        header("Location: ../vistas/admin/productos_vista.php?status=deleted");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Error al eliminar: " . $e->getMessage());
    }
}