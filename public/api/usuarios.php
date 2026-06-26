<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';
require_role(['administrador']);

$db = Database::getInstance()->getPdo();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $accion = $data['accion'] ?? '';

    if ($accion === 'crear') {
        $required = ['cedula','nombre','apellido','correo','telefono','password','rol_id'];
        foreach ($required as $f) {
            if (empty($data[$f])) throw new Exception("Falta: $f");
        }
        
        $correo = filter_var($data['correo'], FILTER_VALIDATE_EMAIL);
        if (!$correo) throw new Exception("Correo inválido");
        
        $check = $db->prepare("SELECT id FROM usuarios WHERE LOWER(correo) = LOWER(:c) OR cedula = :ced");
        $check->execute([':c' => $correo, ':ced' => $data['cedula']]);
        if ($check->fetch()) throw new Exception("Correo o cédula ya existe");
        
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO usuarios (cedula, nombre, apellido, correo, telefono, password_hash, rol_id, email_verified)
                              VALUES (:c, :n, :a, :co, :t, :h, :r, TRUE)");
        $stmt->execute([
            ':c' => $data['cedula'], ':n' => $data['nombre'], ':a' => $data['apellido'],
            ':co' => strtolower($correo), ':t' => $data['telefono'], ':h' => $hash, ':r' => $data['rol_id']
        ]);
        echo json_encode(['ok' => true, 'mensaje' => '✅ Usuario creado exitosamente']);
    }
    
    elseif ($accion === 'listar') {
        $stmt = $db->query("SELECT u.id, u.cedula, u.nombre, u.apellido, u.correo, u.telefono, u.rol_id, r.nombre as rol_nombre
                            FROM usuarios u 
                            INNER JOIN roles r ON r.id = u.rol_id
                            WHERE u.activo = TRUE 
                            ORDER BY u.created_at DESC");
        echo json_encode(['ok' => true, 'usuarios' => $stmt->fetchAll()]);
    }
    
    elseif ($accion === 'obtener') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) throw new Exception("ID inválido");
        
        $stmt = $db->prepare("SELECT u.id, u.cedula, u.nombre, u.apellido, u.correo, u.telefono, u.rol_id, r.nombre as rol_nombre
                              FROM usuarios u 
                              INNER JOIN roles r ON r.id = u.rol_id
                              WHERE u.id = :id AND u.activo = TRUE");
        $stmt->execute([':id' => $id]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) throw new Exception("Usuario no encontrado");
        
        echo json_encode(['ok' => true, 'usuario' => $usuario]);
    }
    
    elseif ($accion === 'editar') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) throw new Exception("ID inválido");
        
        $required = ['nombre','apellido','correo','telefono','cedula','rol_id'];
        foreach ($required as $f) {
            if (!isset($data[$f])) throw new Exception("Falta: $f");
        }
        
        $correo = filter_var($data['correo'], FILTER_VALIDATE_EMAIL);
        if (!$correo) throw new Exception("Correo inválido");
        
        // Verificar que el correo/cédula no esté en uso por otro usuario
        $check = $db->prepare("SELECT id FROM usuarios WHERE (LOWER(correo) = LOWER(:c) OR cedula = :ced) AND id != :id");
        $check->execute([':c' => $correo, ':ced' => $data['cedula'], ':id' => $id]);
        if ($check->fetch()) throw new Exception("El correo o cédula ya está en uso por otro usuario");
        
        // Construir query de actualización
        $sql = "UPDATE usuarios SET 
                    cedula = :ced,
                    nombre = :n,
                    apellido = :a,
                    correo = :co,
                    telefono = :t,
                    rol_id = :r,
                    updated_at = CURRENT_TIMESTAMP";
        
        $params = [
            ':ced' => $data['cedula'],
            ':n' => $data['nombre'],
            ':a' => $data['apellido'],
            ':co' => strtolower($correo),
            ':t' => $data['telefono'],
            ':r' => $data['rol_id'],
            ':id' => $id
        ];
        
        // Si se proporciona nueva contraseña, actualizarla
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
        
        echo json_encode(['ok' => true, 'mensaje' => '✅ Usuario actualizado exitosamente']);
    }
    
    elseif ($accion === 'eliminar') {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) throw new Exception("ID inválido");
        
        if ($id == current_user_id()) {
            throw new Exception("No puedes eliminarte a ti mismo");
        }
        
        // Desactivar usuario (soft delete)
        $stmt = $db->prepare("UPDATE usuarios SET activo = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        echo json_encode(['ok' => true, 'mensaje' => '✅ Usuario desactivado exitosamente']);
    }
    
    else {
        throw new Exception("Acción no válida: $accion");
    }
    
} catch (Exception $e) {
    error_log("Error en api/usuarios.php: " . $e->getMessage());
    echo json_encode(['ok' => false, 'mensaje' => '❌ ' . $e->getMessage()]);
}