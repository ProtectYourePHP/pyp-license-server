<?php use PypServer\View; ?>
<div class="PageHead">
  <div><h1>Settings</h1><p class="sub"><?= $e($user['email']) ?></p></div>
</div>
<div class="Settings">
  <?php include __DIR__ . '/_settings_nav.php'; ?>
  <div class="Settings-main">
    <form method="post" action="/admin/account">
      <?= $csrf() ?>
      <div class="Subhead"><h2>Change password</h2></div>
      <?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
      <div class="fields">
        <div><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
        <div class="form-row">
          <div><label for="password">New password</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="password-hint"><span class="hint" id="password-hint">At least 12 characters.</span></div>
          <div><label for="password2">Repeat new password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
        </div>
        <button class="btn btn-primary" type="submit">Change password</button>
      </div>
    </form>

    <div class="Box">
      <div class="Box-header"><h2 class="Box-title">Sessions</h2></div>
      <div class="Box-row">
        <div class="text"><b>Sign out other sessions</b><span>Signs you out on all other browsers and devices.</span></div>
        <form method="post" action="/admin/account/sessions"><?= $csrf() ?><button class="btn" type="submit">Sign out other sessions</button></form>
      </div>
    </div>
  </div>
</div>
