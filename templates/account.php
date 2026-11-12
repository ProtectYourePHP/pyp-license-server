<div class="head"><div><h1>Account</h1><p class="sub"><?= $e($user['email']) ?></p></div></div>
<div class="card" style="max-width:520px">
  <h2>Change password</h2>
  <?php if ($error): ?><div class="error" role="alert"><?= $e($error) ?></div><?php endif; ?>
  <form method="post" action="/admin/account">
    <?= $csrf() ?>
    <div class="field"><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
    <div class="field"><label for="password">New password <span class="hint">(at least 12 characters)</span></label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"></div>
    <div class="field"><label for="password2">Repeat new password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
    <button class="btn primary" type="submit">Change password</button>
  </form>
</div>
