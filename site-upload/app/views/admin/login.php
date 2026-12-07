<!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>כניסה · Owlio Admin</title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<main class="login">
  <img src="<?= e(asset('img/logo.svg')) ?>" alt="Owlio Toys">
  <h1 style="margin:0 0 18px;font-size:24px">כניסה לצד המנהל</h1>
  <?php if (!empty($error)): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="email">מייל</label><input id="email" name="email" type="email" class="ltr" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="field"><label for="password">סיסמה</label><input id="password" name="password" type="password" class="ltr" autocomplete="current-password" required></div>
    <button class="btn" type="submit" style="width:100%">כניסה</button>
  </form>
</main>
</body>
</html>
