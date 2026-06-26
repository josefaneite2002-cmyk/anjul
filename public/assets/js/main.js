function toggleMenu(element) {
    const item = element.parentElement;
    const wasActive = item.classList.contains('active');
    document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
    if (!wasActive) item.classList.add('active');
}

// ============================================
// UTILIDADES
// ============================================

function showTab(grupo, tab) {
    document.querySelectorAll(`[id^="${grupo}-"]`).forEach(el => el.classList.remove('active'));
    document.getElementById(`${grupo}-${tab}`).classList.add('active');
    
    const parent = document.getElementById(`content-${grupo}`) || 
                   document.getElementById(`form-${grupo}`) || 
                   document.querySelector(`.menu-item.active .form-accordion`);
    if (parent) {
        parent.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        event.target.classList.add('active');
    }
    
    // Cargar datos al cambiar de tab
    if (grupo === 'usuarios' && tab === 'listar') cargarUsuarios();
    if (grupo === 'planes' && tab === 'listar') cargarPlanes();
    if (grupo === 'tipos' && tab === 'listar') cargarTiposDocumento();
    if (grupo === 'resenas' && tab === 'listar') cargarResenas();
    if (grupo === 'docs' && tab === 'listar') cargarMisDocumentos();
}

function toast(msg, type = '') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast show ' + type;
    setTimeout(() => t.classList.remove('show'), 3000);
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

function badgeEstado(estado) {
    const map = {
        'vigente': 'badge-vigente',
        'vencido': 'badge-vencido',
        'proximo_vencer': 'badge-proximo',
        'pendiente': 'badge-proximo',
        'en_proceso': 'badge-proximo',
        'aprobada': 'badge-vigente',
        'completada': 'badge-vigente',
        'rechazada': 'badge-vencido',
        'pagada': 'badge-vigente',
        'anulada': 'badge-vencido'
    };
    return `<span class="badge ${map[estado] || ''}">${estado}</span>`;
}

// ============================================
// ADMINISTRADOR: USUARIOS
// ============================================
async function crearUsuario(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    const r = await api('usuarios', { accion: 'crear', ...data });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) {
        e.target.reset();
        cargarUsuarios();
    }
}

