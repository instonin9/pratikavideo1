<?php

if (!function_exists('e')) {
    function e($s) {
        return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('current_user')) {
    function current_user() {
        global $db;
        if (empty($_SESSION['user_id'])) return null;
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
}

if (!function_exists('require_login')) {
    function require_login() {
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin() {
        require_login();
        $user = current_user();
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            echo 'Доступ запрещён';
            exit;
        }
    }
}