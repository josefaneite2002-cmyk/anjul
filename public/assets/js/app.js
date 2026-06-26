// ============================================
// UTILIDADES
// ============================================
function toggleMenu(element) {
    const item = element.parentElement;
    const wasActive = item.classList.contains('active');
    document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
    if (!wasActive) item.classList.add('active');
}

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
        'SOLICITADA': 'badge-proximo',
        'EN PROCESO': 'badge-proximo',
        'CONCILIADA': 'badge-vigente',
        'PERSONALIZADA': 'badge-proximo',
        'LISTA PARA RETIRAR': 'badge-vigente',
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
    
    const contConfig = document.getElementById('lista-usuarios');
    if (contConfig) {
        let html = '<div class="table-responsive"><table class="tabla-admin"><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Comisión</th><th>Acciones</th></tr></thead><tbody>';
        r.usuarios.forEach(u => {
            html += `<tr>
                <td>${u.nombre} ${u.apellido}</td>
                <td>${u.correo}</td>
                <td>${u.rol_nombre}</td>
                <td>${u.porcentaje_comision || 0}%</td>
                <td>
                    <button class="btn-submit" style="padding:5px 10px;font-size:.75rem;" onclick="editarUsuario(${u.id})">✏️</button>
                    <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarUsuario(${u.id})">🗑️</button>
                </td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        contConfig.innerHTML = html;
    }
    
    const contUsuarios = document.getElementById('tabla-usuarios');
    if (contUsuarios) {
        let html = '<div class="table-responsive"><table class="tabla-admin"><thead><tr><th>Cédula</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Comisión</th><th>Acciones</th></tr></thead><tbody>';
        r.usuarios.forEach(u => {
            html += `<tr>
                <td>${u.cedula || 'N/A'}</td>
                <td>${u.nombre} ${u.apellido}</td>
                <td>${u.correo}</td>
                <td>${u.rol_nombre}</td>
                <td>${u.porcentaje_comision || 0}%</td>
                <td>
                    <button class="btn-submit" style="padding:5px 10px;font-size:.75rem;" onclick="editarUsuario(${u.id})">✏️</button>
                    <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;" onclick="eliminarUsuario(${u.id})">️</button>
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
    
    const nuevaComision = prompt('Porcentaje de comisión (%):', u.porcentaje_comision || 0);
    if (nuevaComision === null) return;
    
    const data = {
        accion: 'editar',
        id: id,
        nombre: nuevoNombre,
        apellido: nuevoApellido,
        correo: nuevoCorreo,
        telefono: nuevoTelefono,
        cedula: nuevaCedula,
        rol_id: nuevoRol,
        porcentaje_comision: nuevaComision
    };
    
    if (nuevaPassword && nuevaPassword.trim() !== '') {
        data.password = nuevaPassword;
    }
    
    const result = await api('usuarios', data, 'POST');
    toast(result.mensaje || (result.ok ? 'Usuario actualizado' : 'Error'), result.ok ? 'success' : 'error');
    if (result.ok) cargarUsuarios();
}

async function eliminarUsuario(id) {
    if (!confirm('¿Está seguro de eliminar este usuario?')) return;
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
                <small>$${p.precio}</small>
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
    cont.innerHTML = html || '<p style="font-size:.85rem;color:#666;">No hay reseñas</p>';
}

// ============================================
// ADMINISTRADOR: SOLICITUDES (CON FILTROS Y CONCILIACIÓN)
// ============================================
async function cargarSolicitudesAdmin(filtro = 'todas') {
    const r = await api('solicitudes', { accion: 'listar_admin', filtro: filtro }, 'POST');
    const cont = document.getElementById('lista-solicitudes-admin');
    if (!r.ok || !cont) return;
    
    if (r.solicitudes.length === 0) {
        cont.innerHTML = '<p style="font-size:.85rem;color:#666;text-align:center;padding:15px;">No hay solicitudes</p>';
        return;
    }
    
    let html = '';
    r.solicitudes.forEach(s => {
        const esPago = s.cliente_id && s.plan_nombre;
        const puedeConciliar = s.estatus === 'SOLICITADA' || s.estatus === 'EN PROCESO';
        
        html += `<div class="list-item" style="flex-direction:column;align-items:flex-start;padding:15px;">
            <div style="width:100%;display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong style="color:var(--card-green);">${esPago ? '💳 ' + s.plan_nombre : '📄 Solicitud de Impresión'}</strong>
                ${badgeEstado(s.estatus)}
            </div>
            
            ${esPago ? `
                <div style="width:100%;font-size:.85rem;line-height:1.6;">
                    <div><strong>Cliente:</strong> ${s.cliente_nombre || 'N/A'} (${s.correo})</div>
                    <div><strong>Vendedor:</strong> ${s.vendedor_nombre || 'Directo'}</div>
                    <div><strong>Cédula Pagador:</strong> ${s.cedula_pagador || 'N/A'}</div>
                    <div><strong>Banco:</strong> ${s.banco_pagador || 'N/A'}</div>
                    <div><strong>Referencia:</strong> ${s.referencia || 'N/A'}</div>
                    <div><strong>Comisión:</strong> $${parseFloat(s.comision_vendedor || 0).toFixed(2)}</div>
                    <div><strong>Punto:</strong> ${s.punto_comercializacion || 'No asignado'}</div>
                    <div><strong>Fecha:</strong> ${s.created_at}</div>
                </div>
                
                ${puedeConciliar ? `
                    <div style="width:100%;margin-top:10px;display:flex;gap:5px;flex-wrap:wrap;">
                        <button class="btn-submit" style="flex:1;padding:8px;font-size:.8rem;" onclick="conciliarSolicitud(${s.id})">✅ Conciliar</button>
                        <button class="btn-submit" style="flex:1;padding:8px;font-size:.8rem;background:linear-gradient(135deg,#f39c12,#e67e22);" onclick="cambiarEstatusSolicitud(${s.id}, 'EN PROCESO')">⏳ En Proceso</button>
                        <button class="btn-submit" style="flex:1;padding:8px;font-size:.8rem;background:linear-gradient(135deg,#8e44ad,#9b59b6);" onclick="cambiarEstatusSolicitud(${s.id}, 'PERSONALIZADA')">🎨 Personalizar</button>
                        <button class="btn-submit" style="flex:1;padding:8px;font-size:.8rem;background:linear-gradient(135deg,#16a085,#1abc9c);" onclick="cambiarEstatusSolicitud(${s.id}, 'LISTA PARA RETIRAR')">📦 Lista Retirar</button>
                    </div>
                ` : ''}
            ` : `
                <div style="width:100%;font-size:.85rem;">
                    <div> ${s.correo} | 📞 ${s.telefono}</div>
                    <div style="color:#888;font-size:.75rem;">${s.created_at}</div>
                </div>
            `}
        </div>`;
    });
    cont.innerHTML = html;
}

async function conciliarSolicitud(id) {
    const punto = prompt('Punto de comercialización:');
    if (punto === null) return;
    
    if (!confirm('¿Conciliar esta solicitud? Se generará el QR y se enviará correo al cliente.')) return;
    
    const r = await api('solicitudes', { 
        accion: 'conciliar', 
        id: id, 
        punto_comercializacion: punto 
    }, 'POST');
    
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarSolicitudesAdmin();
}

async function cambiarEstatusSolicitud(id, nuevoEstatus) {
    if (!confirm(`¿Cambiar estatus a "${nuevoEstatus}"?`)) return;
    
    const r = await api('solicitudes', { 
        accion: 'cambiar_estatus', 
        id: id, 
        estatus: nuevoEstatus 
    }, 'POST');
    
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarSolicitudesAdmin();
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

function filtrarComisiones(filtro, event) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (event && event.target) {
        event.target.classList.add('active');
    }
    cargarComisiones(filtro);
}

// ============================================
// CLIENTE: DOCUMENTOS (CON LÍMITE SEGÚN PLAN)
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
    
    // Verificar límite de documentos según plan
    const planInfo = await api('planes', { accion: 'obtener_plan_activo' }, 'POST');
    let maxDocumentos = 0;
    if (planInfo.ok && planInfo.plan) {
        if (planInfo.plan.nombre.includes('PLAN 1') || planInfo.plan.nombre.includes('PLAN 3')) {
            maxDocumentos = 1;
        } else {
            maxDocumentos = 999999; // Ilimitado para Plan 2 y 4
        }
    }
    
    const totalDocumentos = r.documentos.length;
    const puedeSubir = totalDocumentos < maxDocumentos;
    
    let html = '';
    
    // Mostrar advertencia si alcanzó el límite
    if (!puedeSubir && maxDocumentos > 0) {
        html += `<div style="background:#fff3cd;border-left:4px solid #ffc107;padding:15px;margin-bottom:15px;border-radius:8px;">
            <strong>⚠️ Límite alcanzado</strong>
            <p style="margin:5px 0 0 0;font-size:.9rem;">Has alcanzado el límite de ${maxDocumentos} documento(s) con tu plan actual.</p>
        </div>`;
    }
    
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
                <a href="uploads/${d.ruta_archivo}" target="_blank" class="btn-submit" style="padding:5px 10px;font-size:.75rem;text-decoration:none;margin-left:5px;">️ Ver</a>
                <button class="btn-submit btn-danger" style="padding:5px 10px;font-size:.75rem;margin-left:5px;" onclick="eliminarDocumento(${d.id})">🗑️</button>
            </div>
        </div>`;
    });
    
    if (totalDocumentos === 0) {
        html = '<p style="font-size:.85rem;color:#666;text-align:center;padding:20px;">No tienes documentos</p>';
    }
    
    cont.innerHTML = html;
    
    // Deshabilitar botón de subir si alcanzó el límite
    const btnSubir = document.querySelector('#docs-subir button[type="submit"]');
    if (btnSubir) {
        if (!puedeSubir && maxDocumentos > 0) {
            btnSubir.disabled = true;
            btnSubir.textContent = '❌ Límite Alcanzado';
            btnSubir.style.opacity = '0.5';
            btnSubir.style.cursor = 'not-allowed';
        } else {
            btnSubir.disabled = false;
            btnSubir.textContent = '📤 Subir Documento';
            btnSubir.style.opacity = '1';
            btnSubir.style.cursor = 'pointer';
        }
    }
}

async function eliminarDocumento(id) {
    if (!confirm('¿Eliminar documento?')) return;
    const r = await api('documentos', { accion: 'eliminar', id });
    toast(r.mensaje, r.ok ? 'success' : 'error');
    if (r.ok) cargarMisDocumentos();
}

// ============================================
// CLIENTE: PLANES (DISEÑO VERTICAL CON FONDO)
// ============================================
async function cargarPlanesCliente() {
    const r = await api('planes', {}, 'GET');
    const planActivo = await api('planes', { accion: 'obtener_plan_activo' }, 'POST');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok || !cont) return;
    
    let html = '';
    r.planes.forEach(p => {
        const descripcion = p.descripcion || '';
        const features = descripcion.split(/[+\n]/).map(f => f.trim()).filter(f => f);
        const esPlanActivo = planActivo.ok && planActivo.plan && planActivo.plan.id === p.id;
        
        html += `<div class="plan-card-vertical" style="${esPlanActivo ? 'border:3px solid #27ae60;box-shadow:0 0 20px rgba(39,174,96,0.4);' : ''}" onclick="${esPlanActivo ? '' : `abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})`}">
            <div class="plan-content">
                <div class="plan-header">
                    <div class="plan-name">${p.nombre} ${esPlanActivo ? '<span style="font-size:1rem;background:#27ae60;color:white;padding:5px 10px;border-radius:20px;margin-left:10px;">✓ ACTIVO</span>' : ''}</div>
                    <div class="plan-price">$${parseFloat(p.precio).toFixed(2)}</div>
                </div>
                <div class="plan-features">
                    ${features.map(f => `<div class="plan-feature">${f}</div>`).join('')}
                </div>
                ${esPlanActivo ? 
                    '<button class="plan-btn" type="button" style="background:#27ae60;" disabled>✨ Plan Activo</button>' : 
                    `<button class="plan-btn" type="button" onclick="event.stopPropagation(); abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">✨ ACTIVAR PLAN</button>`
                }
            </div>
        </div>`;
    });
    cont.innerHTML = html;
}

function abrirModalPago(planId, planNombre, planPrecio) {
    const modal = document.getElementById('paymentModal');
    if (!modal) {
        toast('Modal de pago no encontrado', 'error');
        return;
    }
    document.getElementById('planId').value = planId;
    document.getElementById('modalPlanNombre').textContent = planNombre;
    document.getElementById('modalPlanPrecio').textContent = '$' + parseFloat(planPrecio).toFixed(2);
    modal.classList.add('active');
}

function cerrarModalPago() {
    document.getElementById('paymentModal').classList.remove('active');
}

async function enviarSolicitudPago(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd);
    
    const r = await api('planes', { accion: 'contratar', ...data }, 'POST');
    
    if (r.ok) {
        toast(r.mensaje, 'success');
        cerrarModalPago();
        e.target.reset();
    } else {
        toast(r.mensaje || 'Error al enviar solicitud', 'error');
    }
}

// ============================================
// CLIENTE: CUENTA
// ============================================
function abrirEditarCuenta() {
    window.location.href = 'editar-cuenta.html';
}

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

function abrirVisorQR() {
    window.open('visor_qr.php?user_id=' + USER_ID, '_blank');
}