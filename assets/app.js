// ====== PERSISTENCIA SIMPLE (LocalStorage) - Demo educativa ======
const STORAGE_KEYS = {
    equipos: 'ct_equipos',
    cotizaciones: 'ct_cotizaciones',
    nextEquipoId: 'ct_nextEquipoId',
    nextCotizacionId: 'ct_nextCotizacionId',
    seeded: 'ct_seeded'
};

const DEFAULT_USER = { email: 'admin@administrador.com', password: 'admin123' };

const DEFAULT_EQUIPOS = [
    { id: 1, sku: 'LAP-001', categoria: 'Laptop', marca: 'Dell', modelo: 'Latitude 5440 i5 16GB 512GB', precio_unitario: 950.00, stock: 12 },
    { id: 2, sku: 'LAP-002', categoria: 'Laptop', marca: 'HP', modelo: 'ProBook 450 G10 i7 16GB 1TB', precio_unitario: 1150.00, stock: 8 },
    { id: 3, sku: 'LAP-003', categoria: 'Laptop', marca: 'Lenovo', modelo: 'ThinkPad E14 Ryzen 7 16GB 512GB', precio_unitario: 980.00, stock: 10 },
    { id: 4, sku: 'MON-001', categoria: 'Monitor', marca: 'Samsung', modelo: '27" IPS Full HD', precio_unitario: 220.00, stock: 20 },
    { id: 5, sku: 'MON-002', categoria: 'Monitor', marca: 'LG', modelo: '24" IPS 75Hz', precio_unitario: 180.00, stock: 15 },
    { id: 6, sku: 'RAM-001', categoria: 'Memoria RAM', marca: 'Kingston', modelo: 'Fury 16GB DDR4 3200MHz', precio_unitario: 55.00, stock: 30 },
    { id: 7, sku: 'RAM-002', categoria: 'Memoria RAM', marca: 'Corsair', modelo: 'Vengeance 32GB DDR5 5600MHz', precio_unitario: 120.00, stock: 18 },
    { id: 8, sku: 'ALM-001', categoria: 'Almacenamiento', marca: 'Kingston', modelo: 'NV2 1TB NVMe SSD', precio_unitario: 75.00, stock: 25 },
    { id: 9, sku: 'ALM-002', categoria: 'Almacenamiento', marca: 'Samsung', modelo: '980 Pro 1TB NVMe SSD', precio_unitario: 110.00, stock: 14 },
    { id: 10, sku: 'RED-001', categoria: 'Redes', marca: 'TP-Link', modelo: 'Archer AX23 WiFi 6 Router', precio_unitario: 89.00, stock: 16 }
];

const DEFAULT_COTIZACIONES = [
    {
        id: 1,
        nombre_cliente: 'Universidad ESPE - Dpto. Sistemas',
        fecha: '2026-12-01 10:30:00',
        total: 1375.00,
        detalles: [
            { equipo_id: 1, sku: 'LAP-001', nombre: 'Dell Latitude 5440 i5 16GB 512GB', categoria: 'Laptop', cantidad: 1, precio_unitario: 950.00, precio_linea: 950.00 },
            { equipo_id: 4, sku: 'MON-001', nombre: 'Samsung 27" IPS Full HD', categoria: 'Monitor', cantidad: 1, precio_unitario: 220.00, precio_linea: 220.00 },
            { equipo_id: 6, sku: 'RAM-001', nombre: 'Kingston Fury 16GB DDR4 3200MHz', categoria: 'Memoria RAM', cantidad: 1, precio_unitario: 55.00, precio_linea: 55.00 },
            { equipo_id: 8, sku: 'ALM-001', nombre: 'Kingston NV2 1TB NVMe SSD', categoria: 'Almacenamiento', cantidad: 2, precio_unitario: 75.00, precio_linea: 150.00 }
        ]
    }
];

function lsGet(key, fallback) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch { return fallback; }
}
function lsSet(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
}

function seedIfNeeded() {
    if (lsGet(STORAGE_KEYS.seeded, false)) return;
    lsSet(STORAGE_KEYS.equipos, DEFAULT_EQUIPOS);
    lsSet(STORAGE_KEYS.cotizaciones, DEFAULT_COTIZACIONES);
    lsSet(STORAGE_KEYS.nextEquipoId, 11);
    lsSet(STORAGE_KEYS.nextCotizacionId, 2);
    lsSet(STORAGE_KEYS.seeded, true);
}

