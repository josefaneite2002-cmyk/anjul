<?php
session_start();
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/helpers.php';

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        redirect(base_url('login.php'));
    }
}

function require_role($roles_permitidos) {
    require_login();
    if (!in_array($_SESSION['user_rol'], (array)$roles_permitidos)) {
        http_response_code(403);
        die("Acceso denegado");
    }
}

function current_user_id() { return $_SESSION['user_id'] ?? null; }
function current_user_rol() { return $_SESSION['user_rol'] ?? null; }