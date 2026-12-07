<?php
/** @var array $keys @var array $defaults */
$labels = [
    'hero_badge' => 'תגית מעל הכותרת', 'hero_title_a' => 'כותרת ראשית (החלק הראשון)', 'hero_title_highlight' => 'המילה המודגשת בכותרת',
    'hero_lead' => 'טקסט מתחת לכותרת', 'picks_kicker' => 'תגית מעל "ההמלצות"', 'picks_title' => 'כותרת אזור המוצרים',
    'ages_title' => 'כותרת "לפי גיל"', 'ages_lead' => 'טקסט "לפי גיל"', 'how_title' => 'כותרת "איך אנחנו בוחרים"', 'how_lead' => 'טקסט "איך אנחנו בוחרים"',
    'follow_title' => 'כותרת אזור הרשתות', 'follow_lead' => 'טקסט אזור הרשתות', 'footer_disclosure' => 'הצהרת שותפים בתחתית',
    'meta_title' => 'כותרת לגוגל (Title)', 'meta_description' => 'תיאור לגוגל (Description)',
];
$langLabels = ['en' => 'English', 'he' => 'עברית', 'ar' => 'العربية'];
$long = ['hero_lead', 'how_lead', 'follow_lead', 'footer_disclosure', 'meta_description', 'ages_lead'];
?>
<div class="topbar"><h1>טקסטים באתר</h1></div>
<p class="hint" style="margin-top:-12px;margin-bottom:18px">שדה ריק = הטקסט שמופיע כרגע באפור. שינוי כאן מחליף את הטקסט באתר מיד.</p>
<form method="post">
  <?= csrf_field() ?>
  <div class="tabs" role="tablist" aria-label="שפה">
    <?php foreach (LANGS as $i => $l): ?>
      <button type="button" role="tab" id="tab-<?= $l ?>" aria-controls="panel-<?= $l ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($langLabels[$l]) ?></button>
    <?php endforeach; ?>
  </div>
  <?php foreach (LANGS as $i => $l): $dir = is_rtl($l) ? 'rtl' : 'ltr'; ?>
    <section class="card tabpanel" role="tabpanel" id="panel-<?= $l ?>" aria-labelledby="tab-<?= $l ?>" <?= $i ? 'hidden' : '' ?>>
      <?php foreach ($keys as $k): $cur = setting("text_{$k}_{$l}", ''); ?>
        <div class="field">
          <label for="<?= $k ?>_<?= $l ?>"><?= e($labels[$k] ?? $k) ?></label>
          <?php if (in_array($k, $long, true)): ?>
            <textarea id="<?= $k ?>_<?= $l ?>" name="<?= $k ?>_<?= $l ?>" dir="<?= $dir ?>" style="min-height:80px" placeholder="<?= e($defaults[$l][$k] ?? '') ?>"><?= e($cur) ?></textarea>
          <?php else: ?>
            <input type="text" id="<?= $k ?>_<?= $l ?>" name="<?= $k ?>_<?= $l ?>" dir="<?= $dir ?>" value="<?= e($cur) ?>" placeholder="<?= e($defaults[$l][$k] ?? '') ?>">
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  <button class="btn" type="submit">שמירת כל הטקסטים</button>
</form>
