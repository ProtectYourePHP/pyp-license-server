<?php use PypServer\Config; ?>
<div class="auth">
  <div class="brand"><span class="logo">PYP</span><?= $e(Config::appName()) ?></div>
  <div class="card">
    <h1>Set up the license server</h1>
    <p class="sub">Create the administrator account. To prove you own this server, enter the token from
      <code><?= $e($tokenFile) ?></code>.</p>
    <?php if ($error): ?><div class="error" role="alert"><?= $e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/setup" autocomplete="off">
      <?= $csrf() ?>
      <div class="field"><label for="token">Setup token</label><input id="token" name="token" type="text" required class="mono" spellcheck="false"></div>
      <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required value="<?= $e($email) ?>" autocomplete="username"></div>
      <div class="field"><label for="password">Password <span class="hint">(at least 12 characters)</span></label><input id="password" name="password" type="password" required minlength="12" autocomplete="new-password"></div>
      <div class="field"><label for="password2">Repeat password</label><input id="password2" name="password2" type="password" required minlength="12" autocomplete="new-password"></div>
      <button class="btn primary" type="submit">Create administrator</button>
    </form>
  </div>
</div>
