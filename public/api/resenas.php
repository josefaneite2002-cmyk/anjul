<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_role(['administrador']);

$db = Database::getInstance()->getPdo();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $accion = $data['accion'] ?? '';

    if ($accion === 'guardar') {
        if (empty($data['tipo_documento_id']) || empty($data['contenido'])) {
            throw new Exception("Faltan datos");
        }
        $tipoId = (int)$data['tipo_documento_id'];
        $titulo = $data['titulo'] ?? '';
        $contenido = $data['contenido'];
        
        // UPSERT: si existe, actualiza; si no, inserta
        $check = $db->prepare("SELECT id FROM resenas WHERE tipo_documento_id = :t");
        $check->execute([':t' => $tipoId]);
        $existente = $check->fetch();
        
        if ($existente) {
            $stmt = $db->prepare("UPDATE resenas SET titulo = :ti, contenido = :c, actualizada_en = NOW() WHERE id = :id");
            $stmt->execute([':ti' => $titulo, ':c' => $contenido, ':id' => $existente['id']]);
        } else {
            $stmt = $db->prepare("INSERT INTO resenas (tipo_documento_id, titulo, contenido) VALUES (:t, :ti, :c)");
            $stmt->execute([':t' => $tipoId, ':ti' => $titulo, ':c' => $contenido]);
        }
        echo json_encode(['ok' => true, 'mensaje' => 'Reseña guardada']);
    }
    elseif ($accion === 'listar') {
        $stmt = $db->query("SELECT r.*, td.nombre as tipo_nombre FROM resenas r
                            INNER JOIN tipos_documento td ON td.id = r.tipo_documento_id
                            ORDER BY td.nombre");
        echo json_encode(['ok' => true, 'resenas' => $stmt->fetchAll()]);
    }
    elseif ($accion === 'obtener_por_tipo') {
        $tipoId = (int)($data['tipo_documento_id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM resenas WHERE tipo_documento_id = :t");
        $stmt->execute([':t' => $tipoId]);
        $resena = $stmt->fetch();
        echo json_encode(['ok' => true, 'resena' => $resena ?: null]);
    }
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}