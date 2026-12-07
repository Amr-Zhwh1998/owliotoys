<?php
/** @var array $rows @var int $total @var int $page @var int $pages @var array $f @var array $cats */
$qs = function (array $over) use ($f) {
    return '?' . http_build_query(array_filter(array_merge($f, $over), fn($v) => $v !== '' && $v !== null));
};
?>
<div class="topbar">
  <h1>מוצרים <span class="hint" style="font-size:16px">(<?= (int)$total ?>)</span></h1>
  <a class="btn" href="<?= e(url('admin/products/new')) ?>">+ מוצר חדש</a>
</div>

<form class="card filters" method="get" role="search">
  <div><label for="q">חיפוש</label><input id="q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="שם מוצר או מזהה עליאקספרס"></div>
  <div><label for="status">סטטוס</label><select id="status" name="status"><option value="">הכול</option><option value="published" <?= $f['status'] === 'published' ? 'selected' : '' ?>>מפורסם</option><option value="draft" <?= $f['status'] === 'draft' ? 'selected' : '' ?>>טיוטה</option></select></div>
  <div><label for="cat">קטגוריה</label><select id="cat" name="cat"><option value="">הכול</option><?php foreach ($cats as $c): ?><option value="<?= e($c['slug']) ?>" <?= $f['cat'] === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?><option value="none" <?= $f['cat'] === 'none' ? 'selected' : '' ?>>בלי קטגוריה</option></select></div>
  <div><label for="sort">מיון</label><select id="sort" name="sort"><option value="">עודכנו לאחרונה</option><option value="sort" <?= $f['sort'] === 'sort' ? 'selected' : '' ?>>הסדר באתר</option><option value="clicks" <?= $f['sort'] === 'clicks' ? 'selected' : '' ?>>הכי הרבה קליקים</option><option value="price" <?= $f['sort'] === 'price' ? 'selected' : '' ?>>מחיר</option><option value="title" <?= $f['sort'] === 'title' ? 'selected' : '' ?>>שם</option></select></div>
  <button class="btn btn-light" type="submit">סינון</button>
</form>

<form method="post" class="card" id="bulk-form">
  <?= csrf_field() ?>
  <?php if (!$rows): ?>
    <p class="empty">לא נמצאו מוצרים. <a href="<?= e(url('admin/products/new')) ?>">הוסיפו מוצר</a>, או שלחו מוצרים מ-n8n דרך ה-API.</p>
  <?php else: ?>
  <div class="filters" style="margin-bottom:12px">
    <div style="flex:0 1 260px"><label for="bulk">פעולה על המסומנים</label>
      <select id="bulk" name="bulk"><option value="publish">פרסום</option><option value="draft">העברה לטיוטה</option><option value="feature">סימון כמומלץ</option><option value="unfeature">ביטול מומלץ</option><option value="delete">מחיקה</option></select></div>
    <button class="btn btn-light" type="submit" data-confirm-bulk>ביצוע</button>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th><input type="checkbox" aria-label="סימון הכול" data-check-all></th><th></th><th>מוצר</th><th>קטגוריה</th><th>גיל</th><th>מחיר</th><th>קליקים</th><th>שפות</th><th>סטטוס</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $img = image_src($r['image_url']); ?>
      <tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" aria-label="סימון <?= e($r['title']) ?>"></td>
        <td><?php if ($img): ?><img class="thumb" src="<?= e($img) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="thumb"></span><?php endif; ?></td>
        <td><a href="<?= e(url('admin/products/' . $r['id'])) ?>" style="font-weight:600"><?= e($r['title']) ?></a><?php if ($r['external_id']): ?><div class="hint ltr" style="text-align:right"><?= e($r['external_id']) ?></div><?php endif; ?></td>
        <td><?= e($r['cat_slug'] ?? '—') ?></td>
        <td class="ltr" style="text-align:right"><?= e(age_label($r['age_min'] !== null ? (int)$r['age_min'] : null, $r['age_max'] !== null ? (int)$r['age_max'] : null) ?: '—') ?></td>
        <td class="ltr" style="text-align:right"><?= e($r['price_from'] !== null ? money((float)$r['price_from'], $r['currency']) : '—') ?></td>
        <td><?= (int)$r['clicks'] ?></td>
        <td class="langs-ok"><span class="<?= $r['has_en'] ? 'on' : '' ?>">EN</span><span class="<?= $r['has_he'] ? 'on' : '' ?>">עב</span><span class="<?= $r['has_ar'] ? 'on' : '' ?>">عر</span></td>
        <td><span class="pill <?= $r['status'] === 'published' ? 'pub' : 'draft' ?>"><?= $r['status'] === 'published' ? 'מפורסם' : 'טיוטה' ?></span><?php if ($r['featured']): ?> <span class="pill feat">מומלץ</span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="עמודים"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="btn btn-sm <?= $i === $page ? '' : 'btn-light' ?>" href="<?= e($qs(['page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></nav>
  <?php endif; ?>
  <?php endif; ?>
</form>
