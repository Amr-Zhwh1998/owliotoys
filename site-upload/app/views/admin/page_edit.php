<?php
/** @var ?array $page @var ?string $error */
$pg = $page ?? ['slug' => '', 'in_footer' => 1, 'sort' => 0, 'translations' => []];
$tr = $pg['translations'] ?? [];
$id = $pg['id'] ?? null;
$langLabels = ['en' => 'English', 'he' => 'עברית', 'ar' => 'العربية'];
?>
<div class="topbar"><h1><?= e($title) ?></h1><a class="btn btn-light" href="<?= e(url('admin/pages')) ?>">חזרה לעמודים</a></div>
<?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post">
  <?= csrf_field() ?>
  <section class="card">
    <div class="row">
      <div class="field"><label for="slug">מזהה באנגלית (חלק מהכתובת)</label><input type="text" id="slug" name="slug" class="ltr" required value="<?= e($pg['slug']) ?>" placeholder="about-us"></div>
      <div class="field"><label for="sort">סדר</label><input type="number" id="sort" name="sort" class="ltr" value="<?= e((string)$pg['sort']) ?>"></div>
      <div class="field" style="align-self:end"><label class="check"><input type="checkbox" name="in_footer" value="1" <?= !empty($pg['in_footer']) ? 'checked' : '' ?>> להציג קישור בתחתית האתר</label></div>
    </div>
  </section>
  <section class="card">
    <div class="tabs" role="tablist" aria-label="שפה">
      <?php foreach (LANGS as $i => $l): ?>
        <button type="button" role="tab" id="tab-<?= $l ?>" aria-controls="panel-<?= $l ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($langLabels[$l]) ?></button>
      <?php endforeach; ?>
    </div>
    <?php foreach (LANGS as $i => $l): $dir = is_rtl($l) ? 'rtl' : 'ltr'; ?>
      <div class="tabpanel" role="tabpanel" id="panel-<?= $l ?>" aria-labelledby="tab-<?= $l ?>" <?= $i ? 'hidden' : '' ?>>
        <div class="field"><label for="title_<?= $l ?>">כותרת<?= $l === 'en' ? ' (חובה)' : '' ?></label><input type="text" id="title_<?= $l ?>" name="title_<?= $l ?>" dir="<?= $dir ?>" value="<?= e($tr[$l]['title'] ?? '') ?>"></div>
        <div class="field"><label for="body_<?= $l ?>">תוכן</label><textarea id="body_<?= $l ?>" name="body_<?= $l ?>" dir="<?= $dir ?>" style="min-height:360px"><?= e($tr[$l]['body'] ?? '') ?></textarea></div>
      </div>
    <?php endforeach; ?>
    <p class="hint">עיצוב טקסט: שורה ריקה = פסקה חדשה · <code>## כותרת</code> · <code>- פריט ברשימה</code> · <code>**מודגש**</code> · <code>[טקסט](https://...)</code></p>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button class="btn" type="submit">שמירה</button>
      <?php if ($id): ?><a class="btn btn-light" href="<?= e(url('page/' . $pg['slug'])) ?>" target="_blank" rel="noopener">צפייה באתר ↗</a><?php endif; ?>
    </div>
  </section>
</form>
<?php if ($id): ?>
<form method="post" data-confirm="למחוק את העמוד?" class="card danger-zone">
  <?= csrf_field() ?><input type="hidden" name="delete" value="1"><button class="btn btn-danger btn-sm" type="submit">מחיקת העמוד</button>
</form>
<?php endif; ?>
