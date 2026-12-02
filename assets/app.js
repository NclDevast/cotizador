const modalEquipo = new bootstrap.Modal(document.getElementById('modalEquipo'));
const modalHistorial = new bootstrap.Modal(document.getElementById('modalHistorial'));
let inventarioGlobal = [];
let carrito = [];

document.addEventListener('DOMContentLoaded', () => {
    cargarEquipos();
    renderizarCarrito();
});

async function cargarEquipos() {
    try {
        const res = await fetch('api/equipos.php');
        inventarioGlobal = await res.json();
        renderizarTabla(inventarioGlobal);
    } catch (error) {
        console.error("Error al cargar el inventario: ", error);
        document.getElementById('tablaEquipos').innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error de conexión con el servidor.</td></tr>';
    }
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
            <td>
                <span class="badge ${sinStock ? 'bg-danger' : 'bg-light text-dark border'}">${stock} unid.</span>
            </td>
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
        html = '<tr><td colspan="6" class="text-center text-muted">No se encontraron equipos en el inventario.</td></tr>';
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

async function guardarEquipo() {
    const id = document.getElementById('eq_id').value;
    const datos = {
        id: id,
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

    const verboHTTP = id ? 'PUT' : 'POST';
    const res = await fetch('api/equipos.php', {
        method: verboHTTP,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.estado === 'error') {
        alert(data.mensaje || 'No se pudo guardar el equipo.');
        return;
    }

    modalEquipo.hide();
    document.getElementById('buscador').value = '';
    await cargarEquipos();
}

async function eliminarEquipo(id) {
    if (!confirm("¿Estás seguro de eliminar este equipo de forma permanente?")) return;
    const res = await fetch(`api/equipos.php?id=${id}`, { method: 'DELETE' });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || data.estado === 'error') {
        alert(data.mensaje || 'No se pudo eliminar el equipo.');
        return;
    }
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
    document.getElementById('buscador').value = '';
    await cargarEquipos();
}

// ===================== CARRITO =====================
function agregarAlCarrito(id) {
    const eq = inventarioGlobal.find(e => parseInt(e.id, 10) === parseInt(id, 10));
    if (!eq) return;
    const stock = parseInt(eq.stock, 10);
    const existente = carrito.find(i => i.id === eq.id);

    if (existente) {
        if (existente.cantidad >= stock) {
            alert('No hay más stock disponible para este equipo.');
            return;
        }
        existente.cantidad += 1;
        existente.subtotal = existente.cantidad * existente.precio_unitario;
    } else {
        if (stock <= 0) {
            alert('Equipo sin stock.');
            return;
        }
        carrito.push({
            id: eq.id,
            sku: eq.sku,
            nombre: `${eq.marca} ${eq.modelo}`,
            precio_unitario: parseFloat(eq.precio_unitario),
            cantidad: 1,
            subtotal: parseFloat(eq.precio_unitario),
            stock: stock
        });
    }
    renderizarCarrito();
}

function cambiarCantidad(id, delta) {
    const item = carrito.find(i => i.id === id);
    if (!item) return;
    const nueva = item.cantidad + delta;
    if (nueva <= 0) {
        quitarDelCarrito(id);
        return;
    }
    if (nueva > item.stock) {
        alert('No hay más stock disponible para este equipo.');
        return;
    }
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

function calcularTotal() {
    return carrito.reduce((acc, item) => acc + item.subtotal, 0);
}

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
                <button class="btn btn-sm btn-link text-danger p-0" onclick="quitarDelCarrito(${item.id})" title="Quitar">
                    <i class="bi bi-x-lg"></i>
                </button>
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

async function generarFactura() {
    if (carrito.length === 0) {
        alert('El carrito está vacío.');
        return;
    }
    const cliente = document.getElementById('clienteNombre').value.trim() || 'Consumidor Final';
    const total = calcularTotal();

    const payload = {
        cliente: cliente,
        total: total,
        carrito: carrito.map(item => ({
            id: item.id,
            cantidad: item.cantidad,
            subtotal: item.subtotal
        }))
    };

    const btn = document.getElementById('btnGenerarFactura');
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generando...';

    try {
        const res = await fetch('api/cotizar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || data.estado !== 'exito') {
            alert(data.mensaje || 'No se pudo generar la factura.');
            return;
        }

        carrito = [];
        document.getElementById('clienteNombre').value = '';
        renderizarCarrito();
        await cargarEquipos();

        // Abrir factura PDF
        window.open(`reportes/factura_pdf.php?id=${data.id}`, '_blank');
        alert(`Factura #${data.id} generada correctamente.`);
    } catch (e) {
        console.error(e);
        alert('Error de comunicación con el servidor.');
    } finally {
        btn.disabled = carrito.length === 0;
        btn.innerHTML = original;
    }
}

// ===================== HISTORIAL =====================
async function verHistorial() {
    const tbody = document.getElementById('tablaHistorial');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Cargando...</td></tr>';
    modalHistorial.show();
    try {
        const res = await fetch('api/historial.php');
        const data = await res.json();
        if (!Array.isArray(data) || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay cotizaciones registradas.</td></tr>';
            return;
        }
        tbody.innerHTML = data.map(c => `
            <tr>
                <td class="fw-bold">#${c.id}</td>
                <td>${escapeHtml(c.nombre_cliente || 'Consumidor Final')}</td>
                <td>${escapeHtml(c.fecha || '')}</td>
                <td class="fw-bold text-success">$${parseFloat(c.total).toFixed(2)}</td>
                <td class="text-center">
                    <a class="btn btn-sm btn-outline-danger me-1" href="reportes/factura_pdf.php?id=${c.id}" target="_blank" title="PDF">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                    </a>
                </td>
            </tr>
        `).join('');
    } catch (e) {
        console.error(e);
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error al cargar historial.</td></tr>';
    }
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
