<?php
require_once "../../includes/auth.php";
require_once "../../config/conexion.php";

// Obtener la tasa BCV actual desde la base de datos
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv = $stmt_tasa->fetchColumn() ?: '0.00';

// Consultar insumos
$stmt = $pdo->query("SELECT * FROM insumos ORDER BY id_insumo DESC");
$insumos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtrar alertas (stock <= punto_reorden)
$alertas = array_filter($insumos, function($i) {
    return $i['stock_actual'] <= $i['punto_reorden'];
});

// Calcular Valor Total del Inventario en Bs.
$valor_total_bs = 0;
foreach ($insumos as $i) {
    $costo = $i['costo_unitario'] ?? $i['costo'] ?? 0;
    $valor_total_bs += ($i['stock_actual'] * $costo * $tasa_bcv);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Inventario de Insumos</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../style.css?v=<?php echo time(); ?>">
</head>
<body class="dashboard-body" style="background-color: #ffffffb7 !important;">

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
              <ul class="sidebar-menu">
            <li class="active">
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
            <li>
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

    <main class="main-content" style="background-color: #ffffff !important;">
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
              <button> <a href="/gya_regalos/index.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Salir</a></button>
            </div>

        </header>

        <section class="page-container" style="background:#ffffff;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div>
                    <h1 style="font-size: 1.8rem; font-weight: 700;">Inventario de Insumos</h1>
                    <p style="color: #6b7280;">Gestión de materiales y mermas</p>
                </div>
                <button onclick="document.getElementById('modalNuevo').style.display='flex'" class="btn-primary-custom">
    <i class="bi bi-plus-lg"></i> Nuevo Insumo
</button>
            </div>

            <!-- Alertas de Inventario -->
<?php if (count($alertas) > 0): ?>
<div class="alert-box">
    <div class="alert-title"><i class="bi bi-exclamation-triangle"></i> Alertas de Inventario</div>
    <div class="alert-subtitle"><?php echo count($alertas); ?> insumo(s) en punto de reorden o stock crítico</div>
    <div class="chips-container">
        <?php foreach ($alertas as $a): ?>
            <span class="chip-danger"><?php echo htmlspecialchars($a['nombre']); ?>: <?php echo $a['stock_actual']; ?> <?php echo htmlspecialchars($a['unidad_medida']); ?></span>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

         <!-- Tabla de Insumos -->
<table class="table-custom">
    <thead>
        <tr>
            <th>Insumo</th>
            <th>Tipo</th>
            <th>Stock Actual</th>
            <th>Costo Promedio</th>
            <th>Valor en Inventario</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($insumos as $i): 
            $costo = $i['costo_unitario'] ?? $i['costo'] ?? 0;
            $valor_item_bs = $i['stock_actual'] * $costo * $tasa_bcv;
            $url_img = !empty($i['url_imagen']) ? $i['url_imagen'] : '';
            $tipo_insumo = !empty($i['tipo']) ? $i['tipo'] : 'Otro';
            $color_insumo = !empty($i['color']) ? $i['color'] : '';
        ?>
        <tr>
            <td>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <?php if ($url_img): ?>
                        <img src="<?php echo htmlspecialchars($url_img); ?>" alt="<?php echo htmlspecialchars($i['nombre']); ?>" style="width: 42px; height: 42px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb;">
                    <?php else: ?>
                        <div style="background: #f3f4f6; padding: 10px; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #6b7280;">
                            <i class="bi bi-box-seam"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <strong style="display: block; color: #111827; line-height: 1.2;"><?php echo htmlspecialchars($i['nombre']); ?></strong>
                        <?php if ($color_insumo): ?>
                            <small style="color: #6b7280; font-size: 0.8rem; text-transform: capitalize;"><?php echo htmlspecialchars($color_insumo); ?></small>
                        <?php endif; ?>
                    </div>
                </div>
            </td>
            <td>
                <span style="background: #f3f4f6; color: #374151; padding: 4px 12px; border-radius: 12px; font-size: 0.85rem; font-weight: 500;">
                    <?php echo htmlspecialchars($tipo_insumo); ?>
                </span>
            </td>
            <td>
                <strong><?php echo $i['stock_actual']; ?></strong> <span style="color: #6b7280;"><?php echo htmlspecialchars($i['unidad_medida']); ?></span>
                <?php if ($i['stock_actual'] <= $i['punto_reorden']): ?>
                    <i class="bi bi-exclamation-triangle-fill" style="color: #dc2626; margin-left: 4px;"></i>
                <?php endif; ?>
            </td>
            <td>Bs. <?php echo number_format($costo * $tasa_bcv, 2); ?></td>
            <td style="color: #16a34a; font-weight: 600;">Bs. <?php echo number_format($valor_item_bs, 2); ?></td>
            <td>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <button onclick="abrirAjustar(<?php echo $i['id_insumo']; ?>, <?php echo $i['stock_actual']; ?>)" class="btn-action">Ajustar</button>
                    <button onclick="abrirMerma(<?php echo $i['id_insumo']; ?>)" class="btn-action btn-merma">Merma</button>
                    <form action="../../procesos/acciones_insumo.php" method="POST" onsubmit="return confirm('¿Eliminar insumo?');" style="display:inline;">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id_insumo" value="<?php echo $i['id_insumo']; ?>">
                        <button type="submit" class="btn-action btn-delete"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Valor Total del Inventario -->
<div class="total-box">
    <div style="font-weight: 600; color: #374151;">Valor Total del Inventario:</div>
    <div class="total-amount">Bs. <?php echo number_format($valor_total_bs, 2); ?></div>
</div>
</section>
</main>
</div>

<!-- Modal Crear Nuevo Insumo (Diseño Figma) -->
<div id="modalNuevo" class="modal">
    <div class="modal-content" style="max-width: 580px;">
        <h3 style="margin-bottom: 4px; font-size: 1.3rem; font-weight: 700;">Crear Nuevo Insumo</h3>
        <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 20px;">Complete las especificaciones del insumo que desea agregar al inventario</p>
        
        <form action="../../procesos/guardar_insumo.php" method="POST">
            
            <!-- Fila 1: Nombre y Tipo -->
            <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="nombre">Nombre del Insumo *</label>
                    <input type="text" id="nombre" name="nombre" class="datos" required placeholder="Ej: Rosa Roja">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="tipo">Tipo de Insumo *</label>
                    <select id="tipo" name="tipo" class="datos" required>
                        <option value="Rosa">🌹 Rosa</option>
                        <option value="Papel Coreano">📄 Papel Coreano</option>
                        <option value="Lazo">🎀 Lazo</option>
                        <option value="Otro" selected>📦 Otro</option>
                    </select>
                </div>
            </div>

            <!-- Fila 2: Color y Unidad de Medida -->
            <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="color">Color</label>
                    <input type="text" id="color" name="color" class="datos" placeholder="Ej: Rojo, Azul, Verde...">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="unidad_medida">Unidad de Medida *</label>
                    <select id="unidad_medida" name="unidad_medida" class="datos" required>
                        <option value="unidad" selected>Unidad</option>
                        <option value="metro">Metro</option>
                        <option value="paquete">Paquete</option>
                        <option value="hoja">Hoja</option>
                        <option value="rollo">Rollo</option>
                    </select>
                </div>
            </div>

            <!-- Fila 3: Stock Inicial, Costo y Punto Reorden -->
            <div style="display: flex; gap: 12px; margin-bottom: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="stock_actual">Stock Inicial *</label>
                    <input type="number" id="stock_actual" name="stock_actual" class="datos" required min="0" value="0">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="costo_unitario">Costo Promedio ($) *</label>
                    <input type="number" step="0.01" id="costo_unitario" name="costo_unitario" class="datos" required min="0" value="0.00">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="punto_reorden">Punto Reorden *</label>
                    <input type="number" id="punto_reorden" name="punto_reorden" class="datos" required min="1" value="5">
                </div>
            </div>

            <!-- Fila 4: URL Imagen -->
            <div class="form-group" style="margin-bottom: 5px;">
                <label for="url_imagen">URL de Imagen (Opcional)</label>
                <input type="url" id="url_imagen" name="url_imagen" class="datos" placeholder="https://ejemplo.com/imagen.jpg">
                <small style="color: #6b7280; font-size: 0.75rem; display: block; margin-top: 4px;">Ingrese la URL de una imagen representativa del insumo</small>
            </div>

            <!-- Botones -->
            <div style="display: flex; gap: 12px; margin-top: 25px;">
                <button type="submit" class="btn-primary-custom" style="flex: 1; padding: 10px;">Guardar Insumo</button>
                <button type="button" onclick="document.getElementById('modalNuevo').style.display='none'" class="btn-action" style="flex: 1; padding: 10px;">Cancelar</button>
            </div>

        </form>
    </div>
</div>
<!-- Modal Ajustar Stock -->
<div id="modalAjustar" class="modal">
    <div class="modal-content">
        <h3 style="margin-bottom: 15px; font-size: 1.2rem; font-weight: 700;">Ajustar Stock</h3>
        <form action="../../procesos/acciones_insumo.php" method="POST">
            <input type="hidden" name="accion" value="ajustar">
            <input type="hidden" name="id_insumo" id="ajustar_id">
            
            <div class="form-group">
                <label for="ajustar_stock">Nuevo Stock Actual:</label>
                <input type="number" name="nuevo_stock" id="ajustar_stock" class="datos" required min="0">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" class="btn-primary-custom" style="flex: 1;">Actualizar</button>
                <button type="button" onclick="document.getElementById('modalAjustar').style.display='none'" class="btn-action" style="flex: 1;">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Registrar Merma -->
<div id="modalMerma" class="modal">
    <div class="modal-content" style="max-width: 420px;">
        <h3 style="margin-bottom: 4px; font-size: 1.2rem; font-weight: 700;">Registrar Merma</h3>
        <p style="color: #6b7280; font-size: 0.85rem; margin-bottom: 18px;">Ingrese la cantidad y razón del descuento</p>
        
        <form action="../../procesos/acciones_insumo.php" method="POST">
            <input type="hidden" name="accion" value="merma">
            <input type="hidden" name="id_insumo" id="merma_id">
            
            <div class="form-group" style="margin-bottom: 12px;">
                <label for="cantidad_merma">Cantidad a Descontar *</label>
                <input type="number" id="cantidad_merma" name="cantidad_merma" class="datos" required min="1" value="1">
            </div>

            <div class="form-group" style="margin-bottom: 18px;">
                <label for="motivo">Motivo / Razón (Opcional)</label>
                <input type="text" id="motivo" name="motivo" class="datos" placeholder="Ej: Material roto, vencido, defectuoso...">
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn-primary-custom" style="background: #ea580c; flex: 1; border:none; padding:10px; border-radius:8px; color:white; font-weight:600; cursor:pointer;">Descontar Merma</button>
                <button type="button" onclick="document.getElementById('modalMerma').style.display='none'" class="btn-action" style="flex: 1; padding:10px;">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirAjustar(id, stock) {
    document.getElementById('ajustar_id').value = id;
    document.getElementById('ajustar_stock').value = stock;
    document.getElementById('modalAjustar').style.display = 'flex';
}
function abrirMerma(id) {
    document.getElementById('merma_id').value = id;
    document.getElementById('modalMerma').style.display = 'flex';
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const idAjustar = urlParams.get('ajustar_id');
    
    if (idAjustar) {
        // Busca el botón de ajustar stock correspondiente a ese ID en la tabla y le da clic
        const btnAjustar = document.querySelector(`.btn-ajustar[data-id="${idAjustar}"]`);
        if (btnAjustar) {
            btnAjustar.click();
        }
    }
});
</script>
</body>
</html>