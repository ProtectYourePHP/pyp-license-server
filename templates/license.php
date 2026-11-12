<?php
use PypServer\Api;
use PypServer\View;

$base = '/admin/licenses/' . $e($license['id']);
$active = Api::activeLock($license);
$period = static function (?string $iso, string $empty) use ($e): string {
    $state = View::period($iso);
    if ($state === 'none') {
        return '<span class="faint">' . $e($empty) . '</span>';
    }
    $label = ['active' => 'Active', 'soon' => 'Ends soon', 'ended' => 'Ended'][$state];
    return View::date($iso) . ' ' . View::pill($state === 'ended' ? 'ended' : $state, $label);
};
?>
<div class="page-head">
  <div>
    <a class="crumbs" href="/admin/licenses"><?= View::icon('arrow-left', 15) ?>Licenses</a>
    <h1><?= $e($license['customer'] !== '' ? $license['customer'] : 'Unnamed license') ?> <?= View::pill($license['state']) ?><?= $license['type'] !== '' ? ' <span class="tag">' . $e($license['type']) . '</span>' : '' ?></h1>
    <p class="sub"><a href="/admin/projects/<?= $e(rawurlencode($license['project_id'])) ?>"><?= $e($license['project_name']) ?></a> · <span class="mono"><?= $e($license['id']) ?></span><?= $license['email'] !== '' ? ' · ' . $e($license['email']) : '' ?></p>
  </div>
  <div class="actions">
    <?php if ($license['revoked']): ?>
      <form method="post" action="<?= $base ?>/restore"><?= $csrf() ?><button class="btn" type="submit"><?= View::icon('check', 16) ?>Restore</button></form>
    <?php else: ?>
      <form method="post" action="<?= $base ?>/revoke"><?= $csrf() ?><button class="btn danger" type="submit"><?= View::icon('shield', 16) ?>Revoke</button></form>
    <?php endif; ?>
  </div>
</div>

<div class="grid cols-main">
  <div>
    <form method="post" action="<?= $base ?>" class="card">
      <?= $csrf() ?>
      <div class="card-head"><h2>Settings</h2></div>
      <?php if ($error): ?><div class="card-body" style="padding-bottom:0"><div class="error" role="alert"><?= View::icon('alert') ?><?= $e($error) ?></div></div><?php endif; ?>
      <?php include __DIR__ . '/_license_fields.php'; ?>
      <div class="card-foot"><button class="btn primary" type="submit">Save changes</button></div>
    </form>

    <div class="card">
      <div class="card-head"><h2>Activity</h2></div>
      <?php $showLicense = false; include __DIR__ . '/_checks_table.php'; ?>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-head"><h2><?= View::icon('key', 16) ?>License key</h2></div>
      <div class="card-body">
        <div class="keybox"><?= $e($license['license_key']) ?></div>
        <span class="hint">Send this key to the customer. They enter it on <code>/pyp/activate.php</code>.</span>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h2><?= View::icon($license['locked_at'] !== null ? 'lock' : 'unlock', 16) ?>Activation</h2>
        <?php if ($license['locked_at'] !== null): ?><?= View::pill('active', 'Locked') ?><?php endif; ?>
      </div>
      <div class="card-body">
        <?php if (!$license['lock_fields']): ?>
          <p class="muted" style="margin:0">Not locked to an installation. Enable the activation lock in the settings to bind it on the next check.</p>
        <?php elseif ($license['locked_at'] === null): ?>
          <p class="muted" style="margin:0">Not activated yet. The first installation that checks this license is locked to it
            (<?= $e(implode(', ', $license['lock_fields'])) ?>).</p>
        <?php else: ?>
          <div class="lock-row"><?= View::icon('globe', 16) ?><span class="k">Domain</span><span class="v"><?= $e($active['domain'] ?? '-') ?></span></div>
          <div class="lock-row"><?= View::icon('activity', 16) ?><span class="k">IP</span><span class="v mono"><?= $e($active['ips'] ? implode(', ', $active['ips']) : '-') ?></span></div>
          <div class="lock-row"><?= View::icon('shield', 16) ?><span class="k">MAC</span><span class="v mono"><?= $e($active['macs'] ? implode(', ', array_slice($active['macs'], 0, 3)) . (count($active['macs']) > 3 ? ' +' . (count($active['macs']) - 3) : '') : '-') ?></span></div>
          <div class="lock-row"><?= View::icon('folder', 16) ?><span class="k">Path</span><span class="v mono"><?= $e($active['path'] ?? '-') ?></span></div>
          <p class="hint">Activated <?= View::ago($license['locked_at']) ?>.</p>
        <?php endif; ?>
      </div>
      <?php if ($license['locked_at'] !== null): ?>
        <form method="post" action="<?= $base ?>/reset-activation" class="card-foot"><?= $csrf() ?><button class="btn sm" type="submit"><?= View::icon('unlock', 14) ?>Reset activation</button></form>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h2><?= View::icon('calendar', 16) ?>Periods</h2></div>
      <div class="card-body">
        <dl class="kv">
          <dt>License</dt><dd><?= $period($license['expires_at'], 'Unlimited') ?></dd>
          <dt>Support</dt><dd><?= $period($license['support_until'], 'Not set') ?></dd>
          <dt>Updates</dt><dd><?= $period($license['updates_until'], 'Not set') ?></dd>
          <dt>Created</dt><dd><?= View::date($license['created_at']) ?></dd>
          <dt>Last check</dt><dd><?= View::ago($license['last_seen_at']) ?></dd>
        </dl>
      </div>
    </div>

    <details class="card danger">
      <summary>Delete license</summary>
      <div class="card-body">
        <p class="muted" style="margin-top:0">Deleting removes the license and its key permanently. Prefer <em>Revoke</em> to keep the history.</p>
        <form method="post" action="<?= $base ?>/delete"><?= $csrf() ?><button class="btn danger" type="submit">Delete permanently</button></form>
      </div>
    </details>
  </div>
</div>
