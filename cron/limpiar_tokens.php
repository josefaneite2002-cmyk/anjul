<?php
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance()->getPdo();

    // Eliminar tokens expirados (más de 24 horas)
    $stmt = $db->prepare("DELETE FROM password_resets WHERE expires_at < NOW() - INTERVAL '24 hours>
    $stmt->execute();
    $eliminados = $stmt->rowCount();

    echo "[" . date('Y-m-d H:i:s') . "] Tokens expirados eliminados: $eliminados\n";

} catch (Exception $e) {
    error_log("Error limpiar_tokens: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
}