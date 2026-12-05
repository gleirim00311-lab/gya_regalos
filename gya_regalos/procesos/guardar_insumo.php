<?php
require_once '../config/conexion.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Recibir y sanitizar datos obligatorios
    $nombre        = trim($_POST['nombre'] ?? '');
    $tipo          = trim($_POST['tipo'] ?? 'Otro');
    $unidad_medida = trim($_POST['unidad_medida'] ?? 'unidad');
    $stock_actual  = filter_var($_POST['stock_actual'], FILTER_VALIDATE_FLOAT) ?: 0;
    $costo_unitario = filter_var($_POST['costo_unitario'], FILTER_VALIDATE_FLOAT) ?: 0.00;
    $punto_reorden = filter_var($_POST['punto_reorden'], FILTER_VALIDATE_FLOAT) ?: 5;

    // 2. Recibir datos opcionales (si vienen vacíos, asignamos null)
    $color      = !empty(trim($_POST['color'])) ? trim($_POST['color']) : null;
    $url_imagen = !empty(trim($_POST['url_imagen'])) ? trim($_POST['url_imagen']) : null;

    // Validar que el nombre no esté vacío
    if (empty($nombre)) {
        header('Location: ../vistas/admin/insumos_vista.php?status=success');
        exit;
    }

    try {
        // 3. Preparar la consulta SQL de inserción
        $sql = "INSERT INTO insumos (
                    nombre, 
                    tipo, 
                    color, 
                    unidad_medida, 
                    stock_actual, 
                    punto_reorden, 
                    costo_unitario, 
                    url_imagen
                ) VALUES (
                    :nombre, 
                    :tipo, 
                    :color, 
                    :unidad_medida, 
                    :stock_actual, 
                    :punto_reorden, 
                    :costo_unitario, 
                    :url_imagen
                )";

        $stmt = $pdo->prepare($sql);

        // 4. Vincular los parámetros
        $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
        $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
        
        // Asignar NULL correctamente en PDO para opcionales
        if ($color === null) {
            $stmt->bindValue(':color', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':color', $color, PDO::PARAM_STR);
        }

        $stmt->bindParam(':unidad_medida', $unidad_medida, PDO::PARAM_STR);
        $stmt->bindParam(':stock_actual', $stock_actual);
        $stmt->bindParam(':punto_reorden', $punto_reorden);
        $stmt->bindParam(':costo_unitario', $costo_unitario);

        if ($url_imagen === null) {
            $stmt->bindValue(':url_imagen', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':url_imagen', $url_imagen, PDO::PARAM_STR);
        }

        // 5. Ejecutar la inserción y redireccionar
        if ($stmt->execute()) {
            header('Location: ../vistas/admin/insumos_vista.php?status=success');
            exit;
        } else {
            header('Location: ../vistas/admin/insumos_vista.php?error=insert_failed');
            exit;
        }

    } catch (PDOException $e) {
        // Redirección o registro de error
        error_log("Error en guardar_insumo.php: " . $e->getMessage());
        header('Location: ../vistas/admin/insumos_vista.php?error=db_error');
        exit;
    }
} else {
    // Si intentan acceder directamente sin enviar el formulario
    header('Location: ../vistas/admin/insumos_vista.php?');
    exit;
}