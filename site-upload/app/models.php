<?php
declare(strict_types=1);

/* ---------- settings ---------- */

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT skey, svalue FROM settings') as $r) {
            $cache[$r['skey']] = $r['svalue'];
        }
    }
    return array_key_exists($key, $cache) && $cache[$key] !== null && $cache[$key] !== '' ? $cache[$key] : $default;
}

function setting_set(string $key, ?string $value): void
{
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
}

function log_activity(string $actor, string $action, string $detail = ''): void
{
    try {
        q('INSERT INTO activity_log (actor, action, detail, created_at) VALUES (?,?,?,?)', [$actor, $action, mb_substr($detail, 0, 500), now_utc()]);
    } catch (Throwable $e) {
    }
}

/* ---------- categories ---------- */

function categories_all(?string $lang = null): array
{
    $lang = $lang ?? lang();
    return all(
        'SELECT c.*, COALESCE(t.name, te.name, c.slug) AS name, COALESCE(t.description, te.description) AS description,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
         FROM categories c
         LEFT JOIN category_translations t ON t.category_id = c.id AND t.lang = ?
         LEFT JOIN category_translations te ON te.category_id = c.id AND te.lang = "en"
         ORDER BY c.sort, c.id',
        [$lang]
    );
}

function category_get(int $id): ?array
{
    $c = one('SELECT * FROM categories WHERE id = ?', [$id]);
    if (!$c) {
        return null;
    }
    $c['translations'] = [];
    foreach (all('SELECT * FROM category_translations WHERE category_id = ?', [$id]) as $t) {
        $c['translations'][$t['lang']] = $t;
    }
    return $c;
}

function category_id_from($v): ?int
{
    if ($v === null || $v === '') {
        return null;
    }
    if (is_numeric($v)) {
        $id = val('SELECT id FROM categories WHERE id = ?', [(int)$v]);
    } else {
        $id = val('SELECT id FROM categories WHERE slug = ?', [slugify((string)$v)]);
    }
    return $id ? (int)$id : null;
}

/* ---------- products ---------- */

function age_label(?int $min, ?int $max): string
{
    if ($min === null && $max === null) {
        return '';
    }
    if ($max === null) {
        return $min . '+';
    }
    if ($min === null) {
        return '0–' . $max;
    }
    return $min === $max ? (string)$min : $min . '–' . $max;
}

/** Age groups shown on the site: key => [min, max|null] */
function age_groups(): array
{
    return ['2-3' => [2, 3], '4-5' => [4, 5], '6-8' => [6, 8], '8plus' => [8, null]];
}

/** Small in-place upgrades for sites installed with an older schema. */
function ensure_schema(): void
{
    try {
        if ((int)setting('schema_version', '1') >= 2) {
            return;
        }
        if (!val("SHOW COLUMNS FROM products LIKE 'price_ils'")) {
            q('ALTER TABLE products ADD COLUMN price_ils DECIMAL(10,2) NULL AFTER currency');
        }
        setting_set('schema_version', '2');
    } catch (Throwable $e) {
        // never block the site because of an upgrade
    }
}

