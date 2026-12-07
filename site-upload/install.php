<?php
declare(strict_types=1);
// Owlio Toys installer. Run once, then DELETE this file.

define('APP_DIR', __DIR__ . '/app');
define('ROOT_DIR', __DIR__);
define('APP_VERSION', '1.0.0');
define('LANGS', ['en', 'he', 'ar']);
define('RTL_LANGS', ['he', 'ar']);

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$errors = [];
$done = false;
$configText = null;

$installed = false;
if (is_file(__DIR__ . '/config.php')) {
    $cfg = require __DIR__ . '/config.php';
    try {
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['db']['host'], (int)($cfg['db']['port'] ?? 3306), $cfg['db']['name']), $cfg['db']['user'], $cfg['db']['pass']);
        $installed = (bool)$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn() && (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (Throwable $e) {
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$guessUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'owliotoys.com') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $in = fn($k) => trim((string)($_POST[$k] ?? ''));
    $siteUrl = rtrim($in('site_url'), '/');
    $email = strtolower($in('email'));
    $pass = (string)($_POST['password'] ?? '');
    if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) $errors[] = 'כתובת האתר לא תקינה.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'המייל לא תקין.';
    if (strlen($pass) < 10) $errors[] = 'הסיסמה צריכה להיות באורך 10 תווים לפחות.';
    $dbc = ['host' => $in('db_host') ?: 'localhost', 'port' => (int)($in('db_port') ?: 3306), 'name' => $in('db_name'), 'user' => $in('db_user'), 'pass' => (string)($_POST['db_pass'] ?? '')];
    if (!$errors) {
        try {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbc['host'], $dbc['port'], $dbc['name']), $dbc['user'], $dbc['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (Throwable $e) {
            $errors[] = 'לא הצלחנו להתחבר למסד הנתונים. בדקו את הפרטים. (' . $e->getMessage() . ')';
        }
    }
    if (!$errors) {
        $config = [
            'site_url' => $siteUrl,
            'db' => $dbc,
            'secret' => bin2hex(random_bytes(32)),
            'timezone' => 'Asia/Jerusalem',
            'debug' => false,
        ];
        $configText = "<?php\nreturn " . var_export($config, true) . ";\n";
        try {
            $sql = file_get_contents(APP_DIR . '/schema.sql');
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                $pdo->exec($stmt);
            }
            define('CONFIG', $config);
            require APP_DIR . '/helpers.php';
            require APP_DIR . '/db.php';
            require APP_DIR . '/seed.php';
            seed_defaults();
            q('INSERT INTO users (email, password_hash, created_at) VALUES (?,?,?)', [$email, password_hash($pass, PASSWORD_DEFAULT), now_utc()]);
            if (@file_put_contents(__DIR__ . '/config.php', $configText) !== false) {
                $configText = null;
            }
            $done = true;
        } catch (Throwable $e) {
            $errors[] = 'שגיאה ביצירת הטבלאות: ' . $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="he" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>התקנת Owlio Toys</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Arial,sans-serif;background:#FFF6EC;color:#1D2B53}
.box{max-width:560px;margin:40px auto;background:#fff;border-radius:22px;padding:32px;box-shadow:0 4px 0 rgba(29,43,83,.14)}
h1{margin:0 0 8px;font-size:28px}label{display:block;font-weight:600;margin:16px 0 6px}
input{width:100%;box-sizing:border-box;min-height:44px;border:2px solid #EADFCF;border-radius:12px;padding:0 12px;font-size:16px}
input:focus{outline:3px solid #FFC93C;border-color:#1D2B53}
button{margin-top:24px;min-height:48px;padding:0 24px;border:0;border-radius:14px;background:#1D2B53;color:#fff;font-size:16px;font-weight:700;cursor:pointer}
.err{background:#FDE7E5;border-radius:12px;padding:12px 16px;margin:12px 0}.ok{background:#DDF3EA;border-radius:12px;padding:16px}
fieldset{border:0;padding:0;margin:20px 0 0}legend{font-size:18px;font-weight:800}.hint{color:#4E5A7A;font-size:14px}
pre{direction:ltr;text-align:left;background:#1D2B53;color:#fff;padding:12px;border-radius:12px;overflow:auto;font-size:13px}
</style></head><body><div class="box">
<?php if ($installed): ?>
  <h1>האתר כבר מותקן</h1>
  <p>מחקו עכשיו את הקובץ <b>install.php</b> מהשרת, ועברו ל-<a href="<?= $h(rtrim($cfg['site_url'], '/')) ?>/admin">צד המנהל</a>.</p>
<?php elseif ($done): ?>
  <h1>ההתקנה הושלמה 🎉</h1>
  <?php if ($configText): ?>
    <div class="err">לא הצלחנו לכתוב את <b>config.php</b>. צרו בשרת קובץ בשם config.php באותה תיקייה, והדביקו בו:</div>
    <pre><?= $h($configText) ?></pre>
  <?php endif; ?>
  <div class="ok"><b>חשוב:</b> מחקו עכשיו את הקובץ install.php מהשרת.</div>
  <p><a href="<?= $h($siteUrl) ?>/admin">לכניסה לצד המנהל</a> · <a href="<?= $h($siteUrl) ?>/">לאתר</a></p>
<?php else: ?>
  <h1>התקנת Owlio Toys</h1>
  <p class="hint">את פרטי מסד הנתונים מוצאים ב-Hostinger, בלוח hPanel, בתפריט Databases ואז Management.</p>
  <?php foreach ($errors as $er): ?><div class="err"><?= $h($er) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <fieldset><legend>האתר</legend>
      <label for="site_url">כתובת האתר</label><input id="site_url" name="site_url" dir="ltr" value="<?= $h($_POST['site_url'] ?? $guessUrl) ?>" required>
    </fieldset>
    <fieldset><legend>מסד הנתונים (MySQL)</legend>
      <label for="db_host">שרת (Host)</label><input id="db_host" name="db_host" dir="ltr" value="<?= $h($_POST['db_host'] ?? 'localhost') ?>">
      <label for="db_name">שם מסד הנתונים</label><input id="db_name" name="db_name" dir="ltr" value="<?= $h($_POST['db_name'] ?? '') ?>" required>
      <label for="db_user">שם משתמש</label><input id="db_user" name="db_user" dir="ltr" value="<?= $h($_POST['db_user'] ?? '') ?>" required>
      <label for="db_pass">סיסמה</label><input id="db_pass" name="db_pass" type="password" dir="ltr">
      <input type="hidden" name="db_port" value="3306">
    </fieldset>
    <fieldset><legend>משתמש המנהל</legend>
      <label for="email">מייל</label><input id="email" name="email" type="email" dir="ltr" value="<?= $h($_POST['email'] ?? 'owliotoys@gmail.com') ?>" required>
      <label for="password">סיסמה (10 תווים לפחות)</label><input id="password" name="password" type="password" dir="ltr" minlength="10" required>
    </fieldset>
    <button type="submit">להתקין</button>
  </form>
<?php endif; ?>
</div></body></html>
