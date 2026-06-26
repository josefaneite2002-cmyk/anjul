<?php
session_start();
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/helpers.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $correo = sanitize_input($correo);
    $password = $_POST['password'] ?? '';

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Correo electrónico inválido';
    } elseif (empty($password)) {
        $error = 'Complete todos los campos';
    } else {
        try {
            $db = Database::getInstance()->getPdo();
            $stmt = $db->prepare("SELECT u.*, r.nombre as rol_nombre
                                  FROM usuarios u
                                  INNER JOIN roles r ON r.id = u.rol_id
                                  WHERE LOWER(u.correo) = LOWER(:correo) 
                                    AND u.activo = TRUE
                                  LIMIT 1");
            $stmt->execute([':correo' => $correo]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if (!$user['email_verified']) {
                    $error = 'Debe verificar su correo electrónico. Revise su bandeja de entrada.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id']     = $user['id'];
                    $_SESSION['user_nombre'] = $user['nombre'] . ' ' . $user['apellido'];
                    $_SESSION['user_rol']    = $user['rol_nombre'];
                    $_SESSION['user_correo'] = strtolower($user['correo']);
                    redirect(base_url('index.php'));
                }
            } else {
                $error = 'Credenciales inválidas';
            }
        } catch (Exception $e) {
            error_log("Error login: " . $e->getMessage());
            $error = 'Error del sistema. Intente nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión - EcoDrivers</title>
<!-- El styles.css se carga pero lo sobrescribimos con !important -->
<link rel="stylesheet" href="assets/css/styles.css">
<style>
    /* ================================================================ */
    /* ===== SOBRESCRITURA COMPLETA PARA EL LOGIN ===== */
    /* ================================================================ */
    
    /* Reset completo para el login */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        min-height: 100vh !important;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
    }

    /* Fondo verde oscuro con gradiente */
    body {
        background: #0d2c22 !important;
        background-image: 
            radial-gradient(circle at 20% 20%, #143d30 0%, transparent 40%),
            radial-gradient(circle at 80% 80%, #081c16 0%, transparent 50%) !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        min-height: 100vh !important;
        padding: 20px !important;
        margin: 0 !important;
    }

    /* Contenedor principal - fondo beige */
    .phone-container {
        width: 100% !important;
        max-width: 420px !important;
        background: #f4f1ea !important;
        border-radius: 40px !important;
        box-shadow: 0 25px 50px rgba(0,0,0,0.4) !important;
        padding: 30px 20px !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        position: relative !important;
        overflow: hidden !important;
        min-height: 600px !important;
        margin: 0 auto !important;
        box-sizing: border-box !important;
    }

    /* Logo circular con borde dorado */
    .profile-trigger {
        width: 100px !important;
        height: 100px !important;
        margin: 10px auto 20px auto !important;
        border-radius: 50% !important;
        overflow: hidden !important;
        border: 4px solid #c5a880 !important;
        box-shadow: 0 4px 20px rgba(197, 168, 128, 0.3) !important;
        background: #143d30 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
    }
    
    .profile-trigger img {
        width: 100% !important;
        height: 100% !important;
        object-fit: contain !important;
        object-position: center !important;
    }

    /* Contenedor del menú */
    .menu-container {
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 15px !important;
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Caja del login - fondo verde oscuro */
    .login-box-static {
        width: 100% !important;
        background: rgba(20, 61, 48, 0.92) !important;
        border-radius: 30px !important;
        padding: 30px 25px !important;
        border: 1px solid rgba(244, 241, 234, 0.2) !important;
        box-shadow: 0 20px 40px rgba(0,0,0,0.3) !important;
        color: #f4f1ea !important;
        text-align: center !important;
        box-sizing: border-box !important;
    }

    .login-box-static h2 {
        font-size: 1.4rem !important;
        margin-bottom: 20px !important;
        font-weight: 500 !important;
        color: #f4f1ea !important;
        font-family: 'Segoe UI', sans-serif !important;
    }

    /* Grupos de input */
    .input-group {
        text-align: left !important;
        margin-bottom: 15px !important;
        width: 100% !important;
    }

    .input-group label {
        font-size: 0.85rem !important;
        color: rgba(244, 241, 234, 0.7) !important;
        display: block !important;
        margin-bottom: 8px !important;
        padding-left: 5px !important;
        font-weight: 400 !important;
    }

    .input-group input,
    .input-group select,
    .input-group textarea {
        width: 100% !important;
        padding: 12px 15px !important;
        background: rgba(244, 241, 234, 0.08) !important;
        border: 1px solid rgba(244, 241, 234, 0.3) !important;
        border-radius: 12px !important;
        color: #ffffff !important;
        outline: none !important;
        font-size: 1rem !important;
        box-sizing: border-box !important;
        transition: border-color 0.3s ease !important;
        font-family: 'Segoe UI', sans-serif !important;
    }

    .input-group input:focus {
        border-color: #c5a880 !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(197, 168, 128, 0.15) !important;
    }

    .input-group input::placeholder {
        color: rgba(255, 255, 255, 0.4) !important;
    }

    /* Enlace "Olvidaste tu contraseña" */
    .forgot-link {
        text-align: right !important;
        margin-top: 8px !important;
        margin-bottom: 0 !important;
    }

    .forgot-link a {
        color: #c5a880 !important;
        font-size: 0.85rem !important;
        text-decoration: none !important;
        transition: color 0.3s ease !important;
    }

    .forgot-link a:hover {
        color: #e8d5b8 !important;
        text-decoration: underline !important;
    }

    /* Botón de login - dorado */
    .btn-login {
        width: 100% !important;
        padding: 14px !important;
        background: linear-gradient(135deg, #be9e72, #9e7f55) !important;
        border: none !important;
        border-radius: 12px !important;
        color: #143d30 !important;
        font-size: 1.1rem !important;
        font-weight: 700 !important;
        cursor: pointer !important;
        box-shadow: 0 5px 15px rgba(197, 168, 128, 0.3) !important;
        margin-top: 10px !important;
        transition: all 0.3s ease !important;
        font-family: 'Segoe UI', sans-serif !important;
    }

    .btn-login:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 25px rgba(197, 168, 128, 0.4) !important;
        background: linear-gradient(135deg, #d4b88c, #be9e72) !important;
    }

    /* Texto de registro */
    .signup-text {
        margin-top: 25px !important;
        font-size: 0.85rem !important;
        color: rgba(244, 241, 234, 0.6) !important;
        font-family: 'Segoe UI', sans-serif !important;
    }

    .signup-text a {
        color: #ffffff !important;
        text-decoration: none !important;
        font-weight: 700 !important;
        transition: color 0.3s ease !important;
    }

    .signup-text a:hover {
        color: #c5a880 !important;
        text-decoration: underline !important;
    }

    /* Alerta de error */
    .alert-error {
        padding: 10px 15px !important;
        border-radius: 10px !important;
        margin-bottom: 15px !important;
        font-size: 0.9rem !important;
        background: #ffdddd !important;
        color: #a00 !important;
        border-left: 4px solid #c0392b !important;
        text-align: left !important;
    }

    /* ================================================================ */
    /* ===== RESPONSIVE ===== */
    /* ================================================================ */
    @media (max-width: 480px) {
        body {
            padding: 10px !important;
        }

        .phone-container {
            border-radius: 24px !important;
            padding: 20px 15px !important;
            min-height: auto !important;
        }

        .profile-trigger {
            width: 80px !important;
            height: 80px !important;
            margin: 5px auto 15px auto !important;
            border-width: 3px !important;
        }

        .login-box-static {
            padding: 20px 16px !important;
            border-radius: 24px !important;
        }

        .login-box-static h2 {
            font-size: 1.2rem !important;
            margin-bottom: 15px !important;
        }

        .input-group input {
            padding: 10px 12px !important;
            font-size: 0.9rem !important;
        }

        .btn-login {
            padding: 12px !important;
            font-size: 1rem !important;
        }

        .signup-text {
            font-size: 0.8rem !important;
        }
    }

    @media (max-width: 380px) {
        .phone-container {
            padding: 15px 10px !important;
            border-radius: 18px !important;
        }

        .profile-trigger {
            width: 65px !important;
            height: 65px !important;
        }

        .login-box-static {
            padding: 15px 12px !important;
        }

        .login-box-static h2 {
            font-size: 1rem !important;
        }

        .input-group label {
            font-size: 0.75rem !important;
        }

        .input-group input {
            padding: 8px 10px !important;
            font-size: 0.8rem !important;
        }

        .btn-login {
            padding: 10px !important;
            font-size: 0.9rem !important;
        }
    }
</style>
</head>
<body>
<div class="phone-container">
    <div class="profile-trigger">
        <img src="imagenes/logo_ecodrivers.png" alt="EcoDrivers">
    </div>
    <div class="menu-container">
        <div class="login-box-static">
            <h2>Bienvenido</h2>
            <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST" action="">
                <div class="input-group">
                    <label>Correo</label>
                    <input type="email" name="correo" 
                           value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                           placeholder="ejemplo@correo.com" 
                           autocomplete="email"
                           required>
                </div>
                <div class="input-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" 
                           placeholder="••••••••" 
                           autocomplete="current-password"
                           required>
                    <div class="forgot-link">
                        <a href="forgot_password.php">¿Olvidaste tu contraseña?</a>
                    </div>
                </div>
                <button type="submit" class="btn-login">Ingresar</button>
            </form>
            <p class="signup-text">¿No tienes cuenta? <a href="register.php">Regístrate</a></p>
        </div>
    </div>
</div>
</body>
</html>