function getEquipos() { return lsGet(STORAGE_KEYS.equipos, []); }
function saveEquipos(arr) { lsSet(STORAGE_KEYS.equipos, arr); }
function getCotizaciones() { return lsGet(STORAGE_KEYS.cotizaciones, []); }
function saveCotizaciones(arr) { lsSet(STORAGE_KEYS.cotizaciones, arr); }
function nextEquipoId() { const id = lsGet(STORAGE_KEYS.nextEquipoId, 1); lsSet(STORAGE_KEYS.nextEquipoId, id + 1); return id; }
function nextCotizacionId() { const id = lsGet(STORAGE_KEYS.nextCotizacionId, 1); lsSet(STORAGE_KEYS.nextCotizacionId, id + 1); return id; }

// ====== SESIÓN ======
function requireSession() {
    const session = sessionStorage.getItem('ct_session');
    if (!session) {
        window.location.href = 'index.html';
        return false;
    }
    return true;
}
function cerrarSesion() {
    sessionStorage.removeItem('ct_session');
    window.location.href = 'index.html';
}

// ====== APP ======
const modalEquipo = new bootstrap.Modal(document.getElementById('modalEquipo'));
const modalHistorial = new bootstrap.Modal(document.getElementById('modalHistorial'));
let inventarioGlobal = [];
let carrito = [];

document.addEventListener('DOMContentLoaded', () => {
    if (!requireSession()) return;
    seedIfNeeded();
    cargarEquipos();
    renderizarCarrito();
});

function cargarEquipos() {
    inventarioGlobal = getEquipos().sort((a, b) => b.id - a.id);
    renderizarTabla(inventarioGlobal);
}

function renderizarTabla(arrayEquipos) {
    let html = '';
    arrayEquipos.forEach(eq => {
        const stock = parseInt(eq.stock, 10);
        const sinStock = stock <= 0;
        html += `
        <tr>
            <td class="fw-bold text-muted">${escapeHtml(eq.sku)}</td>
            <td>
                <span class="badge bg-secondary me-2">${escapeHtml(eq.categoria)}</span>
                ${escapeHtml(eq.marca)} ${escapeHtml(eq.modelo)}
            </td>
            <td class="fw-bold text-success">$${parseFloat(eq.precio_unitario).toFixed(2)}</td>
            <td><span class="badge ${sinStock ? 'bg-danger' : 'bg-light text-dark border'}">${stock} unid.</span></td>
            <td class="text-center">
                <button class="btn btn-sm btn-outline-primary me-1" onclick="agregarAlCarrito(${eq.id})" title="Agregar al carrito" ${sinStock ? 'disabled' : ''}>
                    <i class="bi bi-cart-plus"></i>
                </button>
                <button class="btn btn-sm btn-outline-secondary me-1" onclick='editarEquipo(${JSON.stringify(eq)})' title="Editar">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" onclick="eliminarEquipo(${eq.id})" title="Eliminar">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>`;
    });
    if (arrayEquipos.length === 0) {
        html = '<tr><td colspan="5" class="text-center text-muted">No se encontraron equipos en el inventario.</td></tr>';
    }
    document.getElementById('tablaEquipos').innerHTML = html;
}

function filtrarTabla() {
    const textoBuscado = document.getElementById('buscador').value.toLowerCase().trim();
    const equiposFiltrados = inventarioGlobal.filter(eq => {
        const texto = `${eq.sku} ${eq.marca} ${eq.modelo} ${eq.categoria}`.toLowerCase();
        return texto.includes(textoBuscado);
    });
    renderizarTabla(equiposFiltrados);
}

function abrirModal() {
    document.getElementById('formEquipo').reset();
    document.getElementById('eq_id').value = '';
    document.getElementById('tituloModal').innerHTML = '<i class="bi bi-pc-display me-2"></i>Registrar Equipo';
    modalEquipo.show();
}

