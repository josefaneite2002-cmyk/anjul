<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';

// Permitir acceso a administradores Y clientes
require_role(['administrador', 'cliente']);

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();

$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $accion = $data['accion'] ?? '';

    // CREAR - Solo administrador
    if ($accion === 'crear') {
        require_role(['administrador']);
        if (empty($data['codigo']) || empty($data['nombre'])) throw new Exception("Faltan datos");
        $stmt = $db->prepare("INSERT INTO tipos_documento (codigo, nombre) VALUES (:c, :n)");
        $stmt->execute([':c' => $data['codigo'], ':n' => $data['nombre']]);
        echo json_encode(['ok' => true, 'mensaje' => 'Tipo creado']);
    }
    // LISTAR - Administrador y cliente
    elseif ($accion === 'listar') {
        $stmt = $db->query("SELECT * FROM tipos_documento WHERE activo = TRUE ORDER BY nombre");
        echo json_encode(['ok' => true, 'tipos' => $stmt->fetchAll()]);
    }
    // ELIMINAR - Solo administrador
    elseif ($accion === 'eliminar') {
        require_role(['administrador']);
        $id = (int)($data['id'] ?? 0);
        $stmt = $db->prepare("UPDATE tipos_documento SET activo = FALSE WHERE id = :id");
        $stmt->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'mensaje' => 'Tipo desactivado']);
    }
    else {
        // Por defecto, listar
        $stmt = $db->query("SELECT * FROM tipos_documento WHERE activo = TRUE ORDER BY nombre");
        echo json_encode(['ok' => true, 'tipos' => $stmt->fetchAll()]);
    }
} catch (Exception $e) {
    error_log("Error en tipos_documento.php: " . $e->getMessage());
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
