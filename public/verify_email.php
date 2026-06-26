<?php
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';

$token = $_GET['token'] ?? '';
if (empty($token)) die("Token inválido");

try {
    $db = Database::getInstance()->getPdo();
    $stmt = $db->prepare("SELECT id FROM usuarios WHERE email_verification_token = :t AND email_verified = FALSE");
    $stmt->execute([':t' => $token]);
    $user = $stmt->fetch();

    if (!$user) die("Token inválido o ya utilizado");

    $update = $db->prepare("UPDATE usuarios SET email_verified = TRUE, email_verified_at = NOW(), email_verification_token = NULL WHERE id = :id");
    $update->execute([':id' => $user['id']]);

    echo "<h2>✅ Cuenta verificada exitosamente</h2><p><a href='login.php'>Iniciar sesión</a></p>";
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}