function editarEquipo(eq) {
    document.getElementById('eq_id').value = eq.id;
    document.getElementById('eq_sku').value = eq.sku;
    document.getElementById('eq_categoria').value = eq.categoria;
    document.getElementById('eq_marca').value = eq.marca;
    document.getElementById('eq_modelo').value = eq.modelo;
    document.getElementById('eq_precio').value = eq.precio_unitario;
    document.getElementById('eq_stock').value = eq.stock;
    document.getElementById('tituloModal').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Editar Equipo';
    modalEquipo.show();
}

function guardarEquipo() {
    const id = document.getElementById('eq_id').value;
    const datos = {
        sku: document.getElementById('eq_sku').value.trim(),
        categoria: document.getElementById('eq_categoria').value,
        marca: document.getElementById('eq_marca').value.trim(),
        modelo: document.getElementById('eq_modelo').value.trim(),
        precio_unitario: parseFloat(document.getElementById('eq_precio').value),
        stock: parseInt(document.getElementById('eq_stock').value, 10)
    };

    if (!datos.sku || !datos.categoria || !datos.marca || !datos.modelo || isNaN(datos.precio_unitario) || isNaN(datos.stock)) {
        alert('Complete todos los campos correctamente.');
        return;
    }

    const equipos = getEquipos();
    const duplicado = equipos.find(e => e.sku.toLowerCase() === datos.sku.toLowerCase() && String(e.id) !== String(id));
    if (duplicado) { alert('El SKU ya existe.'); return; }

    if (id) {
        const idx = equipos.findIndex(e => String(e.id) === String(id));
        if (idx >= 0) equipos[idx] = { ...equipos[idx], ...datos, id: parseInt(id, 10) };
    } else {
        equipos.push({ id: nextEquipoId(), ...datos });
    }

    saveEquipos(equipos);
    modalEquipo.hide();
    document.getElementById('buscador').value = '';
    cargarEquipos();
}

function eliminarEquipo(id) {
    if (!confirm("¿Estás seguro de eliminar este equipo de forma permanente?")) return;
    let equipos = getEquipos().filter(e => e.id !== id);
    saveEquipos(equipos);
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
    document.getElementById('buscador').value = '';
    cargarEquipos();
}

// ===================== CARRITO =====================
function agregarAlCarrito(id) {
    const eq = getEquipos().find(e => e.id === id);
    if (!eq) return;
    const stock = parseInt(eq.stock, 10);
    const existente = carrito.find(i => i.id === eq.id);
    if (existente) {
        if (existente.cantidad >= stock) { alert('No hay más stock disponible para este equipo.'); return; }
        existente.cantidad += 1;
        existente.subtotal = existente.cantidad * existente.precio_unitario;
    } else {
        if (stock <= 0) { alert('Equipo sin stock.'); return; }
        carrito.push({
            id: eq.id, sku: eq.sku, nombre: `${eq.marca} ${eq.modelo}`, categoria: eq.categoria,
            precio_unitario: parseFloat(eq.precio_unitario), cantidad: 1,
            subtotal: parseFloat(eq.precio_unitario), stock
        });
    }
    renderizarCarrito();
}

function cambiarCantidad(id, delta) {
    const item = carrito.find(i => i.id === id);
    if (!item) return;
    const nueva = item.cantidad + delta;
    if (nueva <= 0) { quitarDelCarrito(id); return; }
    if (nueva > item.stock) { alert('No hay más stock disponible para este equipo.'); return; }
    item.cantidad = nueva;
    item.subtotal = item.cantidad * item.precio_unitario;
    renderizarCarrito();
}

function quitarDelCarrito(id) {
    carrito = carrito.filter(i => i.id !== id);
    renderizarCarrito();
}

function vaciarCarrito() {
    if (carrito.length === 0) return;
    if (!confirm('¿Vaciar el carrito?')) return;
    carrito = [];
    renderizarCarrito();
}

function calcularTotal() { return carrito.reduce((acc, item) => acc + item.subtotal, 0); }

