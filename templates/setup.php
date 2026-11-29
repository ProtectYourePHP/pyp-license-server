<?php use PypServer\Config; use PypServer\View; ?>
<div class="auth-head">
  <?= View::icon('key', 48) ?>
  <h1>Set up <?= $e(Config::appName()) ?></h1>
  <p>Create the administrator account.</p>
</div>
<?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
<div class="Box"><div class="Box-body">
  <form method="post" action="/admin/setup" class="fields">
    <?= $csrf() ?>
    <div>
      <label for="token">Setup token</label>
      <input id="token" name="token" type="text" required class="mono" spellcheck="false" autocomplete="off" aria-describedby="token-hint">
      <span class="hint" id="token-hint">Proves you own this server. Find it in <code><?= $e($tokenFile) ?></code>.</span>
    </div>
    <div><label for="email">E-mail</label><input id="email" name="email" type="email" required value="<?= $e($email) ?>" autocomplete="username"></div>
    <div><label for="password">Password</label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="password-hint"><span class="hint" id="password-hint">At least 12 characters.</span></div>
    <div><label for="password2">Repeat password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
    <button class="btn btn-primary btn-block" type="submit">Create administrator</button>
  </form>
</div></div>