async function cargarUsuarios() {
    const r = await api('usuarios', { accion: 'listar' }, 'POST');
    if (!r.ok) return;
    
    // Actualizar contenedor de Configuración > Cuentas
    const contConfig = document.getElementById('lista-usuarios');
    if (contConfig) {
        let html = '<div class="table-responsive"><table class="tabla-admin"><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Acciones</th></tr></thead><tbody>';
        r.usuarios.forEach(u => {
            html += `<tr>
                <td>${u.nombre} ${u.apellido}</td>
                <td>${u.correo}</td>
                <td>${u.rol_nombre}</td>
                <td>
                    <button class="btn-submit" style="padding:5px 10px;font-size:.75rem;" onclick="editarUsuario(${u.id})">✏️</button>
                    <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarUsuario(${u.id})">🗑️</button>
                </td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        contConfig.innerHTML = html;
    }
    
    // Actualizar contenedor de Usuarios > Listar
    const contUsuarios = document.getElementById('tabla-usuarios');
    if (contUsuarios) {
        let html = '<div class="table-responsive"><table class="tabla-admin"><thead><tr><th>Cédula</th><th>Nombre</th><th>Apellido</th><th>Correo</th><th>Teléfono</th><th>Rol</th><th>Acciones</th></tr></thead><tbody>';
        r.usuarios.forEach(u => {
            html += `<tr>
                <td>${u.cedula || 'N/A'}</td>
                <td>${u.nombre}</td>
                <td>${u.apellido}</td>
                <td>${u.correo}</td>
                <td>${u.telefono || 'N/A'}</td>
                <td>${u.rol_nombre}</td>
                <td>
                    <button class="btn-submit" style="padding:5px 10px;font-size:.75rem;" onclick="editarUsuario(${u.id})">✏️ Editar</button>
                    <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarUsuario(${u.id})">🗑️ Eliminar</button>
                </td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        contUsuarios.innerHTML = html;
    }
}

async function editarUsuario(id) {
    const r = await api('usuarios', { accion: 'obtener', id }, 'POST');
    if (!r.ok) {
        toast(r.mensaje || 'Error al cargar usuario', 'error');
        return;
    }
    
    const u = r.usuario;
    const nuevoNombre = prompt('Nombre:', u.nombre);
    if (nuevoNombre === null) return;
    
    const nuevoApellido = prompt('Apellido:', u.apellido);
    if (nuevoApellido === null) return;
    
    const nuevoCorreo = prompt('Correo:', u.correo);
    if (nuevoCorreo === null) return;
    
    const nuevoTelefono = prompt('Teléfono:', u.telefono || '');
    if (nuevoTelefono === null) return;
    
    const nuevaCedula = prompt('Cédula:', u.cedula || '');
    if (nuevaCedula === null) return;
    
    const cambiarPassword = confirm('¿Desea cambiar la contraseña?');
    let nuevaPassword = '';
    if (cambiarPassword) {
        nuevaPassword = prompt('Nueva contraseña (dejar vacío para no cambiar):', '');
        if (nuevaPassword === null) return;
    }
    
    const nuevoRol = prompt('Rol (1=Admin, 2=Vendedor, 3=Cliente, 4=Visor):', u.rol_id);
    if (nuevoRol === null) return;
    
    const data = {
        accion: 'editar',
        id: id,
        nombre: nuevoNombre,
        apellido: nuevoApellido,
        correo: nuevoCorreo,
        telefono: nuevoTelefono,
        cedula: nuevaCedula,
        rol_id: nuevoRol
    };
    
    if (nuevaPassword && nuevaPassword.trim() !== '') {
        data.password = nuevaPassword;
    }
    
    const result = await api('usuarios', data, 'POST');
    toast(result.mensaje || (result.ok ? 'Usuario actualizado' : 'Error'), result.ok ? 'success' : 'error');
    if (result.ok) cargarUsuarios();
}

async function eliminarUsuario(id) {
    if (!confirm('¿Está seguro de eliminar este usuario? Esta acción no se puede deshacer.')) return;
    const r = await api('usuarios', { accion: 'eliminar', id }, 'POST');
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarUsuarios();
}

// ============================================
// ADMINISTRADOR: PLANES
// ============================================
async function crearPlan(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    const r = await api('planes', { accion: 'crear_admin', ...data });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) { e.target.reset(); cargarPlanes(); }
}

async function cargarPlanes() {
    const r = await api('planes', { accion: 'listar_admin' }, 'POST');
    const cont = document.getElementById('lista-planes');
    if (!r.ok || !cont) return;
    
    let html = '';
    r.planes.forEach(p => {
        html += `<div class="list-item">
            <div class="list-item-info">
                <strong>${p.nombre}</strong>
                <small>$${p.precio} - ${p.categoria}</small>
            </div>
            <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarPlan(${p.id})">🗑️</button>
        </div>`;
    });
    cont.innerHTML = html;
}

async function cargarPlanesAdmin() {
    const r = await api('planes', { accion: 'listar_admin' }, 'POST');
    const cont = document.getElementById('lista-planes-admin');
    if (!r.ok || !cont) return;
    let html = '';
    r.planes.forEach(p => {
        html += `<div class="list-item">
            <div class="list-item-info">
                <strong>${p.nombre}</strong>
                <small>$${p.precio} - ${p.categoria}</small>
            </div>
        </div>`;
    });
    cont.innerHTML = html;
}

async function eliminarPlan(id) {
    if (!confirm('¿Eliminar plan?')) return;
    const r = await api('planes', { accion: 'eliminar', id });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarPlanes();
}

// ============================================
// ADMINISTRADOR: TIPOS DE DOCUMENTO
// ============================================
async function crearTipoDocumento(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    const r = await api('tipos_documento', { accion: 'crear', ...data });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) { e.target.reset(); cargarTiposDocumento(); cargarTiposDocumentoSelect(); }
}

