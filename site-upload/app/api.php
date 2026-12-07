<?php
declare(strict_types=1);

/**
 * REST API v1 for n8n and other tools.
 * Auth: header "X-API-Key: owl_..." or "Authorization: Bearer owl_..."
 */
function api_route(array $parts): void
{
    header('X-Robots-Tag: noindex');
    if (($parts[0] ?? '') !== 'v1') {
        json_out(['error' => 'not_found', 'message' => 'Use /api/v1/...'], 404);
    }
    $parts = array_slice($parts, 1);
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST' && !empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
        $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
    }
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    $key = api_key_from_request();
    $k = api_key_check($key);
    if (!$k) {
        json_out(['error' => 'unauthorized', 'message' => 'Missing or invalid API key. Send it in the X-API-Key header.'], 401);
    }
    $actor = 'api:' . $k['name'];
    $body = api_body($method);

    $r0 = $parts[0] ?? '';
    $r1 = $parts[1] ?? null;
    $r2 = $parts[2] ?? null;

    try {
        // GET /ping
        if ($r0 === 'ping') {
            json_out(['ok' => true, 'key' => $k['name'], 'version' => APP_VERSION, 'time' => gmdate('c')]);
        }

        // categories
        if ($r0 === 'categories' && $r1 === null && $method === 'GET') {
            $out = [];
            foreach (categories_all('en') as $c) {
                $c2 = category_get((int)$c['id']);
                $out[] = [
                    'id' => (int)$c['id'], 'slug' => $c['slug'], 'color' => $c['color'], 'product_count' => (int)$c['product_count'],
                    'names' => array_map(fn($t) => $t['name'], $c2['translations']),
                ];
            }
            json_out(['data' => $out]);
        }

        // stats
        if ($r0 === 'stats' && $method === 'GET') {
            json_out(['data' => stats((int)($_GET['days'] ?? 30))]);
        }

        if ($r0 === 'products') {
            // POST /products/bulk
            if ($r1 === 'bulk' && $method === 'POST') {
                $items = $body['products'] ?? (array_is_list($body) ? $body : null);
                if (!is_array($items) || !$items) {
                    json_out(['error' => 'bad_request', 'message' => 'Send {"products": [ ... ]}'], 400);
                }
                if (count($items) > 100) {
                    json_out(['error' => 'too_many', 'message' => 'At most 100 products per request'], 400);
                }
                $results = [];
                foreach ($items as $i => $item) {
                    if (!is_array($item)) {
                        $results[] = ['index' => $i, 'ok' => false, 'errors' => ['not an object']];
                        continue;
                    }
                    $results[] = ['index' => $i] + api_upsert($item, $actor);
                }
                $ok = count(array_filter($results, fn($r) => $r['ok']));
                json_out(['summary' => ['received' => count($items), 'ok' => $ok, 'failed' => count($items) - $ok], 'results' => $results], $ok === count($items) ? 200 : 207);
            }

            // GET /products/external/{external_id}
            if ($r1 === 'external' && $r2 !== null && $method === 'GET') {
                $id = product_find_external($r2);
                if (!$id) {
                    json_out(['error' => 'not_found'], 404);
                }
                json_out(['data' => product_api(product_get($id))]);
            }

            // collection
            if ($r1 === null) {
                if ($method === 'GET') {
                    api_list_products();
                }
                if ($method === 'POST') {
                    $res = api_upsert($body, $actor);
                    json_out($res['ok'] ? ['data' => product_api(product_get($res['id'])), 'created' => $res['created']] : ['error' => 'validation', 'errors' => $res['errors']],
                        $res['ok'] ? ($res['created'] ? 201 : 200) : 422);
                }
            }

            // single product
            if ($r1 !== null && ctype_digit($r1)) {
                $id = (int)$r1;
                if (!product_get($id)) {
                    json_out(['error' => 'not_found'], 404);
                }
                if ($r2 === 'publish' && $method === 'POST') {
                    if (!product_set_status($id, 'published', $actor)) {
                        json_out(['error' => 'validation', 'errors' => ['an English title is required before publishing']], 422);
                    }
                    json_out(['data' => product_api(product_get($id))]);
                }
                if ($r2 === 'unpublish' && $method === 'POST') {
                    product_set_status($id, 'draft', $actor);
                    json_out(['data' => product_api(product_get($id))]);
                }
                if ($r2 === null) {
                    if ($method === 'GET') {
                        json_out(['data' => product_api(product_get($id))]);
                    }
                    if ($method === 'PUT' || $method === 'PATCH') {
                        $res = product_save($body, $id, $actor, true);
                        if ($res['errors']) {
                            json_out(['error' => 'validation', 'errors' => $res['errors']], 422);
                        }
                        json_out(['data' => product_api(product_get($id))]);
                    }
                    if ($method === 'DELETE') {
                        product_delete($id, $actor);
                        json_out(['deleted' => true, 'id' => $id]);
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('[owlio api] ' . $e->getMessage());
        json_out(['error' => 'server_error', 'message' => !empty(CONFIG['debug']) ? $e->getMessage() : 'Something went wrong'], 500);
    }

    json_out(['error' => 'not_found', 'message' => 'No such endpoint. See the API page in the admin.'], 404);
}

function api_key_from_request(): string
{
    $k = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($k === '') {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (stripos($auth, 'Bearer ') === 0) {
            $k = trim(substr($auth, 7));
        }
    }
    return trim((string)$k);
}

function api_body(string $method): array
{
    if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        return [];
    }
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return $_POST ?: [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_out(['error' => 'bad_json', 'message' => 'The body must be valid JSON'], 400);
    }
    return $data;
}

/** Create, or update when external_id already exists */
function api_upsert(array $item, string $actor): array
{
    $existing = null;
    if (!empty($item['id']) && ctype_digit((string)$item['id'])) {
        $existing = (int)$item['id'];
    } elseif (!empty($item['external_id'])) {
        $existing = product_find_external((string)$item['external_id']);
    }
    unset($item['id']);
    $res = product_save($item, $existing, $actor, (bool)$existing);
    return [
        'ok' => !$res['errors'],
        'id' => $res['id'],
        'external_id' => $item['external_id'] ?? null,
        'created' => $res['created'],
        'errors' => $res['errors'],
    ];
}

function api_list_products(): void
{
    $where = [];
    $params = [];
    if (!empty($_GET['status']) && in_array($_GET['status'], ['draft', 'published'], true)) {
        $where[] = 'p.status = ?';
        $params[] = $_GET['status'];
    }
    if (!empty($_GET['category'])) {
        $where[] = 'c.slug = ?';
        $params[] = (string)$_GET['category'];
    }
    if (!empty($_GET['search'])) {
        $where[] = '(t.title LIKE ? OR p.external_id = ?)';
        $params[] = '%' . $_GET['search'] . '%';
        $params[] = (string)$_GET['search'];
    }
    if (!empty($_GET['updated_since'])) {
        $ts = strtotime((string)$_GET['updated_since']);
        if ($ts) {
            $where[] = 'p.updated_at >= ?';
            $params[] = gmdate('Y-m-d H:i:s', $ts);
        }
    }
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $per = max(1, min(100, (int)($_GET['per_page'] ?? 50)));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $from = 'FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN product_translations t ON t.product_id = p.id AND t.lang = "en"';
    $total = (int)val("SELECT COUNT(*) $from $w", $params);
    $sort = ($_GET['sort'] ?? '') === 'clicks' ? 'p.clicks DESC' : 'p.updated_at DESC';
    $ids = array_column(all("SELECT p.id $from $w ORDER BY $sort, p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params), 'id');
    $data = array_map(fn($id) => product_api(product_get((int)$id)), $ids);
    json_out(['data' => $data, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $per, 'pages' => (int)ceil($total / $per)]]);
}
