<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/Database.php';
require_login();

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();

$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

// Verificar plan activo del cliente - VERSIÓN CORREGIDA
$planActivo = null;
if ($rol === 'cliente') {
    try {
        $stmt = $db->prepare("
            SELECT p.*, c.estatus as contrato_estatus, c.created_at as fecha_activacion
            FROM contrataciones c 
            INNER JOIN planes p ON p.id = c.plan_id 
            WHERE c.usuario_id = :id AND c.estatus = 'activo'
            ORDER BY c.created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([':id' => $userId]);
        $planActivo = $stmt->fetch();
        
        // Debug (remover en producción)
        error_log("Cliente ID: $userId, Plan Activo: " . ($planActivo ? $planActivo['nombre'] : 'NINGUNO'));
        
    } catch (Exception $e) {
        error_log("Error al verificar plan: " . $e->getMessage());
        $planActivo = null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - <?= htmlspecialchars($user['nombre']) ?></title>
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#0d2c22">
<link rel="stylesheet" href="assets/css/styles.css?v=1782135296">

<style>
    :root {
        --bg-dark-green: #0d2c22;
        --bg-beige: #f4f1ea;
        --card-green: #143d30;
        --text-light: #f4f1ea;
        --text-dark: #143d30;
        --accent-gold: #c5a880;
    }
    *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif}
    body{background:var(--bg-dark-green);background-image:radial-gradient(circle at 20% 20%,var(--card-green) 0%,transparent 40%),radial-gradient(circle at 80% 80%,#081c16 0%,transparent 50%);display:flex;justify-content:center;min-height:100vh;padding:20px;color:var(--text-dark)}
    .phone-container{width:100%;max-width:420px;background:var(--bg-beige);border-radius:40px;box-shadow:0 25px 50px rgba(0,0,0,.4);padding:30px 20px;display:flex;flex-direction:column;align-items:center;position:relative;overflow:hidden;min-height:700px}
    .menu-container{width:100%;display:flex;flex-direction:column;gap:15px}
    .menu-item{width:100%;background:rgba(20,61,48,.06);border-radius:25px;overflow:hidden;border:1px solid rgba(20,61,48,.1)}
    .menu-header{display:flex;align-items:center;padding:15px;cursor:pointer;user-select:none}
    .menu-icon-circle{width:45px;height:45px;border-radius:50%;background:var(--card-green);display:flex;justify-content:center;align-items:center;margin-right:15px;color:white;font-size:1.3rem;flex-shrink:0}
    .menu-title{font-size:1rem;color:var(--text-dark);font-weight:600}
    .menu-header small{color:#666;font-size:.75rem}
    .arrow-icon{margin-left:auto;color:var(--text-dark);transition:transform .3s ease}
    .menu-content{max-height:0;overflow:hidden;transition:max-height .4s cubic-bezier(.4,0,.2,1);background:rgba(25,61,48,.03);display:flex;justify-content:center;align-items:center}
    .menu-item.active .menu-content{max-height:2000px}
    .menu-item.active .arrow-icon{transform:rotate(180deg)}
    .form-accordion{width:100%;padding:15px;display:flex;flex-direction:column;gap:10px}
    .form-accordion label{font-size:.85rem;color:var(--text-dark);font-weight:600;margin-bottom:3px}
    .form-accordion input,.form-accordion select,.form-accordion textarea{width:100%;padding:10px 12px;background:white;border:1px solid rgba(20,61,48,.2);border-radius:10px;font-size:.95rem;color:var(--text-dark)}
    .form-accordion input:focus,.form-accordion select:focus,.form-accordion textarea:focus{border-color:var(--accent-gold);outline:none}
    .form-accordion textarea{min-height:80px;resize:vertical}
    .btn-submit{padding:12px;background:linear-gradient(135deg, var(--card-green), #0d2c22);color:white;border:none;border-radius:10px;font-weight:bold;cursor:pointer;margin-top:5px}
    .btn-submit:hover{opacity:.9}
    .btn-submit:disabled{opacity:0.5;cursor:not-allowed}
    .btn-danger{background:linear-gradient(135deg,#c0392b,#e74c3c) !important}
    .tabs{display:flex;gap:5px;margin-bottom:15px;flex-wrap:wrap;justify-content:center}
    .tab-btn{padding:8px 16px;background:rgba(20,61,48,.1);border:none;border-radius:20px;cursor:pointer;font-size:.85rem;color:var(--text-dark);transition:all .3s}
    .tab-btn.active{background:var(--card-green);color:white}
    .tab-content{display:none;width:100%}
    .tab-content.active{display:block}
    .list-item{background:white;padding:12px;border-radius:12px;margin-bottom:8px;box-shadow:0 2px 6px rgba(0,0,0,.08);width:100%;display:flex;justify-content:space-between;align-items:center;gap:10px}
    .list-item-info{flex:1;font-size:.9rem}
    .list-item-info strong{display:block;color:var(--text-dark);margin-bottom:2px}
    .list-item-info small{color:#666}
    .toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:var(--card-green);color:white;padding:12px 25px;border-radius:25px;box-shadow:0 5px 15px rgba(0,0,0,.3);z-index:9999;opacity:0;transition:opacity .3s;font-size:.9rem}
    .toast.show{opacity:1}
    .toast.error{background:#c0392b}
    .toast.success{background:#27ae60}

    /* PLANES */
    .planes-container { width: 100%; display: flex; flex-direction: column; gap: 20px; padding: 10px 0; }
    .plan-card-vertical { width: 100%; background-image: url('imagenes/fondo_planes.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; border-radius: 25px; padding: 30px 25px; position: relative; overflow: hidden; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 10px 30px rgba(0,0,0,0.2); min-height: 320px; display: flex; flex-direction: column; justify-content: space-between; }
    .plan-card-vertical::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(135deg, rgba(13, 44, 34, 0.88) 0%, rgba(20, 61, 48, 0.82) 100%); z-index: 1; }
    .plan-card-vertical:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 15px 40px rgba(0,0,0,0.3); }
    .plan-content { position: relative; z-index: 2; color: white; display: flex; flex-direction: column; height: 100%; }
    .plan-header { text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid rgba(197, 168, 128, 0.3); }
    .plan-name { font-size: 2rem; font-weight: 800; color: var(--accent-gold); text-shadow: 0 2px 8px rgba(0,0,0,0.4); margin-bottom: 10px; text-transform: uppercase; letter-spacing: 2px; }
    .plan-price { background: linear-gradient(135deg, var(--accent-gold), #b8925e); color: var(--bg-dark-green); padding: 12px 30px; border-radius: 30px; font-weight: 800; font-size: 1.5rem; display: inline-block; box-shadow: 0 4px 15px rgba(197, 168, 128, 0.4); }
    .plan-features { flex: 1; display: flex; flex-direction: column; justify-content: center; margin: 20px 0; gap: 12px; }
    .plan-feature { display: flex; align-items: flex-start; padding: 8px 0; font-size: 0.95rem; color: rgba(255, 255, 255, 0.95); text-shadow: 0 1px 3px rgba(0,0,0,0.3); line-height: 1.4; }
    .plan-feature::before { content: '✓'; color: #27ae60; font-weight: bold; font-size: 1.2rem; margin-right: 12px; background: rgba(39, 174, 96, 0.2); width: 28px; height: 28px; min-width: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .plan-btn { background: linear-gradient(135deg, var(--accent-gold), #b8925e); color: var(--bg-dark-green); border: none; padding: 15px 30px; border-radius: 30px; font-weight: 800; font-size: 1.05rem; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 6px 20px rgba(197, 168, 128, 0.4); text-transform: uppercase; letter-spacing: 1px; margin-top: 15px; }
    .plan-btn:hover { transform: translateY(-3px) scale(1.03); box-shadow: 0 8px 25px rgba(197, 168, 128, 0.6); }
    .plan-btn:disabled { opacity: 0.7; cursor: not-allowed; }

    /* MODAL PAGO */
    .payment-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); display: none; justify-content: center; align-items: center; z-index: 99999; padding: 20px; }
    .payment-modal.active { display: flex; }
    .payment-box { background: linear-gradient(135deg, #0d2c22 0%, #143d30 100%); border-radius: 24px; padding: 30px; max-width: 450px; width: 100%; max-height: 90vh; overflow-y: auto; position: relative; border: 2px solid var(--accent-gold); box-shadow: 0 25px 60px rgba(0,0,0,0.5); }
    .payment-close { position: absolute; top: 15px; right: 20px; font-size: 2rem; cursor: pointer; color: var(--accent-gold); background: none; border: none; transition: transform 0.3s ease; }
    .payment-close:hover { transform: rotate(90deg); color: #e8d5b8; }
    .payment-title { color: var(--accent-gold); font-size: 1.5rem; font-weight: 700; margin-bottom: 20px; text-align: center; border-bottom: 2px solid rgba(197, 168, 128, 0.3); padding-bottom: 15px; }
    .payment-info { background: rgba(255,255,255,0.05); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 12px; padding: 15px; margin-bottom: 20px; }
    .payment-info-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .payment-info-item:last-child { border-bottom: none; }
    .payment-info-label { color: rgba(244, 241, 234, 0.7); font-size: 0.85rem; font-weight: 600; }
    .payment-info-value { color: var(--accent-gold); font-size: 1rem; font-weight: 700; }
    .payment-form label { display: block; color: rgba(244, 241, 234, 0.85); font-weight: 600; font-size: 0.85rem; margin-bottom: 5px; margin-top: 12px; }
    .payment-form input { width: 100%; padding: 12px 15px; background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.15); border-radius: 12px; color: #f4f1ea; font-size: 0.95rem; transition: all 0.3s ease; }
    .payment-form input:focus { outline: none; border-color: var(--accent-gold); background: rgba(255,255,255,0.12); box-shadow: 0 0 0 4px rgba(197, 168, 128, 0.1); }
    .payment-form input::placeholder { color: rgba(255,255,255,0.35); }
    .payment-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, var(--accent-gold), #b8925e); color: var(--bg-dark-green); border: none; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 20px; transition: all 0.3s ease; box-shadow: 0 4px 16px rgba(197, 168, 128, 0.25); }
    .payment-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 24px rgba(197, 168, 128, 0.4); }

    /* QR */
    .qr-section { width: 100%; background: white; border-radius: 20px; padding: 20px; margin-top: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .qr-section h3 { color: var(--card-green); margin-bottom: 15px; font-size: 1.1rem; }
    .qr-section img { max-width: 200px; width: 100%; height: auto; border: 3px solid var(--accent-gold); border-radius: 12px; cursor: pointer; transition: transform 0.3s ease; }
    .qr-section img:hover { transform: scale(1.05); }

    /* TABLA */
    .table-responsive { width: 100%; overflow-x: auto; border-radius: 12px; padding: 5px; margin-top: 10px; background: transparent; }
    .tabla-admin { width: 100%; border-collapse: collapse; font-size: 0.75rem; min-width: 340px; }
    .tabla-admin thead th { background: var(--card-green); color: #f4f1ea; padding: 10px 8px; text-align: left; font-weight: 600; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .tabla-admin thead th:first-child { border-radius: 8px 0 0 0; }
    .tabla-admin thead th:last-child  { border-radius: 0 8px 0 0; }
    .tabla-admin tbody td { padding: 9px 8px; border-bottom: 1px solid rgba(20,61,48,0.1); color: var(--text-dark); font-size: 0.75rem; vertical-align: middle; background: rgba(255,255,255,0.6); }
    .tabla-admin tbody tr:last-child td { border-bottom: none; }
    .tabla-admin tbody tr:hover td { background: rgba(197,168,128,0.15); }
    .tabla-admin td:last-child { white-space: nowrap; }

    /* HEADER */
    .dashboard-header { display: flex; justify-content: space-between; align-items: center; width: 100%; padding: 10px 0 15px 0; margin-bottom: 15px; border-bottom: 2px solid rgba(20,61,48,0.15); }
    .dashboard-logo { display:flex;align-items:center;gap:12px;text-decoration:none; }
    .dashboard-logo img { height:45px;width:auto;object-fit:contain; }
    .dashboard-logo .logo-text { display:flex;flex-direction:column;line-height:1.1;padding-left:10px;border-left:2px solid var(--accent-gold); }
    .dashboard-logo .logo-text .brand { font-size:1rem;font-weight:800;color:var(--text-dark); }
    .dashboard-logo .logo-text .brand span { color:var(--accent-gold); }
    .dashboard-logo .logo-text .sub { font-size:0.5rem;color:#888;text-transform:uppercase;letter-spacing:2px;font-weight:400; }
    .dashboard-user-section { display:flex;align-items:center;gap:12px; }
    .user-info { text-align:right;line-height:1.2; }
    .user-info .user-name { display:block;font-size:0.85rem;font-weight:700;color:var(--text-dark); }
    .user-info .user-role { display:inline-block;font-size:0.55rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--bg-dark-green);background:var(--accent-gold);padding:2px 10px;border-radius:20px;margin-top:1px; }
    .dashboard-avatar .avatar-wrapper { width:42px;height:42px;border-radius:50%;padding:2px;background:linear-gradient(135deg,var(--accent-gold),#b8923f);cursor:pointer;transition:all .3s ease;box-shadow:0 2px 10px rgba(197,168,128,0.2); }
    .dashboard-avatar .avatar-wrapper:hover { transform:scale(1.1); }
    .dashboard-avatar .avatar-wrapper img { width:100%;height:100%;border-radius:50%;object-fit:cover;border:2px solid var(--bg-beige);background:white;display:block; }

    /* VISOR */
    #visor-documentos { width: 100%; max-height: 600px; overflow-y: auto; overflow-x: hidden; }
    #visor-documentos img { max-width: 100% !important; width: 100% !important; height: auto !important; display: block; object-fit: contain; border-radius: 8px; margin-bottom: 10px; }
    #visor-documentos iframe, #visor-documentos embed, #visor-documentos object { max-width: 100% !important; width: 100% !important; }
    #visor-documentos::-webkit-scrollbar { width: 6px; }
    #visor-documentos::-webkit-scrollbar-track { background: rgba(20,61,48,0.05); border-radius: 10px; }
    #visor-documentos::-webkit-scrollbar-thumb { background: var(--card-green); border-radius: 10px; }
    #visor-documentos::-webkit-scrollbar-thumb:hover { background: var(--accent-gold); }

    @media (max-width: 480px) {
        .payment-box { padding: 20px 16px; }
        .plan-card-vertical { padding: 25px 20px; min-height: 280px; }
        .plan-name { font-size: 1.6rem; }
        .plan-price { font-size: 1.3rem; padding: 10px 20px; }
        .plan-feature { font-size: 0.85rem; }
    }
</style>
</head>
<body>
<div class="phone-container">
    <!-- HEADER -->
    <div class="dashboard-header">
        <div class="dashboard-logo">
            <img src="imagenes/logo_ecodrivers.png" alt="EcoDrivers">
            <div class="logo-text">
                <span class="brand">Eco<span>Drivers</span></span>
                <span class="sub">Sistema de Gestión</span>
            </div>
        </div>
        <div class="dashboard-user-section">
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?></span>
                <span class="user-role"><?= htmlspecialchars($rol) ?></span>
            </div>
            <div class="dashboard-avatar">
                <div class="avatar-wrapper" onclick="logout()">
                    <img src="<?= !empty($user['foto_perfil']) ? htmlspecialchars($user['foto_perfil']) : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png' ?>" alt="Perfil">
                </div>
            </div>
        </div>
    </div>

    <!-- MENÚ ACORDEÓN -->
    <div class="menu-container">
    <?php if ($rol === 'administrador'): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">⚙️</div>
                <div><span class="menu-title">Configuración</span><br><small>Cuentas y planes del sistema</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion" id="content-config">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('config','cuentas')">Cuentas</button>
                        <button class="tab-btn" onclick="showTab('config','planes')">Planes</button>
                    </div>
                    <div id="config-cuentas" class="tab-content active">
                        <p style="font-size:.85rem;color:#666;margin-bottom:10px;">Gestión global de cuentas del sistema.</p>
                        <button class="btn-submit" onclick="cargarUsuarios()">📋 Ver todos los usuarios</button>
                        <div id="lista-usuarios" style="margin-top:10px;"></div>
                    </div>
                    <div id="config-planes" class="tab-content">
                        <p style="font-size:.85rem;color:#666;margin-bottom:10px;">Planes activos del sistema.</p>
                        <div id="lista-planes-admin"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">👥</div>
                <div><span class="menu-title">Usuarios</span><br><small>Crear, editar y eliminar usuarios</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion" id="content-usuarios">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('usuarios','crear')">Crear</button>
                        <button class="tab-btn" onclick="showTab('usuarios','listar')">Listar</button>
                    </div>
                    <div id="usuarios-crear" class="tab-content active">
                        <form onsubmit="crearUsuario(event)">
                            <label>Cédula</label><input name="cedula" required>
                            <label>Nombre</label><input name="nombre" required>
                            <label>Apellido</label><input name="apellido" required>
                            <label>Correo</label><input type="email" name="correo" required>
                            <label>Teléfono</label><input name="telefono" required>
                            <label>Contraseña</label><input type="password" name="password" required>
                            <label>Rol</label>
                            <select name="rol_id" required>
                                <option value="1">Administrador</option>
                                <option value="2">Vendedor</option>
                                <option value="3" selected>Cliente</option>
                                <option value="4">Visor</option>
                            </select>
                            <label>Porcentaje Comisión (%)</label><input type="number" name="porcentaje_comision" step="0.01" value="0">
                            <button type="submit" class="btn-submit">Crear Usuario</button>
                        </form>
                    </div>
                    <div id="usuarios-listar" class="tab-content">
                        <button class="btn-submit" onclick="cargarUsuarios()">🔄 Recargar</button>
                        <div id="tabla-usuarios" style="margin-top:10px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">💼</div>
                <div><span class="menu-title">Planes</span><br><small>Gestionar planes y precios</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion" id="content-planes">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('planes','crear')">Crear</button>
                        <button class="tab-btn" onclick="showTab('planes','listar')">Listar</button>
                    </div>
                    <div id="planes-crear" class="tab-content active">
                        <form onsubmit="crearPlan(event)">
                            <label>Código</label><input name="codigo" required>
                            <label>Nombre</label><input name="nombre" required>
                            <label>Descripción</label><textarea name="descripcion"></textarea>
                            <label>Precio ($)</label><input type="number" step="0.01" name="precio" required>
                            <label>Categoría</label>
                            <select name="categoria" required>
                                <option value="billetera">Billetera</option>
                                <option value="tarjeta">Tarjeta</option>
                            </select>
                            <button type="submit" class="btn-submit">Crear Plan</button>
                        </form>
                    </div>
                    <div id="planes-listar" class="tab-content">
                        <div id="lista-planes"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📋</div>
                <div><span class="menu-title">Solicitudes</span><br><small>Todas las solicitudes</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="cargarSolicitudesAdmin('todas')">Todas</button>
                        <button class="tab-btn" onclick="cargarSolicitudesAdmin('SOLICITADA')">Solicitadas</button>
                        <button class="tab-btn" onclick="cargarSolicitudesAdmin('CONCILIADA')">Conciliadas</button>
                    </div>
                    <div id="lista-solicitudes-admin" style="margin-top:10px;"></div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📝</div>
                <div><span class="menu-title">Reseñas</span><br><small>Descripciones por tipo de documento</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion" id="content-resenas">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('resenas','crear')">Crear/Editar</button>
                        <button class="tab-btn" onclick="showTab('resenas','listar')">Ver todas</button>
                    </div>
                    <div id="resenas-crear" class="tab-content active">
                        <form onsubmit="guardarResena(event)">
                            <label>Tipo de Documento</label>
                            <select name="tipo_documento_id" id="resena-tipo" required onchange="cargarResenaExistente()">
                                <option value="">-- Seleccionar --</option>
                            </select>
                            <label>Título</label>
                            <input name="titulo" id="resena-titulo" required>
                            <label>Contenido (descripción)</label>
                            <textarea name="contenido" id="resena-contenido" required></textarea>
                            <button type="submit" class="btn-submit">💾 Guardar Reseña</button>
                        </form>
                    </div>
                    <div id="resenas-listar" class="tab-content">
                        <div id="lista-resenas"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📁</div>
                <div><span class="menu-title">Tipos de Documento</span><br><small>Catálogo de tipos</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('tipos','crear')">Crear</button>
                        <button class="tab-btn" onclick="showTab('tipos','listar')">Listar</button>
                    </div>
                    <div id="tipos-crear" class="tab-content active">
                        <form onsubmit="crearTipoDocumento(event)">
                            <label>Código (único)</label><input name="codigo" required>
                            <label>Nombre</label><input name="nombre" required>
                            <button type="submit" class="btn-submit">Crear Tipo</button>
                        </form>
                    </div>
                    <div id="tipos-listar" class="tab-content">
                        <div id="lista-tipos"></div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($rol === 'vendedor'): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle"></div>
                <div><span class="menu-title">Nueva Solicitud</span><br><small>Crear solicitud de impresión</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <form class="form-accordion" onsubmit="crearSolicitud('form-sol-vend')" id="form-sol-vend" enctype="multipart/form-data">
                    <label>Correo del cliente</label>
                    <input type="email" name="correo" required>
                    <label>Teléfono</label>
                    <input name="telefono" required>
                    <label>Licencia (PDF o imagen)</label>
                    <input type="file" name="archivo_licencia" accept="image/*,application/pdf" required>
                    <button type="submit" class="btn-submit">📤 Enviar Solicitud</button>
                </form>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📋</div>
                <div><span class="menu-title">Mis Solicitudes</span><br><small>Agrupadas por estatus</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <button class="btn-submit" onclick="cargarMisSolicitudes()">🔄 Recargar</button>
                    <div id="mis-solicitudes" style="margin-top:10px;"></div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">💰</div>
                <div><span class="menu-title">Comisiones</span><br><small>Ganadas por fecha y estatus</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="filtrarComisiones('todas', event)">Todas</button>
                        <button class="tab-btn" onclick="filtrarComisiones('pendiente', event)">Pendientes</button>
                        <button class="tab-btn" onclick="filtrarComisiones('pagada', event)">Pagadas</button>
                    </div>
                    <div id="lista-comisiones"></div>
                </div>
            </div>
        </div>

    <?php elseif ($rol === 'cliente'): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">👤</div>
                <div><span class="menu-title">Mi Cuenta</span><br><small>Datos personales</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div class="list-item" style="flex-direction:column;align-items:flex-start;">
                        <div class="list-item-info"><strong>Cédula:</strong> <?= htmlspecialchars($user['cedula']) ?></div>
                        <div class="list-item-info"><strong>Nombre:</strong> <?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?></div>
                        <div class="list-item-info"><strong>Correo:</strong> <?= htmlspecialchars($user['correo']) ?></div>
                        <div class="list-item-info"><strong>Teléfono:</strong> <?= htmlspecialchars($user['telefono']) ?></div>
                        <?php if ($planActivo): ?>
                        <div class="list-item-info" style="margin-top:10px;padding:10px;background:var(--card-green);color:white;border-radius:10px;width:100%;">
                            <strong>✨ Plan Activo:</strong> <?= htmlspecialchars($planActivo['nombre']) ?> ($<?= $planActivo['precio'] ?>)
                        </div>
                        <?php endif; ?>
                    </div>
                    <a href="editar-cuenta.html" class="btn-submit" style="text-decoration:none;display:block;text-align:center;">✏️ Editar datos</a>
                </div>
            </div>
        </div>

        <?php if ($planActivo): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📄</div>
                <div><span class="menu-title">Mis Documentos</span><br><small>Subir y gestionar documentos</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion" id="content-docs">
                    <div class="tabs">
                        <button class="tab-btn active" onclick="showTab('docs','subir')">Subir</button>
                        <button class="tab-btn" onclick="showTab('docs','listar')">Mis documentos</button>
                    </div>
                    <div id="docs-subir" class="tab-content active">
                        <form onsubmit="subirDocumento('form-doc')" id="form-doc" enctype="multipart/form-data">
                            <label>Tipo de documento</label>
                            <select name="tipo_documento_id" id="select-tipo-doc" required></select>
                            <label>Fecha de vencimiento</label>
                            <input type="date" name="fecha_vencimiento" required>
                            <label>Archivo (PDF o imagen)</label>
                            <input type="file" name="archivo" accept="image/*,application/pdf" required>
                            <button type="submit" class="btn-submit">📤 Subir Documento</button>
                        </form>
                    </div>
                    <div id="docs-listar" class="tab-content">
                        <div id="lista-mis-documentos"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">👁️</div>
                <div><span class="menu-title">Visor</span><br><small>Previsualización con reseñas</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <button class="btn-submit" onclick="cargarVisor()">🔄 Cargar documentos</button>
                    <div id="visor-documentos" style="margin-top:10px;"></div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle"></div>
                <div><span class="menu-title">Servicios Bloqueados</span><br><small>Activa un plan para acceder</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div style="text-align:center;padding:20px;background:rgba(20,61,48,0.1);border-radius:15px;">
                        <div style="font-size:3rem;margin-bottom:10px;">🔒</div>
                        <p style="color:var(--card-green);font-weight:bold;margin-bottom:10px;">Debes activar un plan para acceder a:</p>
                        <ul style="list-style:none;padding:0;color:#666;">
                            <li>📄 Subir documentos</li>
                            <li>👁️ Visor de documentos</li>
                        </ul>
                        <p style="margin-top:15px;font-size:.9rem;">Selecciona un plan en la sección inferior</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">⭐</div>
                <div><span class="menu-title">Activar Plan</span><br><small><?= $planActivo ? 'Plan actual: ' . htmlspecialchars($planActivo['nombre']) : 'Selecciona tu plan' ?></small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div id="lista-planes-cliente" class="planes-container"></div>
                </div>
            </div>
        </div>

        <?php if (!empty($user['ruta_qr'])): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">📱</div>
                <div><span class="menu-title">Mi QR</span><br><small>Código de acceso</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <div class="qr-section">
                        <h3>📱 Tu Código QR</h3>
                        <img src="<?= htmlspecialchars($user['ruta_qr']) ?>" alt="QR" onclick="abrirVisorQR()">
                        <p style="margin-top:10px;font-size:.85rem;color:#666;">Haz clic para ver tus documentos</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    <?php elseif ($rol === 'visor'): ?>
        <div class="menu-item">
            <div class="menu-header" onclick="toggleMenu(this)">
                <div class="menu-icon-circle">👁️</div>
                <div><span class="menu-title">Visor</span><br><small>Solo lectura con reseñas</small></div>
                <span class="arrow-icon">▼</span>
            </div>
            <div class="menu-content">
                <div class="form-accordion">
                    <button class="btn-submit" onclick="cargarVisor()">🔄 Cargar documentos</button>
                    <div id="visor-documentos" style="margin-top:10px;"></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    </div>
</div>

<!-- MODAL DE PAGO -->
<div class="payment-modal" id="paymentModal">
    <div class="payment-box">
        <button class="payment-close" onclick="cerrarModalPago()">&times;</button>
        <h2 class="payment-title">💳 Datos de Pago</h2>
        
        <div class="payment-info">
            <div class="payment-info-item">
                <span class="payment-info-label">Plan:</span>
                <span class="payment-info-value" id="modalPlanNombre">-</span>
            </div>
            <div class="payment-info-item">
                <span class="payment-info-label">Monto:</span>
                <span class="payment-info-value" id="modalPlanPrecio">-</span>
            </div>
            <div class="payment-info-item">
                <span class="payment-info-label">Cuenta:</span>
                <span class="payment-info-value">30911172</span>
            </div>
            <div class="payment-info-item">
                <span class="payment-info-label">Teléfono:</span>
                <span class="payment-info-value">04126732004</span>
            </div>
            <div class="payment-info-item">
                <span class="payment-info-label">Banco:</span>
                <span class="payment-info-value">Mercantil</span>
            </div>
        </div>
        
        <form class="payment-form" onsubmit="enviarSolicitudPago(event)">
            <input type="hidden" id="planId" name="plan_id">
            
            <label>Cédula del Pagador</label>
            <input type="text" id="cedulaPagador" name="cedula_pagador" required placeholder="V-12345678">
            
            <label>Teléfono del Pagador</label>
            <input type="tel" id="telefonoPagador" name="telefono_pagador" required placeholder="04121234567">
            
            <label>Banco Emisor</label>
            <input type="text" id="bancoPagador" name="banco_pagador" required placeholder="Nombre del banco">
            
            <label>Número de Referencia</label>
            <input type="text" id="referencia" name="referencia" required placeholder="123456789">
            
            <button type="submit" class="payment-submit">📤 Enviar Solicitud de Activación</button>
        </form>
    </div>
</div>

<div class="toast" id="toast"></div>

<script src="assets/js/app.js?v=1782333854"></script>
<script>
const ROL = '<?= $rol ?>';
const USER_ID = <?= $userId ?>;

function logout() {
    if (confirm('¿Cerrar sesión?')) window.location = 'logout.php';
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js?v=' + Date.now())
        .then(r => console.log('SW OK', r.scope))
        .catch(e => console.log('SW Error', e));
}

function abrirVisorQR() {
    window.open('visor_qr.php?user_id=' + USER_ID, '_blank');
}

document.addEventListener('DOMContentLoaded', () => {
    if (ROL === 'administrador') {
        cargarTiposDocumentoSelect();
        cargarPlanesAdmin();
        cargarTiposDocumento();
        cargarResenas();
    } else if (ROL === 'vendedor') {
        cargarMisSolicitudes();
        cargarComisiones();
    } else if (ROL === 'cliente') {
        cargarTiposDocumentoSelect('select-tipo-doc');
        cargarMisDocumentos();
        cargarPlanesCliente();
    } else if (ROL === 'visor') {
        cargarVisor();
    }
});
</script>
</body>
</html>