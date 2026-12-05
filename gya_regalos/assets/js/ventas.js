let carrito = [];
let metodoSeleccionado = 'Pago Móvil (Bs)';
const PORCENTAJE_IGTF = 0.03; // 3%

// 1. Buscador en Tiempo Real
function filtrarProductos() {
    let input = document.getElementById('buscar_producto').value.toLowerCase();
    let productos = document.querySelectorAll('.pos-card-product, .item-producto');

    productos.forEach(prod => {
        let nombre = prod.getAttribute('data-nombre');
        if (nombre && nombre.toLowerCase().includes(input)) {
            prod.style.display = 'block';
        } else {
            prod.style.display = 'none';
        }
    });
}

// 2. Agregar al Carrito
function agregarProducto(id, nombre, precioBs, imagen) {
    let item = carrito.find(p => p.id === id);
    if (item) {
        item.cantidad++;
    } else {
        carrito.push({ id, nombre, precioBs, imagen, cantidad: 1 });
    }
    renderCarrito();
}

// 3. Modificar Cantidades
function cambiarCantidad(id, delta) {
    let item = carrito.find(p => p.id === id);
    if (item) {
        item.cantidad += delta;
        if (item.cantidad <= 0) {
            carrito = carrito.filter(p => p.id !== id);
        }
    }
    renderCarrito();
}

// 4. Renderizar Carrito y Badges
function renderCarrito() {
    let contenedor = document.getElementById('lista_carrito_items');
    let totalItems = 0;

    document.querySelectorAll('.badge-in-cart').forEach(b => b.style.display = 'none');

    if (carrito.length === 0) {
        if (contenedor) {
            contenedor.innerHTML = '<p id="carrito_vacio_text" style="text-align: center; color: #94a3b8; font-size: 13px; margin-top: 40px;">Carrito vacío</p>';
        }
    } else {
        if (contenedor) contenedor.innerHTML = '';
        carrito.forEach(item => {
            totalItems += item.cantidad;

            let badge = document.getElementById(`badge_${item.id}`);
            if (badge) {
                badge.innerText = `${item.cantidad} en carrito`;
                badge.style.display = 'block';
            }

            if (contenedor) {
                contenedor.innerHTML += `
                    <div class="pos-cart-item">
                        <img src="${item.imagen || '../../assets/img/no-image.png'}">
                        <div style="flex: 1; font-size: 12px;">
                            <div style="font-weight: 600;">${item.nombre}</div>
                            <div style="color: #64748b;">Bs. ${item.precioBs.toFixed(2)} c/u</div>
                            <div style="margin-top: 4px;">
                                <button class="btn-qty" onclick="cambiarCantidad(${item.id}, -1)">-</button>
                                <span style="margin: 0 6px; font-weight: bold;">${item.cantidad}</span>
                                <button class="btn-qty" onclick="cambiarCantidad(${item.id}, 1)">+</button>
                            </div>
                        </div>
                        <button onclick="cambiarCantidad(${item.id}, -${item.cantidad})" style="background:none; border:none; color: #ef4444; cursor:pointer;"><i class="fa-solid fa-trash"></i></button>
                    </div>
                `;
            }
        });
    }

    let elCant = document.getElementById('cant_items_carrito');
    if (elCant) elCant.innerText = totalItems;
    
    calcularTotales();
}

// 5. Cálculo Financiero Lateral Panel
function calcularTotales() {
    let subtotalBs = carrito.reduce((sum, item) => sum + (item.precioBs * item.cantidad), 0);
    let tasa = window.tasaBCV || 1;
    let subtotalUSD = tasa > 0 ? (subtotalBs / tasa) : 0;

    let lblBs = document.getElementById('lbl_subtotal');
    let lblUsd = document.getElementById('lbl_subtotal_usd');

    if (lblBs) lblBs.innerText = subtotalBs.toFixed(2);
    if (lblUsd) lblUsd.innerText = subtotalUSD.toFixed(2);
}

function limpiarCarrito() {
    carrito = [];
    renderCarrito();
}

