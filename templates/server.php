<?php
use PypServer\View;
/** @var ?string $baseUrl @var bool $baseUrlFromEnv @var string $suggestedBaseUrl @var array $appKey @var string $appKeyFile @var ?string $revealedKey */
$error = $error ?? null;
$src = $appKey['source'];
?>
<div class="PageHead">
  <div><h1>Settings</h1><p class="sub"><?= $e($user['email']) ?></p></div>
</div>
<div class="Settings">
  <?php include __DIR__ . '/_settings_nav.php'; ?>
  <div class="Settings-main">

    <section id="base-url">
      <div class="Subhead">
        <h2 id="base-url-title">Public base URL</h2>
        <?= $baseUrl !== null ? View::label($baseUrlFromEnv ? 'Set by environment' : 'Configured', 'green') : View::label('Not set', 'amber') ?>
      </div>
      <p class="mt-0">The address of this server as customers and encoded applications reach it. Links and the license URL
        shown in the admin are built from it instead of the Host header of each request.</p>
      <?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
      <?php if ($baseUrlFromEnv): ?>
        <div class="Box"><div class="Box-row"><div class="text"><b class="mono"><?= $e($baseUrl) ?></b><span>Set with the environment variable <code>PYP_BASE_URL</code>. Change it there.</span></div></div></div>
      <?php else: ?>
        <form method="post" action="/admin/settings/server/base-url" class="fields">
          <?= $csrf() ?>
          <div class="maxw-md">
            <label for="base_url">Base URL</label>
            <input id="base_url" name="base_url" type="url" maxlength="200" spellcheck="false" class="mono"
              value="<?= $e($baseUrl ?? $suggestedBaseUrl) ?>" placeholder="https://licenses.example.com" aria-describedby="base-url-hint"<?= $error ? ' aria-invalid="true"' : '' ?>>
            <span class="hint" id="base-url-hint">Suggested from your current address: <code><?= $e($suggestedBaseUrl) ?></code>. Leave empty to remove. <code>PYP_BASE_URL</code> in the environment takes precedence.</span>
          </div>
          <div><button class="btn btn-primary" type="submit"><?= $baseUrl !== null ? 'Save' : 'Apply' ?></button></div>
        </form>
      <?php endif; ?>
    </section>

    <section id="app-key" class="mt-4">
      <div class="Subhead">
        <h2 id="app-key-title">App key</h2>
        <?= $src === 'env' ? View::label('Environment only', 'green') : ($src === 'env+file' ? View::label('Environment + file', 'amber') : View::label('Stored in data directory', 'amber')) ?>
      </div>
      <p class="mt-0">The app key encrypts project secrets, signing keys, license keys and 2FA secrets. Kept only in the environment
        (<code>PYP_APP_KEY</code>), a copy of the data directory or a backup of it reveals none of them.</p>

      <?php if ($src === 'env'): ?>
        <div class="flash flash-ok" role="status"><?= View::icon('check') ?><div>The key comes from <code>PYP_APP_KEY</code> and is not stored in the data directory. Keep a backup of it outside this server - without it the encrypted data cannot be read.</div></div>

      <?php elseif ($src === 'env+file'): ?>
        <?php if ($appKey['matches']): ?>
          <div class="Box Box--danger">
            <div class="Box-row">
              <div class="text"><b>Remove <code><?= $e($appKeyFile) ?></code></b><span><code>PYP_APP_KEY</code> holds the same key, so the file is no longer needed. Make sure the variable is set permanently (container or hosting configuration) before you remove it.</span></div>
              <form method="post" action="/admin/settings/server/delete-key-file" data-confirm="Remove data/app.key? From now on the server can only start with PYP_APP_KEY set."><?= $csrf() ?><button class="btn btn-danger" type="submit">Remove key file</button></form>
            </div>
          </div>
        <?php else: ?>
          <div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><code>PYP_APP_KEY</code> differs from <code><?= $e($appKeyFile) ?></code>. The environment key is in use; check which key your data was encrypted with before you remove anything.</div></div>
        <?php endif; ?>

      <?php else: ?>
        <ol class="steps">
          <li>
            <b>Copy the current key</b>
            <?php if ($revealedKey !== null): ?>
              <div class="flash flash-warn mt-3" role="status"><?= View::icon('alert') ?><div>This is the master key of the server. It is shown only once - store it in your password manager as a backup, too.</div></div>
              <div class="Box">
                <div class="Box-body d-flex items-center between gap-2 wrap">
                  <code class="secret">PYP_APP_KEY=<?= $e($revealedKey) ?></code>
                  <button class="btn btn-sm" type="button" data-copy="PYP_APP_KEY=<?= $e($revealedKey) ?>" aria-describedby="app-key-title" hidden><?= View::icon('copy', 14) ?><span class="copy-label">Copy</span></button>
                </div>
              </div>
            <?php else: ?>
              <p class="mt-0">Requires your password. The action is recorded in the audit log.</p>
              <form method="post" action="/admin/settings/server/reveal-key"><?= $csrf() ?><button class="btn" type="submit"><?= View::icon('key', 16) ?>Reveal app key</button></form>
            <?php endif; ?>
          </li>
          <li>
            <b>Set it as environment variable and restart</b>
            <p class="mt-0">Docker Compose (<code>environment:</code> of the service, or better an <code>.env</code> file next to it):</p>
            <pre>environment:
  PYP_APP_KEY: "${PYP_APP_KEY}"</pre>
            <p>Plesk / Apache: <code>SetEnv PYP_APP_KEY ...</code> in the additional directives, or the PHP-FPM pool setting <code>env[PYP_APP_KEY] = ...</code>.</p>
          </li>
          <li>
            <b>Come back here and remove the key file</b>
            <p class="mt-0">Once the server runs with <code>PYP_APP_KEY</code>, this page offers to delete <code><?= $e($appKeyFile) ?></code>.</p>
          </li>
        </ol>
      <?php endif; ?>
    </section>
  </div>
</div>
