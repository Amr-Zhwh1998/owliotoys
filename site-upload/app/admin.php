<?php
declare(strict_types=1);

set_lang('he');

function admin_view(string $view, array $vars = []): void
{
    $vars['__view'] = $view;
    $vars['user'] = $vars['user'] ?? current_user();
    $vars['flash'] = flash();
    render('admin/layout', $vars);
}

function admin_route(array $p): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    $a = $p[0] ?? '';

    if ($a === 'login') {
        admin_login();
        return;
    }
    if ($a === 'logout' && is_post()) {
        csrf_check();
        logout();
        redirect(url('admin/login'));
    }

    $user = require_login();
    $id = isset($p[1]) && ctype_digit($p[1]) ? (int)$p[1] : null;

    switch ($a) {
        case '':
            admin_view('dashboard', ['title' => 'דשבורד', 'stats' => stats(30), 'log' => all('SELECT * FROM activity_log ORDER BY id DESC LIMIT 12')]);
            return;
        case 'products':
            if (($p[1] ?? '') === 'new') {
                admin_product_edit(null, $user);
            } elseif ($id && ($p[2] ?? '') === 'delete' && is_post()) {
                csrf_check();
                product_delete($id, $user['email']);
                flash('המוצר נמחק.');
                redirect(url('admin/products'));
            } elseif ($id) {
                admin_product_edit($id, $user);
            } else {
                admin_products($user);
            }
            return;
        case 'categories':
            admin_categories($user, $id, $p[2] ?? null);
            return;
        case 'pages':
            admin_pages($user, $p[1] ?? null, $id);
            return;
        case 'texts':
            admin_texts($user);
            return;
        case 'settings':
            admin_settings($user);
            return;
        case 'api':
            admin_api($user, $id, $p[2] ?? null);
            return;
        case 'account':
            admin_account($user);
            return;
    }
    http_response_code(404);
    admin_view('message', ['title' => 'לא נמצא', 'message' => 'הדף הזה לא קיים בצד המנהל.']);
}

function admin_login(): void
{
    if (current_user()) {
        redirect(url('admin'));
    }
    $error = null;
    if (is_post()) {
        csrf_check();
        if (login_blocked()) {
            $error = 'יותר מדי ניסיונות. נסו שוב בעוד 15 דקות.';
        } elseif (attempt_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
            redirect(url('admin'));
        } else {
            $error = 'המייל או הסיסמה לא נכונים.';
        }
    }
    render('admin/login', ['error' => $error]);
}

/* ---------- products ---------- */

