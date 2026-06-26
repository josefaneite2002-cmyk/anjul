}
EOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/css/styles.css
python3 << 'PYEOF'
import re

ruta = '/var/www/ecodrivers.online/html/public/assets/js/app.js'

with open(ruta, 'r', encoding='utf-8') as f:
    contenido = f.read()

# Nueva función con colores inline FORZADOS
nueva_funcion = '''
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
'''

# Eliminar la función vieja
patron = r'async function abrirEditarCuenta\(\)\s*\{[^}]*\}'
contenido = re.sub(patron, '', contenido)

# Insertar la nueva
contenido = contenido.replace(
    '// ============================================\n// CLIENTE: CUENTA\n// ============================================',
    '// ============================================\n// CLIENTE: CUENTA\n// ============================================' + nueva_funcion
)

with open(ruta, 'w', encoding='utf-8') as f:
    f.write(contenido)

print("✅ Función actualizada con colores inline")
PYEOF

# Crear nuevo archivo JS con timestamp
TIMESTAMP=$(date +%s)
sudo cp /var/www/ecodrivers.online/html/public/assets/js/app.js         /var/www/ecodrivers.online/html/public/assets/js/app_v${TIMESTAMP}.js
clear
# 1. Verificar qué función está realmente en el archivo
echo "=== Función actual en app.js ==="
grep -A 20 "async function abrirEditarCuenta" /var/www/ecodrivers.online/html/public/assets/js/app.js | head -25
# 2. Verificar si hay "en desarrollo"
echo ""
echo "=== Buscando 'en desarrollo' ==="
grep -i "desarrollo" /var/www/ecodrivers.online/html/public/assets/js/app.js
# 3. Verificar colores en la función
echo ""
echo "=== Buscando colores inline ==="
grep -A 5 "background: white" /var/www/ecodrivers.online/html/public/assets/js/app.js | head -10
# 4. Ver qué archivo JS carga index.php
echo ""
echo "=== Archivo JS referenciado ==="
grep "app.*\.js" /var/www/ecodrivers.online/html/public/index.php
# 5. Listar todos los archivos app*.js
echo ""
echo "=== Archivos JS disponibles ==="
clear
# 1. Verificar qué función está realmente en el archivo
echo "=== Función actual en app.js ==="
grep -A 20 "async function abrirEditarCuenta" /var/www/ecodrivers.online/html/public/assets/js/app.js | head -25
# 2. Verificar si hay "en desarrollo"
echo ""
echo "=== Buscando 'en desarrollo' ==="
grep -i "desarrollo" /var/www/ecodrivers.online/html/public/assets/js/app.js
# 3. Verificar colores en la función
echo ""
echo "=== Buscando colores inline ==="
grep -A 5 "background: white" /var/www/ecodrivers.online/html/public/assets/js/app.js | head -10
# 4. Ver qué archivo JS carga index.php
echo ""
echo "=== Archivo JS referenciado ==="
grep "app.*\.js" /var/www/ecodrivers.online/html/public/index.php
# 5. Listar todos los archivos app*.js
echo ""
echo "=== Archivos JS disponibles ==="
clear
#!/bin/bash
echo "🔧 SOLUCIÓN DRÁSTICA..."
echo "====================================="
# 1. Renombrar JS a un nombre completamente nuevo
sudo cp /var/www/ecodrivers.online/html/public/assets/js/app.js         /var/www/ecodrivers.online/html/public/assets/js/main.js
# Crear página HTML independiente para editar cuenta
cat > /var/www/ecodrivers.online/html/public/editar-cuenta.html << 'HTMLEOF'
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Mis Datos</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f1ea;
            color: #143d30;
            padding: 20px;
        }
        .container {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        h1 {
            color: #143d30;
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.8rem;
        }
        .input-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            color: #143d30;
            font-weight: bold;
            margin-bottom: 8px;
        }
        input {
            width: 100%;
            padding: 12px 15px;
            background: #f9f9f9;
            color: #143d30;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
        }
        input:focus {
            outline: none;
            border-color: #c5a880;
            background: white;
        }
        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #be9e72, #9e7f55);
            color: #143d30;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            opacity: 0.9;
        }
        .close-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2rem;
            cursor: pointer;
            color: #143d30;
            background: none;
            border: none;
            width: auto;
            padding: 0;
        }
        small {
            color: #666;
            display: block;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <button class="close-btn" onclick="window.close()">&times;</button>
    
    <div class="container">
        <h1>✏️ Editar Mis Datos</h1>
        <form id="editForm">
            <div class="input-group">
                <label>Cédula</label>
                <input type="text" id="cedula" required>
            </div>
            
            <div class="input-group">
                <label>Nombre</label>
                <input type="text" id="nombre" required>
            </div>
            
            <div class="input-group">
                <label>Apellido</label>
                <input type="text" id="apellido" required>
            </div>
            
            <div class="input-group">
                <label>Correo</label>
                <input type="email" id="correo" required>
            </div>
            
            <div class="input-group">
                <label>Teléfono</label>
                <input type="tel" id="telefono" required>
            </div>
            
            <div class="input-group">
                <label>Cambiar contraseña (opcional)</label>
                <input type="password" id="password" placeholder="••••••••">
                <small>Mínimo 8 caracteres</small>
            </div>
            
            <button type="submit">💾 Guardar Cambios</button>
        </form>
    </div>

    <script>
        // Cargar datos del usuario
        fetch('api/cuenta.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({accion: 'obtener'})
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('cedula').value = data.usuario.cedula || '';
                document.getElementById('nombre').value = data.usuario.nombre;
                document.getElementById('apellido').value = data.usuario.apellido;
                document.getElementById('correo').value = data.usuario.correo;
                document.getElementById('telefono').value = data.usuario.telefono || '';
            } else {
                alert('Error: ' + data.mensaje);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error al cargar datos');
        });

        // Guardar cambios
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const data = {
                accion: 'actualizar',
                cedula: document.getElementById('cedula').value,
                nombre: document.getElementById('nombre').value,
                apellido: document.getElementById('apellido').value,
                correo: document.getElementById('correo').value,
                telefono: document.getElementById('telefono').value,
                password: document.getElementById('password').value
            };
            
            if (data.password && data.password.length < 8) {
                alert('La contraseña debe tener al menos 8 caracteres');
                return;
            }
            
            if (!data.password) delete data.password;
            
            fetch('api/cuenta.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(result => {
                if (result.ok) {
                    alert('✅ Datos actualizados correctamente');
                    setTimeout(() => {
                        if (window.opener) {
                            window.opener.location.reload();
                        }
                        window.close();
                    }, 1000);
                } else {
                    alert('Error: ' + result.mensaje);
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('Error al guardar');
            });
        });
    </script>
</body>
</html>
HTMLEOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/editar-cuenta.html
# 1. Crear la función que redirige en lugar de abrir modal
python3 << 'PYEOF'
import re

ruta = '/var/www/ecodrivers.online/html/public/assets/js/app.js'

