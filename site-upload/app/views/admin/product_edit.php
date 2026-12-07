<?php
/** @var ?array $product @var array $errors @var array $cats @var int $clicks7 */
$p = $product ?? [];
$v = fn($k, $d = '') => e(isset($p[$k]) && $p[$k] !== null ? (string)$p[$k] : $d);
$tr = $p['translations'] ?? [];
$img = image_src($p['image_url'] ?? null);
$id = $p['id'] ?? null;
$langLabels = ['en' => 'English', 'he' => 'עברית', 'ar' => 'العربية'];
?>
<div class="topbar">
  <h1><?= e($title) ?></h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if ($id): ?><a class="btn btn-light" href="<?= e(url('go/' . $id)) ?>" target="_blank" rel="noopener">בדיקת הקישור ↗</a><?php endif; ?>
    <a class="btn btn-light" href="<?= e(url('admin/products')) ?>">חזרה לרשימה</a>
  </div>
</div>

<?php if ($errors): ?><div class="flash error" role="alert"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="grid" style="grid-template-columns:minmax(0,2fr) minmax(260px,1fr);align-items:start">
    <div>
      <section class="card">
        <h2>טקסטים בשלוש השפות</h2>
        <div class="tabs" role="tablist" aria-label="שפה">
          <?php foreach (LANGS as $i => $l): ?>
            <button type="button" role="tab" id="tab-<?= $l ?>" aria-controls="panel-<?= $l ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($langLabels[$l]) ?> <?= !empty($tr[$l]['title']) ? '✓' : '' ?></button>
          <?php endforeach; ?>
        </div>
        <?php foreach (LANGS as $i => $l): $dir = is_rtl($l) ? 'rtl' : 'ltr'; ?>
          <div class="tabpanel" role="tabpanel" id="panel-<?= $l ?>" aria-labelledby="tab-<?= $l ?>" <?= $i ? 'hidden' : '' ?>>
            <div class="field"><label for="title_<?= $l ?>">כותרת<?= $l === 'en' ? ' (חובה לפרסום)' : '' ?></label><input type="text" id="title_<?= $l ?>" name="title_<?= $l ?>" dir="<?= $dir ?>" maxlength="255" value="<?= e($tr[$l]['title'] ?? '') ?>"></div>
            <div class="field"><label for="description_<?= $l ?>">תיאור קצר</label><textarea id="description_<?= $l ?>" name="description_<?= $l ?>" dir="<?= $dir ?>"><?= e($tr[$l]['description'] ?? '') ?></textarea><div class="hint">נשמר לשימוש עתידי, למשל בעמוד מוצר או בפוסטים.</div></div>
            <div class="field"><label for="badge_<?= $l ?>">תווית על התמונה</label><input type="text" id="badge_<?= $l ?>" name="badge_<?= $l ?>" dir="<?= $dir ?>" maxlength="60" value="<?= e($tr[$l]['badge'] ?? '') ?>" placeholder="<?= $l === 'en' ? 'Top pick' : ($l === 'he' ? 'הבחירה שלנו' : 'اختيارنا') ?>"><div class="hint">לא חובה. מופיעה בפינת התמונה בכרטיס.</div></div>
          </div>
        <?php endforeach; ?>
        <p class="hint">שפה בלי כותרת תוצג באנגלית באתר.</p>
      </section>

      <section class="card">
        <h2>קישור ופרטי מוצר</h2>
        <div class="field"><label for="affiliate_url">קישור השותפים (חובה)</label><input type="url" id="affiliate_url" name="affiliate_url" class="ltr" required value="<?= $v('affiliate_url') ?>" placeholder="https://s.click.aliexpress.com/e/..."><div class="hint">הקישור מ-AliExpress Portals. הקליקים עליו נספרים דרך האתר.</div></div>
        <div class="row">
          <div class="field"><label for="external_id">מזהה המוצר בעליאקספרס</label><input type="text" id="external_id" name="external_id" class="ltr" value="<?= $v('external_id') ?>" placeholder="1005006123456789"><div class="hint">משמש את n8n כדי לא ליצור את אותו מוצר פעמיים.</div></div>
          <div class="field"><label for="source">מקור</label><input type="text" id="source" name="source" class="ltr" value="<?= $v('source', 'aliexpress') ?>"></div>
        </div>
        <div class="row">
          <div class="field"><label for="price_from">מחיר החל מ-</label><input type="number" step="0.01" min="0" id="price_from" name="price_from" class="ltr" value="<?= $v('price_from') ?>"></div>
          <div class="field"><label for="currency">מטבע</label><select id="currency" name="currency"><?php foreach (['USD', 'ILS', 'EUR', 'GBP'] as $c): ?><option <?= ($p['currency'] ?? 'USD') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="price_ils">מחיר בשקלים (₪)</label><input type="number" step="0.01" min="0" id="price_ils" name="price_ils" class="ltr" value="<?= $v('price_ils') ?>"><div class="hint">המחיר האמיתי בעליאקספרס למשלוח לישראל. מוצג באתר בעברית.</div></div>
          <div class="field"><label for="rating">דירוג (0–5)</label><input type="number" step="0.1" min="0" max="5" id="rating" name="rating" class="ltr" value="<?= $v('rating') ?>"></div>
          <div class="field"><label for="orders_count">מספר הזמנות</label><input type="number" min="0" id="orders_count" name="orders_count" class="ltr" value="<?= $v('orders_count') ?>"></div>
        </div>
        <div class="row">
          <div class="field"><label for="age_min">גיל מינימלי</label><input type="number" min="0" max="18" id="age_min" name="age_min" class="ltr" value="<?= $v('age_min') ?>"></div>
          <div class="field"><label for="age_max">גיל מקסימלי</label><input type="number" min="0" max="18" id="age_max" name="age_max" class="ltr" value="<?= $v('age_max') ?>"><div class="hint">ריק = "ומעלה", למשל 8+.</div></div>
          <div class="field"><label for="category_id">קטגוריה</label><select id="category_id" name="category_id"><option value="">בלי קטגוריה</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)($p['category_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="field"><label for="notes">הערות פנימיות</label><textarea id="notes" name="notes" style="min-height:70px"><?= $v('notes') ?></textarea><div class="hint">לא מוצג באתר.</div></div>
      </section>
    </div>

    <div>
      <section class="card">
        <h2>פרסום</h2>
        <div class="field"><label for="status">סטטוס</label><select id="status" name="status"><option value="draft" <?= ($p['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>טיוטה (לא מוצג באתר)</option><option value="published" <?= ($p['status'] ?? '') === 'published' ? 'selected' : '' ?>>מפורסם</option></select></div>
        <div class="field"><label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($p['featured']) ? 'checked' : '' ?>> מומלץ (מופיע ראשון)</label></div>
        <div class="field"><label for="sort">מיקום ברשימה</label><input type="number" id="sort" name="sort" class="ltr" value="<?= $v('sort', '0') ?>"><div class="hint">מספר קטן יותר מופיע קודם.</div></div>
        <button class="btn" type="submit" style="width:100%">שמירה</button>
        <?php if ($id): ?><p class="hint" style="margin:12px 0 0">קליקים: <?= (int)($p['clicks'] ?? 0) ?> בסך הכול, <?= (int)$clicks7 ?> בשבוע האחרון.</p><?php endif; ?>
      </section>

      <section class="card">
        <h2>תמונה</h2>
        <?php if ($img): ?><img class="preview-img" src="<?= e($img) ?>" alt="" referrerpolicy="no-referrer" data-preview><?php else: ?><img class="preview-img" alt="" data-preview hidden><?php endif; ?>
        <div class="field" style="margin-top:12px"><label for="image_url">קישור לתמונה</label><input type="text" id="image_url" name="image_url" class="ltr" value="<?= $v('image_url') ?>" placeholder="https://ae01.alicdn.com/kf/..."></div>
        <div class="field"><label class="check"><input type="checkbox" name="download_image" value="1"> לשמור עותק של התמונה בשרת</label><div class="hint">מומלץ, כדי שהתמונה לא תיעלם אם הקישור בעליאקספרס ישתנה.</div></div>
        <div class="field"><label for="image_file">או העלאת קובץ</label><input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif"></div>
      </section>
      <?php if ($id): ?>
      <section class="card danger-zone">
        <h2>מחיקה</h2>
        <button class="btn btn-danger" type="submit" form="delete-form">מחיקת המוצר</button>
      </section>
      <?php endif; ?>
    </div>
  </div>
</form>
<?php if ($id): ?>
<form method="post" id="delete-form" action="<?= e(url('admin/products/' . $id . '/delete')) ?>" data-confirm="למחוק את המוצר לצמיתות? גם הסטטיסטיקה שלו תימחק."><?= csrf_field() ?></form>
<?php endif; ?>