async function cargarTiposDocumento() {
    const r = await api('tipos_documento', { accion: 'listar' }, 'POST');
    const cont = document.getElementById('lista-tipos');
    if (!r.ok || !cont) return;
    let html = '';
    r.tipos.forEach(t => {
        html += `<div class="list-item">
            <div class="list-item-info">
                <strong>${t.nombre}</strong>
                <small>Código: ${t.codigo}</small>
            </div>
            <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarTipo(${t.id})">🗑️</button>
        </div>`;
    });
    cont.innerHTML = html;
}

async function eliminarTipo(id) {
    if (!confirm('¿Eliminar tipo de documento?')) return;
    const r = await api('tipos_documento', { accion: 'eliminar', id });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarTiposDocumento();
}

async function cargarTiposDocumentoSelect(selectId = 'resena-tipo') {
    const r = await api('tipos_documento', { accion: 'listar' }, 'POST');
    const sel = document.getElementById(selectId);
    if (!sel || !r.ok) return;
    if (selectId === 'select-tipo-doc') sel.innerHTML = '<option value="">-- Seleccionar --</option>';
    r.tipos.forEach(t => {
        sel.innerHTML += `<option value="${t.id}">${t.nombre}</option>`;
    });
}

// ============================================
// ADMINISTRADOR: RESEÑAS
// ============================================
async function guardarResena(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    const r = await api('resenas', { accion: 'guardar', ...data });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarResenas();
}

async function cargarResenaExistente() {
    const tipoId = document.getElementById('resena-tipo').value;
    if (!tipoId) return;
    const r = await api('resenas', { accion: 'obtener_por_tipo', tipo_documento_id: tipoId }, 'POST');
    if (r.ok && r.resena) {
        document.getElementById('resena-titulo').value = r.resena.titulo || '';
        document.getElementById('resena-contenido').value = r.resena.contenido || '';
    } else {
        document.getElementById('resena-titulo').value = '';
        document.getElementById('resena-contenido').value = '';
    }
}

async function cargarResenas() {
    const r = await api('resenas', { accion: 'listar' }, 'POST');
    const cont = document.getElementById('lista-resenas');
    if (!r.ok || !cont) return;
    let html = '';
    r.resenas.forEach(re => {
        html += `<div class="list-item" style="flex-direction:column;align-items:flex-start;">
            <div class="list-item-info">
                <strong>${re.tipo_nombre}</strong>
                <small>${re.titulo || 'Sin título'}</small>
            </div>
            <p style="font-size:.85rem;color:#555;margin-top:5px;">${re.contenido}</p>
        </div>`;
    });
    cont.innerHTML = html || '<p style="font-size:.85rem;color:#666;">No hay reseñas creadas</p>';
}

// ============================================
// ADMINISTRADOR: SOLICITUDES GLOBALES
// ============================================
async function cargarSolicitudesAdmin() {
    const r = await api('solicitudes', { accion: 'listar_admin' }, 'POST');
    const cont = document.getElementById('lista-solicitudes-admin');
    if (!r.ok || !cont) return;
    let html = '';
    r.solicitudes.forEach(s => {
        html += `<div class="list-item" style="flex-direction:column;align-items:flex-start;">
            <div class="list-item-info">
                <strong>Vendedor: ${s.vendedor_nombre || 'N/A'}</strong>
                <small>📧 ${s.correo} | 📞 ${s.telefono}</small>
            </div>
            <div style="margin-top:5px;">${badgeEstado(s.estatus)} <small style="color:#888;">${s.created_at}</small></div>
        </div>`;
    });
    cont.innerHTML = html || '<p style="font-size:.85rem;color:#666;">No hay solicitudes</p>';
}

// ============================================
// VENDEDOR: SOLICITUDES
// ============================================
async function crearSolicitud(formId) {
    event.preventDefault();
    const form = document.getElementById(formId);
    const fd = new FormData(form);
    const res = await fetch('api/solicitudes.php', { method: 'POST', body: fd });
    const r = await res.json();
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) { form.reset(); cargarMisSolicitudes(); }
}

