<?php
/** @var string $__view @var string $title @var ?array $flash @var array $user */
$nav = [
    '' => 'דשבורד',
    'products' => 'מוצרים',
    'categories' => 'קטגוריות',
    'pages' => 'עמודים',
    'texts' => 'טקסטים באתר',
    'settings' => 'הגדרות',
    'api' => 'API ו-n8n',
    'account' => 'חשבון ומנהלים',
];
$cur = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', strlen(url('admin'))), '/');
$curTop = explode('/', $cur)[0] ?? '';
?><!doctype html>
<html lang="he" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Owlio Admin</title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<div class="shell">
  <nav class="side" aria-label="תפריט ניהול">
    <div class="logo"><img src="<?= e(asset('img/logo-white.svg')) ?>" alt="Owlio Toys"></div>
    <?php foreach ($nav as $k => $label): ?>
      <a href="<?= e(url('admin' . ($k ? '/' . $k : ''))) ?>" <?= $curTop === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <div class="grow"></div>
    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">לצפייה באתר ↗</a>
    <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><button type="submit">יציאה (<?= e($user['email'] ?? '') ?>)</button></form>
  </nav>
  <main class="main">
    <?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div><?php endif; ?>
    <?php render('admin/' . $__view, get_defined_vars()); ?>
  </main>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
