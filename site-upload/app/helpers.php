<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $u = parse_url(CONFIG['site_url'] ?? '/', PHP_URL_PATH) ?: '/';
    return rtrim($u, '/');
}

/** Absolute path on this site, e.g. url('/admin') */
function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function full_url(string $path = '/'): string
{
    $origin = rtrim(preg_replace('#^(https?://[^/]+).*$#', '$1', CONFIG['site_url'] ?? ''), '/');
    return $origin . url($path);
}

function asset(string $path): string
{
    $file = ROOT_DIR . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string)filemtime($file), -6) : APP_VERSION;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('owlio_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() . '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(419);
        exit('הטופס פג תוקף. חזרו אחורה, רעננו את הדף ונסו שוב.');
    }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    start_session();
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP_DIR . '/views/' . $view . '.php';
}

function view_capture(string $view, array $vars = []): string
{
    ob_start();
    render($view, $vars);
    return (string)ob_get_clean();
}

function client_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $ip . '|' . (CONFIG['secret'] ?? ''));
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-');
}

function str_or_null($v): ?string
{
    if ($v === null) {
        return null;
    }
    $v = trim((string)$v);
    return $v === '' ? null : $v;
}

function num_or_null($v): ?float
{
    if ($v === null || $v === '') {
        return null;
    }
    return is_numeric($v) ? (float)$v : null;
}

function int_or_null($v): ?int
{
    if ($v === null || $v === '') {
        return null;
    }
    return is_numeric($v) ? (int)$v : null;
}

function valid_http_url(?string $u): bool
{
    if ($u === null || $u === '') {
        return false;
    }
    if (!filter_var($u, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string)parse_url($u, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function money(?float $v, string $cur = 'USD'): string
{
    if ($v === null) {
        return '';
    }
    $sym = ['USD' => '$', 'EUR' => '€', 'ILS' => '₪', 'GBP' => '£'][$cur] ?? ($cur . ' ');
    return $sym . number_format($v, $v == floor($v) ? 0 : 2);
}

/** Save an uploaded or downloaded image into /uploads. Returns the public path or null. */
function store_image_bytes(string $bytes): ?string
{
    if (strlen($bytes) > 8 * 1024 * 1024 || strlen($bytes) < 100) {
        return null;
    }
    $info = @getimagesizefromstring($bytes);
    if (!$info) {
        return null;
    }
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2]] ?? null;
    if (!$ext) {
        return null;
    }
    $dir = ROOT_DIR . '/uploads/' . date('Y/m');
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (file_put_contents($dir . '/' . $name, $bytes) === false) {
        return null;
    }
    return 'uploads/' . date('Y/m') . '/' . $name;
}

function download_image(string $url): ?string
{
    if (!valid_http_url($url) || !function_exists('curl_init')) {
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'OwlioToys/1.0',
    ]);
    $bytes = curl_exec($ch);
    curl_close($ch);
    return is_string($bytes) ? store_image_bytes($bytes) : null;
}

/** An image field may be a full URL or a local uploads/ path */
function image_src(?string $img): string
{
    if (!$img) {
        return '';
    }
    if (str_starts_with($img, 'uploads/')) {
        return url($img);
    }
    return valid_http_url($img) ? $img : '';
}
