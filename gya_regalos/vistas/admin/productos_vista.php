<?php
require_once "../../includes/auth.php";
require_once "../../config/conexion.php";

// Obtener la tasa BCV actual desde la base de datos
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv = $stmt_tasa->fetchColumn() ?: '0.00';

// 1. Consultar Insumos
$insumos_db = [];
try {
    $stmt_ins = $pdo->query("SELECT id_insumo, nombre, costo_unitario, unidad_medida FROM insumos ORDER BY nombre ASC");
    $insumos_db = $stmt_ins->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $insumos_db = [];
}

// 2. Consultar Productos Simples
$productos_simples = [];
try {
    $stmt_sim = $pdo->query("SELECT * FROM productos WHERE tipo = 'simple' ORDER BY id_producto DESC");
    $productos_simples = $stmt_sim->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $productos_simples = [];
}

// 3. Consultar Productos Compuestos (usando r.cantidad_usada y p.precio_venta_bs)
$productos_compuestos = [];
try {
    $sql_comp = "SELECT p.*, COALESCE(SUM(r.cantidad_usada * i.costo_unitario), 0) AS costo 
                 FROM productos p 
                 LEFT JOIN recetas r ON p.id_producto = r.id_producto 
                 LEFT JOIN insumos i ON r.id_insumo = i.id_insumo 
                 WHERE p.tipo = 'compuesto' 
                 GROUP BY p.id_producto 
                 ORDER BY p.id_producto DESC";
    $stmt_com = $pdo->query($sql_comp);
    $productos_compuestos = $stmt_com->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $productos_compuestos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <style>
        .modal { z-index: 1060 !important; }
        .modal-backdrop { z-index: 1050 !important; }
        .cursor-grab { cursor: grab; }
    </style>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Catálogo de Productos</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
                <button><a href="/gya_regalos/index.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Salir</a></button>
            </div>
        </header>

        <div class="container-fluid px-4 py-3">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Catálogo de Productos</h2>
                    <p class="text-muted mb-0">Gestión de productos simples y compuestos</p>
                </div>
                <button type="button" class="btn btn-primary-gradient px-4 py-2 rounded-3 shadow-sm" onclick="prepararModalCrear()">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
                </button>
            </div>

            <div class="row g-4">
                <!-- PRODUCTOS SIMPLES -->
                <div class="col-lg-7">
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-pill fw-semibold me-2">Simple</span>
                        <h4 class="fw-bold mb-0 text-dark">Productos Simples (<?php echo count($productos_simples); ?>)</h4>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($productos_simples)): ?>
                            <div class="p-4 text-center text-muted border rounded-4 bg-light">
                                <i class="bi bi-box fs-2 text-secondary d-block mb-2"></i>
                                No hay productos simples registrados.
                            </div>
                        <?php else: ?>
                            <?php foreach ($productos_simples as $prod): ?>
                                <div class="card card-producto border-0 shadow-sm rounded-4 p-3">
                                    <div class="row align-items-center">
                                        <div class="col-3 col-md-2">
                                            <img src="<?php echo !empty($prod['url_imagen']) ? htmlspecialchars($prod['url_imagen']) : 'https://via.placeholder.com/150'; ?>" class="img-fluid rounded-3 object-fit-cover item-img" alt="Producto">
                                        </div>
                                        <div class="col-5 col-md-6">
                                            <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($prod['nombre']); ?></h5>
                                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($prod['categoria'] ?? 'General'); ?></p>
                                            <span class="text-secondary small">Precio de venta</span>
                                        </div>
                                        <div class="col-4 col-md-4 text-end">
                                            <span class="fw-bold fs-5 text-dark d-block mb-2">Bs. <?php echo number_format($prod['precio_venta_bs'] ?? 0, 2); ?></span>
                                            <div class="d-flex justify-content-end gap-1">
                                                <button type="button" class="btn btn-sm btn-gradient-action text-white px-3" onclick="cargarProductoEditar(<?php echo $prod['id_producto']; ?>)">
                                                    <i class="bi bi-pencil-square me-1"></i> Editar
                                                </button>
                                                <a href="../../procesos/acciones_producto.php?accion=eliminar&id=<?php echo $prod['id_producto']; ?>" 
                                                   class="btn btn-sm btn-outline-danger border-0" 
                                                   onclick="return confirm('¿Estás seguro de eliminar este producto?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- PRODUCTOS COMPUESTOS -->
                <div class="col-lg-5">
                    <div class="d-flex align-items-center mb-3">
                        <span class="badge badge-compuesto px-3 py-2 rounded-pill fw-semibold me-2">Compuesto</span>
                        <h4 class="fw-bold mb-0 text-dark">Productos Compuestos (<?php echo count($productos_compuestos); ?>)</h4>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($productos_compuestos)): ?>
                            <div class="p-4 text-center text-muted border rounded-4 bg-light">
                                <i class="bi bi-boxes fs-2 text-secondary d-block mb-2"></i>
                                No hay productos compuestos registrados.
                            </div>
                        <?php else: ?>
                            <?php foreach ($productos_compuestos as $prod_c): ?>
                                <?php $precio_comp = $prod_c['precio_venta_bs'] ?? 0; ?>
                                <div class="card card-producto border-0 shadow-sm rounded-4 p-3">
                                    <div class="row g-3">
                                        <div class="col-4">
                                            <img src="<?php echo !empty($prod_c['url_imagen']) ? htmlspecialchars($prod_c['url_imagen']) : 'https://via.placeholder.com/150'; ?>" class="img-fluid rounded-3 object-fit-cover item-img-compuesto" alt="Producto Compuesto">
                                        </div>
                                        <div class="col-8">
                                            <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($prod_c['nombre']); ?></h5>
                                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($prod_c['categoria'] ?? 'General'); ?></p>
                                            
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="text-secondary">Precio:</span>
                                                <span class="fw-bold text-dark">Bs. <?php echo number_format($precio_comp, 2); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="text-secondary">Costo:</span>
                                                <span class="fw-bold text-danger">Bs. <?php echo number_format($prod_c['costo'], 2); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between small">
                                                <span class="text-secondary">Margen:</span>
                                                <span class="fw-bold text-success">Bs. <?php echo number_format(($precio_comp - $prod_c['costo']), 2); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end gap-1 mt-2">
                                        <button type="button" class="btn btn-sm btn-gradient-action text-white px-3" onclick="cargarProductoEditar(<?php echo $prod_c['id_producto']; ?>)">
                                            <i class="bi bi-pencil-square me-1"></i> Editar
                                        </button>
                                        <a href="../../procesos/acciones_producto.php?accion=eliminar&id=<?php echo $prod_c['id_producto']; ?>" 
                                           class="btn btn-sm btn-outline-danger border-0" 
                                           onclick="return confirm('¿Estás seguro de eliminar este producto?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- MODAL PRODUCTO -->