async function cargarMisSolicitudes() {
    const r = await api('solicitudes', { accion: 'mis_solicitudes' }, 'POST');
    const cont = document.getElementById('mis-solicitudes');
    if (!r.ok || !cont) return;
    
    const grupos = {};
    r.solicitudes.forEach(s => {
        if (!grupos[s.estatus]) grupos[s.estatus] = [];
        grupos[s.estatus].push(s);
    });
    
    let html = '';
    for (const est in grupos) {
        html += `<div class="status-group">
            <div class="status-group-title">
                <span>${est.toUpperCase()}</span>
                <span>${grupos[est].length}</span>
            </div>
            <div class="status-group-content">`;
        grupos[est].forEach(s => {
            html += `<div class="list-item">
                <div class="list-item-info">
                    <strong>📧 ${s.correo}</strong>
                    <small>📞 ${s.telefono} | ${s.created_at}</small>
                </div>
                ${s.archivo_licencia ? `<a href="uploads/${s.archivo_licencia}" target="_blank" class="btn-submit" style="padding:5px 10px;font-size:.75rem;text-decoration:none;">👁️</a>` : ''}
            </div>`;
        });
        html += '</div></div>';
    }
    cont.innerHTML = html || '<p style="font-size:.85rem;color:#666;">No tienes solicitudes aún</p>';
}

// ============================================
// VENDEDOR: COMISIONES
// ============================================
async function cargarComisiones(filtro = 'todas') {
    const r = await api('comisiones', { accion: 'mis_comisiones', filtro }, 'POST');
    const cont = document.getElementById('lista-comisiones');
    if (!r.ok || !cont) return;
    
    let total = 0;
    let html = '';
    r.comisiones.forEach(c => {
        total += parseFloat(c.monto);
        html += `<div class="list-item">
            <div class="list-item-info">
                <strong>$${c.monto}</strong>
                <small>${c.created_at}</small>
            </div>
            ${badgeEstado(c.estatus)}
        </div>`;
    });
    html += `<div class="list-item" style="background:var(--card-green);color:white;">
        <div class="list-item-info"><strong>TOTAL</strong></div>
        <strong>$${total.toFixed(2)}</strong>
    </div>`;
    cont.innerHTML = html;
}

function filtrarComisiones(filtro) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
    cargarComisiones(filtro);
}

// ============================================
// CLIENTE: DOCUMENTOS
// ============================================
async function subirDocumento(formId) {
    event.preventDefault();
    const form = document.getElementById(formId);
    const fd = new FormData(form);
    const res = await fetch('api/documentos.php', { method: 'POST', body: fd });
    const r = await res.json();
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) { form.reset(); cargarMisDocumentos(); }
}

async function cargarMisDocumentos() {
    const r = await api('documentos', {}, 'GET');
    const cont = document.getElementById('lista-mis-documentos');
    if (!r.ok || !cont) return;
    
    let html = '';
    r.documentos.forEach(d => {
        const venc = new Date(d.fecha_vencimiento);
        const hoy = new Date();
        const dias = Math.ceil((venc - hoy) / (1000*60*60*24));
        let estado = 'vigente';
        if (dias < 0) estado = 'vencido';
        else if (dias <= 7) estado = 'proximo_vencer';
        
        html += `<div class="list-item" style="flex-direction:column;align-items:flex-start;">
            <div class="list-item-info">
                <strong>${d.tipo_nombre}</strong>
                <small>Vence: ${d.fecha_vencimiento} (${dias} días)</small>
            </div>
            <div style="margin-top:5px;">${badgeEstado(estado)}
                <a href="uploads/${d.ruta_archivo}" target="_blank" class="btn-submit" style="padding:5px 10px;font-size:.75rem;text-decoration:none;margin-left:5px;">👁️ Ver</a>
                <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;margin-left:5px;" onclick="eliminarDocumento(${d.id})">🗑️</button>
            </div>
        </div>`;
    });
    cont.innerHTML = html || '<p style="font-size:.85rem;color:#666;">No tienes documentos</p>';
}

