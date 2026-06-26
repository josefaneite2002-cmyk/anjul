<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_login();

$db = Database::getInstance()->getPdo();
$userId = current_user_id();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $accion = $data['accion'] ?? '';

    if ($accion === 'obtener') {
        $stmt = $db->prepare("SELECT id, cedula, nombre, apellido, correo, telefono, rol_id 
                              FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) throw new Exception("Usuario no encontrado");
        
        echo json_encode(['ok' => true, 'usuario' => $usuario]);
        exit;
    }

    if ($accion === 'actualizar') {
        $required = ['cedula', 'nombre', 'apellido', 'correo', 'telefono'];
        foreach ($required as $field) {
            if (empty($data[$field])) throw new Exception("El campo '$field' es obligatorio");
        }
        
        $correo = filter_var($data['correo'], FILTER_VALIDATE_EMAIL);
        if (!$correo) throw new Exception("Correo electrónico inválido");
        
        $check = $db->prepare("SELECT id FROM usuarios WHERE LOWER(correo) = LOWER(:c) AND id != :id");
        $check->execute([':c' => $correo, ':id' => $userId]);
        if ($check->fetch()) throw new Exception("El correo ya está en uso");
        
        $sql = "UPDATE usuarios SET 
                    cedula = :ced, nombre = :n, apellido = :a, 
                    correo = :co, telefono = :t, updated_at = CURRENT_TIMESTAMP";
        
        $params = [
            ':ced' => $data['cedula'], ':n' => $data['nombre'], 
            ':a' => $data['apellido'], ':co' => strtolower($correo), 
            ':t' => $data['telefono'], ':id' => $userId
        ];
        
        if (!empty($data['password'])) {
            if (strlen($data['password']) < 8) {
                throw new Exception("La contraseña debe tener al menos 8 caracteres");
            }
            $sql .= ", password_hash = :h";
            $params[':h'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        $sql .= " WHERE id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['ok' => true, 'mensaje' => '✅ Datos actualizados correctamente']);
        exit;
    }

    throw new Exception("Acción no válida");

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => '❌ ' . $e->getMessage()]);
}
