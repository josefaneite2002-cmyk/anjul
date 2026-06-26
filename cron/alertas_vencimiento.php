<?php
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/mailer.php';

$db = Database::getInstance()->getPdo();
$procesadas = 0;

// === ALERTA 7 DÍAS ANTES ===
$stmt = $db->prepare("SELECT d.*, u.correo, u.nombre, td.nombre as tipo_nombre
                      FROM documentos d
                      INNER JOIN usuarios u ON u.id = d.usuario_id
                      INNER JOIN tipos_documento td ON td.id = d.tipo_documento_id
                      WHERE d.fecha_vencimiento = CURRENT_DATE + INTERVAL '7 days'
                        AND (d.fecha_alerta_enviada IS NULL OR d.fecha_alerta_enviada < CURRENT_DATE - INTERVAL '5 days')");
$stmt->execute();
foreach ($stmt->fetchAll() as $doc) {
    Mailer::send($doc['correo'], "⚠️ Tu documento {$doc['tipo_nombre']} vence en 7 días",
        "<p>Hola <b>{$doc['nombre']}</b>,</p>
         <p>Tu documento <b>{$doc['tipo_nombre']}</b> vence el <b>{$doc['fecha_vencimiento']}</b>.</p>
         <p>Ingresa al sistema para renovarlo.</p>");
    $db->prepare("UPDATE documentos SET fecha_alerta_enviada = CURRENT_DATE, estado = 'proximo_vencer' WHERE id = :id")
       ->execute([':id' => $doc['id']]);
    $db->prepare("INSERT INTO alertas (usuario_id, documento_id, tipo, mensaje, enviada, fecha_envio)
                  VALUES (:u, :d, 'vencimiento_7d', :m, TRUE, NOW())")
       ->execute([':u'=>$doc['usuario_id'], ':d'=>$doc['id'], ':m'=>"Vence en 7 días"]);
    $procesadas++;
}

// === ALERTA 3 DÍAS ANTES ===
$stmt = $db->prepare("SELECT d.*, u.correo, u.nombre, td.nombre as tipo_nombre
                      FROM documentos d
                      INNER JOIN usuarios u ON u.id = d.usuario_id
                      INNER JOIN tipos_documento td ON td.id = d.tipo_documento_id
                      WHERE d.fecha_vencimiento = CURRENT_DATE + INTERVAL '3 days'");
$stmt->execute();
foreach ($stmt->fetchAll() as $doc) {
    Mailer::send($doc['correo'], "🚨 URGENTE: Documento vence en 3 días",
        "<p>Hola <b>{$doc['nombre']}</b>,</p>
         <p>Tu documento <b>{$doc['tipo_nombre']}</b> vence en 3 días ({$doc['fecha_vencimiento']}).</p>");
    $db->prepare("INSERT INTO alertas (usuario_id, documento_id, tipo, mensaje, enviada, fecha_envio)
                  VALUES (:u, :d, 'vencimiento_3d', :m, TRUE, NOW())")
       ->execute([':u'=>$doc['usuario_id'], ':d'=>$doc['id'], ':m'=>"Vence en 3 días"]);
    $procesadas++;
}

// === MARCAR VENCIDOS ===
$db->prepare("UPDATE documentos SET estado = 'vencido' WHERE fecha_vencimiento < CURRENT_DATE AND estado != 'vencido'")->execute();

// === ALERTA DE VENCIMIENTO DE PLAN ===
$stmt = $db->prepare("SELECT c.*, u.correo, u.nombre, p.nombre as plan_nombre
                      FROM contrataciones c
                      INNER JOIN usuarios u ON u.id = c.usuario_id
                      INNER JOIN planes p ON p.id = c.plan_id
                      WHERE c.fecha_fin = CURRENT_DATE + INTERVAL '7 days'
                        AND c.estatus = 'activo'");
$stmt->execute();
foreach ($stmt->fetchALl() as $c) {
    Mailer::send($c['correo'], "Tu plan {$c['plan_nombre']} vence pronto",
        "<p>Hola <b>{$c['nombre']}</b>,</p><p>Tu plan vence el {$c['fecha_fin']}. Renueva para no perder acceso.</p>");
    $procesadas++;
}

echo "[" . date('Y-m-d H:i:s') . "] Alertas procesadas: $procesadas\n";