with open(ruta, 'r', encoding='utf-8') as f:
    contenido = f.read()

# Reemplazar TODO lo relacionado con abrirEditarCuenta
nueva_funcion = '''
function abrirEditarCuenta() {
    // Redirigir a página de edición
    window.location.href = 'editar-cuenta.html';
}
'''

# Eliminar cualquier versión existente
contenido = re.sub(r'async function abrirEditarCuenta\([^)]*\)\s*\{[^}]*\}', '', contenido)
contenido = re.sub(r'function cerrarModalEditarCuenta\(\)\s*\{[^}]*\}', '', contenido)
contenido = re.sub(r'async function guardarEditarCuenta\([^)]*\)\s*\{[^}]*\}', '', contenido)
contenido = re.sub(r'document\.addEventListener\([^}]*modal-custom[^}]*\}\);?', '', contenido)

# Insertar nueva función simple
contenido = contenido.replace(
    '// ============================================\n// CLIENTE: CUENTA\n// ============================================',
    '// ============================================\n// CLIENTE: CUENTA\n// ============================================\n' + nueva_funcion
)

with open(ruta, 'w', encoding='utf-8') as f:
    f.write(contenido)

print("✅ Función simplificada a redirección")
PYEOF

# 2. Asegurar que editar-cuenta.html exista y tenga estilos correctos
cat > /var/www/ecodrivers.online/html/public/editar-cuenta.html << 'HTMLEOF'
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Mis Datos - EcoDrivers</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0d2c22 0%, #143d30 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 50px auto;
            background: #f4f1ea;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #143d30 !important;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2rem;
        }
        .input-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            color: #143d30 !important;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        input {
            width: 100%;
            padding: 15px;
            background: #ffffff !important;
            color: #143d30 !important;
            border: 2px solid rgba(20, 61, 48, 0.2);
            border-radius: 12px;
            font-size: 1.1rem;
            -webkit-text-fill-color: #143d30 !important;
        }
        input:focus {
            outline: none;
            border-color: #c5a880;
            background: #ffffff !important;
        }
        button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #be9e72, #9e7f55);
            color: #143d30 !important;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            color: #143d30;
            text-decoration: none;
            font-weight: bold;
        }
        .back-btn:hover {
            color: #c5a880;
        }
        small {
            color: #666 !important;
            display: block;
            margin-top: 8px;
            font-size: 0.9rem;
        }
        .success { background: #4CAF50; color: white !important; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .error { background: #f44336; color: white !important; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Volver</a>
        <h1>✏️ Editar Mis Datos</h1>
        <div id="mensaje"></div>
        <form id="editForm">
            <div class="input-group">
                <label>Cédula</label>
                <input type="text" id="cedula" required>
            </div>
            <div class="input-group">
                <label>Nombre</label>
                <input type="text" id="nombre" required>
            </div>
            <div class="input-group">
                <label>Apellido</label>
                <input type="text" id="apellido" required>
            </div>
            <div class="input-group">
                <label>Correo</label>
                <input type="email" id="correo" required>
            </div>
            <div class="input-group">
                <label>Teléfono</label>
                <input type="tel" id="telefono" required>
            </div>
            <div class="input-group">
                <label>Cambiar contraseña (opcional)</label>
                <input type="password" id="password" placeholder="Déjalo vacío si no quieres cambiarla">
                <small>Mínimo 8 caracteres</small>
            </div>
            <button type="submit">💾 Guardar Cambios</button>
        </form>
    </div>

    <script>
        // Cargar datos
        fetch('api/cuenta.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({accion: 'obtener'})
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('cedula').value = data.usuario.cedula || '';
                document.getElementById('nombre').value = data.usuario.nombre;
                document.getElementById('apellido').value = data.usuario.apellido;
                document.getElementById('correo').value = data.usuario.correo;
                document.getElementById('telefono').value = data.usuario.telefono || '';
            } else {
                document.getElementById('mensaje').innerHTML = '<div class="error">' + data.mensaje + '</div>';
            }
        })
        .catch(err => {
            document.getElementById('mensaje').innerHTML = '<div class="error">Error al cargar datos</div>';
        });

        // Guardar
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const data = {
                accion: 'actualizar',
                cedula: document.getElementById('cedula').value,
                nombre: document.getElementById('nombre').value,
                apellido: document.getElementById('apellido').value,
                correo: document.getElementById('correo').value,
                telefono: document.getElementById('telefono').value,
                password: document.getElementById('password').value
            };
            
            if (data.password && data.password.length < 8) {
                document.getElementById('mensaje').innerHTML = '<div class="error">La contraseña debe tener al menos 8 caracteres</div>';
                return;
            }
            
            if (!data.password) delete data.password;
            
            fetch('api/cuenta.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(result => {
                if (result.ok) {
                    document.getElementById('mensaje').innerHTML = '<div class="success">' + result.mensaje + '</div>';
                    setTimeout(() => window.location.href = 'index.php', 2000);
                } else {
                    document.getElementById('mensaje').innerHTML = '<div class="error">' + result.mensaje + '</div>';
                }
            })
            .catch(() => {
                document.getElementById('mensaje').innerHTML = '<div class="error">Error al guardar</div>';
            });
        });
    </script>
</body>
</html>
HTMLEOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/editar-cuenta.html
clear
# Buscar reglas CSS que afecten inputs y labels globalmente
echo "=== Reglas CSS para input ==="
grep -n "input" /var/www/ecodrivers.online/html/public/assets/css/styles.css | grep -E "(color|background)" | head -20
echo ""
echo "=== Reglas CSS para label ==="
grep -n "label" /var/www/ecodrivers.online/html/public/assets/css/styles.css | grep -E "(color|background)" | head -20
echo ""
echo "=== Reglas CSS globales ==="
grep -n "^\*" /var/www/ecodrivers.online/html/public/assets/css/styles.css | head -10
echo ""
echo "=== Buscar 'color: white' ==="
grep -n "color: white" /var/www/ecodrivers.online/html/public/assets/css/styles.css
echo ""
echo "=== Buscar 'color: #fff' ==="
grep -n "color: #fff" /var/www/ecodrivers.online/html/public/assets/css/styles.css
# Agregar CSS MUY específico al final del archivo
cat >> /var/www/ecodrivers.online/html/public/assets/css/styles.css << 'EOF'

/* ============================================
   FORZAR COLORES EN MODAL DE EDICIÓN
   ============================================ */
#modal-editar-cuenta .input-group label,
.modal-custom .input-group label {
    color: #143d30 !important;
}

#modal-editar-cuenta .input-group input,
#modal-editar-cuenta .input-group select,
#modal-editar-cuenta .input-group textarea,
.modal-custom .input-group input,
.modal-custom .input-group select,
.modal-custom .input-group textarea {
    background: #ffffff !important;
    color: #143d30 !important;
    border: 2px solid #143d30 !important;
    -webkit-text-fill-color: #143d30 !important;
}

