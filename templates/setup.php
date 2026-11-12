<?php use PypServer\Config; use PypServer\View; ?>
<div class="auth-brand">
  <span class="mark">PYP</span>
  <h1>Set up your license server</h1>
  <p>Create the administrator account for <?= $e(Config::appName()) ?>.</p>
</div>
<div class="card">
  <div class="card-body">
    <?php if ($error): ?><div class="error" role="alert"><?= View::icon('alert') ?><?= $e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/setup" class="fields" autocomplete="off">
      <?= $csrf() ?>
      <div>
        <label for="token">Setup token</label>
        <input id="token" name="token" type="text" required class="mono" spellcheck="false">
        <span class="hint">Proves you own this server. Find it in <code><?= $e($tokenFile) ?></code>.</span>
      </div>
      <div><label for="email">E-mail</label><input id="email" name="email" type="email" required value="<?= $e($email) ?>" autocomplete="username"></div>
      <div><label for="password">Password</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"><span class="hint">At least 12 characters.</span></div>
      <div><label for="password2">Repeat password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
      <button class="btn primary block" type="submit">Create administrator</button>
    </form>
  </div>
</div>
