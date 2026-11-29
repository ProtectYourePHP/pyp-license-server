<?php use PypServer\Api; use PypServer\View; /** @var array $licenses */ $showProject = $showProject ?? true; ?>
<?php if (!$licenses): ?>
  <div class="Box-empty">No licenses found.</div>
<?php else: ?>
<div class="table-wrap" tabindex="0" role="region" aria-label="Licenses"><table>
  <thead><tr><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Type</th><?php if ($showProject): ?><th scope="col">Project</th><?php endif; ?><th scope="col">Installation</th><th scope="col">Valid until</th><th scope="col">Last check</th></tr></thead>
  <tbody>
  <?php foreach ($licenses as $l): $lock = Api::activeLock($l); ?>
    <tr>
      <td><a class="cell-link" href="/admin/licenses/<?= $e($l['id']) ?>"><span class="cell-title"><?= $e($l['customer'] !== '' ? $l['customer'] : 'Unnamed license') ?></span><span class="cell-sub mono"><?= $e(substr($l['license_key'], 0, 15)) ?>&hellip;</span></a></td>
      <td><?= View::pill($l['state']) ?></td>
      <td><?= $l['type'] !== '' ? View::label($l['type']) : '<span class="faint">-</span>' ?></td>
      <?php if ($showProject): ?><td class="muted"><?= $e($l['project_name']) ?></td><?php endif; ?>
      <td>
        <?php if ($l['locked_at'] !== null): ?>
          <?= View::icon('lock', 14) ?> <?= $e($lock['domain'] ?? ($l['locked_domain'] ?? 'locked')) ?>
        <?php elseif ($l['lock_fields']): ?>
          <span class="faint">Not activated yet</span>
        <?php else: ?>
          <span class="faint"><?= $e($l['last_domain'] ?: 'Any') ?></span>
        <?php endif; ?>
      </td>
      <td class="muted nowrap"><?= View::date($l['expires_at'], 'Unlimited') ?></td>
      <td class="muted nowrap"><?= View::ago($l['last_seen_at']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
