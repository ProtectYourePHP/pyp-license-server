<?php use PypServer\View; ?>
<div class="page-head">
  <div><h1>Account</h1><p class="sub"><?= $e($user['email']) ?></p></div>
</div>
<form method="post" action="/admin/account" class="card" style="max-width:820px">
  <?= $csrf() ?>
  <?php if ($error): ?><div class="card-body" style="padding-bottom:0"><div class="error" role="alert"><?= View::icon('alert') ?><?= $e($error) ?></div></div><?php endif; ?>
  <section class="form-section">
    <div><h3>Password</h3><p>Use at least 12 characters. You stay signed in after changing it.</p></div>
    <div class="fields">
      <div><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
      <div class="row">
        <div><label for="password">New password</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"></div>
        <div><label for="password2">Repeat new password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
      </div>
    </div>
  </section>
  <div class="card-foot"><button class="btn primary" type="submit">Change password</button></div>
</form>