function products_public(?string $lang = null, ?string $ageKey = null, int $limit = 60): array
{
    $lang = $lang ?? lang();
    $where = ['p.status = "published"'];
    $params = [$lang];
    $groups = age_groups();
    if ($ageKey && isset($groups[$ageKey])) {
        [$gmin, $gmax] = $groups[$ageKey];
        // product range overlaps the group range
        $where[] = '(p.age_max IS NULL OR p.age_max >= ?)';
        $params[] = $gmin;
        if ($gmax !== null) {
            $where[] = '(p.age_min IS NULL OR p.age_min <= ?)';
            $params[] = $gmax;
        }
    }
    $sql = 'SELECT p.*, COALESCE(t.title, te.title) AS title, COALESCE(t.description, te.description) AS description,
                   COALESCE(t.badge, te.badge) AS badge, c.slug AS cat_slug, c.color AS cat_color, c.tint AS cat_tint,
                   COALESCE(ct.name, cte.name, c.slug) AS cat_name
            FROM products p
            LEFT JOIN product_translations t ON t.product_id = p.id AND t.lang = ?
            LEFT JOIN product_translations te ON te.product_id = p.id AND te.lang = "en"
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN category_translations ct ON ct.category_id = c.id AND ct.lang = t.lang
            LEFT JOIN category_translations cte ON cte.category_id = c.id AND cte.lang = "en"
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY p.featured DESC, p.sort ASC, p.published_at DESC, p.id DESC
            LIMIT ' . (int)$limit;
    $rows = all($sql, $params);
    // ct join above uses t.lang, which is NULL when the product has no row in this language; fix category name per lang
    $cats = [];
    foreach (categories_all($lang) as $c) {
        $cats[$c['id']] = $c['name'];
    }
    foreach ($rows as &$r) {
        if ($r['category_id'] && isset($cats[$r['category_id']])) {
            $r['cat_name'] = $cats[$r['category_id']];
        }
    }
    return $rows;
}