function renderizarCarrito() {
    const contenedor = document.getElementById('carritoItems');
    const totalEl = document.getElementById('carritoTotal');
    const countEl = document.getElementById('carritoCount');
    const btnGenerar = document.getElementById('btnGenerarFactura');
    const total = calcularTotal();
    const cantidadItems = carrito.reduce((a, i) => a + i.cantidad, 0);
    if (countEl) countEl.textContent = cantidadItems;
    if (totalEl) totalEl.textContent = `$${total.toFixed(2)}`;
    if (btnGenerar) btnGenerar.disabled = carrito.length === 0;
    if (!contenedor) return;
    if (carrito.length === 0) {
        contenedor.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-cart-x fs-1 d-block mb-2"></i>El carrito está vacío</div>';
        return;
    }
    contenedor.innerHTML = carrito.map(item => `
        <div class="border rounded p-2 mb-2 bg-white">
            <div class="d-flex justify-content-between align-items-start">
                <div class="me-2">
                    <div class="fw-semibold small">${escapeHtml(item.nombre)}</div>
                    <div class="text-muted small">${escapeHtml(item.sku)} · $${item.precio_unitario.toFixed(2)}</div>
                </div>
                <button class="btn btn-sm btn-link text-danger p-0" onclick="quitarDelCarrito(${item.id})" title="Quitar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <div class="btn-group btn-group-sm" role="group">
                    <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${item.id}, -1)">-</button>
                    <span class="btn btn-outline-secondary disabled" style="min-width:42px">${item.cantidad}</span>
                    <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${item.id}, 1)">+</button>
                </div>
                <div class="fw-bold text-success">$${item.subtotal.toFixed(2)}</div>
            </div>
        </div>
    `).join('');
}

function generarFactura() {
    if (carrito.length === 0) { alert('El carrito está vacío.'); return; }
    const cliente = document.getElementById('clienteNombre').value.trim() || 'Consumidor Final';
    const equipos = getEquipos();

    // Validar stock actual
    for (const item of carrito) {
        const eq = equipos.find(e => e.id === item.id);
        if (!eq || parseInt(eq.stock, 10) < item.cantidad) {
            alert(`Stock insuficiente para ${item.nombre}.`);
            cargarEquipos();
            return;
        }
    }

    const total = calcularTotal();
    const cotId = nextCotizacionId();
    const fecha = formatNow();
    const detalles = carrito.map(item => ({
        equipo_id: item.id,
        sku: item.sku,
        nombre: item.nombre,
        categoria: item.categoria || '',
        cantidad: item.cantidad,
        precio_unitario: item.precio_unitario,
        precio_linea: item.subtotal
    }));

    const cotizacion = { id: cotId, nombre_cliente: cliente, fecha, total, detalles };
    const cotizaciones = getCotizaciones();
    cotizaciones.push(cotizacion);
    saveCotizaciones(cotizaciones);

    // Descontar stock
    for (const item of carrito) {
        const eq = equipos.find(e => e.id === item.id);
        if (eq) eq.stock = parseInt(eq.stock, 10) - item.cantidad;
    }
    saveEquipos(equipos);

    carrito = [];
    document.getElementById('clienteNombre').value = '';
    renderizarCarrito();
    cargarEquipos();

    generarFacturaPDF(cotizacion, true);
    alert(`Factura #${cotId} generada correctamente.`);
}

// ===================== HISTORIAL =====================
function verHistorial() {
    const tbody = document.getElementById('tablaHistorial');
    const cotizaciones = getCotizaciones().sort((a, b) => b.id - a.id);
    if (cotizaciones.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay cotizaciones registradas.</td></tr>';
    } else {
        tbody.innerHTML = cotizaciones.map(c => `
            <tr>
                <td class="fw-bold">#${c.id}</td>
                <td>${escapeHtml(c.nombre_cliente || 'Consumidor Final')}</td>
                <td>${escapeHtml(c.fecha || '')}</td>
                <td class="fw-bold text-success">$${parseFloat(c.total).toFixed(2)}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-danger me-1" onclick="generarFacturaPDFById(${c.id})" title="PDF">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </button>
                </td>
            </tr>
        `).join('');
    }
    modalHistorial.show();
}

function generarFacturaPDFById(id) {
    const cot = getCotizaciones().find(c => c.id === id);
    if (!cot) { alert('Factura no encontrada.'); return; }
    generarFacturaPDF(cot, true);
}