// 6. Selección Interactiva de Método de Pago
function seleccionarMetodo(metodo, elemento) {
    metodoSeleccionado = metodo;
    
    // Cambiar apariencia activa de tarjetas
    document.querySelectorAll('.payment-method-card').forEach(card => {
        card.classList.remove('active');
    });

    if (elemento) {
        elemento.classList.add('active');
    }

    // A. Control de visibilidad del campo de referencia
    let secRef = document.getElementById('sec_referencia_pm');
    if (secRef) {
        if (['Pago Móvil (Bs)', 'Punto / Tarjeta', 'Transferencia USD'].includes(metodo)) {
            secRef.classList.remove('hidden');
        } else {
            secRef.classList.add('hidden');
        }
    }

    // B. Control de visibilidad de la calculadora mixta
    let secMixto = document.getElementById('calculadora-mixto-container');
    if (secMixto) {
        if (metodo === 'Pago Mixto') {
            secMixto.classList.remove('hidden');
            calcularPagoMixto();
        } else {
            secMixto.classList.add('hidden');
        }
    }

    actualizarResumenModal();
}

// 7. Calculadora Dinámica para Pago Mixto
function calcularPagoMixto() {
    let subtotalBs = carrito.reduce((sum, item) => sum + (item.precioBs * item.cantidad), 0);
    let tasa = window.tasaBCV || 1;

    let inputUSD = document.getElementById('mixto_usd');
    let inputBs = document.getElementById('mixto_bs');

    let usdIngresado = inputUSD ? parseFloat(inputUSD.value) || 0 : 0;
    let bsIngresado = inputBs ? parseFloat(inputBs.value) || 0 : 0;

    let usdConvertidoBs = usdIngresado * tasa;
    let igtfBs = usdConvertidoBs * PORCENTAJE_IGTF;
    let totalPagadoBs = usdConvertidoBs + igtfBs + bsIngresado;
    let diferencia = subtotalBs - (usdConvertidoBs + bsIngresado);

    let lblTotalPagar = document.getElementById('mixto-lbl-total-pagar');
    let lblUsdConv = document.getElementById('mixto-lbl-usd-conv');
    let lblIgtf = document.getElementById('mixto-lbl-igtf');
    let lblBs = document.getElementById('mixto-lbl-bs');
    let lblTotalPagado = document.getElementById('mixto-lbl-total-pagado');
    let statusAlert = document.getElementById('mixto-status-alert');

    if (lblTotalPagar) lblTotalPagar.innerText = `Bs. ${subtotalBs.toFixed(2)}`;
    if (lblUsdConv) lblUsdConv.innerText = `Bs. ${usdConvertidoBs.toFixed(2)}`;
    if (lblIgtf) lblIgtf.innerText = `Bs. ${igtfBs.toFixed(2)}`;
    if (lblBs) lblBs.innerText = `Bs. ${bsIngresado.toFixed(2)}`;
    if (lblTotalPagado) lblTotalPagado.innerText = `Bs. ${totalPagadoBs.toFixed(2)}`;

    if (statusAlert) {
        if (diferencia > 0.01) {
            statusAlert.className = 'calc-alert alert-warning';
            statusAlert.innerText = `⚠️ Falta: Bs. ${diferencia.toFixed(2)}`;
        } else if (diferencia < -0.01) {
            let vuelto = Math.abs(diferencia);
            statusAlert.className = 'calc-alert alert-success';
            statusAlert.innerText = `✓ Vuelto: Bs. ${vuelto.toFixed(2)}`;
        } else {
            statusAlert.className = 'calc-alert alert-success';
            statusAlert.innerText = `✓ Monto exacto`;
        }
    }
}

