<?php
/** @var array $keys @var ?string $newKey */
$base = full_url('api/v1');
$example = json_encode([
    'external_id' => '1005006123456789',
    'affiliate_url' => 'https://s.click.aliexpress.com/e/_DmXXXXX',
    'image_url' => 'https://ae01.alicdn.com/kf/XXXX.jpg',
    'download_image' => true,
    'price_from' => 24.90,
    'currency' => 'USD',
    'rating' => 4.8,
    'orders_count' => 5300,
    'age_min' => 3,
    'age_max' => 8,
    'category' => 'building',
    'status' => 'draft',
    'featured' => false,
    'translations' => [
        'en' => ['title' => 'Magnetic Tiles 100-Piece Set', 'description' => 'Bright tiles with strong magnets.', 'badge' => 'Top pick'],
        'he' => ['title' => 'ערכת אריחים מגנטיים 100 חלקים', 'description' => 'אריחים צבעוניים עם מגנטים חזקים.'],
        'ar' => ['title' => 'مجموعة بلاطات مغناطيسية 100 قطعة'],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="topbar"><h1>API ו-n8n</h1></div>

<?php if ($newKey): ?>
  <section class="card" style="border:2px solid var(--sun)">
    <h2>המפתח החדש שלך</h2>
    <p style="margin-top:0">העתיקו אותו עכשיו ושמרו אותו במקום בטוח, למשל ב-Credentials של n8n. <b>הוא לא יוצג שוב.</b></p>
    <div class="keybox" id="newkey"><?= e($newKey) ?></div>
    <p><button class="btn btn-light btn-sm" type="button" data-copy="#newkey">העתקה</button></p>
  </section>
<?php endif; ?>

<div class="grid g2" style="align-items:start">
  <section class="card">
    <h2>מפתחות API</h2>
    <?php if (!$keys): ?><p class="empty">עוד אין מפתחות. צרו מפתח כדי לחבר את n8n.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>שם</th><th>מתחיל ב-</th><th>שימוש אחרון</th><th></th></tr></thead><tbody>
    <?php foreach ($keys as $k): ?>
      <tr>
        <td><?= e($k['name']) ?><?= $k['revoked'] ? ' <span class="pill draft">בוטל</span>' : '' ?></td>
        <td class="ltr" style="text-align:right"><code><?= e($k['key_prefix']) ?>…</code></td>
        <td class="ltr" style="text-align:right"><?= $k['last_used_at'] ? e(date('d/m H:i', strtotime($k['last_used_at'] . ' UTC'))) : '—' ?></td>
        <td><?php if (!$k['revoked']): ?><form method="post" action="<?= e(url('admin/api/' . $k['id'] . '/revoke')) ?>" data-confirm="לבטל את המפתח? כל מה שמשתמש בו יפסיק לעבוד."><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">ביטול</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <form method="post" class="filters" style="margin-top:14px">
      <?= csrf_field() ?>
      <div><label for="name">שם למפתח</label><input type="text" id="name" name="name" value="n8n" maxlength="100"></div>
      <button class="btn" type="submit">יצירת מפתח</button>
    </form>
  </section>

  <section class="card">
    <h2>איך מחברים ב-n8n</h2>
    <ol style="margin:0;padding-inline-start:20px;line-height:1.8">
      <li>ב-n8n נכנסים ל-<b>Credentials</b> ויוצרים <b>Header Auth</b>.</li>
      <li><b>Name:</b> <code>X-API-Key</code> · <b>Value:</b> המפתח שיצרתם.</li>
      <li>בכל workflow מוסיפים צומת <b>HTTP Request</b>, ובוחרים ב-Authentication את Generic Credential Type ואז Header Auth.</li>
      <li>כתובת הבסיס: <code><?= e($base) ?></code></li>
      <li>בשביל לבדוק שהחיבור עובד: <code>GET <?= e($base) ?>/ping</code></li>
    </ol>
  </section>
</div>

<section class="card">
  <h2>נקודות הקצה (Endpoints)</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>שיטה</th><th>כתובת</th><th>מה זה עושה</th></tr></thead>
    <tbody>
      <tr><td><code>GET</code></td><td class="ltr"><code>/ping</code></td><td>בדיקת חיבור ומפתח.</td></tr>
      <tr><td><code>GET</code></td><td class="ltr"><code>/products?status=&amp;category=&amp;search=&amp;page=&amp;per_page=&amp;sort=clicks&amp;updated_since=</code></td><td>רשימת מוצרים עם סינון ועימוד (עד 100 בעמוד).</td></tr>
      <tr><td><code>GET</code></td><td class="ltr"><code>/products/{id}</code></td><td>מוצר אחד.</td></tr>
      <tr><td><code>GET</code></td><td class="ltr"><code>/products/external/{external_id}</code></td><td>חיפוש מוצר לפי המזהה שלו בעליאקספרס.</td></tr>
      <tr><td><code>POST</code></td><td class="ltr"><code>/products</code></td><td><b>יצירה או עדכון.</b> אם <code>external_id</code> כבר קיים, המוצר מתעדכן ולא נוצר כפול. מחזיר 201 ביצירה ו-200 בעדכון.</td></tr>
      <tr><td><code>POST</code></td><td class="ltr"><code>/products/bulk</code></td><td>עד 100 מוצרים בבקשה אחת: <code>{"products": [...]}</code>. מחזיר תוצאה לכל מוצר.</td></tr>
      <tr><td><code>PATCH</code></td><td class="ltr"><code>/products/{id}</code></td><td>עדכון חלקי. רק השדות שנשלחו משתנים.</td></tr>
      <tr><td><code>POST</code></td><td class="ltr"><code>/products/{id}/publish</code></td><td>פרסום (צריך כותרת באנגלית).</td></tr>
      <tr><td><code>POST</code></td><td class="ltr"><code>/products/{id}/unpublish</code></td><td>החזרה לטיוטה.</td></tr>
      <tr><td><code>DELETE</code></td><td class="ltr"><code>/products/{id}</code></td><td>מחיקה.</td></tr>
      <tr><td><code>GET</code></td><td class="ltr"><code>/categories</code></td><td>רשימת הקטגוריות והמזהים שלהן.</td></tr>
      <tr><td><code>GET</code></td><td class="ltr"><code>/stats?days=30</code></td><td>קליקים לפי יום ושפה, והמוצרים הכי פופולריים. לסוכן האנליסט.</td></tr>
    </tbody>
  </table></div>
  <p class="hint">אם השרת חוסם PATCH או DELETE, אפשר לשלוח POST עם הכותרת <code>X-HTTP-Method-Override: PATCH</code>.</p>
</section>

<section class="card">
  <h2>דוגמה: הוספת מוצר מ-n8n</h2>
  <p style="margin-top:0">צומת HTTP Request עם Method: <code>POST</code>, URL: <code><?= e($base) ?>/products</code>, Body Content Type: JSON:</p>
  <pre><?= e($example) ?></pre>
  <p class="hint">שדות חובה: <code>affiliate_url</code> וכותרת אחת לפחות. מומלץ לשלוח <code>status: "draft"</code>, לבדוק את המוצר כאן, ולפרסם. <code>download_image: true</code> שומר עותק של התמונה בשרת.</p>
  <h2 style="margin-top:22px">בדיקה מהטרמינל (curl)</h2>
  <pre>curl <?= e($base) ?>/ping -H "X-API-Key: owl_..."</pre>
</section>
