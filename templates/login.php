<?php use PypServer\Config; ?>
<div class="auth">
  <div class="brand"><span class="logo">PYP</span><?= $e(Config::appName()) ?></div>
  <div class="card">
    <h1>Sign in</h1>
    <p class="sub">Manage projects and licenses.</p>
    <?php if ($error): ?><div class="error" role="alert"><?= $e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/login">
      <?= $csrf() ?>
      <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required autofocus value="<?= $e($email) ?>" autocomplete="username"></div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn primary" type="submit">Sign in</button>
    </form>
  </div>
</div>