async function eliminarDocumento(id) {
    if (!confirm('¿Eliminar documento?')) return;
    const r = await api('documentos', { accion: 'eliminar', id });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarMisDocumentos();
}

// ============================================
// CLIENTE: PLANES
// ============================================
async function cargarPlanesCliente() {
    const r = await api('planes', {}, 'GET');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok || !cont) return;
    let html = '';
    r.planes.forEach(p => {
        html += `<div class="plan-card">
            <div class="plan-name">${p.nombre}</div>
            <div class="plan-price">$${p.precio}</div>
            <div class="plan-desc">${p.descripcion || p.categoria}</div>
            <button class="btn-submit btn-gold" onclick="contratarPlan(${p.id})">Activar</button>
        </div>`;
    });
    cont.innerHTML = html;
}

async function contratarPlan(planId) {
    if (!confirm('¿Contratar este plan?')) return;
    const r = await api('planes', { accion: 'contratar', plan_id: planId });
    toast(r.mensaje, r.ok ? 'success' : 'error');
}

// ============================================
// CLIENTE: CUENTA
// ============================================
async function abrirEditarCuenta() {
    try {
        const r = await api('cuenta', { accion: 'obtener' }, 'POST');
        
        if (!r.ok) {
            toast(r.mensaje || 'Error al cargar datos', 'error');
            return;
        }
        
        const user = r.usuario;
        
        const modal = document.createElement('div');
        modal.className = 'modal-custom active';
        modal.id = 'modal-editar-cuenta';
        modal.innerHTML = `
            <div class="modal-box" style="background: #f4f1ea !important; color: #143d30 !important;">
                <span class="modal-close" onclick="cerrarModalEditarCuenta()" style="color: #143d30 !important;">&times;</span>
                <h2 style="color: #143d30 !important; margin-bottom: 20px; text-align: center;">✏️ Editar Mis Datos</h2>
                
                <form onsubmit="guardarEditarCuenta(event)">
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Cédula</label>
                        <input type="text" name="cedula" value="${user.cedula || ''}" required style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                    </div>
                    
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Nombre</label>
                        <input type="text" name="nombre" value="${user.nombre}" required style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                    </div>
                    
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Apellido</label>
                        <input type="text" name="apellido" value="${user.apellido}" required style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                    </div>
                    
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Correo</label>
                        <input type="email" name="correo" value="${user.correo}" required style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                    </div>
                    
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Teléfono</label>
                        <input type="tel" name="telefono" value="${user.telefono || ''}" required style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                    </div>
                    
                    <div class="input-group">
                        <label style="color: #143d30 !important; font-weight: bold; display: block; margin-bottom: 5px;">Cambiar contraseña (opcional)</label>
                        <input type="password" name="password" placeholder="••••••••" style="width: 100%; padding: 12px; background: white !important; color: #143d30 !important; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem;">
                        <small style="color: #666 !important; font-size: 0.8rem; display: block; margin-top: 5px;">Mínimo 8 caracteres</small>
                    </div>
                    
                    <button type="submit" class="btn-submit" style="margin-top: 20px; width: 100%; padding: 14px; background: linear-gradient(135deg, #be9e72, #9e7f55) !important; color: #143d30 !important; border: none; border-radius: 12px; font-size: 1.1rem; font-weight: bold; cursor: pointer;">
                        💾 Guardar Cambios
                    </button>
                </form>
            </div>
        `;
        
        document.body.appendChild(modal);
        
    } catch (e) {
        console.error('Error:', e);
        toast('Error al cargar datos', 'error');
    }
}

