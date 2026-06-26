<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_role(['cliente', 'visor']);

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();

header('Content-Type: application/json');

try {
    $targetUserId = $_GET['user_id'] ?? $userId;
    
    $stmt = $db->prepare("SELECT d.*, td.nombre as tipo_nombre,
                                 r.titulo as resena_titulo, r.contenido as resena_contenido
                          FROM documentos d
                          INNER JOIN tipos_documento td ON td.id = d.tipo_documento_id
                          LEFT JOIN resenas r ON r.tipo_documento_id = td.id
                          WHERE d.usuario_id = :id
                          ORDER BY td.nombre, d.fecha_vencimiento ASC");
    $stmt->execute([':id' => $targetUserId]);
    $documentos = $stmt->fetchAll();
    
    $hoy = date('Y-m-d');
    foreach ($documentos as &$doc) {
        if ($doc['fecha_vencimiento'] < $hoy) {
            $doc['estado'] = 'vencido';
        } elseif (strtotime($doc['fecha_vencimiento']) - strtotime($hoy) <= 7 * 86400) {
            $doc['estado'] = 'proximo_vencer';
        } else {
            $doc['estado'] = 'vigente';
        }
    }
    
    echo json_encode(['ok' => true, 'documentos' => $documentos]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
