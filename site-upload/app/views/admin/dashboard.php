<?php
/** @var array $stats @var array $log */
$byDay = [];
foreach ($stats['clicks_by_day'] as $d) {
    $byDay[$d['day']] = $d['clicks'];
}
$days = [];
for ($i = 29; $i >= 0; $i--) {
    $k = gmdate('Y-m-d', time() - $i * 86400);
    $days[$k] = $byDay[$k] ?? 0;
}
$max = max(1, max($days));
$langNames = lang_names();
$actions = [
    'product.create' => 'מוצר נוצר', 'product.update' => 'מוצר עודכן', 'product.delete' => 'מוצר נמחק',
    'product.publish' => 'מוצר פורסם', 'product.unpublish' => 'מוצר הועבר לטיוטה', 'login' => 'כניסה',
    'category.save' => 'קטגוריה נשמרה', 'category.delete' => 'קטגוריה נמחקה', 'page.save' => 'עמוד נשמר', 'page.delete' => 'עמוד נמחק',
    'texts.save' => 'טקסטים נשמרו', 'settings.save' => 'הגדרות נשמרו', 'apikey.create' => 'מפתח API נוצר', 'apikey.revoke' => 'מפתח API בוטל',
    'account.password' => 'סיסמה עודכנה', 'account.add_user' => 'מנהל נוסף', 'account.delete_user' => 'מנהל הוסר',
];
?>
<div class="topbar">
  <h1>דשבורד</h1>
  <a class="btn" href="<?= e(url('admin/products/new')) ?>">+ מוצר חדש</a>
</div>

<?php if (is_file(ROOT_DIR . '/install.php')): ?><div class="flash error" role="alert"><b>חשוב:</b> הקובץ install.php עדיין נמצא בשרת. מחקו אותו דרך מנהל הקבצים ב-Hostinger.</div><?php endif; ?>
<?php if (!(int)val('SELECT COUNT(*) FROM api_keys WHERE revoked = 0')): ?><div class="flash warn">עוד אין מפתח API. <a href="<?= e(url('admin/api')) ?>">צרו מפתח</a> כדי לחבר את n8n.</div><?php endif; ?>
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat"><b><?= (int)$stats['products_published'] ?></b><span>מוצרים מפורסמים</span></div>
  <div class="stat"><b><?= (int)$stats['products_total'] - (int)$stats['products_published'] ?></b><span>טיוטות שמחכות לבדיקה</span></div>
  <div class="stat"><b><?= (int)$stats['clicks_total'] ?></b><span>קליקים לעליאקספרס ב-30 יום</span></div>
  <div class="stat"><b><?= (int)$stats['unique_visitors'] ?></b><span>מבקרים שונים שלחצו</span></div>
</div>

<div class="grid g2">
  <section class="card">
    <h2>קליקים ב-30 הימים האחרונים</h2>
    <div class="bars" role="img" aria-label="גרף קליקים יומי">
      <?php foreach ($days as $d => $c): ?>
        <div style="height:<?= max(2, (int)round($c / $max * 100)) ?>%" title="<?= e($d) ?>: <?= (int)$c ?>"></div>
      <?php endforeach; ?>
    </div>
    <p class="hint">כל עמודה היא יום. העמודה הימנית ביותר בגרף היא היום.</p>
    <?php if ($stats['clicks_by_lang']): ?>
      <p style="margin:12px 0 0"><?php foreach ($stats['clicks_by_lang'] as $bl): ?><span class="pill draft" style="margin-inline-end:6px"><?= e($langNames[$bl['lang']] ?? $bl['lang']) ?>: <?= (int)$bl['clicks'] ?></span><?php endforeach; ?></p>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>המוצרים הכי פופולריים (30 יום)</h2>
    <?php if (!$stats['top_products']): ?>
      <p class="empty">עוד אין קליקים. ברגע שמבקרים ילחצו על "View on AliExpress", הם יופיעו כאן.</p>
    <?php else: ?>
      <table><thead><tr><th>מוצר</th><th>קליקים</th></tr></thead><tbody>
      <?php foreach ($stats['top_products'] as $tp): ?>
        <tr><td><a href="<?= e(url('admin/products/' . $tp['id'])) ?>"><?= e($tp['title'] ?: '#' . $tp['id']) ?></a></td><td><b><?= (int)$tp['clicks'] ?></b></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h2>פעילות אחרונה</h2>
  <?php if (!$log): ?><p class="empty">אין עדיין פעילות.</p><?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>מתי</th><th>מי</th><th>מה</th><th>פרטים</th></tr></thead><tbody>
  <?php foreach ($log as $r): ?>
    <tr><td class="ltr" style="white-space:nowrap"><?= e(date('d/m H:i', strtotime($r['created_at'] . ' UTC'))) ?></td><td><?= e($r['actor']) ?></td><td><?= e($actions[$r['action']] ?? $r['action']) ?></td><td><?= e($r['detail']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
