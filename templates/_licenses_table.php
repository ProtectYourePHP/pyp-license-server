<?php use PypServer\View; /** @var array $licenses */ $showProject = $showProject ?? true; ?>
<?php if (!$licenses): ?>
  <div class="empty">No licenses found.</div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>Customer</th><?php if ($showProject): ?><th>Project</th><?php endif; ?><th>Status</th><th>Valid until</th><th>Restrictions</th><th>Last seen</th></tr></thead>
  <tbody>
  <?php foreach ($licenses as $l): ?>
    <tr>
      <td><a href="/admin/licenses/<?= $e($l['id']) ?>"><?= $e($l['customer'] !== '' ? $l['customer'] : $l['id']) ?></a><br><span class="mono muted"><?= $e(substr($l['license_key'], 0, 9)) ?>&hellip;</span></td>
      <?php if ($showProject): ?><td><?= $e($l['project_name']) ?></td><?php endif; ?>
      <td><span class="badge <?= $e($l['state']) ?>"><?= $e($l['state']) ?></span></td>
      <td><?= $l['expires_at'] ? $e(substr($l['expires_at'], 0, 10)) : '<span class="muted">unlimited</span>' ?></td>
      <td class="muted"><?php
        $r = [];
        if ($l['domains']) { $r[] = $e(implode(', ', array_slice($l['domains'], 0, 2))) . (count($l['domains']) > 2 ? ' +' . (count($l['domains']) - 2) : ''); }
        if ($l['ips']) { $r[] = count($l['ips']) . ' IP'; }
        if ($l['macs']) { $r[] = count($l['macs']) . ' MAC'; }
        echo $r ? implode(' · ', $r) : 'none';
      ?></td>
      <td><?= View::ago($l['last_seen_at']) ?><?= $l['last_domain'] ? '<br><span class="muted">' . $e($l['last_domain']) . '</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
