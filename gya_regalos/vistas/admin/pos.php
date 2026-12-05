<?php
session_start();
require_once '../../config/conexion.php';

// Obtener la tasa BCV actual desde la base de datos
$stmt_tasa = $pdo->prepare("SELECT valor FROM configuracion WHERE clave = 'tasa_bcv'");
$stmt_tasa->execute();
$tasa_bcv = $stmt_tasa->fetchColumn() ?: '0.00';

$tasaBCV = floatval($tasa_bcv ?: 794.99);

// Obtener Productos (incluyendo url_imagen)
$stmtProductos = $pdo->query("SELECT id_producto, nombre, categoria, tipo, precio_venta_bs, url_imagen FROM productos");
$productos = $stmtProductos->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GYA Regalos - Punto de Venta</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        <div class="pos-container">
            <!-- SECCIÓN IZQUIERDA: CATÁLOGO DE PRODUCTOS -->
            <div class="pos-left-section">
                <div class="pos-search-bar">
                    <span class="pos-search-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="buscar_producto" placeholder="Buscar productos..." onkeyup="filtrarProductos()">
                </div>

                <div class="pos-grid-products">
                    <?php if (!empty($productos)): ?>
                       <?php foreach ($productos as $producto): 
                            $id_prod     = $producto['id_producto'] ?? 0;
                            $nombre_prod = $producto['nombre'] ?? 'Sin Nombre';
                            $cat_prod    = $producto['categoria'] ?? 'General';
                            $precio_bs   = (float)($producto['precio_venta_bs'] ?? 0.00);
                            $precio_usd  = $tasaBCV > 0 ? ($precio_bs / $tasaBCV) : 0.00;

                            $imagen_bd = trim($producto['url_imagen'] ?? '');

                            if (!empty($imagen_bd) && $imagen_bd !== 'NULL') {
                                if (strpos($imagen_bd, 'data:image') === 0 || strpos($imagen_bd, 'http://') === 0 || strpos($imagen_bd, 'https://') === 0) {
                                    $img_prod = $imagen_bd;
                                } else {
                                    $img_prod = '/gya_regalos/' . ltrim(str_replace('../../', '', $imagen_bd), '/');
                                }
                            } else {
                                $img_prod = 'https://via.placeholder.com/150/e2e8f0/64748b?text=Sin+Imagen';
                            }
                        ?>
                        <div class="pos-card-product" data-nombre="<?= strtolower(htmlspecialchars($nombre_prod)) ?>" onclick="agregarProducto(<?= $id_prod ?>, '<?= htmlspecialchars(addslashes($nombre_prod)) ?>', <?= $precio_bs ?>, '<?= htmlspecialchars($img_prod) ?>')">
                            <span class="badge-in-cart" id="badge_<?= $id_prod ?>" style="display: none;">0 en carrito</span>
                            
                            <div style="width: 100%; height: 110px; overflow: hidden; background-color: #f8fafc; border-radius: 8px 8px 0 0; display: flex; align-items: center; justify-content: center;">
                                <img src="<?= $img_prod ?>" 
                                     alt="<?= htmlspecialchars($nombre_prod) ?>" 
                                     style="width: 100%; height: 100%; object-fit: cover;"
                                     onerror="this.onerror=null; this.src='https://via.placeholder.com/150/e2e8f0/64748b?text=Sin+Imagen';">
                            </div>
                                 
                            <div class="pos-card-body">
                                <div class="pos-card-title"><?= htmlspecialchars($nombre_prod) ?></div>
                                <div class="pos-card-category"><?= htmlspecialchars($cat_prod) ?></div>
                                <div>
                                    <span class="pos-card-price">Bs. <?= number_format($precio_bs, 2) ?></span>
                                    <span class="pos-card-usd">$<?= number_format($precio_usd, 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #94a3b8; font-size: 13px;">No hay productos registrados.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SECCIÓN DERECHA: PANEL DEL CARRITO -->
            <div class="pos-cart-panel">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">Carrito (<span id="cant_items_carrito">0</span>)</h3>
                    <span style="font-size: 11px; color: #94a3b8;"><?= date('d/m/Y — H:i') ?></span>
                </div>

                <div id="lista_carrito_items" style="flex: 1; min-height: 200px; max-height: 380px; overflow-y: auto;">
                    <p id="carrito_vacio_text" style="text-align: center; color: #94a3b8; font-size: 13px; margin-top: 40px;">Carrito vacío</p>
                </div>

                <div style="border-top: 1px dashed #e2e8f0; padding-top: 12px; margin-top: 12px;">
                    <div class="summary-row">
                        <span>Subtotal (Bs):</span>
                        <strong style="color: #0f172a;">Bs. <span id="lbl_subtotal">0.00</span></strong>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal ($):</span>
                        <span id="lbl_subtotal_usd">$0.00</span>
                    </div>
                    <div class="summary-row" style="font-size: 11px; color: #64748b;">
                        <span>Tasa BCV:</span>
                        <span>Bs. <?= number_format((float)$tasaBCV, 2) ?></span>
                    </div>

                    <button type="button" class="btn-process-pay" onclick="abrirModalPago()">Procesar Pago</button>
                    <button type="button" class="btn-outline-banco" style="width: 100%; margin-top: 8px;" onclick="limpiarCarrito()">Limpiar Carrito</button>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- MODAL PROCESAR PAGO -->
<div id="modalPago" class="pos-modal-overlay">
    <div class="pos-modal-content">
        <div class="pos-modal-header">
            <div>
                <h3 class="pos-modal-title">Procesar Venta</h3>
                <span class="pos-modal-subtitle">Selecciona el método de pago e ingresa los datos requeridos</span>
            </div>
            <button type="button" class="btn-close-modal" onclick="cerrarModalPago()">&times;</button>
        </div>

        <div class="modal-body-pos">
            <div class="pos-form-group">
                <label for="nombre_cliente" class="pos-form-label">Nombre del Cliente *</label>
                <input type="text" id="nombre_cliente" class="pos-form-input" placeholder="Nombre completo" required>
            </div>

            <div class="pos-form-group">
                <label for="cedula_cliente" class="pos-form-label">Cédula del Cliente *</label>
                <input type="text" id="cedula_cliente" class="pos-form-input" placeholder="V-12345678 o E-12345678" required>
            </div>

            <label class="pos-form-label">Método de Pago *</label>
            <div class="payment-methods-grid">
                <div class="payment-method-card active" onclick="seleccionarMetodo('Pago Móvil (Bs)', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Pago Móvil (Bs)</span>
                        <span class="method-desc">Transferencia bancaria en bolívares</span>
                    </div>
                </div>

                <div class="payment-method-card" onclick="seleccionarMetodo('Efectivo Bs', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Efectivo Bs</span>
                        <span class="method-desc">Pago en billetes bolívares</span>
                    </div>
                </div>

                <div class="payment-method-card" onclick="seleccionarMetodo('Punto / Tarjeta', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Punto / Tarjeta</span>
                        <span class="method-desc">Débito o crédito — requiere nro. de aprobación</span>
                    </div>
                </div>

                <div class="payment-method-card" onclick="seleccionarMetodo('Efectivo USD', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Efectivo USD</span>
                        <span class="method-desc">Incluye IGTF del 3%</span>
                    </div>
                </div>

                <div class="payment-method-card" onclick="seleccionarMetodo('Transferencia USD', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Transferencia USD</span>
                        <span class="method-desc">Sin IGTF</span>
                    </div>
                </div>

                <div class="payment-method-card" onclick="seleccionarMetodo('Pago Mixto', this)">
                    <div class="radio-dot"></div>
                    <div class="method-info">
                        <span class="method-title">Pago Mixto</span>
                        <span class="method-desc">USD + Bs combinados</span>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN DE REFERENCIA CON VALIDACIÓN BANCARIA -->
            <div id="sec_referencia_pm" class="pos-form-group referencia-box hidden">
                <label for="ref_pago_movil" class="pos-form-label">Número de Referencia de Pago *</label>
                <div class="referencia-input-group">
                    <input type="text" id="ref_pago_movil" class="pos-form-input" placeholder="Ej: 7821">
                    <button type="button" class="btn-outline-banco" onclick="validarReferenciaBanco()">
                        <i class="fa-solid fa-circle-check"></i> Validar con Banco
                    </button>
                </div>
                <div id="mensaje_validacion_banco" style="display: none; margin-top: 8px; font-size: 12px; padding: 8px 12px; border-radius: 6px;"></div>

                <!-- Panel para consultar últimos movimientos del banco -->
                <div style="margin-top: 10px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span style="font-size: 11px; font-weight: 600; color: #475569;"><i class="fa-solid fa-university"></i> Movimientos Recientes (Banco)</span>
                        <button type="button" onclick="consultarUltimosMovimientos()" style="border: none; background: transparent; color: #2563eb; font-size: 11px; cursor: pointer; text-decoration: underline;">Refrescar</button>
                    </div>
                    <div id="panel_ultimos_movimientos" style="font-size: 11px; color: #64748b;">
                        <em>Haga clic en refrescar para ver los pagos acreditados en la cuenta.</em>
                    </div>
                </div>
            </div>

            <!-- CALCULADORA DE PAGO MIXTO -->
            <div id="calculadora-mixto-container" class="calculadora-mixto-box hidden">
                <h4 class="calc-title">Calculadora de Pago Mixto</h4>
                
                <div class="calc-field">
                    <label for="mixto_usd">Monto en USD (Efectivo)</label>
                    <input type="number" id="mixto_usd" min="0" step="0.01" value="0" class="pos-form-input" oninput="calcularPagoMixto()">
                </div>

                <div class="calc-field">
                    <label for="mixto_bs">Monto en Bs (Pago Móvil / Efectivo)</label>
                    <input type="number" id="mixto_bs" min="0" step="0.01" value="0" class="pos-form-input" oninput="calcularPagoMixto()">
                </div>

                <div class="calc-summary">
                    <div class="calc-row">
                        <span>Total Neto del pedido:</span>
                        <strong id="mixto-lbl-total-pagar">Bs. 0.00</strong>
                    </div>
                    <div class="calc-row text-blue">
                        <span>USD convertido:</span>
                        <span id="mixto-lbl-usd-conv">Bs. 0.00</span>
                    </div>
                    <div class="calc-row text-orange">
                        <span>IGTF sobre USD (3%):</span>
                        <span id="mixto-lbl-igtf">Bs. 0.00</span>
                    </div>
                    <div class="calc-row text-green">
                        <span>Pago en Bs:</span>
                        <span id="mixto-lbl-bs">Bs. 0.00</span>
                    </div>
                    <hr class="calc-divider">
                    <div class="calc-row font-bold">
                        <span>Total Pagado:</span>
                        <strong id="mixto-lbl-total-pagado">Bs. 0.00</strong>
                    </div>
                    <div id="mixto-status-alert" class="calc-alert alert-warning">
                        ⚠️ Falta: Bs. 0.00
                    </div>
                </div>
            </div>

            <div class="order-summary-box">
                <h4 style="margin: 0 0 10px 0; font-size: 14px; color: #1e293b;">Resumen del Pedido</h4>
                <div class="summary-row">
                    <span>Total Neto (Bs):</span>
                    <span id="lbl-total-neto-bs">Bs. 0.00</span>
                </div>
                <div class="summary-row text-orange" id="row-igtf" style="display: none;">
                    <span>IGTF (3% sobre divisas):</span>
                    <span id="lbl-igtf-bs">Bs. 0.00</span>
                </div>
                <div class="summary-row">
                    <span>Equivalente ($):</span>
                    <span id="lbl-equivalente-usd">$0.00</span>
                </div>
                <div class="summary-total">
                    <span>Total a Pagar:</span>
                    <span id="lbl-total-final" class="total-highlight">Bs. 0.00</span>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
            <button type="button" class="btn-outline-banco" onclick="cerrarModalPago()">Cancelar</button>
            <button type="button" class="btn-process-pay" style="width: auto; margin-top: 0;" onclick="procesarVenta()">Confirmar Venta</button>
        </div>
    </div>
</div>

<script>
    window.tasaBCV = <?= $tasaBCV ?>;

    // Funciones de consulta a api_banco.php
   function validarReferenciaBanco() {
    const ref = document.getElementById('ref_pago_movil').value.trim();
    const msgBox = document.getElementById('mensaje_validacion_banco');

    if (!ref) {
        msgBox.style.display = 'block';
        msgBox.style.backgroundColor = '#fef3c7';
        msgBox.style.color = '#92400e';
        msgBox.innerText = 'Por favor, ingrese un número de referencia.';
        return;
    }

    // Usamos la ruta relativa adecuada (ajusta la ruta según la carpeta donde esté api_banco.php)
    fetch(`api_banco.php?action=validar_referencia&referencia=${encodeURIComponent(ref)}`)
        .then(async res => {
            if (!res.ok) {
                throw new Error(`HTTP Error Status: ${res.status}`);
            }
            return res.json();
        })
        .then(data => {
            msgBox.style.display = 'block';
            if (data.valido) {
                msgBox.style.backgroundColor = '#dcfce7';
                msgBox.style.color = '#166534';
                msgBox.innerText = `✓ ${data.message} Monto acreditado: Bs. ${parseFloat(data.monto_bs).toFixed(2)}`;
            } else {
                msgBox.style.backgroundColor = '#fee2e2';
                msgBox.style.color = '#991b1b';
                msgBox.innerText = `✕ ${data.message}`;
            }
        })
        .catch(err => {
            console.error('Error en fetch:', err);
            msgBox.style.display = 'block';
            msgBox.style.backgroundColor = '#fee2e2';
            msgBox.style.color = '#991b1b';
            msgBox.innerText = 'Error al conectar con la API del banco (verifique la consola / F12).';
        });
}

function consultarUltimosMovimientos() {
    const panel = document.getElementById('panel_ultimos_movimientos');
    panel.innerHTML = '<em>Cargando transacciones...</em>';

    fetch('api_banco.php?action=obtener_ultimos')
        .then(async res => {
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return res.json();
        })
        .then(data => {
            if (data.success && data.data.length > 0) {
                let html = '<ul style="margin: 0; padding-left: 15px;">';
                data.data.forEach(mov => {
                    html += `<li><strong>Bs. ${parseFloat(mov.monto_bs).toFixed(2)}</strong> — Ref: ${mov.referencia} (${mov.fecha_hora})</li>`;
                });
                html += '</ul>';
                panel.innerHTML = html;
            } else {
                panel.innerHTML = '<em>No hay transacciones recientes encontradas.</em>';
            }
        })
        .catch(err => {
            console.error('Error en fetch movimientos:', err);
            panel.innerHTML = '<span style="color: #ef4444;">No se pudieron cargar los movimientos.</span>';
        });
}
</script>
<script src="../../assets/js/ventas.js"></script>
</body>
</html>