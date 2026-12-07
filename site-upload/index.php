<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$bp = base_path();
if ($bp !== '' && str_starts_with($uri, $bp)) {
    $uri = substr($uri, strlen($bp));
}
$path = trim(rawurldecode($uri), '/');
$parts = $path === '' ? [] : explode('/', $path);

// admin and API
if (($parts[0] ?? '') === 'admin') {
    require APP_DIR . '/admin.php';
    admin_route(array_slice($parts, 1));
    exit;
}
if (($parts[0] ?? '') === 'api') {
    require APP_DIR . '/api.php';
    api_route(array_slice($parts, 1));
    exit;
}

// tracked outbound click: /go/{id}?l=he
if (($parts[0] ?? '') === 'go' && isset($parts[1]) && ctype_digit($parts[1])) {
    $p = one('SELECT id, affiliate_url, status FROM products WHERE id = ?', [(int)$parts[1]]);
    if (!$p || !valid_http_url($p['affiliate_url'])) {
        http_response_code(404);
        set_lang('en');
        render('site/404');
        exit;
    }
    $l = in_array($_GET['l'] ?? '', LANGS, true) ? $_GET['l'] : 'en';
    try {
        record_click((int)$p['id'], $l);
    } catch (Throwable $e) {
    }
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer-when-downgrade');
    redirect($p['affiliate_url'], 302);
}

if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /api\nDisallow: /go/\nSitemap: " . full_url('sitemap.xml') . "\n";
    exit;
}

if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $urls = [];
    foreach (LANGS as $l) {
        $prefix = $l === 'en' ? '' : $l . '/';
        $urls[] = full_url($prefix === '' ? '/' : $prefix);
        foreach (all('SELECT slug FROM pages') as $pg) {
            $urls[] = full_url($prefix . 'page/' . $pg['slug']);
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (array_unique($urls) as $u) {
        echo '  <url><loc>' . e($u) . "</loc></url>\n";
    }
    echo "</urlset>\n";
    exit;
}

// public pages, with optional language prefix
$lang = 'en';
if (isset($parts[0]) && in_array($parts[0], ['he', 'ar'], true)) {
    $lang = array_shift($parts);
}
set_lang($lang);
header('Content-Language: ' . $lang);

if (!$parts) {
    $age = isset($_GET['age']) && array_key_exists($_GET['age'], age_groups()) ? $_GET['age'] : null;
    render('site/home', [
        'products' => products_public($lang, $age),
        'categories' => categories_all($lang),
        'age' => $age,
    ]);
    exit;
}

if ($parts[0] === 'page' && isset($parts[1]) && preg_match('/^[a-z0-9-]+$/', $parts[1])) {
    $page = page_by_slug($parts[1], $lang);
    if ($page) {
        render('site/page', ['page' => $page]);
        exit;
    }
}

http_response_code(404);
render('site/404');
