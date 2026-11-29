<?php
use PypServer\Api;
use PypServer\View;

$base = '/admin/licenses/' . $e($license['id']);
$active = Api::activeLock($license);
$name = $license['customer'] !== '' ? $license['customer'] : 'Unnamed license';
$period = static function (?string $iso, string $empty) use ($e): string {
    $state = View::period($iso);
    if ($state === 'none') {
        return '<span class="faint">' . $e($empty) . '</span>';
    }
    $label = ['active' => 'Active', 'soon' => 'Ends soon', 'ended' => 'Ended'][$state];
    return View::date($iso) . ' ' . View::pill($state, $label);
};
?>
<div class="PageHead">
  <div>
    <p class="breadcrumbs"><a href="/admin/licenses">Licenses</a> / <?= $e($name) ?></p>
    <h1><?= $e($name) ?> <?= View::pill($license['state']) ?><?= $license['type'] !== '' ? ' ' . View::label($license['type']) : '' ?></h1>
    <p class="sub"><a href="/admin/projects/<?= $e(rawurlencode($license['project_id'])) ?>"><?= $e($license['project_name']) ?></a> · <span class="mono"><?= $e($license['id']) ?></span><?= $license['email'] !== '' ? ' · ' . $e($license['email']) : '' ?></p>
  </div>
  <div class="PageHead-actions">
    <?php if ($license['revoked']): ?>
      <form method="post" action="<?= $base ?>/restore"><?= $csrf() ?><button class="btn" type="submit"><?= View::icon('check', 16) ?>Restore</button></form>
    <?php else: ?>
      <form method="post" action="<?= $base ?>/revoke" data-confirm="Revoke this license? The software stops working for the customer after its cache time."><?= $csrf() ?><button class="btn btn-danger" type="submit"><?= View::icon('shield', 16) ?>Revoke</button></form>
    <?php endif; ?>
  </div>
</div>

<div class="cols">
  <div class="stack">
    <form method="post" action="<?= $base ?>" class="Box">
      <?= $csrf() ?>
      <div class="Box-header"><h2 class="Box-title">Settings</h2></div>
      <div class="Box-body">
        <?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
        <?php include __DIR__ . '/_license_fields.php'; ?>
      </div>
      <div class="Box-footer"><button class="btn btn-primary" type="submit">Save changes</button></div>
    </form>

    <div class="Box">
      <div class="Box-header"><h2 class="Box-title">Activity</h2></div>
      <?php $showLicense = false; $compact = false; include __DIR__ . '/_checks_table.php'; ?>
    </div>

    <div class="Box Box--danger">
      <div class="Box-header"><h2 class="Box-title">Danger zone</h2></div>
      <div class="Box-row">
        <div class="text"><b>Delete this license</b><span>Removes the license and its key permanently. Prefer revoking to keep the history.</span></div>
        <form method="post" action="<?= $base ?>/delete" data-confirm="Delete this license permanently? This cannot be undone."><?= $csrf() ?><button class="btn btn-danger" type="submit">Delete license</button></form>
      </div>
    </div>
  </div>

  <div class="stack">
    <div class="Box">
      <div class="Box-header"><h2 class="Box-title" id="key-title"><?= View::icon('key', 16) ?>License key</h2></div>
      <div class="Box-body">
        <div class="keybox"><code><?= $e($license['license_key']) ?></code><button class="btn btn-sm" type="button" data-copy="<?= $e($license['license_key']) ?>" aria-describedby="key-title" hidden><span class="copy-label">Copy</span></button></div>
        <span class="hint">Send this key to the customer. They enter it on <code>/pyp/activate.php</code>.</span>
      </div>
    </div>

    <div class="Box">
      <div class="Box-header">
        <h2 class="Box-title"><?= View::icon($license['locked_at'] !== null ? 'lock' : 'unlock', 16) ?>Activation</h2>
        <?php if ($license['locked_at'] !== null): ?><?= View::label('Locked', 'green') ?><?php endif; ?>
      </div>
      <div class="Box-body">
        <?php if (!$license['lock_fields']): ?>
          <p class="muted m-0">Not locked to an installation. Enable the activation lock in the settings to bind it on the next check.</p>
        <?php elseif ($license['locked_at'] === null): ?>
          <p class="muted m-0">Not activated yet. The first installation that checks this license is locked to it
            (<?= $e(implode(', ', $license['lock_fields'])) ?>).</p>
        <?php else: ?>
          <div class="lock-row"><span class="k">Domain</span><span class="v"><?= $e($active['domain'] ?? '-') ?></span></div>
          <div class="lock-row"><span class="k">IP</span><span class="v mono"><?= $e($active['ips'] ? implode(', ', $active['ips']) : '-') ?></span></div>
          <div class="lock-row"><span class="k">MAC</span><span class="v mono"><?= $e($active['macs'] ? implode(', ', array_slice($active['macs'], 0, 3)) . (count($active['macs']) > 3 ? ' +' . (count($active['macs']) - 3) : '') : '-') ?></span></div>
          <div class="lock-row"><span class="k">Path</span><span class="v mono"><?= $e($active['path'] ?? '-') ?></span></div>
          <p class="hint">Activated <?= View::ago($license['locked_at']) ?>.</p>
        <?php endif; ?>
      </div>
      <?php if ($license['locked_at'] !== null): ?>
        <form method="post" action="<?= $base ?>/reset-activation" class="Box-footer" data-confirm="Reset the activation? The next installation that checks this license will be locked instead."><?= $csrf() ?><button class="btn btn-sm" type="submit">Reset activation</button></form>
      <?php endif; ?>
    </div>

    <div class="Box">
      <div class="Box-header"><h2 class="Box-title"><?= View::icon('calendar', 16) ?>Periods</h2></div>
      <div class="Box-body">
        <dl class="kv">
          <dt>License</dt><dd><?= $period($license['expires_at'], 'Unlimited') ?></dd>
          <dt>Support</dt><dd><?= $period($license['support_until'], 'Not set') ?></dd>
          <dt>Updates</dt><dd><?= $period($license['updates_until'], 'Not set') ?></dd>
          <dt>Created</dt><dd><?= View::date($license['created_at']) ?></dd>
          <dt>Last check</dt><dd><?= View::ago($license['last_seen_at']) ?></dd>
        </dl>
      </div>
    </div>
  </div>
</div>
