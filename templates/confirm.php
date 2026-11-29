<?php use PypServer\View; ?>
<div class="auth-head">
  <?= View::icon('lock', 48) ?>
  <h1>Confirm access</h1>
  <p>Signed in as <b><?= $e($email) ?></b></p>
</div>
<?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
<div class="Box"><div class="Box-body">
  <form method="post" action="/admin/confirm" class="fields">
    <?= $csrf() ?>
    <input type="hidden" name="next" value="<?= $e($next) ?>">
    <div>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autofocus autocomplete="current-password" aria-describedby="password-hint"<?= $error ? ' aria-invalid="true"' : '' ?>>
      <span class="hint" id="password-hint">You are entering sudo mode. We won't ask for your password again for 15 minutes.</span>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Confirm</button>
  </form>
</div></div>
