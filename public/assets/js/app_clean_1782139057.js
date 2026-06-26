// ============================================
// FUNCIONES BÁSICAS
// ============================================
function toggleMenu(element) {
    const item = element.parentElement;
    const wasActive = item.classList.contains('active');
    document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
    if (!wasActive) item.classList.add('active');
}

function toast(msg, type = '') {
    const t = document.getElementById('toast');
    if (t) {
        t.textContent = msg;
        t.className = 'toast show ' + type;
        setTimeout(() => t.classList.remove('show'), 3000);
    }
}

async function api(endpoint, data = {}, method = 'POST', isFormData = false) {
    const opts = { method };
    if (method !== 'GET') {
        if (isFormData) {
            opts.body = data;
        } else {
            opts.headers = { 'Content-Type': 'application/json' };
            opts.body = JSON.stringify(data);
        }
    }
    const res = await fetch(`api/${endpoint}.php`, opts);
    return await res.json();
}

// ============================================
// CLIENTE: CUENTA - REDIRECCIÓN SIMPLE
// ============================================
function abrirEditarCuenta() {
    window.location.href = 'editar-cuenta.html';
}