#modal-editar-cuenta .input-group input::placeholder,
.modal-custom .input-group input::placeholder {
    color: #999 !important;
    -webkit-text-fill-color: #999 !important;
}

#modal-editar-cuenta .modal-box,
.modal-custom .modal-box {
    background: #f4f1ea !important;
    color: #143d30 !important;
}

#modal-editar-cuenta h2,
.modal-custom h2 {
    color: #143d30 !important;
}

#modal-editar-cuenta small,
.modal-custom small {
    color: #666 !important;
}
EOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/css/styles.css
# Agregar reglas MUY específicas al final del CSS
cat >> /var/www/ecodrivers.online/html/public/assets/css/styles.css << 'EOF'

/* ============================================
   FORZAR COLORES EN MODAL - ALTA ESPECIFICIDAD
   ============================================ */
#modal-editar-cuenta .input-group input,
#modal-editar-cuenta .input-group select,
#modal-editar-cuenta .input-group textarea {
    color: #143d30 !important;
    background: #ffffff !important;
    -webkit-text-fill-color: #143d30 !important;
}

#modal-editar-cuenta .input-group label {
    color: #143d30 !important;
}

#modal-editar-cuenta .input-group small {
    color: #666666 !important;
}

#modal-editar-cuenta .modal-box {
    color: #143d30 !important;
}

#modal-editar-cuenta h2 {
    color: #143d30 !important;
}

/* También para la página editar-cuenta.html */
#editForm input,
#editForm select,
#editForm textarea {
    color: #143d30 !important;
    background: #ffffff !important;
    -webkit-text-fill-color: #143d30 !important;
}

#editForm label {
    color: #143d30 !important;
}

