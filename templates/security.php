<?php
use PypServer\View;
$setup = $setup ?? null;
$recoveryCodes = $recoveryCodes ?? null;
$recoveryLeft = (int)($recoveryLeft ?? 0);
$error = $error ?? null;
?>
<div class="PageHead">
  <div><h1>Settings</h1><p class="sub"><?= $e($user['email']) ?></p></div>
</div>
<div class="Settings">
  <?php include __DIR__ . '/_settings_nav.php'; ?>
  <div class="Settings-main">
    <div>
      <div class="Subhead">
        <h2 id="twofa-title">Two-factor authentication</h2>
        <?= $totpEnabled ? View::label('Enabled', 'green') : View::label('Off', 'gray') ?>
      </div>

      <?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>

      <?php if ($recoveryCodes): ?>
        <div class="flash flash-warn" role="status"><?= View::icon('alert') ?><div>Save these recovery codes now. They are shown only once.</div></div>
        <div class="Box mb-3">
          <div class="codes">
            <?php foreach ($recoveryCodes as $c): ?><span><?= $e($c) ?></span><?php endforeach; ?>
          </div>
          <div class="Box-footer">
            <button class="btn" type="button" data-copy="<?= $e(implode("\n", $recoveryCodes)) ?>" aria-describedby="twofa-title" hidden><?= View::icon('copy', 16) ?><span class="copy-label">Copy</span></button>
            <button class="btn" type="button" data-download-text="<?= $e(implode("\n", $recoveryCodes) . "\n") ?>" data-filename="pyp-recovery-codes.txt" aria-describedby="twofa-title" hidden><?= View::icon('download', 16) ?>Download</button>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$totpEnabled && !$setup): ?>
        <p class="mt-0">Protect the admin with a time-based one-time code from an authenticator app in addition to your password. You also get recovery codes in case you lose your device.</p>
        <form method="post" action="/admin/account/2fa/start"><?= $csrf() ?><button class="btn btn-primary" type="submit">Enable two-factor authentication</button></form>

      <?php elseif ($setup): ?>
        <ol class="steps">
          <li>
            <b id="secret-label">Add this key to your authenticator app</b> (Google Authenticator, 1Password, Microsoft Authenticator, ...)
            <div class="Box mt-3">
              <div class="Box-body d-flex items-center between gap-2 wrap">
                <span class="secret"><?= $e(trim(chunk_split((string)$setup['secret'], 4, ' '))) ?></span>
                <button class="btn btn-sm" type="button" data-copy="<?= $e($setup['secret']) ?>" aria-describedby="secret-label" hidden><?= View::icon('copy', 14) ?><span class="copy-label">Copy</span></button>
              </div>
            </div>
            <p class="mb-2"><a href="<?= $e($setup['uri']) ?>">Open in authenticator app</a></p>
          </li>
          <li>
            <b>Enter the 6-digit code it shows</b>
            <form method="post" action="/admin/account/2fa/enable" class="fields mt-3">
              <?= $csrf() ?>
              <div class="maxw-sm">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" required autofocus maxlength="6" minlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" enterkeyhint="done" class="mono"<?= $error ? ' aria-invalid="true"' : '' ?>>
              </div>
              <button class="btn btn-primary" type="submit">Verify and enable</button>
            </form>
          </li>
        </ol>
        <form method="post" action="/admin/account/2fa/cancel" class="mt-3"><?= $csrf() ?><button class="btn btn-invisible" type="submit">Cancel</button></form>

      <?php else: ?>
        <div class="Box">
          <div class="Box-row">
            <div class="text"><b>Recovery codes</b><span><?= $recoveryLeft ?> left</span></div>
            <form method="post" action="/admin/account/2fa/recovery" data-confirm="Old recovery codes stop working."><?= $csrf() ?><button class="btn" type="submit">Generate new recovery codes</button></form>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($totpEnabled): ?>
    <div class="Box Box--danger">
      <div class="Box-header"><h2 class="Box-title">Danger zone</h2></div>
      <div class="Box-row">
        <div class="text"><b>Disable two-factor authentication</b><span>Your account will be protected by the password alone.</span></div>
        <form method="post" action="/admin/account/2fa/disable" data-confirm="Disable two-factor authentication?"><?= $csrf() ?><button class="btn btn-danger" type="submit">Disable 2FA</button></form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
