<?php
function base_url($path = '') {
    $base = rtrim(Config::get('APP_URL'), '/');
    // Si la ruta empieza con "public/", quitarlo porque el DocumentRoot ya es public
    $path = preg_replace('#^public/#', '', $path);
    return $base . '/' . ltrim($path, '/');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificar_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function upload_file($file, $subdir = 'docs') {
    $uploadDir = dirname(__DIR__) . '/' . Config::get('UPLOAD_DIR') . $subdir . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $allowedTypes = explode(',', Config::get('ALLOWED_TYPES'));
    $maxSize = (int) Config::get('MAX_FILE_SIZE');

    if ($file['error'] !== UPLOAD_ERR_OK) throw new Exception("Error al subir archivo");
    if ($file['size'] > $maxSize) throw new Exception("Archivo muy grande");
    if (!in_array($file['type'], $allowedTypes)) throw new Exception("Tipo de archivo no permitido");

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid('doc_', true) . '.' . $ext;
    $dest = $uploadDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new Exception("No se pudo guardar el archivo");
    }
    return $subdir . '/' . $newName;
}