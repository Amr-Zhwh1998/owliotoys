<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('APP_VERSION', '1.0.0');
define('LANGS', ['en', 'he', 'ar']);
define('RTL_LANGS', ['he', 'ar']);

if (!is_file(ROOT_DIR . '/config.php')) {
    if (is_file(ROOT_DIR . '/install.php')) {
        header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/install.php');
        exit;
    }
    http_response_code(500);
    exit('Missing config.php');
}

$config = require ROOT_DIR . '/config.php';
define('CONFIG', $config);

if (!empty($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

ini_set('display_errors', !empty($config['debug']) ? '1' : '0');
error_reporting(E_ALL);

require APP_DIR . '/helpers.php';
require APP_DIR . '/db.php';
require APP_DIR . '/i18n.php';
require APP_DIR . '/models.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/markdown.php';

ensure_schema();
