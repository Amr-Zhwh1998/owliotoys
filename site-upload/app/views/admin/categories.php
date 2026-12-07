<?php
/** @var array $cats @var ?array $edit */
$e = $edit ?? [];
$tr = $e['translations'] ?? [];
$langLabels = ['en' => 'English', 'he' => 'עברית', 'ar' => 'العربية'];
?>
<div class="topbar"><h1>קטגוריות</h1></div>
<div class="grid g2" style="align-items:start">
  <section class="card">
    <h2>כל הקטגוריות</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>צבע</th><th>שם</th><th>מזהה</th><th>מוצרים</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><span style="display:inline-block;width:28px;height:28px;border-radius:8px;background:<?= e($c['color']) ?>;box-shadow:inset 0 0 0 5px <?= e($c['tint']) ?>"></span></td>
          <td><?= e($c['name']) ?></td><td class="ltr"><?= e($c['slug']) ?></td><td><?= (int)$c['product_count'] ?></td>
          <td><a class="btn btn-sm btn-light" href="<?= e(url('admin/categories/' . $c['id'])) ?>">עריכה</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint">הקטגוריות מופיעות בתפריט האתר ובכפתורי הסינון. ב-API מזהים קטגוריה לפי המזהה באנגלית, למשל <code>building</code>.</p>
  </section>

  <section class="card">
    <h2><?= $edit ? 'עריכת קטגוריה' : 'קטגוריה חדשה' ?></h2>
    <form method="post" action="<?= e(url('admin/categories' . ($edit ? '/' . $edit['id'] : ''))) ?>">
      <?= csrf_field() ?>
      <div class="row">
        <div class="field"><label for="slug">מזהה באנגלית</label><input type="text" id="slug" name="slug" class="ltr" required value="<?= e($e['slug'] ?? '') ?>" placeholder="puzzles"></div>
        <div class="field"><label for="sort">סדר</label><input type="number" id="sort" name="sort" class="ltr" value="<?= e((string)($e['sort'] ?? 0)) ?>"></div>
      </div>
      <div class="row">
        <div class="field"><label for="color">צבע ראשי</label><input type="color" id="color" name="color" value="<?= e($e['color'] ?? '#FF6B5B') ?>" style="width:100%;height:42px"></div>
        <div class="field"><label for="tint">צבע רקע בהיר</label><input type="color" id="tint" name="tint" value="<?= e($e['tint'] ?? '#FFE4E0') ?>" style="width:100%;height:42px"></div>
      </div>
      <?php foreach (LANGS as $l): $dir = is_rtl($l) ? 'rtl' : 'ltr'; ?>
        <fieldset style="border:0;padding:0;margin:0 0 6px">
          <legend style="font-weight:700;margin-bottom:8px"><?= e($langLabels[$l]) ?></legend>
          <div class="field"><label for="name_<?= $l ?>">שם<?= $l === 'en' ? ' (חובה)' : '' ?></label><input type="text" id="name_<?= $l ?>" name="name_<?= $l ?>" dir="<?= $dir ?>" value="<?= e($tr[$l]['name'] ?? '') ?>"></div>
          <div class="field"><label for="desc_<?= $l ?>">תיאור</label><input type="text" id="desc_<?= $l ?>" name="desc_<?= $l ?>" dir="<?= $dir ?>" value="<?= e($tr[$l]['description'] ?? '') ?>"></div>
        </fieldset>
      <?php endforeach; ?>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn" type="submit">שמירה</button>
        <?php if ($edit): ?><a class="btn btn-light" href="<?= e(url('admin/categories')) ?>">ביטול</a><?php endif; ?>
      </div>
    </form>
    <?php if ($edit): ?>
      <form method="post" action="<?= e(url('admin/categories/' . $edit['id'] . '/delete')) ?>" data-confirm="למחוק את הקטגוריה? המוצרים שלה יישארו, אבל בלי קטגוריה." style="margin-top:16px">
        <?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit">מחיקת הקטגוריה</button>
      </form>
    <?php endif; ?>
  </section>
</div>
