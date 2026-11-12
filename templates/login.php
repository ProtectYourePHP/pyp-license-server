<?php use PypServer\Config; use PypServer\View; ?>
<div class="auth-brand">
  <span class="mark">PYP</span>
  <h1>Sign in</h1>
  <p><?= $e(Config::appName()) ?></p>
</div>
<div class="card">
  <div class="card-body">
    <?php if ($error): ?><div class="error" role="alert"><?= View::icon('alert') ?><?= $e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/login" class="fields">
      <?= $csrf() ?>
      <div><label for="email">E-mail</label><input id="email" name="email" type="email" required autofocus value="<?= $e($email) ?>" autocomplete="username"></div>
      <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn primary block" type="submit">Continue</button>
    </form>
  </div>
</div>
