<?php
session_start();
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mailer.php';

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $cedula   = sanitize_input($_POST['cedula']);
        $nombre   = sanitize_input($_POST['nombre']);
        $apellido = sanitize_input($_POST['apellido']);
        $correo   = filter_var($_POST['correo'], FILTER_VALIDATE_EMAIL);
        $telefono = sanitize_input($_POST['telefono']);
        $password = $_POST['password'];
        $confirm  = $_POST['confirm_password'];

        if (!$cedula || !$nombre || !$apellido || !$correo || !$telefono) {
            throw new Exception("Complete todos los campos");
        }
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
            throw new Exception("La contraseña debe tener mínimo 8 caracteres, mayúscula, minúscula y número");
        }
        if ($password !== $confirm) throw new Exception("Las contraseñas no coinciden");

        $db = Database::getInstance()->getPdo();

        // Verificar duplicados
        $check = $db->prepare("SELECT id FROM usuarios WHERE correo = :c OR cedula = :ced");
        $check->execute([':c' => $correo, ':ced' => $cedula]);
        if ($check->fetch()) throw new Exception("El correo o cédula ya están registrados");

        $token = bin2hex(random_bytes(32));
        $hash  = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("INSERT INTO usuarios
            (cedula, nombre, apellido, correo, telefono, password_hash, email_verification_token)
            VALUES (:c, :n, :a, :co, :t, :h, :tok)");
        $stmt->execute([
            ':c' => $cedula, ':n' => $nombre, ':a' => $apellido,
            ':co' => $correo, ':t' => $telefono, ':h' => $hash, ':tok' => $token
        ]);

        $link = base_url("public/verify_email.php?token=$token");
        Mailer::send($correo, "Verifica tu cuenta",
            "<h2>Verifica tu cuenta</h2><p>Haz clic en el siguiente enlace:</p><a href='$link'>$link</a>");

        $success = "Registro exitoso. Revisa tu correo para activar la cuenta.";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registro</title>
<link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="phone-container" style="min-height: auto;">
    <div class="login-box-static">
        <div class="login-logo"><span>R</span></div>
        <h2>Crear Cuenta</h2>
        <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="POST">
            <div class="input-group"><label>Cédula</label><input name="cedula" required></div>
            <div class="input-group"><label>Nombre</label><input name="nombre" required></div>
            <div class="input-group"><label>Apellido</label><input name="apellido" required></div>
            <div class="input-group"><label>Correo</label><input type="email" name="correo" required></div>
            <div class="input-group"><label>Teléfono</label><input name="telefono" required></div>
            <div class="input-group"><label>Contraseña</label><input type="password" name="password" required></div>
            <div class="input-group"><label>Confirmar Contraseña</label><input type="password" name="confirm_password" required></div>
            <button type="submit" class="btn-login">Registrarme</button>
        </form>
        <p class="signup-text">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
    </div>
</div>
</body>
</html>