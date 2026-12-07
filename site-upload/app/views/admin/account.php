<?php /** @var array $users @var array $user */ ?>
<div class="topbar"><h1>חשבון ומנהלים</h1></div>
<div class="grid g2" style="align-items:start">
  <section class="card">
    <h2>החלפת סיסמה</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="field"><label for="current">סיסמה נוכחית</label><input type="password" id="current" name="current" class="ltr" autocomplete="current-password" required></div>
      <div class="field"><label for="new">סיסמה חדשה (10 תווים לפחות)</label><input type="password" id="new" name="new" class="ltr" autocomplete="new-password" minlength="10" required></div>
      <div class="field"><label for="confirm">שוב הסיסמה החדשה</label><input type="password" id="confirm" name="confirm" class="ltr" autocomplete="new-password" minlength="10" required></div>
      <button class="btn" type="submit">עדכון סיסמה</button>
    </form>
  </section>
  <section class="card">
    <h2>מנהלים</h2>
    <table><thead><tr><th>מייל</th><th>כניסה אחרונה</th><th></th></tr></thead><tbody>
    <?php foreach ($users as $u): ?>
      <tr><td class="ltr" style="text-align:right"><?= e($u['email']) ?></td><td class="ltr" style="text-align:right"><?= $u['last_login_at'] ? e(date('d/m/Y H:i', strtotime($u['last_login_at'] . ' UTC'))) : '—' ?></td>
      <td><?php if ((int)$u['id'] !== (int)$user['id']): ?>
        <form method="post" data-confirm="להסיר את המנהל?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="uid" value="<?= (int)$u['id'] ?>"><input type="hidden" name="current" value="" data-ask-password><button class="btn btn-sm btn-danger" type="submit">הסרה</button></form>
      <?php else: ?><span class="hint">את/ה</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <h2 style="margin-top:22px">הוספת מנהל</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_user">
      <div class="field"><label for="email">מייל</label><input type="email" id="email" name="email" class="ltr" required></div>
      <div class="field"><label for="new_user_pass">סיסמה למנהל החדש</label><input type="password" id="new_user_pass" name="new_user_pass" class="ltr" minlength="10" autocomplete="new-password" required></div>
      <div class="field"><label for="current2">הסיסמה שלך (לאישור)</label><input type="password" id="current2" name="current" class="ltr" autocomplete="current-password" required></div>
      <button class="btn btn-light" type="submit">הוספה</button>
    </form>
  </section>
</div>