// ===================== EXPORTS =====================
function generarFacturaPDF(cot, abrir = true) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const facturaN = String(cot.id).padStart(6, '0');

    doc.setFillColor(0, 90, 43);
    doc.rect(0, 0, 210, 28, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(20);
    doc.text('CotizaTech ESPE', 14, 12);
    doc.setFontSize(10);
    doc.text('Sistema de Cotizaciones y Facturación', 14, 19);
    doc.setFontSize(16);
    doc.text('FACTURA', 196, 12, { align: 'right' });
    doc.setFontSize(10);
    doc.text(`No. ${facturaN}`, 196, 18, { align: 'right' });
    doc.text(`Fecha: ${cot.fecha || ''}`, 196, 23, { align: 'right' });

    doc.setTextColor(40, 40, 40);
    doc.setFontSize(11);
    doc.text(`Cliente: ${cot.nombre_cliente || 'Consumidor Final'}`, 14, 38);
    doc.text('Estado: Emitida', 14, 44);

    const rows = (cot.detalles || []).map(d => [
        d.sku || '-',
        d.categoria || '-',
        d.nombre || '-',
        String(d.cantidad),
        `$${parseFloat(d.precio_unitario).toFixed(2)}`,
        `$${parseFloat(d.precio_linea).toFixed(2)}`
    ]);

    doc.autoTable({
        startY: 52,
        head: [['SKU', 'Categoría', 'Equipo', 'Cant.', 'P. Unit.', 'Subtotal']],
        body: rows.length ? rows : [['-', '-', 'Sin detalles', '-', '-', '-']],
        styles: { fontSize: 9, cellPadding: 2.5 },
        headStyles: { fillColor: [0, 90, 43], textColor: 255 },
        columnStyles: { 3: { halign: 'right' }, 4: { halign: 'right' }, 5: { halign: 'right' } }
    });

    const finalY = doc.lastAutoTable.finalY || 52;
    doc.setFontSize(11);
    doc.setTextColor(0, 90, 43);
    doc.text(`TOTAL: $${parseFloat(cot.total).toFixed(2)}`, 196, finalY + 12, { align: 'right' });
    doc.setTextColor(120, 120, 120);
    doc.setFontSize(9);
    doc.text(`Documento generado por CotizaTech ESPE · Factura #${facturaN}`, 105, 287, { align: 'center' });

    if (abrir) {
        const url = doc.output('bloburl');
        window.open(url, '_blank');
    } else {
        doc.save(`factura_${facturaN}.pdf`);
    }
}

function exportarExcel() {
    const cotizaciones = getCotizaciones().sort((a, b) => b.id - a.id);
    const resumen = cotizaciones.map(c => ({
        ID: c.id,
        Cliente: c.nombre_cliente,
        Fecha: c.fecha,
        'Total ($)': parseFloat(c.total)
    }));
    const detalle = [];
    cotizaciones.forEach(c => {
        (c.detalles || []).forEach(d => {
            detalle.push({
                'Cotización': c.id,
                Cliente: c.nombre_cliente,
                Fecha: c.fecha,
                SKU: d.sku,
                Equipo: d.nombre,
                Cantidad: d.cantidad,
                'Precio Línea ($)': parseFloat(d.precio_linea)
            });
        });
    });

    const wb = XLSX.utils.book_new();
    const ws1 = XLSX.utils.json_to_sheet(resumen.length ? resumen : [{ ID: '', Cliente: 'Sin datos', Fecha: '', 'Total ($)': '' }]);
    const ws2 = XLSX.utils.json_to_sheet(detalle.length ? detalle : [{ 'Cotización': '', Cliente: 'Sin datos', Fecha: '', SKU: '', Equipo: '', Cantidad: '', 'Precio Línea ($)': '' }]);
    XLSX.utils.book_append_sheet(wb, ws1, 'Cotizaciones');
    XLSX.utils.book_append_sheet(wb, ws2, 'Detalle');
    XLSX.writeFile(wb, `reporte_cotizaciones_${dateStamp()}.xlsx`);
}

// ===================== UTIL =====================
function formatNow() {
    const d = new Date();
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}
function dateStamp() {
    const d = new Date();
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}_${pad(d.getHours())}${pad(d.getMinutes())}${pad(d.getSeconds())}`;
}
function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
