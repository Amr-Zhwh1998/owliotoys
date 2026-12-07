<?php
/** @var string $title @var string $description @var string $altPath path after the language prefix, for hreflang */
require_once APP_DIR . '/views/icons.php';
$l = lang();
$altPath = $altPath ?? '';
$title = $title ?? t('meta_title');
$description = $description ?? t('meta_description');
$ga = setting('ga_id');
?><!doctype html>
<html lang="<?= e($l) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e(lang_full_url($l, $altPath)) ?>">
<?php foreach (LANGS as $al): ?>
<link rel="alternate" hreflang="<?= e($al) ?>" href="<?= e(lang_full_url($al, $altPath)) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(lang_full_url('en', $altPath)) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:image" content="<?= e(full_url('assets/img/og-image.png')) ?>">
<meta property="og:locale" content="<?= ['en' => 'en_US', 'he' => 'he_IL', 'ar' => 'ar_AR'][$l] ?>">
<meta name="theme-color" content="#1D2B53">
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(asset('img/favicon-32x32.png')) ?>" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon-180x180.png')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/rubik-' . ['en' => 'latin', 'he' => 'hebrew', 'ar' => 'arabic'][$l] . '-900-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php if ($ga && preg_match('/^G-[A-Z0-9]+$/', $ga)): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e($ga) ?>',{anonymize_ip:true});</script>
<?php endif; ?>
</head>
<body>
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<header class="site-header">
  <nav class="nav" aria-label="Main">
    <a class="nav-logo" href="<?= e(lang_home($l)) ?>" aria-label="Owlio Toys"><img src="<?= e(asset('img/logo.svg')) ?>" alt="Owlio Toys" width="121" height="40"></a>
    <div class="nav-links">
      <?php foreach (categories_all($l) as $c): ?>
        <a href="<?= e(lang_home($l)) ?>#picks=<?= e($c['slug']) ?>" data-cat-link="<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(lang_home($l)) ?>#ages"><?= e(t('nav_by_age')) ?></a>
    </div>
    <div class="nav-end">
      <div class="langs" role="group" aria-label="<?= e(t('language')) ?>">
        <?php foreach (lang_short() as $code => $short): ?>
          <a href="<?= e(lang_url($code, $altPath)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>" aria-current="<?= $code === $l ? 'true' : 'false' ?>" title="<?= e(lang_names()[$code]) ?>"><?= e($short) ?></a>
        <?php endforeach; ?>
      </div>
      <a class="btn btn-primary lift nav-cta" href="<?= e(lang_home($l)) ?>#picks"><?= e(t('nav_cta')) ?></a>
    </div>
  </nav>
</header>
<main id="main">