, 'POST');
        
        if (!r.ok) {
            toast(r.mensaje || 'Error al cargar datos', 'error');
            return;
        }
        
        const user = r.usuario;
        
        const modal = document.createElement('div');
        modal.className = 'modal-custom active';
        modal.id = 'modal-editar-cuenta';
        modal.innerHTML = `
            <div class="modal-box">
                <span class="modal-close" onclick="cerrarModalEditarCuenta()">&times;</span>
                <h2 style="color: var(--card-green); margin-bottom: 20px; text-align: center;">✏️ Editar Mis Datos</h2>
                
                <form onsubmit="guardarEditarCuenta(event)">
                    <div class="input-group">
                        <label>Cédula</label>
                        <input type="text" name="cedula" value="${user.cedula || ''}" required>
                    </div>
                    <div class="input-group">
                        <label>Nombre</label>
                        <input type="text" name="nombre" value="${user.nombre}" required>
                    </div>
                    <div class="input-group">
                        <label>Apellido</label>
                        <input type="text" name="apellido" value="${user.apellido}" required>
                    </div>
                    <div class="input-group">
                        <label>Correo</label>
                        <input type="email" name="correo" value="${user.correo}" required>
                    </div>
                    <div class="input-group">
                        <label>Teléfono</label>
                        <input type="tel" name="telefono" value="${user.telefono || ''}" required>
                    </div>
                    <div class="input-group">
                        <label>Cambiar contraseña (opcional)</label>
                        <input type="password" name="password" placeholder="••••••••">
                        <small style="color: #666; font-size: 0.8rem;">Mínimo 8 caracteres</small>
                    </div>
                    <button type="submit" class="btn-submit" style="margin-top: 15px; width: 100%;">💾 Guardar Cambios</button>
                </form>
            </div>
        `;
        
        document.body.appendChild(modal);
        
    } catch (e) {
        console.error('Error:', e);
        toast('Error al cargar datos', 'error');
    }
}

function cerrarModalEditarCuenta() {
    const modal = document.getElementById('modal-editar-cuenta');
    if (modal) modal.remove();
}

async function guardarEditarCuenta(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    
    if (data.password && data.password.trim() !== '') {
        if (data.password.length < 8) {
            toast('❌ La contraseña debe tener al menos 8 caracteres', 'error');
            return;
        }
    } else {
        delete data.password;
    }
    
    const r = await api('cuenta', { accion: 'actualizar', ...data }, 'POST');
    
    if (r.ok) {
        toast('✅ Datos actualizados correctamente', 'success');
        cerrarModalEditarCuenta();
        setTimeout(() => location.reload(), 1500);
    } else {
        toast(r.mensaje || 'Error al actualizar', 'error');
    }
}

document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-custom')) {
        cerrarModalEditarCuenta();
    }
});


// ============================================
// VISOR (CLIENTE Y VISOR)
// ============================================
async function cargarVisor() {
    const r = await api('visor', {}, 'GET');
    const cont = document.getElementById('visor-documentos');
    if (!r.ok || !cont) return;
    
    let html = '';
    if (r.documentos.length === 0) {
        html = '<p style="font-size:.85rem;color:#666;text-align:center;">No hay documentos para mostrar</p>';
    }
    
    r.documentos.forEach(d => {
        const esImagen = d.tipo_archivo === 'image';
        const preview = esImagen 
            ? `<img src="uploads/${d.ruta_archivo}" class="visor-doc-preview" alt="${d.tipo_nombre}">`
            : `<iframe src="uploads/${d.ruta_archivo}" class="visor-doc-preview pdf-preview"></iframe>`;
        
        html += `<div class="visor-doc">
            <div class="visor-doc-header">
                <h4>${d.tipo_nombre}</h4>
                ${badgeEstado(d.estado || 'vigente')}
            </div>
            ${preview}
            ${d.resena_contenido ? `
                <div class="visor-resena">
                    <strong>📝 ${d.resena_titulo || 'Información'}</strong>
                    ${d.resena_contenido}
                </div>
            ` : ''}
            <div style="margin-top:8px;font-size:.8rem;color:#888;">
                Vence: ${d.fecha_vencimiento}
            </div>
        </div>`;
    });
    cont.innerHTML = html;
}
// ============================================
// CLIENTE: CUENTA - EDICIÓN COMPLETA
// ============================================





document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-custom')) {
        cerrarModalEditarCuenta();
    }
});

// ============================================
// CLIENTE: CUENTA - EDICIÓN COMPLETA
// ============================================






document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-custom')) {
        cerrarModalEditarCuenta();
    }
});
