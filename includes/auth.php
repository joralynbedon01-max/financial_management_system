<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}
require_once __DIR__ . '/../config/db.php';

function regenerate_session_if_needed(): void {
    if (!isset($_SESSION['last_regen'])) {
        $_SESSION['last_regen'] = time();
    } elseif (time() - $_SESSION['last_regen'] > 300) {
        session_regenerate_id(true);
        $_SESSION['last_regen'] = time();
    }
}
function is_logged_in(): bool { return !empty($_SESSION['user_id']); }

function require_login(): void {
    if (!is_logged_in()) { header('Location: /fms/login.php'); exit; }
    regenerate_session_if_needed();
    validate_session_fingerprint();
}
function require_role(array $allowed_roles): void {
    require_login();
    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        http_response_code(403);
        die('Access denied: you do not have permission to view this page.');
    }
}
function validate_session_fingerprint(): void {
    $current = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!isset($_SESSION['fingerprint'])) {
        $_SESSION['fingerprint'] = $current;
    } elseif ($_SESSION['fingerprint'] !== $current) {
        session_unset(); session_destroy();
        header('Location: /fms/login.php?reason=session_invalid'); exit;
    }
}
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function verify_csrf(): void {
    $submitted = $_POST['csrf_token'] ?? '';
    if (empty($submitted) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403); die('Invalid or expired form submission. Please refresh and try again.');
    }
}
function log_action(PDO $pdo, string $module, string $action): void {
    $stmt = $pdo->prepare('INSERT INTO audit_trail (user_id, module, action, ip_address) VALUES (?, ?, ?, ?)');
    $stmt->execute([$_SESSION['user_id'] ?? null, $module, $action, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
}