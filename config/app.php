<?php // config/app.php
declare(strict_types=1);
if (ob_get_level() === 0) ob_start();
define('BASE_URL', '/bibliotheque');
define('APP_ROOT', dirname(__DIR__));
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    session_set_cookie_params(['httponly' => true, 'secure' => $https !== '' && $https !== 'off', 'samesite' => 'Lax']);
    session_start();
}
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function go(string $path): void { header('Location: ' . BASE_URL . $path); exit; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $submitted = $_POST['csrf'] ?? '';
    if (!is_string($submitted) || !hash_equals($_SESSION['csrf'] ?? '', $submitted)) {
        http_response_code(419); exit('Jeton de sécurité invalide. Rechargez la page.');
    }
}
function require_auth(): void {
    if (empty($_SESSION['user']['id'])) go('/auth/login.php');
    global $pdo;
    $query = $pdo->prepare('SELECT id,nom,email,role,photo FROM utilisateurs WHERE id=?');
    $query->execute([(int)$_SESSION['user']['id']]);
    $user = $query->fetch();
    if (!$user) {
        unset($_SESSION['user']);
        flash('Votre session n’est plus valide. Connectez-vous de nouveau.', 'warning');
        go('/auth/login.php');
    }
    $_SESSION['user'] = $user;
}
function is_admin(): bool { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function current_user_id(): int { return (int)($_SESSION['user']['id'] ?? 0); }
