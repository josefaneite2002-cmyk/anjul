<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/Database.php';

$db = Database::getInstance()->getPdo();
$userId = current_user_id();
$rol = current_user_rol();
$data = json_decode(file_get_contents('php://input'), true) ?? [];

header('Content-Type: application/json');

try {
    // === CREAR SOLICITUD (vendedor - solicitud de impresión) ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_licencia'])) {
        require_role(['vendedor']);
        $correo = filter_var($_POST['correo'] ?? '', FILTER_VALIDATE_EMAIL);
        $telefono = sanitize_input($_POST['telefono'] ?? '');
        if (!$correo || !$telefono) throw new Exception("Datos inválidos");

        $ruta = upload_file($_FILES['archivo_licencia'], 'licencias');

        $stmt = $db->prepare("INSERT INTO solicitudes (vendedor_id, correo, telefono, archivo_licencia, estatus)
                              VALUES (:v, :c, :t, :a, 'pendiente')");
        $stmt->execute([':v' => $userId, ':c' => $correo, ':t' => $telefono, ':a' => $ruta]);

        $solicitudId = $db->lastInsertId();
        $com = $db->prepare("INSERT INTO comisiones (vendedor_id, solicitud_id, monto) VALUES (:v, :s, :m)");
        $com->execute([':v' => $userId, ':s' => $solicitudId, ':m' => 5.00]);

        echo json_encode(['ok' => true, 'mensaje' => 'Solicitud creada']);
        exit;
    }

    $accion = $data['accion'] ?? '';

    // === LISTAR TODAS LAS SOLICITUDES (admin) ===
    if ($accion === 'listar_admin') {
        require_role(['administrador']);
        $filtro = $data['filtro'] ?? 'todas';
        
        $sql = "SELECT s.*, 
                       u.nombre || ' ' || u.apellido as vendedor_nombre,
                       c.nombre || ' ' || c.apellido as cliente_nombre,
                       c.correo as cliente_correo
                FROM solicitudes s 
                LEFT JOIN usuarios u ON u.id = s.vendedor_id
                LEFT JOIN usuarios c ON c.id = s.cliente_id";
        
        if ($filtro !== 'todas') {
            $sql .= " WHERE s.estatus = :filtro";
            $stmt = $db->prepare($sql . " ORDER BY s.created_at DESC");
            $stmt->execute([':filtro' => $filtro]);
        } else {
            $stmt = $db->query($sql . " ORDER BY s.created_at DESC");
        }
        
        echo json_encode(['ok' => true, 'solicitudes' => $stmt->fetchAll()]);
        exit;
    }

    // === CONCILIAR SOLICITUD (admin) ===
    if ($accion === 'conciliar') {
        require_role(['administrador']);
        $solicitudId = (int)($data['id'] ?? 0);
        $puntoComercializacion = $data['punto_comercializacion'] ?? '';
        
        if ($solicitudId <= 0) throw new Exception("ID inválido");
        
        // Obtener datos de la solicitud
        $stmt = $db->prepare("SELECT * FROM solicitudes WHERE id = :id");
        $stmt->execute([':id' => $solicitudId]);
        $solicitud = $stmt->fetch();
        
        if (!$solicitud) throw new Exception("Solicitud no encontrada");
        if (!$solicitud['cliente_id']) throw new Exception("No hay cliente asociado");
        
        $db->beginTransaction();
        try {
            // Actualizar solicitud
            $stmt = $db->prepare("UPDATE solicitudes SET 
                estatus = 'CONCILIADA',
                fecha_conciliacion = CURRENT_TIMESTAMP,
                punto_comercializacion = :punto
                WHERE id = :id");
            $stmt->execute([':punto' => $puntoComercializacion, ':id' => $solicitudId]);
            
            // Generar QR único para el cliente
            $qrCode = 'QR-' . $solicitud['cliente_id'] . '-' . time();
            $qrDir = __DIR__ . '/../uploads/qr/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0755, true);
            }
            $qrFile = 'qr_' . $solicitud['cliente_id'] . '_' . time() . '.png';
            $qrPath = $qrDir . $qrFile;
            
            // Generar QR usando API de Google Charts
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . 
                     urlencode('https://ecodrivers.online/visor_qr.php?code=' . $qrCode);
            $qrImage = file_get_contents($qrUrl);
            file_put_contents($qrPath, $qrImage);
            
            // Actualizar usuario con ruta del QR
            $rutaQr = 'uploads/qr/' . $qrFile;
            $stmt = $db->prepare("UPDATE usuarios SET 
                ruta_qr = :ruta,
                plan_id = :plan_id
                WHERE id = :id");
            $stmt->execute([
                ':ruta' => $rutaQr,
                ':plan_id' => $solicitud['plan_id'],
                ':id' => $solicitud['cliente_id']
            ]);
            
            // Activar el plan del cliente
            $stmt = $db->prepare("UPDATE contrataciones SET estatus='activo' 
                                  WHERE usuario_id=:u AND plan_id=:p");
            $stmt->execute([':u'=>$solicitud['cliente_id'], ':p'=>$solicitud['plan_id']]);
            
            // Crear comisión para el vendedor si existe
            if ($solicitud['vendedor_id'] && $solicitud['comision_vendedor'] > 0) {
                $stmt = $db->prepare("INSERT INTO comisiones (vendedor_id, solicitud_id, monto, estatus) 
                    VALUES (:v, :s, :m, 'pendiente')");
                $stmt->execute([
                    ':v' => $solicitud['vendedor_id'],
                    ':s' => $solicitudId,
                    ':m' => $solicitud['comision_vendedor']
                ]);
            }
            
            $db->commit();
            
            // Enviar correo al cliente
            $clienteStmt = $db->prepare("SELECT nombre, apellido, correo FROM usuarios WHERE id = :id");
            $clienteStmt->execute([':id' => $solicitud['cliente_id']]);
            $cliente = $clienteStmt->fetch();
            
            if ($cliente) {
                $asunto = 'Plan Activado - EcoDrivers';
                $mensaje = "Hola {$cliente['nombre']},\n\n";
                $mensaje .= "Tu plan ha sido activado exitosamente.\n";
                $mensaje .= "Plan: {$solicitud['plan_nombre']}\n";
                $mensaje .= "Punto de comercialización: {$puntoComercializacion}\n\n";
                $mensaje .= "Ya puedes acceder a tu código QR desde tu perfil.\n\n";
                $mensaje .= "Saludos,\nEcoDrivers";
                
                $headers = "From: noreply@ecodrivers.online\r\n";
                @mail($cliente['correo'], $asunto, $mensaje, $headers);
            }
            
            echo json_encode(['ok' => true, 'mensaje' => 'Solicitud conciliada. QR generado y correo enviado.']);
            
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
        exit;
    }

    // === CAMBIAR ESTATUS DE SOLICITUD ===
    if ($accion === 'cambiar_estatus') {
        require_role(['administrador']);
        $solicitudId = (int)($data['id'] ?? 0);
        $nuevoEstatus = $data['estatus'] ?? '';
        
        $estatusValidos = ['SOLICITADA', 'EN PROCESO', 'CONCILIADA', 'PERSONALIZADA', 'LISTA PARA RETIRAR'];
        if (!in_array($nuevoEstatus, $estatusValidos)) {
            throw new Exception("Estatus inválido");
        }
        
        $stmt = $db->prepare("UPDATE solicitudes SET estatus = :estatus WHERE id = :id");
        $stmt->execute([':estatus' => $nuevoEstatus, ':id' => $solicitudId]);
        
        echo json_encode(['ok' => true, 'mensaje' => 'Estatus actualizado']);
        exit;
    }

    // === MIS SOLICITUDES (vendedor) ===
    if ($accion === 'mis_solicitudes') {
        require_role(['vendedor']);
        $stmt = $db->prepare("SELECT * FROM solicitudes WHERE vendedor_id = :id ORDER BY created_at DESC");
        $stmt->execute([':id' => $userId]);
        echo json_encode(['ok' => true, 'solicitudes' => $stmt->fetchAll()]);
        exit;
    }

    // === LISTAR GENERAL ===
    if ($rol === 'administrador') {
        $stmt = $db->query("SELECT s.*, u.nombre || ' ' || u.apellido as vendedor_nombre
                            FROM solicitudes s 
                            LEFT JOIN usuarios u ON u.id = s.vendedor_id
                            ORDER BY s.created_at DESC");
    } elseif ($rol === 'vendedor') {
        $stmt = $db->prepare("SELECT * FROM solicitudes WHERE vendedor_id = :id ORDER BY created_at DESC");
        $stmt->execute([':id' => $userId]);
    } else {
        throw new Exception("Sin permisos");
    }
    echo json_encode(['ok' => true, 'solicitudes' => $stmt->fetchAll()]);
    
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}