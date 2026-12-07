<div class="topbar"><h1>עמודים</h1><a class="btn" href="<?= e(url('admin/pages/new')) ?>">+ עמוד חדש</a></div>
<section class="card">
  <div class="table-wrap"><table>
    <thead><tr><th>כותרת</th><th>כתובת</th><th>בתחתית האתר</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pages as $pg): ?>
      <tr>
        <td><?= e($pg['title'] ?? $pg['slug']) ?></td>
        <td class="ltr"><a href="<?= e(url('page/' . $pg['slug'])) ?>" target="_blank" rel="noopener">/page/<?= e($pg['slug']) ?></a></td>
        <td><?= $pg['in_footer'] ? 'כן' : 'לא' ?></td>
        <td><a class="btn btn-sm btn-light" href="<?= e(url('admin/pages/' . $pg['id'])) ?>">עריכה</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">עמודי "גילוי נאות" ו"מדיניות פרטיות" נוצרו עם טקסט התחלתי. כדאי לעבור עליהם, ואת מדיניות הפרטיות רצוי לבדוק עם עורך דין.</p>
</section>