// 8. Actualizar Resumen Financiero del Modal
function actualizarResumenModal() {
    let subtotalBs = carrito.reduce((sum, item) => sum + (item.precioBs * item.cantidad), 0);
    let tasa = window.tasaBCV || 1;
    let equivalenteUSD = tasa > 0 ? (subtotalBs / tasa) : 0;

    let rowIgtf = document.getElementById('row-igtf');
    let lblTotalNetoBs = document.getElementById('lbl-total-neto-bs');
    let lblEquivalenteUSD = document.getElementById('lbl-equivalente-usd');
    let lblIgtfBs = document.getElementById('lbl-igtf-bs');
    let lblTotalFinal = document.getElementById('lbl-total-final');

    if (lblTotalNetoBs) lblTotalNetoBs.innerText = `Bs. ${subtotalBs.toFixed(2)}`;
    if (lblEquivalenteUSD) lblEquivalenteUSD.innerText = `$${equivalenteUSD.toFixed(2)}`;

    if (metodoSeleccionado === 'Efectivo USD') {
        let igtf = subtotalBs * PORCENTAJE_IGTF;
        let totalConIGTF = subtotalBs + igtf;
        
        if (rowIgtf) rowIgtf.style.display = 'flex';
        if (lblIgtfBs) lblIgtfBs.innerText = `Bs. ${igtf.toFixed(2)}`;
        if (lblTotalFinal) {
            lblTotalFinal.innerText = `Bs. ${totalConIGTF.toFixed(2)}`;
            lblTotalFinal.className = 'total-highlight';
        }
    } else if (metodoSeleccionado === 'Transferencia USD') {
        if (rowIgtf) rowIgtf.style.display = 'none';
        if (lblTotalFinal) {
            lblTotalFinal.innerText = `$${equivalenteUSD.toFixed(2)}`;
            lblTotalFinal.className = 'total-highlight usd';
        }
    } else {
        if (rowIgtf) rowIgtf.style.display = 'none';
        if (lblTotalFinal) {
            lblTotalFinal.innerText = `Bs. ${subtotalBs.toFixed(2)}`;
            lblTotalFinal.className = 'total-highlight';
        }
    }
}

// 9. Abrir y Cerrar Modal
function abrirModalPago() {
    if (carrito.length === 0) {
        alert('Agrega al menos un producto al carrito.');
        return;
    }

    let primerTarjeta = document.querySelector('.payment-method-card');
    seleccionarMetodo('Pago Móvil (Bs)', primerTarjeta);

    let modal = document.getElementById('modalPago');
    if (modal) modal.style.display = 'flex';
}

function cerrarModalPago() {
    let modal = document.getElementById('modalPago');
    if (modal) modal.style.display = 'none';
}

// 10. Enviar Venta al Backend PHP
async function procesarVenta() {
    let elNombre = document.getElementById('nombre_cliente');
    let elCedula = document.getElementById('cedula_cliente');
    
    let nombre = elNombre ? elNombre.value.trim() : '';
    let cedula = elCedula ? elCedula.value.trim() : '';
    
    let inputRef = document.getElementById('ref_pago_movil');
    let referencia = inputRef ? inputRef.value.trim() : '';

    if (!nombre || !cedula) {
        alert('Por favor completa el nombre y cédula del cliente.');
        return;
    }

    if (['Pago Móvil (Bs)', 'Punto / Tarjeta', 'Transferencia USD'].includes(metodoSeleccionado) && !referencia) {
        alert('Por favor ingresa el número de referencia del pago.');
        return;
    }

    let subtotalBs = carrito.reduce((sum, item) => sum + (item.precioBs * item.cantidad), 0);
    let tasa = window.tasaBCV || 1;
    let arrayPagos = [];

    // Estructurar según método seleccionado para procesar_venta.php
    if (metodoSeleccionado === 'Pago Mixto') {
        let inputUSD = document.getElementById('mixto_usd');
        let inputBs = document.getElementById('mixto_bs');
        let usdVal = inputUSD ? parseFloat(inputUSD.value) || 0 : 0;
        let bsVal = inputBs ? parseFloat(inputBs.value) || 0 : 0;

        if (usdVal > 0) {
            arrayPagos.push({
                metodo: 'Efectivo USD',
                monto_bs: usdVal * tasa,
                monto_usd: usdVal,
                ref: ''
            });
        }
        if (bsVal > 0) {
            arrayPagos.push({
                metodo: 'Pago Móvil (Bs)',
                monto_bs: bsVal,
                monto_usd: bsVal / tasa,
                ref: referencia
            });
        }
    } else {
        arrayPagos.push({
            metodo: metodoSeleccionado,
            monto_bs: subtotalBs,
            monto_usd: tasa > 0 ? (subtotalBs / tasa) : 0,
            ref: referencia
        });
    }

    const payload = {
        cliente: { nombre, cedula },
        carrito: carrito,
        pagos: arrayPagos,
        tasa_bcv: tasa
    };

    try {
        const response = await fetch('../../procesos/procesar_venta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const res = await response.json();
        if (res.success) {
            alert('¡Venta realizada con éxito! Código: ' + res.codigo_factura);
            cerrarModalPago();
            limpiarCarrito();
        } else {
            alert('Error: ' + res.message);
        }
    } catch (e) {
        alert('Error al conectar con el servidor.');
    }
}