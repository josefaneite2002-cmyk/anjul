<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_role(['cliente', 'administrador']);

$db = Database::getInstance()->getPdo();
$userId = current_user_id();

header('Content-Type: application/json');

try {
    // ============================================
    // CASO 1: SUBIR DOCUMENTO (POST con archivo)
    // ============================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['archivo'])) {
        if (empty($_POST['tipo_documento_id']) || empty($_POST['fecha_vencimiento'])) {
            throw new Exception("Faltan datos: tipo de documento o fecha de vencimiento");
        }
        
        $tipoId = (int)$_POST['tipo_documento_id'];
        $fechaV = $_POST['fecha_vencimiento'];

        // Validar tipo de documento
        $check = $db->prepare("SELECT id FROM tipos_documento WHERE id = :id AND activo = TRUE");
        $check->execute([':id' => $tipoId]);
        if (!$check->fetch()) {
            throw new Exception("Tipo de documento inválido");
        }

        // Validar fecha
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaV)) {
            throw new Exception("Formato de fecha inválido");
        }

        // Subir archivo
        $ruta = upload_file($_FILES['archivo'], 'docs');
        $tipoArch = (strpos($_FILES['archivo']['type'], 'pdf') !== false) ? 'pdf' : 'image';

        // Guardar en BD
        $stmt = $db->prepare("INSERT INTO documentos 
            (usuario_id, tipo_documento_id, nombre_archivo, ruta_archivo, tipo_archivo, fecha_vencimiento, estado)
            VALUES (:u, :t, :n, :r, :ta, :f, 'vigente')");
        $stmt->execute([
            ':u'  => $userId,
            ':t'  => $tipoId,
            ':n'  => $_FILES['archivo']['name'],
            ':r'  => $ruta,
            ':ta' => $tipoArch,
            ':f'  => $fechaV
        ]);

        echo json_encode([
            'ok' => true, 
            'mensaje' => '✅ Documento subido correctamente',
            'id' => $db->lastInsertId()
        ]);
        exit;
    }

    // ============================================
    // CASO 2: ACCIONES JSON (eliminar, listar, etc.)
    // ============================================
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $accion = $data['accion'] ?? '';

    // ELIMINAR DOCUMENTO
    if ($accion === 'eliminar') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            throw new Exception("ID de documento inválido");
        }

        // Verificar que el documento pertenezca al usuario
        $stmt = $db->prepare("SELECT ruta_archivo FROM documentos WHERE id = :id AND usuario_id = :u");
        $stmt->execute([':id' => $id, ':u' => $userId]);
        $doc = $stmt->fetch();

        if (!$doc) {
            throw new Exception("Documento no encontrado o no tienes permiso");
        }

        // Eliminar archivo físico
        $archivo = '/var/www/ecodrivers.online/html/public/uploads/' . $doc['ruta_archivo'];
        if (file_exists($archivo)) {
            @unlink($archivo);
        }

        // Eliminar de BD
        $db->prepare("DELETE FROM documentos WHERE id = :id")->execute([':id' => $id]);

        echo json_encode(['ok' => true, 'mensaje' => '✅ Documento eliminado correctamente']);
        exit;
    }

    // LISTAR DOCUMENTOS (GET o POST sin acción específica)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' || $accion === 'listar' || $accion === '') {
        $stmt = $db->prepare("SELECT d.*, td.nombre as tipo_nombre 
                              FROM documentos d
                              INNER JOIN tipos_documento td ON td.id = d.tipo_documento_id
                              WHERE d.usuario_id = :id 
                              ORDER BY d.fecha_vencimiento ASC");
        $stmt->execute([':id' => $userId]);
        $documentos = $stmt->fetchAll();

        echo json_encode(['ok' => true, 'documentos' => $documentos]);
        exit;
    }

    throw new Exception("Acción no válida: " . $accion);

} catch (Exception $e) {
    error_log("Error en documentos.php: " . $e->getMessage());
    echo json_encode(['ok' => false, 'mensaje' => '❌ ' . $e->getMessage()]);
}
