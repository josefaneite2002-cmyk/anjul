<?php
session_start();
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = normalizar_correo($_POST['correo'] ?? '');
    
    if (!$correo) {
        $error = 'Correo electrónico inválido';
    } else {
        try {
            $db = Database::getInstance()->getPdo();
            
            // Buscar usuario
            $stmt = $db->prepare("SELECT id, nombre FROM usuarios WHERE LOWER(correo) = LOWER(:correo) AND activo = TRUE");
            $stmt->execute([':correo' => $correo]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generar token seguro
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // Expira en 1 hora
                
                // Invalidar tokens anteriores
                $db->prepare("UPDATE password_resets SET used = TRUE WHERE usuario_id = :id AND used = FALSE")
                   ->execute([':id' => $user['id']]);
                
                // Guardar nuevo token
                $stmt = $db->prepare("INSERT INTO password_resets (usuario_id, token, expires_at) VALUES (:id, :token, :expires)");
                $stmt->execute([
                    ':id' => $user['id'],
                    ':token' => $token,
                    ':expires' => $expires
                ]);
                
                // Enviar correo
                $resetLink = base_url("reset_password.php?token=$token");
                $html = "
                    <h2>Recuperación de Contraseña</h2>
                    <p>Hola <b>{$user['nombre']}</b>,</p>
                    <p>Recibimos una solicitud para restablecer tu contraseña. Haz clic en el siguiente botón:</p>
                    <p style='text-align:center;'>
                        <a href='$resetLink' style='display:inline-block;background:linear-gradient(135deg,#c5a880,#9e7f55);color:#143d30;padding:12px 30px;text-decoration:none;border-radius:10px;font-weight:bold;'>
                            🔑 Restablecer Contraseña
                        </a>
                    </p>
                    <p><small>Si el botón no funciona, copia y pega este enlace:</small></p>
                    <p style='word-break:break-all;background:#f5f5f5;padding:10px;border-radius:5px;font-size:13px;'>$resetLink</p>
                    <p><b>⚠️ Este enlace expira en 1 hora.</b></p>
                    <p><small>Si no solicitaste este cambio, puedes ignorar este correo.</small></p>
                ";
                
                Mailer::send($correo, "🔑 Recuperación de Contraseña - EcoDrivers", $html);
                
                $success = "Hemos enviado un enlace de recuperación a <b>$correo</b>. Revisa tu bandeja de entrada (y la carpeta de spam). El enlace expira en 1 hora.";
            } else {
                // Por seguridad, siempre mostrar el mismo mensaje
                $success = "Si el correo está registrado, recibirás un enlace de recuperación. Revisa tu bandeja de entrada.";
            }
            
        } catch (Exception $e) {
            error_log("Error forgot_password: " . $e->getMessage());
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
<title>Recuperar Contraseña</title>
<link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="phone-container" style="min-height: auto;">
    <div class="login-box-static">
        <div class="login-logo"><span>🔑</span></div>
        <h2>Recuperar Contraseña</h2>
        
        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-success"><?= $success ?></div>
            <p class="signup-text"><a href="login.php">Volver al login</a></p>
        <?php else: ?>
            <p style="color:rgba(244,241,234,.7);font-size:.9rem;margin-bottom:20px;">
                Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
            </p>
            <form method="POST" action="">
                <div class="input-group">
                    <label>Correo electrónico</label>
                    <input type="email" name="correo" 
                           value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                           placeholder="ejemplo@correo.com" 
                           autocomplete="email"
                           required>
                </div>
                <button type="submit" class="btn-login">Enviar Enlace</button>
            </form>
            <p class="signup-text"><a href="login.php">← Volver al login</a></p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
