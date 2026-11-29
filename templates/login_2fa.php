<?php use PypServer\View; ?>
<div class="auth-head">
  <?= View::icon('shield', 48) ?>
  <h1>Two-factor authentication</h1>
</div>
<?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
<div class="Box"><div class="Box-body">
  <form method="post" action="/admin/login/2fa" class="fields">
    <?= $csrf() ?>
    <div>
      <label for="code">Authentication code</label>
      <input id="code" name="code" type="text" required autofocus maxlength="32" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" class="mono">
      <span class="hint">Enter the 6-digit code from your authenticator app, or one of your recovery codes.</span>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Verify</button>
  </form>
</div></div>
<div class="auth-note"><a href="/admin/login?cancel=1">Cancel</a></div>
