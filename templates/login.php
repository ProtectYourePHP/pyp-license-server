<?php use PypServer\Config; use PypServer\View; ?>
<div class="auth-head">
  <?= View::icon('key', 48) ?>
  <h1>Sign in to <?= $e(Config::appName()) ?></h1>
</div>
<?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
<div class="Box"><div class="Box-body">
  <form method="post" action="/admin/login" class="fields">
    <?= $csrf() ?>
    <div><label for="email">E-mail</label><input id="email" name="email" type="email" required autofocus value="<?= $e($email) ?>" autocomplete="username"></div>
    <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
  </form>
</div></div>
