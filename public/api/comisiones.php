<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_role(['vendedor']);

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $filtro = $data['filtro'] ?? 'todas';
    
    $sql = "SELECT * FROM comisiones WHERE vendedor_id = :id";
    $params = [':id' => $userId];
    
    if ($filtro !== 'todas') {
        $sql .= " AND estatus = :e";
        $params[':e'] = $filtro;
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['ok' => true, 'comisiones' => $stmt->fetchAll()]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}