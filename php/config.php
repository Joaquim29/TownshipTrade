<?php
define('DB_HOST', 'townshiptrade');
define('DB_USER', 'townshiptrade');
define('DB_PASS', '');
define('DB_NAME', 'townshiptrade_db');
define('SITE_URL', 'http://localhost/townshiptrade');
define('UPLOAD_DIR', '../uploads/');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode([
            'status' => 'error',
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function hasRole($role) {
    if (!isLoggedIn()) return false;
    $roles = ['buyer', 'seller', 'moderator', 'admin', 'super_admin'];
    $userRoleIndex = array_search($_SESSION['user_role'], $roles);
    $requiredRoleIndex = array_search($role, $roles);
    return $userRoleIndex >= $requiredRoleIndex;
}
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.html');
        exit();
    }
}
function requireAdmin() {
    if (!hasRole('admin')) {
        header('Location: ' . SITE_URL . '/index.html');
        exit();
    }
}
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
