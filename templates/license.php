<?php use PypServer\View; $base = '/admin/licenses/' . $e($license['id']); ?>
<div class="head">
  <div>
    <h1><?= $e($license['customer'] !== '' ? $license['customer'] : $license['id']) ?> <span class="badge <?= $e($license['state']) ?>"><?= $e($license['state']) ?></span></h1>
    <p class="sub"><a href="/admin/projects/<?= $e(rawurlencode($license['project_id'])) ?>"><?= $e($license['project_name']) ?></a> · <span class="mono"><?= $e($license['id']) ?></span></p>
  </div>
  <div class="btn-row">
    <?php if ($license['revoked']): ?>
      <form method="post" action="<?= $base ?>/restore"><?= $csrf() ?><button class="btn" type="submit">Restore</button></form>
    <?php else: ?>
      <form method="post" action="<?= $base ?>/revoke"><?= $csrf() ?><button class="btn danger" type="submit">Revoke</button></form>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <h2>License key</h2>
  <p class="key"><?= $e($license['license_key']) ?></p>
  <dl class="kv">
    <dt>Created</dt><dd><?= View::ago($license['created_at']) ?></dd>
    <dt>Last check</dt><dd><?= View::ago($license['last_seen_at']) ?><?= $license['last_domain'] ? ' from ' . $e($license['last_domain']) : '' ?></dd>
  </dl>
</div>
<div class="card">
  <h2>Settings</h2>
  <?php if ($error): ?><div class="error" role="alert"><?= $e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= $base ?>">
    <?= $csrf() ?>
    <?php include __DIR__ . '/_license_fields.php'; ?>
    <button class="btn primary" type="submit">Save changes</button>
  </form>
</div>
<div class="card flush">
  <div style="padding:16px 20px 0"><h2>Checks</h2></div>
  <?php include __DIR__ . '/_checks_table.php'; ?>
</div>
<details class="card">
  <summary>Delete license</summary>
  <p>Deleting removes the license and its key permanently. Prefer <em>Revoke</em> to keep the history.</p>
  <form method="post" action="<?= $base ?>/delete"><?= $csrf() ?><button class="btn danger" type="submit">Delete permanently</button></form>
</details>
