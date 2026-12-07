<?php
declare(strict_types=1);

function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    static $u = false;
    if ($u === false) {
        $u = one('SELECT id, email, created_at, last_login_at FROM users WHERE id = ?', [(int)$_SESSION['uid']]);
    }
    return $u ?: null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect(url('admin/login'));
    }
    return $u;
}

function login_blocked(): bool
{
    $since = gmdate('Y-m-d H:i:s', time() - 15 * 60);
    return (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND attempted_at >= ?', [client_ip_hash(), $since]) >= 8;
}

function attempt_login(string $email, string $password): bool
{
    if (login_blocked()) {
        return false;
    }
    $u = one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        q('INSERT INTO login_attempts (ip_hash, attempted_at) VALUES (?, ?)', [client_ip_hash(), now_utc()]);
        return false;
    }
    start_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now_utc(), $u['id']]);
    q('DELETE FROM login_attempts WHERE ip_hash = ?', [client_ip_hash()]);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    log_activity($u['email'], 'login');
    return true;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    session_destroy();
}
