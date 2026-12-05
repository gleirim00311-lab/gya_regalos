<?php
require_once "../includes/auth.php";
require_once "../config/conexion.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto  = !empty($_POST['producto_id']) ? $_POST['producto_id'] : null;
    $nombre       = trim($_POST['nombre']);
    $categoria    = trim($_POST['categoria']);
    $url_imagen   = trim($_POST['imagen_url']);
    $precio_bs    = floatval($_POST['precio_venta']);
    $es_compuesto = isset($_POST['es_compuesto']) ? 'compuesto' : 'simple';

    try {
        $pdo->beginTransaction();

        if ($id_producto) {
            // Actualizar producto usando precio_venta_bs y url_imagen
            $sql = "UPDATE productos SET nombre = ?, categoria = ?, url_imagen = ?, precio_venta_bs = ?, tipo = ? WHERE id_producto = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $url_imagen, $precio_bs, $es_compuesto, $id_producto]);
        } else {
            // Insertar nuevo producto usando precio_venta_bs y url_imagen
            $sql = "INSERT INTO productos (nombre, categoria, url_imagen, precio_venta_bs, tipo) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $categoria, $url_imagen, $precio_bs, $es_compuesto]);
            $id_producto = $pdo->lastInsertId();
        }

        // Si es producto compuesto, guardar receta
        if ($es_compuesto === 'compuesto' && isset($_POST['insumos_id']) && is_array($_POST['insumos_id'])) {
            // Eliminar receta anterior
            $stmt_del = $pdo->prepare("DELETE FROM recetas WHERE id_producto = ?");
            $stmt_del->execute([$id_producto]);

            // Insertar en la tabla recetas usando la columna cantidad_usada
            $sql_receta = "INSERT INTO recetas (id_producto, id_insumo, cantidad_usada) VALUES (?, ?, ?)";
            $stmt_receta = $pdo->prepare($sql_receta);

            $costo_total = 0;

            foreach ($_POST['insumos_id'] as $index => $id_insumo) {
                $cant = floatval($_POST['insumos_cant'][$index] ?? 1);
                if ($id_insumo && $cant > 0) {
                    $stmt_receta->execute([$id_producto, $id_insumo, $cant]);

                    // Consultar costo unitario del insumo para actualizar costo_produccion_bs
                    $stmt_costo = $pdo->prepare("SELECT costo_unitario FROM insumos WHERE id_insumo = ?");
                    $stmt_costo->execute([$id_insumo]);
                    $insumo_row = $stmt_costo->fetch(PDO::FETCH_ASSOC);
                    if ($insumo_row) {
                        $costo_total += ($insumo_row['costo_unitario'] * $cant);
                    }
                }
            }

            // Actualizar costo_produccion_bs del producto compuesto
            $stmt_costo_prod = $pdo->prepare("UPDATE productos SET costo_produccion_bs = ? WHERE id_producto = ?");
            $stmt_costo_prod->execute([$costo_total, $id_producto]);
        } else {
            // Si es simple, el costo de producción es 0
            $stmt_costo_prod = $pdo->prepare("UPDATE productos SET costo_produccion_bs = 0 WHERE id_producto = ?");
            $stmt_costo_prod->execute([$id_producto]);
        }

        $pdo->commit();
        header("Location: ../vistas/admin/productos_vista.php?msj=guardado");
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Error en la Base de Datos: " . $e->getMessage();
    }
}
?>