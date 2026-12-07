<?php
$labels = [
    'social_tiktok' => 'טיקטוק', 'social_instagram' => 'אינסטגרם', 'social_youtube' => 'יוטיוב',
    'social_pinterest' => 'פינטרסט', 'social_facebook' => 'פייסבוק', 'contact_email' => 'מייל ליצירת קשר', 'ga_id' => 'Google Analytics (מזהה G-...)',
];
?>
<div class="topbar"><h1>הגדרות</h1></div>
<form method="post">
  <?= csrf_field() ?>
  <div class="grid g2" style="align-items:start">
    <section class="card">
      <h2>רשתות חברתיות</h2>
      <?php foreach (['social_tiktok', 'social_instagram', 'social_youtube', 'social_pinterest', 'social_facebook'] as $f): ?>
        <div class="field"><label for="<?= $f ?>"><?= e($labels[$f]) ?></label><input type="url" id="<?= $f ?>" name="<?= $f ?>" class="ltr" value="<?= e(setting($f, '')) ?>" placeholder="https://"></div>
      <?php endforeach; ?>
      <p class="hint">רשת עם שדה ריק לא תוצג באתר.</p>
    </section>
    <section class="card">
      <h2>כללי</h2>
      <div class="field"><label for="contact_email"><?= e($labels['contact_email']) ?></label><input type="email" id="contact_email" name="contact_email" class="ltr" value="<?= e(setting('contact_email', '')) ?>"></div>
      <div class="field"><label for="ga_id"><?= e($labels['ga_id']) ?></label><input type="text" id="ga_id" name="ga_id" class="ltr" value="<?= e(setting('ga_id', '')) ?>" placeholder="G-XXXXXXXXXX"><div class="hint">לא חובה. אם מפעילים, כדאי לעדכן את מדיניות הפרטיות.</div></div>
      <div class="field"><label class="check"><input type="checkbox" name="show_prices" value="1" <?= setting('show_prices', '1') === '1' ? 'checked' : '' ?>> להציג מחיר בכרטיסי המוצר</label></div>
      <div class="field"><label class="check"><input type="checkbox" name="show_orders" value="1" <?= setting('show_orders', '0') === '1' ? 'checked' : '' ?>> להציג מספר הזמנות בכרטיסי המוצר</label></div>
    </section>
  </div>
  <button class="btn" type="submit">שמירה</button>
</form>