<div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <div>
                    <h4 class="fw-bold text-dark mb-0" id="modalTitulo">Nuevo Producto</h4>
                    <p class="text-muted small mb-0" id="modalSubtitulo">Crea un nuevo producto en el catálogo</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 modal-body-scroll">
                <form id="formProducto" action="../../procesos/guardar_producto.php" method="POST">
                    <input type="hidden" id="producto_id" name="producto_id" value="">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-secondary small">Nombre del Producto</label>
                            <input type="text" class="form-control form-control-custom" id="nombre_producto" name="nombre" placeholder="Ej: Taza Personalizada" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-secondary small">Categoría</label>
                            <input type="text" class="form-control form-control-custom" id="categoria_producto" name="categoria" placeholder="Ej: Regalos">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary small">URL de Imagen</label>
                        <input type="url" class="form-control form-control-custom" id="url_imagen" name="imagen_url" placeholder="https://...">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-secondary small">Precio de Venta (Bs)</label>
                        <input type="number" step="0.01" class="form-control form-control-custom" id="precio_venta" name="precio_venta" value="0.00" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-switch-container mb-3">
                        <div>
                            <span class="fw-bold d-block text-dark mb-0">Tipo de Producto</span>
                            <span class="text-muted small" id="lblTipoProducto">Producto simple (sin receta)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small fw-semibold text-secondary">Simple</span>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input switch-lg" type="checkbox" role="switch" id="switchTipoProducto" name="es_compuesto">
                            </div>
                            <span class="small fw-semibold text-secondary">Compuesto</span>
                        </div>
                    </div>

                    <div id="seccionReceta" class="p-3 border rounded-4 bg-receta-box mb-3" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Editor de Recetas</h6>
                                <span class="text-muted extra-small">Añade insumos para calcular la receta</span>
                            </div>
                            <div>
                                <span class="text-muted small">Costo de Producción:</span>
                                <span class="fw-bold text-primary fs-5 ms-1" id="costoTotalReceta">Bs. 0.00</span>
                            </div>
                        </div>

                        <div id="contenedorInsumosReceta" class="mb-3">
                            <div class="text-center py-4 text-muted small border border-dashed rounded-3 bg-white" id="emptyRecetaMsg">
                                No hay insumos en la receta. Agrega uno abajo.
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-8 col-md-9">
                                <select class="form-select form-control-custom bg-white" id="selectInsumo">
                                    <option value="" data-costo="0" selected>Selecciona un insumo...</option>
                                    <?php if (!empty($insumos_db)): ?>
                                        <?php foreach ($insumos_db as $ins): ?>
                                            <option value="<?php echo $ins['id_insumo']; ?>" data-nombre="<?php echo htmlspecialchars($ins['nombre']); ?>" data-costo="<?php echo $ins['costo_unitario']; ?>">
                                                <?php echo htmlspecialchars($ins['nombre']); ?> (Bs. <?php echo number_format($ins['costo_unitario'], 2); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-4 col-md-3">
                                <button type="button" class="btn btn-primary-gradient text-white w-100 fw-semibold" onclick="agregarInsumoReceta()">
                                    <i class="bi bi-plus-lg me-1"></i> Agregar
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer border-0 pb-4 px-4 pt-0">
                <button type="button" class="btn btn-light px-4 rounded-pill text-secondary fw-semibold" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="formProducto" class="btn btn-primary-gradient text-white px-4 rounded-pill fw-semibold shadow-sm">
                    Guardar Producto
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let bsModal = null;

document.addEventListener('DOMContentLoaded', function() {
    bsModal = new bootstrap.Modal(document.getElementById('modalProducto'));

    const switchTipo = document.getElementById('switchTipoProducto');
    const seccionReceta = document.getElementById('seccionReceta');
    const lblTipo = document.getElementById('lblTipoProducto');

    if(switchTipo) {
        switchTipo.addEventListener('change', function() {
            if(this.checked) {
                seccionReceta.style.display = 'block';
                lblTipo.textContent = 'Producto compuesto (con receta)';
            } else {
                seccionReceta.style.display = 'none';
                lblTipo.textContent = 'Producto simple (sin receta)';
            }
        });
    }
});

function prepararModalCrear() {
    document.getElementById('modalTitulo').textContent = 'Nuevo Producto';
    document.getElementById('modalSubtitulo').textContent = 'Crea un nuevo producto en el catálogo';
    document.getElementById('formProducto').reset();
    document.getElementById('producto_id').value = '';
    
    const switchTipo = document.getElementById('switchTipoProducto');
    switchTipo.checked = false;
    switchTipo.dispatchEvent(new Event('change'));

    document.getElementById('contenedorInsumosReceta').innerHTML = `
        <div class="text-center py-4 text-muted small border border-dashed rounded-3 bg-white" id="emptyRecetaMsg">
            No hay insumos en la receta. Agrega uno abajo.
        </div>`;
    recalcularCostoReceta();

    if(bsModal) bsModal.show();
}

function cargarProductoEditar(id) {
    prepararModalCrear();
    
    document.getElementById('modalTitulo').textContent = 'Editar Producto';
    document.getElementById('modalSubtitulo').textContent = 'Modifica los datos del producto';

    fetch(`../../procesos/acciones_producto.php?accion=obtener_detalle&id=${id}`)
        .then(response => response.json())
        .then(res => {
            if (res.success) {
                const prod = res.data;
                
                document.getElementById('producto_id').value = prod.id_producto;
                document.getElementById('nombre_producto').value = prod.nombre;
                document.getElementById('categoria_producto').value = prod.categoria || '';
                document.getElementById('url_imagen').value = prod.url_imagen || '';
                document.getElementById('precio_venta').value = prod.precio_venta_bs || 0;

                const switchTipo = document.getElementById('switchTipoProducto');
                
                if (prod.tipo === 'compuesto') {
                    switchTipo.checked = true;
                    switchTipo.dispatchEvent(new Event('change'));

                    if (prod.receta && prod.receta.length > 0) {
                        const container = document.getElementById('contenedorInsumosReceta');
                        container.innerHTML = '';

                        prod.receta.forEach(item => {
                            const costo = parseFloat(item.costo_unitario) || 0;
                            const cantidad = item.cantidad_usada || 1;
                            const itemHtml = `
                                <div class="bg-white p-3 rounded-3 shadow-sm mb-2 d-flex justify-content-between align-items-center insumo-receta-row" id="insumo_item_${item.id_insumo}" data-costo="${costo}" data-nombre="${item.nombre}">
                                    <div>
                                        <i class="bi bi-grip-vertical text-muted me-2 cursor-grab"></i>
                                        <span class="fw-bold text-dark">${item.nombre}</span>
                                        <span class="text-muted small d-block ms-4">Costo unitario: Bs. ${costo.toFixed(2)}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="hidden" name="insumos_id[]" value="${item.id_insumo}">
                                        <input type="number" name="insumos_cant[]" min="1" class="form-control form-control-sm text-center bg-light border-0 fw-bold input-cantidad-receta" value="${cantidad}" style="width: 65px;" onchange="recalcularCostoReceta()" onkeyup="recalcularCostoReceta()">
                                        <button type="button" class="btn btn-sm text-danger border-0 p-1" onclick="eliminarInsumoReceta('${item.id_insumo}')"><i class="bi bi-trash fs-6"></i></button>
                                    </div>
                                </div>
                            `;
                            container.insertAdjacentHTML('beforeend', itemHtml);
                        });
                        recalcularCostoReceta();
                    }
                } else {
                    switchTipo.checked = false;
                    switchTipo.dispatchEvent(new Event('change'));
                }

                if(bsModal) bsModal.show();
            } else {
                alert('No se pudo obtener la información del producto');
            }
        })
        .catch(err => {
            console.error('Error al obtener producto:', err);
            alert('Error al conectar con el servidor');
        });
}

function agregarInsumoReceta() {
    const select = document.getElementById('selectInsumo');
    const selectedOpt = select.options[select.selectedIndex];
    
    if(!select.value) return;

    const id = select.value;
    const nombre = selectedOpt.getAttribute('data-nombre');
    const costo = parseFloat(selectedOpt.getAttribute('data-costo')) || 0;

    const emptyMsg = document.getElementById('emptyRecetaMsg');
    if(emptyMsg) emptyMsg.remove();

    const container = document.getElementById('contenedorInsumosReceta');
    
    if(document.getElementById(`insumo_item_${id}`)) {
        const cantInput = document.querySelector(`#insumo_item_${id} input[type="number"]`);
        cantInput.value = parseInt(cantInput.value) + 1;
        recalcularCostoReceta();
        return;
    }

    const itemHtml = `
        <div class="bg-white p-3 rounded-3 shadow-sm mb-2 d-flex justify-content-between align-items-center insumo-receta-row" id="insumo_item_${id}" data-costo="${costo}" data-nombre="${nombre}">
            <div>
                <i class="bi bi-grip-vertical text-muted me-2 cursor-grab"></i>
                <span class="fw-bold text-dark">${nombre}</span>
                <span class="text-muted small d-block ms-4">Costo unitario: Bs. ${costo.toFixed(2)}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="hidden" name="insumos_id[]" value="${id}">
                <input type="number" name="insumos_cant[]" min="1" class="form-control form-control-sm text-center bg-light border-0 fw-bold input-cantidad-receta" value="1" style="width: 65px;" onchange="recalcularCostoReceta()" onkeyup="recalcularCostoReceta()">
                <button type="button" class="btn btn-sm text-danger border-0 p-1" onclick="eliminarInsumoReceta('${id}')"><i class="bi bi-trash fs-6"></i></button>
            </div>
        </div>
    `;

    container.insertAdjacentHTML('beforeend', itemHtml);
    select.selectedIndex = 0;
    recalcularCostoReceta();
}

function eliminarInsumoReceta(id) {
    const row = document.getElementById(`insumo_item_${id}`);
    if(row) row.remove();
    
    const container = document.getElementById('contenedorInsumosReceta');
    if(container.children.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4 text-muted small border border-dashed rounded-3 bg-white" id="emptyRecetaMsg">
                No hay insumos en la receta. Agrega uno abajo.
            </div>`;
    }
    recalcularCostoReceta();
}

function recalcularCostoReceta() {
    let total = 0;
    const rows = document.querySelectorAll('.insumo-receta-row');

    rows.forEach(row => {
        const costo = parseFloat(row.getAttribute('data-costo')) || 0;
        const cantidad = parseInt(row.querySelector('.input-cantidad-receta').value) || 0;
        total += (costo * cantidad);
    });

    document.getElementById('costoTotalReceta').textContent = `Bs. ${total.toFixed(2)}`;
}
</script>
</body>
</html>