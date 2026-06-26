<?php
session_start();
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/helpers.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$tokenValido = false;
$userId = null;

// Validar token
if (empty($token)) {
    $error = 'Token inválido o expirado';
} else {
    try {
        $db = Database::getInstance()->getPdo();
        $stmt = $db->prepare("SELECT usuario_id FROM password_resets 
                              WHERE token = :token 
                                AND used = FALSE 
                                AND expires_at > NOW()");
        $stmt->execute([':token' => $token]);
        $reset = $stmt->fetch();
        
        if ($reset) {
            $tokenValido = true;
            $userId = $reset['usuario_id'];
        } else {
            $error = 'Token inválido, expirado o ya utilizado';
        }
    } catch (Exception $e) {
        error_log("Error reset_password: " . $e->getMessage());
        $error = 'Error del sistema';
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm)) {
        $error = 'Complete todos los campos';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        $error = 'La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula y un número';
    } elseif ($password !== $confirm) {
        $error = 'Las contraseñas no coinciden';
    } else {
        try {
            $db = Database::getInstance()->getPdo();
            $db->beginTransaction();
            
            // Actualizar contraseña
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE usuarios SET password_hash = :hash WHERE id = :id");
            $stmt->execute([':hash' => $hash, ':id' => $userId]);
            
            // Marcar token como usado
            $stmt = $db->prepare("UPDATE password_resets SET used = TRUE WHERE token = :token");
            $stmt->execute([':token' => $token]);
            
            $db->commit();
            
            $success = '¡Contraseña actualizada exitosamente!';
            $tokenValido = false; // Ocultar formulario
            
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Error reset_password POST: " . $e->getMessage());
            $error = 'Error al actualizar la contraseña';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Restablecer Contraseña</title>
<link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="phone-container" style="min-height: auto;">
    <div class="login-box-static">
        <div class="login-logo"><span>🔐</span></div>
        <h2>Nueva Contraseña</h2>
        
        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-success"><?= $success ?></div>
            <p class="signup-text"><a href="login.php">Ir al login</a></p>
        <?php elseif ($tokenValido): ?>
            <p style="color:rgba(244,241,234,.7);font-size:.9rem;margin-bottom:20px;">
                Ingresa tu nueva contraseña.
            </p>
            <form method="POST" action="">
                <div class="input-group">
                    <label>Nueva Contraseña</label>
                    <input type="password" name="password" 
                           placeholder="Mínimo 8 caracteres" 
                           autocomplete="new-password"
                           required>
                </div>
                <div class="input-group">
                    <label>Confirmar Contraseña</label>
                    <input type="password" name="confirm_password" 
                           placeholder="Repite la contraseña" 
                           autocomplete="new-password"
                           required>
                </div>
                <button type="submit" class="btn-login">Actualizar Contraseña</button>
            </form>
        <?php else: ?>
            <p class="signup-text"><a href="forgot_password.php">Solicitar nuevo enlace</a></p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