function product_get(int $id): ?array
{
    $p = one('SELECT p.*, c.slug AS category FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id]);
    if (!$p) {
        return null;
    }
    $p['translations'] = [];
    foreach (all('SELECT lang, title, description, badge FROM product_translations WHERE product_id = ?', [$id]) as $t) {
        $p['translations'][$t['lang']] = ['title' => $t['title'], 'description' => $t['description'], 'badge' => $t['badge']];
    }
    return $p;
}

function product_find_external(string $eid): ?int
{
    $id = val('SELECT id FROM products WHERE external_id = ?', [$eid]);
    return $id ? (int)$id : null;
}

/** Shape a product for the API */
function product_api(array $p): array
{
    return [
        'id' => (int)$p['id'],
        'external_id' => $p['external_id'],
        'source' => $p['source'],
        'status' => $p['status'],
        'featured' => (bool)$p['featured'],
        'sort' => (int)$p['sort'],
        'category' => $p['category'] ?? null,
        'affiliate_url' => $p['affiliate_url'],
        'image_url' => $p['image_url'],
        'image_src' => $p['image_url'] ? (str_starts_with($p['image_url'], 'uploads/') ? full_url($p['image_url']) : $p['image_url']) : null,
        'price_from' => $p['price_from'] !== null ? (float)$p['price_from'] : null,
        'currency' => $p['currency'],
        'price_ils' => isset($p['price_ils']) && $p['price_ils'] !== null ? (float)$p['price_ils'] : null,
        'rating' => $p['rating'] !== null ? (float)$p['rating'] : null,
        'orders_count' => $p['orders_count'] !== null ? (int)$p['orders_count'] : null,
        'age_min' => $p['age_min'] !== null ? (int)$p['age_min'] : null,
        'age_max' => $p['age_max'] !== null ? (int)$p['age_max'] : null,
        'clicks' => (int)$p['clicks'],
        'notes' => $p['notes'],
        'translations' => $p['translations'] ?? new stdClass(),
        'go_url' => full_url('go/' . $p['id']),
        'created_at' => $p['created_at'],
        'updated_at' => $p['updated_at'],
        'published_at' => $p['published_at'],
    ];
}

/**
 * Create or update a product from an array (used by the admin form and the API).
 * $partial = true: only the fields present in $d are changed (PATCH).
 * Returns ['id' => int|null, 'created' => bool, 'errors' => string[]].
 */
function product_save(array $d, ?int $id, string $actor, bool $partial = false): array
{
    $errors = [];
    $existing = $id ? product_get($id) : null;
    if ($id && !$existing) {
        return ['id' => null, 'created' => false, 'errors' => ['Product not found']];
    }
    $has = fn(string $k) => array_key_exists($k, $d);
    $pick = function (string $k, $default = null) use ($d, $existing, $partial, $has) {
        if ($has($k)) {
            return $d[$k];
        }
        return ($partial || $existing) && $existing ? $existing[$k] : $default;
    };

    $row = [];
    $row['external_id'] = str_or_null($pick('external_id'));
    if ($row['external_id'] !== null) {
        $row['external_id'] = mb_substr($row['external_id'], 0, 64);
        $other = product_find_external($row['external_id']);
        if ($other && $other !== $id) {
            $errors[] = 'external_id already belongs to product #' . $other;
        }
    }
    $row['source'] = mb_substr(str_or_null($pick('source', 'aliexpress')) ?? 'aliexpress', 0, 32);
    $row['affiliate_url'] = str_or_null($pick('affiliate_url'));
    if (!valid_http_url($row['affiliate_url'])) {
        $errors[] = 'affiliate_url must be a full http(s) link';
    }
    $img = str_or_null($pick('image_url'));
    if ($img !== null && !str_starts_with($img, 'uploads/') && !valid_http_url($img)) {
        $errors[] = 'image_url must be a full http(s) link';
    }
    if ($img !== null && !empty($d['download_image']) && valid_http_url($img)) {
        $local = download_image($img);
        if ($local) {
            $img = $local;
        }
    }
    $row['image_url'] = $img;
    $row['price_from'] = num_or_null($pick('price_from'));
    if ($row['price_from'] !== null && $row['price_from'] < 0) {
        $errors[] = 'price_from cannot be negative';
    }
    $row['price_ils'] = num_or_null($pick('price_ils'));
    if ($row['price_ils'] !== null && $row['price_ils'] < 0) {
        $errors[] = 'price_ils cannot be negative';
    }
    $cur = strtoupper((string)($pick('currency', 'USD') ?? 'USD'));
    $row['currency'] = preg_match('/^[A-Z]{3}$/', $cur) ? $cur : 'USD';
    $row['rating'] = num_or_null($pick('rating'));
    if ($row['rating'] !== null && ($row['rating'] < 0 || $row['rating'] > 5)) {
        $errors[] = 'rating must be between 0 and 5';
    }
    $oc = int_or_null($pick('orders_count'));
    $row['orders_count'] = $oc !== null ? max(0, $oc) : null;
    foreach (['age_min', 'age_max'] as $k) {
        $a = int_or_null($pick($k));
        if ($a !== null && ($a < 0 || $a > 18)) {
            $errors[] = $k . ' must be between 0 and 18';
        }
        $row[$k] = $a;
    }
    if ($row['age_min'] !== null && $row['age_max'] !== null && $row['age_min'] > $row['age_max']) {
        $errors[] = 'age_min is larger than age_max';
    }
    if ($has('category') || $has('category_id')) {
        $cv = $has('category') ? $d['category'] : $d['category_id'];
        $row['category_id'] = category_id_from($cv);
        if ($cv !== null && $cv !== '' && $row['category_id'] === null) {
            $errors[] = 'unknown category: ' . (is_scalar($cv) ? $cv : '?');
        }
    } else {
        $row['category_id'] = $existing['category_id'] ?? null;
    }
    $status = (string)($pick('status', 'draft') ?? 'draft');
    if (!in_array($status, ['draft', 'published'], true)) {
        $errors[] = 'status must be draft or published';
        $status = 'draft';
    }
    $row['status'] = $status;
    $row['featured'] = filter_var($pick('featured', false), FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $row['sort'] = (int)($pick('sort', 0) ?? 0);
    $row['notes'] = str_or_null($pick('notes'));

    // translations
    $tr = $existing['translations'] ?? [];
    if ($has('translations') && is_array($d['translations'])) {
        foreach ($d['translations'] as $l => $t) {
            if (!in_array($l, LANGS, true) || !is_array($t)) {
                continue;
            }
            $cur = $tr[$l] ?? ['title' => null, 'description' => null, 'badge' => null];
            foreach (['title', 'description', 'badge'] as $f) {
                if (array_key_exists($f, $t)) {
                    $cur[$f] = str_or_null($t[$f]);
                }
            }
            $tr[$l] = $cur;
        }
    }
    // shortcut fields: title / description for English
    foreach (['title', 'description'] as $f) {
        if ($has($f)) {
            $tr['en'][$f] = str_or_null($d[$f]);
        }
    }
    $tr = array_filter($tr, fn($t) => !empty($t['title']));
    if (!$tr) {
        $errors[] = 'a title is required (translations.en.title)';
    }
    if ($row['status'] === 'published' && empty($tr['en']['title'])) {
        $errors[] = 'an English title is required before publishing';
    }

    if ($errors) {
        return ['id' => $id, 'created' => false, 'errors' => $errors];
    }

    $now = now_utc();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($existing) {
            $row['published_at'] = $row['status'] === 'published' ? ($existing['published_at'] ?: $now) : $existing['published_at'];
            $row['updated_at'] = $now;
            $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($row)));
            q("UPDATE products SET $sets WHERE id = ?", [...array_values($row), $id]);
            $created = false;
        } else {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            $row['published_at'] = $row['status'] === 'published' ? $now : null;
            $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($row)));
            $ph = implode(', ', array_fill(0, count($row), '?'));
            q("INSERT INTO products ($cols) VALUES ($ph)", array_values($row));
            $id = (int)$pdo->lastInsertId();
            $created = true;
        }
        q('DELETE FROM product_translations WHERE product_id = ?', [$id]);
        foreach ($tr as $l => $t) {
            q('INSERT INTO product_translations (product_id, lang, title, description, badge) VALUES (?,?,?,?,?)', [
                $id, $l, mb_substr((string)$t['title'], 0, 255), $t['description'] ?? null, isset($t['badge']) ? mb_substr((string)$t['badge'], 0, 60) : null,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['id' => null, 'created' => false, 'errors' => ['database error: ' . $e->getMessage()]];
    }
    log_activity($actor, $created ? 'product.create' : 'product.update', '#' . $id . ' ' . ($tr['en']['title'] ?? reset($tr)['title']));
    return ['id' => $id, 'created' => $created, 'errors' => []];
}

function product_set_status(int $id, string $status, string $actor): bool
{
    if (!in_array($status, ['draft', 'published'], true)) {
        return false;
    }
    if ($status === 'published' && !val('SELECT 1 FROM product_translations WHERE product_id = ? AND lang = "en"', [$id])) {
        return false;
    }
    $n = q('UPDATE products SET status = ?, updated_at = ?, published_at = IF(? = "published", COALESCE(published_at, ?), published_at) WHERE id = ?',
        [$status, now_utc(), $status, now_utc(), $id])->rowCount();
    log_activity($actor, 'product.' . ($status === 'published' ? 'publish' : 'unpublish'), '#' . $id);
    return $n > 0 || (bool)val('SELECT 1 FROM products WHERE id = ?', [$id]);
}

function product_delete(int $id, string $actor): bool
{
    $p = one('SELECT image_url FROM products WHERE id = ?', [$id]);
    if (!$p) {
        return false;
    }
    q('DELETE FROM products WHERE id = ?', [$id]);
    if ($p['image_url'] && str_starts_with($p['image_url'], 'uploads/')) {
        $f = ROOT_DIR . '/' . $p['image_url'];
        if (is_file($f) && !val('SELECT 1 FROM products WHERE image_url = ?', [$p['image_url']])) {
            @unlink($f);
        }
    }
    log_activity($actor, 'product.delete', '#' . $id);
    return true;
}

/* ---------- pages ---------- */

function pages_footer(?string $lang = null): array
{
    $lang = $lang ?? lang();
    return all('SELECT pg.slug, COALESCE(t.title, te.title) AS title FROM pages pg
                LEFT JOIN page_translations t ON t.page_id = pg.id AND t.lang = ?
                LEFT JOIN page_translations te ON te.page_id = pg.id AND te.lang = "en"
                WHERE pg.in_footer = 1 ORDER BY pg.sort, pg.id', [$lang]);
}

function page_by_slug(string $slug, string $lang): ?array
{
    return one('SELECT pg.*, COALESCE(t.title, te.title) AS title, COALESCE(t.body, te.body) AS body FROM pages pg
                LEFT JOIN page_translations t ON t.page_id = pg.id AND t.lang = ?
                LEFT JOIN page_translations te ON te.page_id = pg.id AND te.lang = "en"
                WHERE pg.slug = ?', [$lang, $slug]);
}

function page_get(int $id): ?array
{
    $p = one('SELECT * FROM pages WHERE id = ?', [$id]);
    if (!$p) {
        return null;
    }
    $p['translations'] = [];
    foreach (all('SELECT * FROM page_translations WHERE page_id = ?', [$id]) as $t) {
        $p['translations'][$t['lang']] = $t;
    }
    return $p;
}

/* ---------- clicks and stats ---------- */

function record_click(int $productId, string $lang): void
{
    $ref = substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 255);
    $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget/', $ua)) {
        return;
    }
    q('INSERT INTO clicks (product_id, lang, referrer, ip_hash, created_at) VALUES (?,?,?,?,?)',
        [$productId, $lang, $ref ?: null, client_ip_hash(), now_utc()]);
    q('UPDATE products SET clicks = clicks + 1 WHERE id = ?', [$productId]);
}

function stats(int $days = 30): array
{
    $days = max(1, min(365, $days));
    $since = gmdate('Y-m-d H:i:s', time() - $days * 86400);
    $daily = all('SELECT DATE(created_at) AS day, COUNT(*) AS clicks FROM clicks WHERE created_at >= ? GROUP BY DATE(created_at) ORDER BY day', [$since]);
    $byLang = all('SELECT lang, COUNT(*) AS clicks FROM clicks WHERE created_at >= ? GROUP BY lang ORDER BY clicks DESC', [$since]);
    $top = all('SELECT p.id, p.external_id, COALESCE(t.title, "") AS title, COUNT(c.id) AS clicks
                FROM clicks c JOIN products p ON p.id = c.product_id
                LEFT JOIN product_translations t ON t.product_id = p.id AND t.lang = "en"
                WHERE c.created_at >= ? GROUP BY p.id, p.external_id, t.title ORDER BY clicks DESC LIMIT 10', [$since]);
    return [
        'days' => $days,
        'products_total' => (int)val('SELECT COUNT(*) FROM products'),
        'products_published' => (int)val('SELECT COUNT(*) FROM products WHERE status = "published"'),
        'clicks_total' => (int)val('SELECT COUNT(*) FROM clicks WHERE created_at >= ?', [$since]),
        'unique_visitors' => (int)val('SELECT COUNT(DISTINCT ip_hash) FROM clicks WHERE created_at >= ?', [$since]),
        'clicks_by_day' => array_map(fn($r) => ['day' => $r['day'], 'clicks' => (int)$r['clicks']], $daily),
        'clicks_by_lang' => array_map(fn($r) => ['lang' => $r['lang'], 'clicks' => (int)$r['clicks']], $byLang),
        'top_products' => array_map(fn($r) => ['id' => (int)$r['id'], 'external_id' => $r['external_id'], 'title' => $r['title'], 'clicks' => (int)$r['clicks']], $top),
    ];
}

/* ---------- API keys ---------- */

function api_key_create(string $name): string
{
    $key = 'owl_' . bin2hex(random_bytes(20));
    q('INSERT INTO api_keys (name, key_prefix, key_hash, created_at) VALUES (?,?,?,?)',
        [mb_substr($name, 0, 100), substr($key, 0, 10), hash('sha256', $key), now_utc()]);
    return $key;
}

function api_key_check(string $key): ?array
{
    if ($key === '' || strlen($key) > 200) {
        return null;
    }
    $k = one('SELECT * FROM api_keys WHERE key_hash = ? AND revoked = 0', [hash('sha256', $key)]);
    if ($k) {
        q('UPDATE api_keys SET last_used_at = ? WHERE id = ?', [now_utc(), $k['id']]);
    }
    return $k;
}
