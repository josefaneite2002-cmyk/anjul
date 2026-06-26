<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    $accion = $data['accion'] ?? 'listar_cliente';

    // === ACCIONES DE ADMINISTRADOR ===
    if ($accion === 'crear_admin') {
        require_role(['administrador']);
        $required = ['codigo','nombre','precio','categoria'];
        foreach ($required as $f) if (empty($data[$f])) throw new Exception("Falta: $f");

        $stmt = $db->prepare("INSERT INTO planes (codigo, nombre, descripcion, precio, categoria)
                              VALUES (:c, :n, :d, :p, :cat)");
        $stmt->execute([
            ':c' => $data['codigo'], ':n' => $data['nombre'],
            ':d' => $data['descripcion'] ?? '', ':p' => $data['precio'],
            ':cat' => $data['categoria']
        ]);
        echo json_encode(['ok' => true, 'mensaje' => 'Plan creado']);
        exit;
    }

    if ($accion === 'listar_admin') {
        require_role(['administrador']);
        $stmt = $db->query("SELECT * FROM planes WHERE activo = TRUE ORDER BY precio");
        echo json_encode(['ok' => true, 'planes' => $stmt->fetchAll()]);
        exit;
    }

    if ($accion === 'eliminar') {
        require_role(['administrador']);
        $id = (int)($data['id'] ?? 0);
        $db->prepare("UPDATE planes SET activo = FALSE WHERE id = :id")->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'mensaje' => 'Plan desactivado']);
        exit;
    }

    // === OBTENER PLAN ACTIVO DEL CLIENTE ===
    if ($accion === 'obtener_plan_activo') {
        require_role(['cliente']);
        $stmt = $db->prepare("SELECT p.* FROM contrataciones c
                              INNER JOIN planes p ON p.id = c.plan_id
                              WHERE c.usuario_id = :id AND c.estatus = 'activo'
                              ORDER BY c.created_at DESC LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $plan = $stmt->fetch();
        
        if ($plan) {
            echo json_encode(['ok' => true, 'plan' => $plan]);
        } else {
            echo json_encode(['ok' => false, 'mensaje' => 'No tiene un plan activo']);
        }
        exit;
    }

    // === CONTRATAR PLAN (Crear solicitud de pago) ===
    if ($accion === 'contratar') {
        require_role(['cliente']);
        $planId = (int)($data['plan_id'] ?? 0);
        
        // Validar datos de pago
        $required = ['cedula_pagador', 'telefono_pagador', 'banco_pagador', 'referencia'];
        foreach ($required as $f) {
            if (empty($data[$f])) throw new Exception("Falta: $f");
        }
        
        // Obtener datos del plan
        $stmt = $db->prepare("SELECT * FROM planes WHERE id = :id AND activo = TRUE");
        $stmt->execute([':id' => $planId]);
        $plan = $stmt->fetch();
        if (!$plan) throw new Exception("Plan inválido");
        
        // Obtener datos del cliente
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $cliente = $stmt->fetch();
        
        // Buscar si el cliente tiene un promotor/vendedor asignado
        $vendedorId = $cliente['promotor_vendedor_id'] ?? null;
        $comisionVendedor = 0;
        
        if ($vendedorId) {
            $stmt = $db->prepare("SELECT porcentaje_comision FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $vendedorId]);
            $vendedor = $stmt->fetch();
            if ($vendedor && $vendedor['porcentaje_comision'] > 0) {
                $comisionVendedor = ($plan['precio'] * $vendedor['porcentaje_comision']) / 100;
            }
        }
        
        // Crear solicitud de pago
        $stmt = $db->prepare("INSERT INTO solicitudes 
            (vendedor_id, cliente_id, plan_id, plan_nombre, correo, telefono, 
             cedula_pagador, telefono_pagador, banco_pagador, referencia, 
             comision_vendedor, estatus)
            VALUES 
            (:vendedor_id, :cliente_id, :plan_id, :plan_nombre, :correo, :telefono,
             :cedula_pagador, :telefono_pagador, :banco_pagador, :referencia,
             :comision_vendedor, 'SOLICITADA')");
        
        $stmt->execute([
            ':vendedor_id' => $vendedorId,
            ':cliente_id' => $userId,
            ':plan_id' => $planId,
            ':plan_nombre' => $plan['nombre'],
            ':correo' => $cliente['correo'],
            ':telefono' => $cliente['telefono'],
            ':cedula_pagador' => $data['cedula_pagador'],
            ':telefono_pagador' => $data['telefono_pagador'],
            ':banco_pagador' => $data['banco_pagador'],
            ':referencia' => $data['referencia'],
            ':comision_vendedor' => $comisionVendedor
        ]);
        
        echo json_encode([
            'ok' => true, 
            'mensaje' => 'Solicitud enviada. Espere la conciliación del pago.',
            'solicitud_id' => $db->lastInsertId()
        ]);
        exit;
    }

    // === CAMBIAR DE PLAN ===
    if ($accion === 'cambiar_plan') {
        require_role(['cliente']);
        $nuevoPlanId = (int)($data['plan_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT * FROM planes WHERE id = :id AND activo = TRUE");
        $stmt->execute([':id' => $nuevoPlanId]);
        $nuevoPlan = $stmt->fetch();
        if (!$nuevoPlan) throw new Exception("Plan inválido");
        
        $db->beginTransaction();
        try {
            // Desactivar plan anterior
            $db->prepare("UPDATE contrataciones SET estatus='inactivo' WHERE usuario_id=:u")
               ->execute([':u'=>$userId]);
            
            // Crear nueva contratación
            $db->prepare("INSERT INTO contrataciones (usuario_id, plan_id, estatus) VALUES (:u, :p, 'activo')")
               ->execute([':u'=>$userId, ':p'=>$nuevoPlanId]);
            
            // Actualizar usuario
            $db->prepare("UPDATE usuarios SET plan_id=:p WHERE id=:u")
               ->execute([':p'=>$nuevoPlanId, ':u'=>$userId]);
            
            $db->commit();
            echo json_encode(['ok' => true, 'mensaje' => 'Plan cambiado exitosamente']);
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
        exit;
    }

    // === LISTAR PARA CLIENTE (por defecto) ===
    $stmt = $db->query("SELECT * FROM planes WHERE activo = TRUE ORDER BY precio");
    echo json_encode(['ok'=>true, 'planes'=>$stmt->fetchAll()]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}