#editForm small {
    color: #666666 !important;
}
EOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/css/styles.css
clear
echo "=== Archivo JS referenciado en index.php ==="
grep -n "app.*\.js" /var/www/ecodrivers.online/html/public/index.php
echo ""
echo "=== Archivos JS disponibles ==="
ls -lh /var/www/ecodrivers.online/html/public/assets/js/app*.js
echo ""
echo "=== Contenido de la función en el archivo más reciente ==="
ls -t /var/www/ecodrivers.online/html/public/assets/js/app*.js | head -1 | xargs grep -A 5 "function abrirEditarCuenta"
cd /var/www/ecodrivers.online/html/public
#!/bin/bash
echo "🔧 MOVIENDO LOGO AL AVATAR..."
echo "====================================="
# Reemplazar el avatar por el logo de EcoDrivers
sudo sed -i 's|<div class="profile-trigger"><img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Perfil"></div>|<div class="profile-trigger"><img src="imagenes/logo_ecodrivers.png" alt="EcoDrivers"></div>|g'     /var/www/ecodrivers.online/html/public/login.php
#!/bin/bash
echo " CAMBIANDO FONDO DEL LOGO..."
# Cambiar el fondo blanco a #163627
sudo sed -i 's|background: white;|background: #163627;|g'     /var/www/ecodrivers.online/html/public/login.php
# Ejecuta esto y pégame el resultado:
sudo -u postgres psql -d ecodrivers_db -c "\dt"
sudo -u postgres psql -d ecodrivers_db -c "\d usuarios"
sudo -u postgres psql -d ecodrivers_db -c "\d planes" 2>/dev/null || echo "Tabla planes no existe"
sudo -u postgres psql -d ecodrivers_db -c "\d solicitudes" 2>/dev/null || echo "Tabla solicitudes no existe"
# Verifica si existe y pégame el contenido:
cat /var/www/ecodrivers.online/html/public/index.php | grep -A 50 "Activar Plan"
clear
ls -la /var/www/ecodrivers.online/html/public/api/planes.php 2>/dev/null && cat /var/www/ecodrivers.online/html/public/api/planes.php || echo "No existe"
ls -lh /var/www/ecodrivers.online/html/public/imagenes/fondo_planes.jpg
clear
#!/bin/bash
echo "🔧 MODIFICANDO BASE DE DATOS..."
echo "====================================="
# 1. Agregar campos a tabla usuarios
sudo -u postgres psql -d ecodrivers_db << 'EOF'
-- Agregar campo porcentaje_comision a usuarios (para vendedores)
ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS porcentaje_comision DECIMAL(5,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS punto_comercializacion_id INTEGER,
ADD COLUMN IF NOT EXISTS ruta_qr VARCHAR(500);

-- Agregar comentario
COMMENT ON COLUMN usuarios.porcentaje_comision IS 'Porcentaje de comisión del vendedor';
COMMENT ON COLUMN usuarios.punto_comercializacion_id IS 'ID del punto de comercialización asignado';
COMMENT ON COLUMN usuarios.ruta_qr IS 'Ruta del QR generado al conciliar';

-- Crear tabla Puntos de Comercialización
CREATE TABLE IF NOT EXISTS puntos_comercializacion (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    estado VARCHAR(100) NOT NULL,
    municipio VARCHAR(100) NOT NULL,
    parroquia VARCHAR(100),
    direccion TEXT,
    geolocalizacion VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Agregar foreign key
ALTER TABLE usuarios 
ADD CONSTRAINT fk_usuario_punto_comercial 
FOREIGN KEY (punto_comercializacion_id) 
REFERENCES puntos_comercializacion(id) ON DELETE SET NULL;

-- Trigger para updated_at en puntos_comercializacion
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER update_puntos_comercializacion_updated_at 
BEFORE UPDATE ON puntos_comercializacion 
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

EOF

echo "✅ Campos agregados a usuarios"
echo "✅ Tabla puntos_comercializacion creada"
# 2. Modificar tabla solicitudes (agregar todos los campos requeridos)
sudo -u postgres psql -d ecodrivers_db << 'EOF'
-- Agregar campos faltantes a solicitudes
ALTER TABLE solicitudes 
ADD COLUMN IF NOT EXISTS cliente_id INTEGER,
ADD COLUMN IF NOT EXISTS plan_id INTEGER,
ADD COLUMN IF NOT EXISTS plan_nombre VARCHAR(100),
ADD COLUMN IF NOT EXISTS cedula_pagador VARCHAR(20),
ADD COLUMN IF NOT EXISTS telefono_pagador VARCHAR(20),
ADD COLUMN IF NOT EXISTS banco_pagador VARCHAR(100),
ADD COLUMN IF NOT EXISTS referencia VARCHAR(50),
ADD COLUMN IF NOT EXISTS comision_vendedor DECIMAL(10,2),
ADD COLUMN IF NOT EXISTS fecha_conciliacion TIMESTAMP,
ADD COLUMN IF NOT EXISTS punto_comercializacion VARCHAR(200);

-- Cambiar el tipo de estatus si es necesario
ALTER TABLE solicitudes 
ALTER COLUMN estatus TYPE VARCHAR(50);

-- Agregar foreign keys
ALTER TABLE solicitudes 
ADD CONSTRAINT fk_solicitudes_cliente 
FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE CASCADE;

ALTER TABLE solicitudes 
ADD CONSTRAINT fk_solicitudes_plan 
FOREIGN KEY (plan_id) REFERENCES planes(id) ON DELETE SET NULL;

-- Actualizar valores por defecto de estatus
UPDATE solicitudes SET estatus = 'SOLICITADA' WHERE estatus = 'pendiente';

EOF

echo "✅ Tabla solicitudes actualizada"
echo ""
echo "====================================="
echo "✅ BASE DE DATOS ACTUALIZADA"
echo "====================================="
sudo -u postgres psql -d ecodrivers_db << 'EOF'
-- Insertar/Actualizar los 4 planes
INSERT INTO planes (codigo, nombre, descripcion, precio, categoria, activo) VALUES
('PLAN1', 'Plan 1', 'Se activa con la compra de una tarjeta sin chip + Billetera (1 documento)', 3.00, 'billetera', TRUE),
('PLAN2', 'Plan 2', 'Plan 1 + Billetera Liberada', 5.00, 'billetera', TRUE),
('PLAN3', 'Plan 3', 'Se activa con la compra de una tarjeta NFC + Billetera (1 documento)', 5.00, 'tarjeta', TRUE),
('PLAN4', 'Plan 4', 'Plan 3 + Billetera Liberada', 6.00, 'tarjeta', TRUE)
ON CONFLICT (codigo) DO UPDATE SET
    nombre = EXCLUDED.nombre,
    descripcion = EXCLUDED.descripcion,
    precio = EXCLUDED.precio,
    categoria = EXCLUDED.categoria,
    activo = TRUE;

-- Verificar
SELECT codigo, nombre, precio, categoria FROM planes WHERE activo = TRUE ORDER BY precio;
EOF

cat > /var/www/ecodrivers.online/html/public/api/planes.php << 'PHPEOF'
<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $accion = $data['accion'] ?? 'listar_cliente';

    // === ACCIONES DE ADMINISTRADOR ===
    if ($accion === 'crear_admin') {
        require_role(['administrador']);
        $required = ['codigo','nombre','precio','categoria'];
        foreach ($required as $f) if (empty($data[$f])) throw new Exception("Falta: $f");

        $stmt = $db->prepare("INSERT INTO planes (codigo, nombre, descripcion, precio, categoria)
                              VALUES (:c, :n, :d, :p, :cat)");
        $stmt->execute([
            ':c' => $data['codigo'], ':n' => $data['nombre'],
            ':d' => $data['descripcion'] ?? '', ':p' => $data['precio'],
            ':cat' => $data['categoria']
        ]);
        echo json_encode(['ok' => true, 'mensaje' => 'Plan creado']);
        exit;
    }

    if ($accion === 'listar_admin') {
        require_role(['administrador']);
        $stmt = $db->query("SELECT * FROM planes WHERE activo = TRUE ORDER BY categoria, precio");
        echo json_encode(['ok' => true, 'planes' => $stmt->fetchAll()]);
        exit;
    }

    if ($accion === 'eliminar') {
        require_role(['administrador']);
        $id = (int)($data['id'] ?? 0);
        $db->prepare("UPDATE planes SET activo = FALSE WHERE id = :id")->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'mensaje' => 'Plan desactivado']);
        exit;
    }

    // === CONTRATAR PLAN (Crear solicitud) ===
    if ($accion === 'contratar') {
        require_role(['cliente']);
        $planId = (int)($data['plan_id'] ?? 0);
        
        // Obtener datos del plan
        $stmt = $db->prepare("SELECT * FROM planes WHERE id = :id AND activo = TRUE");
        $stmt->execute([':id' => $planId]);
        $plan = $stmt->fetch();
        if (!$plan) throw new Exception("Plan inválido");
        
        // Obtener datos del cliente
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $cliente = $stmt->fetch();
        
        // Obtener vendedor (si existe) - podrías pasar el vendedor_id si es necesario
        $vendedorId = $data['vendedor_id'] ?? null;
        $comisionVendedor = 0;
        
        if ($vendedorId) {
            $stmt = $db->prepare("SELECT porcentaje_comision FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $vendedorId]);
            $vendedor = $stmt->fetch();
            if ($vendedor) {
                $comisionVendedor = ($plan['precio'] * $vendedor['porcentaje_comision']) / 100;
            }
        }
        
        // Crear solicitud
        $stmt = $db->prepare("INSERT INTO solicitudes 
            (vendedor_id, cliente_id, plan_id, plan_nombre, correo, telefono, 
             cedula_pagador, telefono_pagador, banco_pagador, referencia, 
             comision_vendedor, estatus)
            VALUES 
            (:vendedor_id, :cliente_id, :plan_id, :plan_nombre, :correo, :telefono,
             :cedula_pagador, :telefono_pagador, :banco_pagador, :referencia,
             :comision_vendedor, 'SOLICITADA')");
        
        $stmt->execute([
            ':vendedor_id' => $vendedorId,
            ':cliente_id' => $userId,
            ':plan_id' => $planId,
            ':plan_nombre' => $plan['nombre'],
            ':correo' => $cliente['correo'],
            ':telefono' => $cliente['telefono'],
            ':cedula_pagador' => $data['cedula_pagador'] ?? '',
            ':telefono_pagador' => $data['telefono_pagador'] ?? '',
            ':banco_pagador' => $data['banco_pagador'] ?? '',
            ':referencia' => $data['referencia'] ?? '',
            ':comision_vendedor' => $comisionVendedor
        ]);
        
        echo json_encode([
            'ok' => true, 
            'mensaje' => 'Solicitud creada. Espere la conciliación.',
            'solicitud_id' => $db->lastInsertId()
        ]);
        exit;
    }

    // === LISTAR PARA CLIENTE (por defecto) ===
    $stmt = $db->query("SELECT * FROM planes WHERE activo = TRUE ORDER BY precio");
    echo json_encode(['ok'=>true, 'planes'=>$stmt->fetchAll()]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
PHPEOF

sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/api/planes.php
# Actualizar referencia al JS
TIMESTAMP=$(date +%s)
sudo sed -i "s|app[^\"]*\.js|app.js?v=$TIMESTAMP\"|g" /var/www/ecodrivers.online/html/public/index.php
me muestra esto cat > /var/www/ecodrivers.online/html/public/index.php << 'PHPEOF'
EcoDrivers
EcoDrivers
Sistema de Gestión
Anjul Hernandez
cliente
Perfil

cat > /tmp/fix_planes.sh << 'EOF'
#!/bin/bash

echo "🔧 REPARANDO VISTA DE PLANES..."

# 1. Verificar que app.js existe y tiene la función
if ! grep -q "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js; then
    echo "❌ Función cargarPlanesCliente NO encontrada en app.js"
    exit 1
fi

# 2. Verificar que el contenedor existe en index.php
if ! grep -q 'id="lista-planes-cliente"' /var/www/ecodrivers.online/html/public/index.php; then
    echo "❌ Contenedor lista-planes-cliente NO encontrado en index.php"
    exit 1
fi

# 3. Agregar console.log para debug
sed -i '/async function cargarPlanesCliente/i\
// DEBUG: Función cargada\
console.log('\''✅ cargarPlanesCliente disponible'\'');\
' /var/www/ecodrivers.online/html/public/assets/js/app.js

# 4. Agregar log al inicio de la función
sed -i '/async function cargarPlanesCliente() {/a\
    console.log('\''🔄 Cargando planes cliente...'\'');\
    const cont = document.getElementById('\''lista-planes-cliente'\'');\
    console.log('\''Contenedor:'\'', cont);\
' /var/www/ecodrivers.online/html/public/assets/js/app.js

# 5. Agregar log en DOMContentLoaded
sed -i '/else if (ROL === '\''cliente'\'') {/a\
        console.log('\''👤 Rol cliente detectado, cargando planes...'\'');\
' /var/www/ecodrivers.online/html/public/index.php

echo "✅ Logs de debug agregados"
echo ""
echo "🔄 Ahora:"
echo "1. Recarga la página con Ctrl+Shift+R"
echo "2. Abre F12 → Console"
echo "3. Busca los mensajes que empiezan con ✅ 🔄 👤"
echo "4. Si ves errores, pégalos aquí"
EOF

chmod +x /tmp/fix_planes.sh
sudo /tmp/fix_planes.sh
cat > /tmp/fix_planes_completo.sh << 'EOF'
#!/bin/bash

echo "🔧 REPARANDO SISTEMA DE PLANES..."
echo "====================================="

# 1. Verificar si la función existe
if grep -q "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js; then
    echo "✅ Función cargarPlanesCliente existe"
else
    echo "⚠️  Función no encontrada, agregando..."
    
    cat >> /var/www/ecodrivers.online/html/public/assets/js/app.js << 'JSEOF'

// ============================================
// CLIENTE: PLANES (DISEÑO VERTICAL CON FONDO)
// ============================================
async function cargarPlanesCliente() {
    console.log('🔄 Cargando planes...');
    const r = await api('planes', {}, 'GET');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok) {
        console.error('Error al cargar planes:', r.mensaje);
        return;
    }
    if (!cont) {
        console.error('Contenedor lista-planes-cliente no encontrado');
        return;
    }
    
    let html = '';
    r.planes.forEach(p => {
        const descripcion = p.descripcion || '';
        const features = descripcion.split(/[+\n]/).map(f => f.trim()).filter(f => f);
        
        html += `<div class="plan-card-vertical" onclick="abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">
            <div class="plan-content">
                <div class="plan-header">
                    <div class="plan-name">${p.nombre}</div>
                    <div class="plan-price">$${parseFloat(p.precio).toFixed(2)}</div>
                </div>
                <div class="plan-features">
                    ${features.map(f => `<div class="plan-feature">${f}</div>`).join('')}
                </div>
                <button class="plan-btn" type="button" onclick="event.stopPropagation(); abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">✨ ACTIVAR PLAN</button>
            </div>
        </div>`;
    });
    cont.innerHTML = html;
    console.log('✅ Planes cargados:', r.planes.length);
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

function abrirVisorQR() {
    window.open('visor_qr.php?user_id=' + USER_ID, '_blank');
}
JSEOF

    echo "✅ Función agregada"
fi

# 2. Agregar cache buster
TIMESTAMP=$(date +%s)
sudo sed -i "s|app.js\"|app.js?v=$TIMESTAMP\"|g" /var/www/ecodrivers.online/html/public/index.php
echo "✅ Cache buster agregado"

# 3. Permisos
sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/js/app.js
sudo chmod 644 /var/www/ecodrivers.online/html/public/assets/js/app.js

echo ""
echo "====================================="
echo "✅ REPARACIÓN COMPLETADA"
echo "====================================="
echo ""
echo "🔄 AHORA EN EL NAVEGADOR:"
echo "1. Presiona Ctrl+Shift+Delete"
echo "2. Borra 'Archivos en caché'"
echo "3. Presiona Ctrl+Shift+R (recarga forzada)"
echo "4. Abre F12 → Console"
echo "5. Busca mensajes que digan '🔄 Cargando planes...'"
echo "6. Si ves errores, pégalos aquí"
echo ""
EOF

chmod +x /tmp/fix_planes_completo.sh
sudo /tmp/fix_planes_completo.sh
cat > /tmp/fix_planes_completo.sh << 'EOF'
#!/bin/bash

echo "🔧 REPARANDO SISTEMA DE PLANES..."
echo "====================================="

# 1. Verificar si la función existe
if grep -q "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js; then
    echo "✅ Función cargarPlanesCliente existe"
else
    echo "⚠️  Función no encontrada, agregando..."
    
    cat >> /var/www/ecodrivers.online/html/public/assets/js/app.js << 'JSEOF'

// ============================================
// CLIENTE: PLANES (DISEÑO VERTICAL CON FONDO)
// ============================================
async function cargarPlanesCliente() {
    console.log('🔄 Cargando planes...');
    const r = await api('planes', {}, 'GET');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok) {
        console.error('Error al cargar planes:', r.mensaje);
        return;
    }
    if (!cont) {
        console.error('Contenedor lista-planes-cliente no encontrado');
        return;
    }
    
    let html = '';
    r.planes.forEach(p => {
        const descripcion = p.descripcion || '';
        const features = descripcion.split(/[+\n]/).map(f => f.trim()).filter(f => f);
        
        html += `<div class="plan-card-vertical" onclick="abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">
            <div class="plan-content">
                <div class="plan-header">
                    <div class="plan-name">${p.nombre}</div>
                    <div class="plan-price">$${parseFloat(p.precio).toFixed(2)}</div>
                </div>
                <div class="plan-features">
                    ${features.map(f => `<div class="plan-feature">${f}</div>`).join('')}
                </div>
                <button class="plan-btn" type="button" onclick="event.stopPropagation(); abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">✨ ACTIVAR PLAN</button>
            </div>
        </div>`;
    });
    cont.innerHTML = html;
    console.log('✅ Planes cargados:', r.planes.length);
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

function abrirVisorQR() {
    window.open('visor_qr.php?user_id=' + USER_ID, '_blank');
}
JSEOF

    echo "✅ Función agregada"
fi

# 2. Agregar cache buster
TIMESTAMP=$(date +%s)
sudo sed -i "s|app.js\"|app.js?v=$TIMESTAMP\"|g" /var/www/ecodrivers.online/html/public/index.php
echo "✅ Cache buster agregado"

# 3. Permisos
sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/js/app.js
sudo chmod 644 /var/www/ecodrivers.online/html/public/assets/js/app.js

echo ""
echo "====================================="
echo "✅ REPARACIÓN COMPLETADA"
echo "====================================="
echo ""
echo "🔄 AHORA EN EL NAVEGADOR:"
echo "1. Presiona Ctrl+Shift+Delete"
echo "2. Borra 'Archivos en caché'"
echo "3. Presiona Ctrl+Shift+R (recarga forzada)"
echo "4. Abre F12 → Console"
echo "5. Busca mensajes que digan '🔄 Cargando planes...'"
echo "6. Si ves errores, pégalos aquí"
echo ""
EOF

chmod +x /tmp/fix_planes_completo.sh
sudo /tmp/fix_planes_completo.sh
cat > /tmp/implementar_planes_completos.sh << 'MAINSCRIPT'
#!/bin/bash

echo "🔧 IMPLEMENTANDO SISTEMA DE PLANES COMPLETO..."
echo "=============================================="

# ============================================
# PASO 1: Actualizar index.php con CSS y HTML del modal
# ============================================
echo "📝 Actualizando index.php..."

# Crear archivo temporal con los nuevos estilos
cat > /tmp/nuevos_estilos_planes.css << 'CSSEOF'
/* ================================================================ */
/* NUEVO DISEÑO DE PLANES - VERTICAL CON IMAGEN DE FONDO */
/* ================================================================ */
.planes-container {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 10px 0;
}

.plan-card-vertical {
    width: 100%;
    background-image: url('imagenes/fondo_planes.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    border-radius: 25px;
    padding: 30px 25px;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    min-height: 300px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.plan-card-vertical::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(13, 44, 34, 0.9) 0%, rgba(20, 61, 48, 0.85) 100%);
    z-index: 1;
}

.plan-card-vertical:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

.plan-content {
    position: relative;
    z-index: 2;
    color: white;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.plan-header {
    text-align: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid rgba(197, 168, 128, 0.3);
}

.plan-name {
    font-size: 2.2rem;
    font-weight: 800;
    color: var(--accent-gold);
    text-shadow: 0 2px 8px rgba(0,0,0,0.4);
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.plan-price {
    background: linear-gradient(135deg, var(--accent-gold), #b8925e);
    color: var(--bg-dark-green);
    padding: 12px 30px;
    border-radius: 30px;
    font-weight: 800;
    font-size: 1.6rem;
    display: inline-block;
    box-shadow: 0 4px 15px rgba(197, 168, 128, 0.4);
    text-shadow: 0 1px 2px rgba(255,255,255,0.3);
}

.plan-features {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    margin: 20px 0;
    gap: 12px;
}

.plan-feature {
    display: flex;
    align-items: center;
    padding: 8px 0;
    font-size: 0.95rem;
    color: rgba(255, 255, 255, 0.95);
    text-shadow: 0 1px 3px rgba(0,0,0,0.3);
    line-height: 1.4;
}

.plan-feature::before {
    content: '✓';
    color: #27ae60;
    font-weight: bold;
    font-size: 1.3rem;
    margin-right: 12px;
    background: rgba(39, 174, 96, 0.2);
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.plan-btn {
    background: linear-gradient(135deg, var(--accent-gold), #b8925e);
    color: var(--bg-dark-green);
    border: none;
    padding: 16px 30px;
    border-radius: 30px;
    font-weight: 800;
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 6px 20px rgba(197, 168, 128, 0.4);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-top: 15px;
}

.plan-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 25px rgba(197, 168, 128, 0.6);
}

/* Modal de Pago Mejorado */
.payment-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.85);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 99999;
    padding: 20px;
}

.payment-modal.active {
    display: flex;
}

.payment-box {
    background: linear-gradient(135deg, #0d2c22 0%, #143d30 100%);
    border-radius: 30px;
    padding: 35px;
    max-width: 500px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    border: 3px solid var(--accent-gold);
    box-shadow: 0 30px 80px rgba(0,0,0,0.6);
}

.payment-close {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 2.5rem;
    cursor: pointer;
    color: var(--accent-gold);
    background: none;
    border: none;
    transition: transform 0.3s ease;
    z-index: 10;
}

.payment-close:hover {
    transform: rotate(90deg);
    color: #e8d5b8;
}

.payment-title {
    color: var(--accent-gold);
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 25px;
    text-align: center;
    border-bottom: 3px solid rgba(197, 168, 128, 0.3);
    padding-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.payment-info {
    background: rgba(255,255,255,0.05);
    border: 2px solid rgba(197, 168, 128, 0.3);
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 25px;
}

.payment-info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.payment-info-item:last-child {
    border-bottom: none;
}

.payment-info-label {
    color: rgba(244, 241, 234, 0.8);
    font-size: 0.9rem;
    font-weight: 600;
}

.payment-info-value {
    color: var(--accent-gold);
    font-size: 1.1rem;
    font-weight: 700;
}

.payment-form label {
    display: block;
    color: rgba(244, 241, 234, 0.9);
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 8px;
    margin-top: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.payment-form input {
    width: 100%;
    padding: 14px 18px;
    background: rgba(255,255,255,0.08);
    border: 2px solid rgba(255,255,255,0.2);
    border-radius: 12px;
    color: #f4f1ea;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.payment-form input:focus {
    outline: none;
    border-color: var(--accent-gold);
    background: rgba(255,255,255,0.12);
    box-shadow: 0 0 0 4px rgba(197, 168, 128, 0.15);
}

.payment-form input::placeholder {
    color: rgba(255,255,255,0.4);
}

.payment-submit {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, var(--accent-gold), #b8925e);
    color: var(--bg-dark-green);
    border: none;
    border-radius: 15px;
    font-weight: 800;
    font-size: 1.1rem;
    cursor: pointer;
    margin-top: 25px;
    transition: all 0.3s ease;
    box-shadow: 0 6px 20px rgba(197, 168, 128, 0.3);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.payment-submit:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 28px rgba(197, 168, 128, 0.5);
}

@media (max-width: 480px) {
    .plan-card-vertical {
        padding: 25px 20px;
        min-height: 280px;
    }
    .plan-name {
        font-size: 1.8rem;
    }
    .plan-price {
        font-size: 1.4rem;
        padding: 10px 25px;
    }
    .plan-feature {
        font-size: 0.85rem;
    }
    .payment-box {
        padding: 25px 20px;
    }
}
CSSEOF

# Insertar el CSS en index.php antes de </style>
if grep -q "</style>" /var/www/ecodrivers.online/html/public/index.php; then
    # Eliminar estilos antiguos de planes si existen
    sed -i '/\/\* =.*PLANES/,/\*\//d' /var/www/ecodrivers.online/html/public/index.php
    sed -i '/\.plan-card-vertical/,/^}/d' /var/www/ecodrivers.online/html/public/index.php
    sed -i '/\.payment-modal/,/^}/d' /var/www/ecodrivers.online/html/public/index.php
    
    # Insertar nuevos estilos antes de </style>
    sed -i '/<\/style>/r /tmp/nuevos_estilos_planes.css' /var/www/ecodrivers.online/html/public/index.php
    echo "✅ CSS de planes insertado"
else
    echo "❌ No se encontró </style> en index.php"
fi

# ============================================
# PASO 2: Actualizar app.js con nueva función
# ============================================
echo "📝 Actualizando app.js..."

# Crear nueva función cargarPlanesCliente
cat > /tmp/nueva_funcion_planes.js << 'JSEOF'

// ============================================
// CLIENTE: PLANES (DISEÑO VERTICAL CON IMAGEN DE FONDO)
// ============================================
async function cargarPlanesCliente() {
    const r = await api('planes', {}, 'GET');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok || !cont) return;
    
    let html = '';
    r.planes.forEach(p => {
        const descripcion = p.descripcion || 'Sin descripción';
        // Dividir descripción por "+" o saltos de línea
        const features = descripcion.split(/[+\n]/).map(f => f.trim()).filter(f => f);
        
        html += `<div class="plan-card-vertical" onclick="abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">
            <div class="plan-content">
                <div class="plan-header">
                    <div class="plan-name">${p.nombre}</div>
                    <div class="plan-price">$${parseFloat(p.precio).toFixed(2)}</div>
                </div>
                <div class="plan-features">
                    ${features.map(f => `<div class="plan-feature">${f}</div>`).join('')}
                </div>
                <button class="plan-btn" type="button">✨ ACTIVAR PLAN</button>
            </div>
        </div>`;
    });
    cont.innerHTML = html;
}

// Funciones del modal de pago
function abrirModalPago(planId, planNombre, planPrecio) {
    document.getElementById('planId').value = planId;
    document.getElementById('modalPlanNombre').textContent = planNombre;
    document.getElementById('modalPlanPrecio').textContent = '$' + parseFloat(planPrecio).toFixed(2);
    document.getElementById('paymentModal').classList.add('active');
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

JSEOF

# Eliminar función vieja y agregar nueva
if grep -q "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js; then
    # Eliminar función antigua
    sed -i '/\/\/.*CLIENTE: PLANES/,/^async function cargarMisDocumentos/c\' /var/www/ecodrivers.online/html/public/assets/js/app.js
    # Insertar nueva función antes de cargarMisDocumentos
    sed -i '/async function cargarMisDocumentos/r /tmp/nueva_funcion_planes.js' /var/www/ecodrivers.online/html/public/assets/js/app.js
    echo "✅ Función cargarPlanesCliente actualizada"
else
    echo "⚠️ No se encontró la función cargarPlanesCliente"
fi

# ============================================
# PASO 3: Agregar modal de pago al HTML de index.php
# ============================================
echo "📝 Agregando modal de pago a index.php..."

# Crear HTML del modal
cat > /tmp/modal_pago.html << 'HTMLEOF'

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

HTMLEOF

# Insertar modal antes de </body>
if grep -q "</body>" /var/www/ecodrivers.online/html/public/index.php; then
    # Eliminar modal antiguo si existe
    sed -i '/<!-- MODAL DE PAGO -->/,/<\/div>/d' /var/www/ecodrivers.online/html/public/index.php
    # Insertar nuevo modal
    sed -i '/<\/body>/r /tmp/modal_pago.html' /var/www/ecodrivers.online/html/public/index.php
    echo "✅ Modal de pago insertado"
else
    echo "❌ No se encontró </body> en index.php"
fi

# ============================================
# PASO 4: Actualizar sección de Activar Plan en index.php
# ============================================
echo "📝 Actualizando sección Activar Plan..."

# Reemplazar la sección de Activar Plan
sed -i '/<!-- CLIENTE: ACTIVAR PLAN -->/,/<\/div>/{
    /<!-- CLIENTE: ACTIVAR PLAN -->/c\
        <!-- CLIENTE: ACTIVAR PLAN -->\
        <div class="menu-item">\
            <div class="menu-header" onclick="toggleMenu(this)">\
                <div class="menu-icon-circle">⭐</div>\
                <div><span class="menu-title">Activar Plan</span><br><small>Selecciona tu plan</small></div>\
                <span class="arrow-icon">▼</span>\
            </div>\
            <div class="menu-content">\
                <div class="form-accordion">\
                    <div id="lista-planes-cliente" class="planes-container"></div>\
                </div>\
            </div>\
        </div>
    t
    d
}' /var/www/ecodrivers.online/html/public/index.php

echo "✅ Sección Activar Plan actualizada"

# ============================================
# PASO 5: Limpiar archivos temporales
# ============================================
rm -f /tmp/nuevos_estilos_planes.css /tmp/nueva_funcion_planes.js /tmp/modal_pago.html

echo ""
echo "=============================================="
echo "✅ IMPLEMENTACIÓN COMPLETADA"
echo "=============================================="
echo ""
echo "📋 Cambios realizados:"
echo "  1. ✅ CSS actualizado con diseño vertical de planes"
echo "  2. ✅ Función cargarPlanesCliente() actualizada"
echo "  3. ✅ Modal de pago agregado"
echo "  4. ✅ Sección Activar Plan modificada"
echo ""
echo "🔄 Recarga con Ctrl+Shift+R"
echo ""
echo "📝 Los planes ahora se mostrarán:"
echo "   - Con imagen de fondo (fondo_planes.jpg)"
echo "   - En formato vertical"
echo "   - Con características separadas por ✓"
echo "   - Botón 'ACTIVAR PLAN' que abre modal"
echo "   - Modal con datos de pago (30911172, Mercantil)"
echo ""
MAINSCRIPT

chmod +x /tmp/implementar_planes_completos.sh
sudo /tmp/implementar_planes_completos.sh
clear
# 1. Verificar si la API de planes responde
echo "=== Probando API de planes ==="
curl -s http://localhost/api/planes.php | head -20
# 2. Verificar si existe el contenedor en index.php
echo ""
echo "=== Buscando contenedor de planes ==="
grep -n "lista-planes-cliente" /var/www/ecodrivers.online/html/public/index.php
# 3. Verificar función cargarPlanesCliente en app.js
echo ""
echo "=== Buscando función cargarPlanesCliente ==="
grep -A 20 "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js | head -25
# 4. Verificar si se llama la función en DOMContentLoaded
echo ""
echo "=== Verificando DOMContentLoaded ==="
grep -A 10 "DOMContentLoaded" /var/www/ecodrivers.online/html/public/index.php | grep -A 5 "cliente"
# Verificar si la función existe
grep -n "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js
# Verificar la sección de cliente en DOMContentLoaded
grep -A 5 "ROL === 'cliente'" /var/www/ecodrivers.online/html/public/index.php
cat > /tmp/fix_planes_completo.sh << 'EOF'
#!/bin/bash

echo "🔧 REPARANDO SISTEMA DE PLANES..."
echo "====================================="

# 1. Verificar si la función existe
if grep -q "async function cargarPlanesCliente" /var/www/ecodrivers.online/html/public/assets/js/app.js; then
    echo "✅ Función cargarPlanesCliente existe"
else
    echo "⚠️  Función no encontrada, agregando..."
    
    cat >> /var/www/ecodrivers.online/html/public/assets/js/app.js << 'JSEOF'

// ============================================
// CLIENTE: PLANES (DISEÑO VERTICAL CON FONDO)
// ============================================
async function cargarPlanesCliente() {
    console.log('🔄 Cargando planes...');
    const r = await api('planes', {}, 'GET');
    const cont = document.getElementById('lista-planes-cliente');
    if (!r.ok) {
        console.error('Error al cargar planes:', r.mensaje);
        return;
    }
    if (!cont) {
        console.error('Contenedor lista-planes-cliente no encontrado');
        return;
    }
    
    let html = '';
    r.planes.forEach(p => {
        const descripcion = p.descripcion || '';
        const features = descripcion.split(/[+\n]/).map(f => f.trim()).filter(f => f);
        
        html += `<div class="plan-card-vertical" onclick="abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">
            <div class="plan-content">
                <div class="plan-header">
                    <div class="plan-name">${p.nombre}</div>
                    <div class="plan-price">$${parseFloat(p.precio).toFixed(2)}</div>
                </div>
                <div class="plan-features">
                    ${features.map(f => `<div class="plan-feature">${f}</div>`).join('')}
                </div>
                <button class="plan-btn" type="button" onclick="event.stopPropagation(); abrirModalPago(${p.id}, '${p.nombre.replace(/'/g, "\\'")}', ${p.precio})">✨ ACTIVAR PLAN</button>
            </div>
        </div>`;
    });
    cont.innerHTML = html;
    console.log('✅ Planes cargados:', r.planes.length);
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

function abrirVisorQR() {
    window.open('visor_qr.php?user_id=' + USER_ID, '_blank');
}
JSEOF

    echo "✅ Función agregada"
fi

# 2. Agregar cache buster
TIMESTAMP=$(date +%s)
sudo sed -i "s|app.js\"|app.js?v=$TIMESTAMP\"|g" /var/www/ecodrivers.online/html/public/index.php
echo "✅ Cache buster agregado"

# 3. Permisos
sudo chown www-data:www-data /var/www/ecodrivers.online/html/public/assets/js/app.js
sudo chmod 644 /var/www/ecodrivers.online/html/public/assets/js/app.js

echo ""
echo "====================================="
echo "✅ REPARACIÓN COMPLETADA"
echo "====================================="
echo ""
echo "🔄 AHORA EN EL NAVEGADOR:"
echo "1. Presiona Ctrl+Shift+Delete"
echo "2. Borra 'Archivos en caché'"
echo "3. Presiona Ctrl+Shift+R (recarga forzada)"
echo "4. Abre F12 → Console"
echo "5. Busca mensajes que digan '🔄 Cargando planes...'"
echo "6. Si ves errores, pégalos aquí"
echo ""
EOF

chmod +x /tmp/fix_planes_completo.sh
sudo /tmp/fix_planes_completo.sh
cat > /tmp/fix_plan_check.sh << 'EOF'
#!/bin/bash

echo "🔧 DIAGNOSTICANDO VERIFICACIÓN DE PLAN..."

# 1. Verificar si la consulta SQL funciona
echo ""
echo "=== Probando consulta de plan activo ==="
sudo -u postgres psql -d ecodrivers_db -c "
SELECT u.id, u.nombre, p.nombre as plan, c.estatus 
FROM usuarios u
LEFT JOIN contrataciones c ON c.usuario_id = u.id AND c.estatus = 'activo'
LEFT JOIN planes p ON p.id = c.plan_id
WHERE u.rol_id = 3
LIMIT 5;
"

# 2. Verificar estructura de tablas
echo ""
echo "=== Verificando tablas ==="
sudo -u postgres psql -d ecodrivers_db -c "\d contrataciones" | grep -E "usuario_id|plan_id|estatus"

# 3. Verificar si existe la tabla contrataciones
echo ""
echo "=== Tablas existentes ==="
sudo -u postgres psql -d ecodrivers_db -c "\dt" | grep contrataciones

EOF

chmod +x /tmp/fix_plan_check.sh
sudo /tmp/fix_plan_check.sh
sudo -u postgres psql -d ecodrivers_db << 'EOF'
-- ============================================
-- ELIMINAR PLANES EXISTENTES
-- ============================================
DELETE FROM planes WHERE codigo IN ('PLAN1', 'PLAN2', 'PLAN3', 'PLAN4');
DELETE FROM planes WHERE nombre IN ('Plan Básico', 'Plan 1', 'Plan 2', 'Plan 3', 'Plan 4');

-- ============================================
-- INSERTAR LOS 4 PLANES CON NOMBRES CORRECTOS
-- ============================================
INSERT INTO planes (codigo, nombre, descripcion, precio, categoria, activo) VALUES
('PLAN1', 'PLAN 1', 'SE ACTIVA CON LA COMPRA DE UNA TARJETA SIN CHIP + BILLETERA (1 DOCUMENTO)', 3.00, 'billetera', TRUE),
('PLAN2', 'PLAN 2', 'PLAN 1 + BILLETERA LIBERADA', 5.00, 'billetera', TRUE),
('PLAN3', 'PLAN 3', 'SE ACTIVA CON LA COMPRA DE UNA TARJETA NFC + BILLETERA (1 DOCUMENTO)', 5.00, 'tarjeta', TRUE),
('PLAN4', 'PLAN 4', 'PLAN 3 + BILLETERA LIBERADA', 6.00, 'tarjeta', TRUE);

-- ============================================
-- DESACTIVAR PLAN DEL USUARIO ANJUL (ID=3)
-- ============================================
UPDATE contrataciones SET estatus='inactivo' WHERE usuario_id = 3;

-- ============================================
-- VERIFICAR CAMBIOS
-- ============================================
SELECT 'PLANES CREADOS:' as info;
SELECT id, codigo, nombre, precio, categoria, descripcion FROM planes WHERE activo = TRUE ORDER BY precio;

SELECT '' as info;
SELECT 'ESTADO DEL USUARIO ANJUL:' as info;
SELECT u.id, u.nombre, c.estatus, p.nombre as plan 
FROM usuarios u
LEFT JOIN contrataciones c ON c.usuario_id = u.id
LEFT JOIN planes p ON p.id = c.plan_id
WHERE u.id = 3;
EOF

echo ""
echo "✅ PLANES CORREGIDOS Y USUARIO RESETEADO"
echo ""
echo "📋 Resumen:"
echo "  ✅ Planes eliminados y recreados con nombres exactos"
echo "  ✅ Plan del usuario Anjul desactivado"
echo "  ✅ Ahora el usuario NO tiene plan activo"
echo ""
echo "🔄 PASOS SIGUIENTES:"
echo "1. Recarga la página con Ctrl+Shift+R"
echo "2. Verás 'Servicios Bloqueados' 🔒"
echo "3. Ve a 'Activar Plan'"
echo "4. Selecciona uno de los 4 planes (PLAN 1, 2, 3, 4)"
echo "5. Completa el formulario de pago"
echo "6. Como admin, concilia el pago"
echo "7. El plan se activará y aparecerán Documentos y Visor"
