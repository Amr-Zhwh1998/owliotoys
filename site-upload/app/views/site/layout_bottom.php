<?php
$l = lang();
$altPath = $altPath ?? '';
$socials = array_filter([
    'tiktok' => setting('social_tiktok'),
    'instagram' => setting('social_instagram'),
    'youtube' => setting('social_youtube'),
    'pinterest' => setting('social_pinterest'),
    'facebook' => setting('social_facebook'),
], fn($u) => valid_http_url($u));
$email = setting('contact_email', 'owliotoys@gmail.com');
?>
</main>
<footer class="site-footer">
  <div class="wrap">
    <div class="foot-top">
      <div class="foot-brand">
        <img src="<?= e(asset('img/logo-white.svg')) ?>" alt="Owlio Toys" width="145" height="48">
        <p><?= e(t('footer_disclosure')) ?></p>
      </div>
      <nav class="foot-col" aria-label="<?= e(t('footer_shop')) ?>">
        <strong><?= e(t('footer_shop')) ?></strong>
        <?php foreach (categories_all($l) as $c): ?>
          <a href="<?= e(lang_home($l)) ?>#picks=<?= e($c['slug']) ?>" data-cat-link="<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(lang_home($l)) ?>#ages"><?= e(t('nav_by_age')) ?></a>
      </nav>
      <nav class="foot-col" aria-label="Owlio">
        <strong><?= e(t('footer_owlio')) ?></strong>
        <a href="<?= e(lang_home($l)) ?>#how"><?= e(t('footer_how')) ?></a>
        <?php foreach (pages_footer($l) as $pg): ?>
          <a href="<?= e(lang_url($l, 'page/' . $pg['slug'])) ?>"><?= e($pg['title']) ?></a>
        <?php endforeach; ?>
        <?php if ($email): ?><a href="mailto:<?= e($email) ?>" dir="ltr"><?= e($email) ?></a><?php endif; ?>
      </nav>
      <?php if ($socials): ?>
      <nav class="foot-col" aria-label="Social">
        <strong>Social</strong>
        <?php foreach ($socials as $k => $u): ?>
          <a href="<?= e($u) ?>" rel="noopener" target="_blank"><?= e(ucfirst($k === 'tiktok' ? 'TikTok' : ($k === 'youtube' ? 'YouTube' : $k))) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
    </div>
    <div class="foot-bottom">
      <span><?= e(t('rights', ['year' => date('Y')])) ?></span>
      <span>
        <?php foreach (lang_names() as $code => $name): ?>
          <a href="<?= e(lang_url($code, $altPath)) ?>" lang="<?= e($code) ?>" aria-current="<?= $code === $l ? 'true' : 'false' ?>"><?= e($name) ?></a>
        <?php endforeach; ?>
      </span>
    </div>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