function admin_products(array $user): void
{
    if (is_post()) {
        csrf_check();
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        $action = (string)($_POST['bulk'] ?? '');
        $n = 0;
        foreach ($ids as $pid) {
            if ($action === 'publish' && product_set_status($pid, 'published', $user['email'])) $n++;
            if ($action === 'draft' && product_set_status($pid, 'draft', $user['email'])) $n++;
            if ($action === 'feature') { q('UPDATE products SET featured = 1, updated_at = ? WHERE id = ?', [now_utc(), $pid]); $n++; }
            if ($action === 'unfeature') { q('UPDATE products SET featured = 0, updated_at = ? WHERE id = ?', [now_utc(), $pid]); $n++; }
            if ($action === 'delete' && product_delete($pid, $user['email'])) $n++;
        }
        flash($n ? "הפעולה בוצעה על $n מוצרים." : 'לא נבחרו מוצרים, או שהפעולה לא התאפשרה (למשל: פרסום מוצר בלי כותרת באנגלית).', $n ? 'ok' : 'warn');
        redirect(url('admin/products') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    }
    $where = [];
    $params = [];
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'status' => (string)($_GET['status'] ?? ''), 'cat' => (string)($_GET['cat'] ?? ''), 'sort' => (string)($_GET['sort'] ?? '')];
    if ($f['q'] !== '') {
        $where[] = '(te.title LIKE ? OR th.title LIKE ? OR ta.title LIKE ? OR p.external_id = ?)';
        array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%", $f['q']);
    }
    if (in_array($f['status'], ['draft', 'published'], true)) {
        $where[] = 'p.status = ?';
        $params[] = $f['status'];
    }
    if ($f['cat'] === 'none') {
        $where[] = 'p.category_id IS NULL';
    } elseif ($f['cat'] !== '') {
        $where[] = 'c.slug = ?';
        $params[] = $f['cat'];
    }
    $order = ['clicks' => 'p.clicks DESC', 'price' => 'p.price_from ASC', 'title' => 'te.title ASC', 'sort' => 'p.featured DESC, p.sort ASC'][$f['sort']] ?? 'p.updated_at DESC';
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $from = 'FROM products p LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN product_translations te ON te.product_id = p.id AND te.lang = "en"
             LEFT JOIN product_translations th ON th.product_id = p.id AND th.lang = "he"
             LEFT JOIN product_translations ta ON ta.product_id = p.id AND ta.lang = "ar"';
    $per = 50;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)val("SELECT COUNT(*) $from $w", $params);
    $rows = all("SELECT p.*, c.slug AS cat_slug, COALESCE(te.title, th.title, ta.title) AS title,
                        (te.title IS NOT NULL) AS has_en, (th.title IS NOT NULL) AS has_he, (ta.title IS NOT NULL) AS has_ar
                 $from $w ORDER BY $order, p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
    admin_view('products', ['title' => 'מוצרים', 'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $per)), 'f' => $f, 'cats' => categories_all('he')]);
}

function admin_product_edit(?int $id, array $user): void
{
    $product = $id ? product_get($id) : null;
    if ($id && !$product) {
        http_response_code(404);
        admin_view('message', ['title' => 'לא נמצא', 'message' => 'המוצר לא קיים.']);
        return;
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $d = [
            'external_id' => $_POST['external_id'] ?? '',
            'source' => $_POST['source'] ?? 'aliexpress',
            'affiliate_url' => $_POST['affiliate_url'] ?? '',
            'image_url' => $_POST['image_url'] ?? '',
            'price_from' => $_POST['price_from'] ?? '',
            'currency' => $_POST['currency'] ?? 'USD',
            'price_ils' => $_POST['price_ils'] ?? '',
            'rating' => $_POST['rating'] ?? '',
            'orders_count' => $_POST['orders_count'] ?? '',
            'age_min' => $_POST['age_min'] ?? '',
            'age_max' => $_POST['age_max'] ?? '',
            'category_id' => $_POST['category_id'] ?? '',
            'status' => $_POST['status'] ?? 'draft',
            'featured' => !empty($_POST['featured']),
            'sort' => $_POST['sort'] ?? 0,
            'notes' => $_POST['notes'] ?? '',
            'download_image' => !empty($_POST['download_image']),
            'translations' => [],
        ];
        foreach (LANGS as $l) {
            $d['translations'][$l] = [
                'title' => $_POST["title_$l"] ?? '',
                'description' => $_POST["description_$l"] ?? '',
                'badge' => $_POST["badge_$l"] ?? '',
            ];
        }
        if (!empty($_FILES['image_file']['tmp_name']) && is_uploaded_file($_FILES['image_file']['tmp_name'])) {
            $local = store_image_bytes((string)file_get_contents($_FILES['image_file']['tmp_name']));
            if ($local) {
                $d['image_url'] = $local;
            } else {
                $errors[] = 'הקובץ שהועלה אינו תמונה תקינה (JPG, PNG, WEBP או GIF, עד 8MB).';
            }
        }
        if (!$errors) {
            // a language whose title was emptied is removed
            $res = product_save($d, $id, $user['email']);
            if (!$res['errors'] && $id) {
                foreach (LANGS as $l) {
                    if (trim((string)$d['translations'][$l]['title']) === '') {
                        q('DELETE FROM product_translations WHERE product_id = ? AND lang = ?', [$id, $l]);
                    }
                }
            }
            if (!$res['errors']) {
                flash($res['created'] ? 'המוצר נוצר.' : 'השינויים נשמרו.');
                redirect(url('admin/products/' . $res['id']));
            }
            $errors = array_map('admin_translate_error', $res['errors']);
        }
        $product = array_merge($product ?? [], $d, ['id' => $id]);
        $product['category_id'] = $d['category_id'];
    }
    admin_view('product_edit', ['title' => $id ? 'עריכת מוצר' : 'מוצר חדש', 'product' => $product, 'errors' => $errors, 'cats' => categories_all('he'),
        'clicks7' => $id ? (int)val('SELECT COUNT(*) FROM clicks WHERE product_id = ? AND created_at >= ?', [$id, gmdate('Y-m-d H:i:s', time() - 7 * 86400)]) : 0]);
}

function admin_translate_error(string $e): string
{
    $map = [
        'affiliate_url must be a full http(s) link' => 'קישור השותפים חייב להיות קישור מלא שמתחיל ב-https://',
        'image_url must be a full http(s) link' => 'קישור התמונה חייב להיות קישור מלא שמתחיל ב-https://',
        'a title is required (translations.en.title)' => 'צריך כותרת לפחות בשפה אחת (עדיף באנגלית).',
        'an English title is required before publishing' => 'כדי לפרסם צריך כותרת באנגלית.',
        'status must be draft or published' => 'סטטוס לא תקין.',
        'rating must be between 0 and 5' => 'הדירוג צריך להיות בין 0 ל-5.',
        'age_min is larger than age_max' => 'גיל מינימום גדול מגיל מקסימום.',
        'price_from cannot be negative' => 'המחיר לא יכול להיות שלילי.',
        'price_ils cannot be negative' => 'המחיר בשקלים לא יכול להיות שלילי.',
    ];
    if (str_starts_with($e, 'external_id already belongs to product')) {
        return 'מזהה המוצר בעליאקספרס כבר שייך למוצר אחר (' . substr($e, strrpos($e, '#')) . ').';
    }
    return $map[$e] ?? $e;
}

/* ---------- categories ---------- */

function admin_categories(array $user, ?int $id, ?string $sub): void
{
    if (is_post()) {
        csrf_check();
        if ($id && $sub === 'delete') {
            q('DELETE FROM categories WHERE id = ?', [$id]);
            log_activity($user['email'], 'category.delete', '#' . $id);
            flash('הקטגוריה נמחקה. המוצרים שלה נשארו בלי קטגוריה.');
            redirect(url('admin/categories'));
        }
        $slug = slugify((string)($_POST['slug'] ?? ''));
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($_POST['color'] ?? '')) ? strtoupper($_POST['color']) : '#FF6B5B';
        $tint = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($_POST['tint'] ?? '')) ? strtoupper($_POST['tint']) : '#FFE4E0';
        $sort = (int)($_POST['sort'] ?? 0);
        $err = null;
        if ($slug === '') {
            $err = 'צריך מזהה באנגלית (slug), למשל puzzles.';
        } elseif (trim((string)($_POST['name_en'] ?? '')) === '') {
            $err = 'צריך שם באנגלית.';
        } elseif (val('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $err = 'כבר יש קטגוריה עם המזהה הזה.';
        }
        if ($err) {
            flash($err, 'error');
            redirect(url('admin/categories' . ($id ? '/' . $id : '')));
        }
        if ($id) {
            q('UPDATE categories SET slug = ?, color = ?, tint = ?, sort = ? WHERE id = ?', [$slug, $color, $tint, $sort, $id]);
        } else {
            q('INSERT INTO categories (slug, color, tint, sort, created_at) VALUES (?,?,?,?,?)', [$slug, $color, $tint, $sort, now_utc()]);
            $id = (int)db()->lastInsertId();
        }
        q('DELETE FROM category_translations WHERE category_id = ?', [$id]);
        foreach (LANGS as $l) {
            $n = trim((string)($_POST["name_$l"] ?? ''));
            if ($n !== '') {
                q('INSERT INTO category_translations (category_id, lang, name, description) VALUES (?,?,?,?)', [$id, $l, mb_substr($n, 0, 120), str_or_null($_POST["desc_$l"] ?? null)]);
            }
        }
        log_activity($user['email'], 'category.save', $slug);
        flash('הקטגוריה נשמרה.');
        redirect(url('admin/categories'));
    }
    admin_view('categories', ['title' => 'קטגוריות', 'cats' => categories_all('he'), 'edit' => $id ? category_get($id) : null]);
}

/* ---------- pages ---------- */

function admin_pages(array $user, ?string $p1, ?int $id): void
{
    if ($p1 === null) {
        admin_view('pages', ['title' => 'עמודים', 'pages' => all('SELECT pg.*, t.title FROM pages pg LEFT JOIN page_translations t ON t.page_id = pg.id AND t.lang = "en" ORDER BY pg.sort, pg.id')]);
        return;
    }
    $page = $id ? page_get($id) : null;
    if ($p1 !== 'new' && !$page) {
        http_response_code(404);
        admin_view('message', ['title' => 'לא נמצא', 'message' => 'העמוד לא קיים.']);
        return;
    }
    $error = null;
    if (is_post()) {
        csrf_check();
        if ($id && isset($_POST['delete'])) {
            q('DELETE FROM pages WHERE id = ?', [$id]);
            log_activity($user['email'], 'page.delete', '#' . $id);
            flash('העמוד נמחק.');
            redirect(url('admin/pages'));
        }
        $slug = slugify((string)($_POST['slug'] ?? ''));
        if ($slug === '' || trim((string)($_POST['title_en'] ?? '')) === '') {
            $error = 'צריך מזהה באנגלית (slug) וכותרת באנגלית.';
        } elseif (val('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $error = 'כבר יש עמוד עם המזהה הזה.';
        } else {
            $now = now_utc();
            if ($id) {
                q('UPDATE pages SET slug = ?, in_footer = ?, sort = ?, updated_at = ? WHERE id = ?', [$slug, !empty($_POST['in_footer']) ? 1 : 0, (int)($_POST['sort'] ?? 0), $now, $id]);
            } else {
                q('INSERT INTO pages (slug, in_footer, sort, created_at, updated_at) VALUES (?,?,?,?,?)', [$slug, !empty($_POST['in_footer']) ? 1 : 0, (int)($_POST['sort'] ?? 0), $now, $now]);
                $id = (int)db()->lastInsertId();
            }
            q('DELETE FROM page_translations WHERE page_id = ?', [$id]);
            foreach (LANGS as $l) {
                $t = trim((string)($_POST["title_$l"] ?? ''));
                if ($t !== '') {
                    q('INSERT INTO page_translations (page_id, lang, title, body) VALUES (?,?,?,?)', [$id, $l, mb_substr($t, 0, 200), (string)($_POST["body_$l"] ?? '')]);
                }
            }
            log_activity($user['email'], 'page.save', $slug);
            flash('העמוד נשמר.');
            redirect(url('admin/pages/' . $id));
        }
        $page = ['id' => $id, 'slug' => $_POST['slug'] ?? '', 'in_footer' => !empty($_POST['in_footer']), 'sort' => (int)($_POST['sort'] ?? 0), 'translations' => []];
        foreach (LANGS as $l) {
            $page['translations'][$l] = ['title' => $_POST["title_$l"] ?? '', 'body' => $_POST["body_$l"] ?? ''];
        }
    }
    admin_view('page_edit', ['title' => $page && $id ? 'עריכת עמוד' : 'עמוד חדש', 'page' => $page, 'error' => $error]);
}

/* ---------- site texts ---------- */

function admin_texts(array $user): void
{
    $keys = editable_text_keys();
    if (is_post()) {
        csrf_check();
        foreach ($keys as $k) {
            foreach (LANGS as $l) {
                $v = trim((string)($_POST["{$k}_{$l}"] ?? ''));
                setting_set("text_{$k}_{$l}", $v === '' ? null : $v);
            }
        }
        log_activity($user['email'], 'texts.save');
        flash('הטקסטים נשמרו.');
        redirect(url('admin/texts'));
    }
    $defaults = [];
    foreach (LANGS as $l) {
        $defaults[$l] = require APP_DIR . '/lang/' . $l . '.php';
    }
    admin_view('texts', ['title' => 'טקסטים באתר', 'keys' => $keys, 'defaults' => $defaults]);
}

/* ---------- settings ---------- */

function admin_settings(array $user): void
{
    $fields = ['social_tiktok', 'social_instagram', 'social_youtube', 'social_pinterest', 'social_facebook', 'contact_email', 'ga_id'];
    if (is_post()) {
        csrf_check();
        $bad = [];
        foreach ($fields as $f) {
            $v = trim((string)($_POST[$f] ?? ''));
            if ($v !== '' && str_starts_with($f, 'social_') && !valid_http_url($v)) {
                $bad[] = $f;
                continue;
            }
            if ($f === 'contact_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $bad[] = $f;
                continue;
            }
            if ($f === 'ga_id' && $v !== '' && !preg_match('/^G-[A-Z0-9]+$/', $v)) {
                $bad[] = $f;
                continue;
            }
            setting_set($f, $v);
        }
        setting_set('show_prices', !empty($_POST['show_prices']) ? '1' : '0');
        setting_set('show_orders', !empty($_POST['show_orders']) ? '1' : '0');
        log_activity($user['email'], 'settings.save');
        flash($bad ? 'נשמר, חוץ משדות לא תקינים: ' . implode(', ', $bad) : 'ההגדרות נשמרו.', $bad ? 'warn' : 'ok');
        redirect(url('admin/settings'));
    }
    admin_view('settings', ['title' => 'הגדרות', 'fields' => $fields]);
}

/* ---------- API keys ---------- */

function admin_api(array $user, ?int $id, ?string $sub): void
{
    $newKey = null;
    if (is_post()) {
        csrf_check();
        if ($id && $sub === 'revoke') {
            q('UPDATE api_keys SET revoked = 1 WHERE id = ?', [$id]);
            log_activity($user['email'], 'apikey.revoke', '#' . $id);
            flash('המפתח בוטל. כלים שמשתמשים בו יפסיקו לעבוד.');
            redirect(url('admin/api'));
        }
        $name = trim((string)($_POST['name'] ?? '')) ?: 'n8n';
        $newKey = api_key_create($name);
        log_activity($user['email'], 'apikey.create', $name);
    }
    admin_view('api', ['title' => 'API ו-n8n', 'keys' => all('SELECT * FROM api_keys ORDER BY revoked, id DESC'), 'newKey' => $newKey]);
}

/* ---------- account ---------- */

function admin_account(array $user): void
{
    $msg = null;
    if (is_post()) {
        csrf_check();
        $action = $_POST['action'] ?? '';
        $hash = (string)val('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if (!password_verify((string)($_POST['current'] ?? ''), $hash)) {
            flash('הסיסמה הנוכחית לא נכונה.', 'error');
        } elseif ($action === 'password') {
            $new = (string)($_POST['new'] ?? '');
            if (strlen($new) < 10) {
                flash('הסיסמה החדשה צריכה להיות באורך 10 תווים לפחות.', 'error');
            } elseif ($new !== ($_POST['confirm'] ?? '')) {
                flash('שתי הסיסמאות לא זהות.', 'error');
            } else {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
                log_activity($user['email'], 'account.password');
                flash('הסיסמה עודכנה.');
            }
        } elseif ($action === 'add_user') {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $pw = (string)($_POST['new_user_pass'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) {
                flash('צריך מייל תקין וסיסמה באורך 10 תווים לפחות.', 'error');
            } elseif (val('SELECT id FROM users WHERE email = ?', [$email])) {
                flash('המשתמש כבר קיים.', 'error');
            } else {
                q('INSERT INTO users (email, password_hash, created_at) VALUES (?,?,?)', [$email, password_hash($pw, PASSWORD_DEFAULT), now_utc()]);
                log_activity($user['email'], 'account.add_user', $email);
                flash('המנהל נוסף.');
            }
        } elseif ($action === 'delete_user') {
            $uid = (int)($_POST['uid'] ?? 0);
            if ($uid === (int)$user['id']) {
                flash('אי אפשר למחוק את עצמך.', 'error');
            } else {
                q('DELETE FROM users WHERE id = ?', [$uid]);
                log_activity($user['email'], 'account.delete_user', '#' . $uid);
                flash('המנהל הוסר.');
            }
        }
        redirect(url('admin/account'));
    }
    admin_view('account', ['title' => 'חשבון ומנהלים', 'users' => all('SELECT id, email, created_at, last_login_at FROM users ORDER BY id')]);
}
