<?php use PypServer\View; /** @var array $checks */ ?>
<?php if (!$checks): ?>
  <div class="empty">No license checks yet. They appear here as soon as an encoded application contacts this server.</div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>When</th><th>Result</th><th>License</th><th>Domain</th><th>Client</th><th>PHP / loader</th></tr></thead>
  <tbody>
  <?php foreach ($checks as $c): ?>
    <tr>
      <td><?= View::ago($c['at']) ?></td>
      <td><span class="badge <?= $e($c['status']) ?>"><?= $e(str_replace('_', ' ', $c['status'])) ?></span></td>
      <td><?php if ($c['license_id']): ?><a href="/admin/licenses/<?= $e($c['license_id']) ?>"><?= $e($c['customer'] ?: $c['license_id']) ?></a><?php else: ?><span class="muted">-</span><?php endif; ?></td>
      <td><?= $e($c['domain'] ?: '-') ?></td>
      <td class="mono"><?= $e($c['remote_addr']) ?></td>
      <td class="muted"><?= $e($c['php'] ?: '-') ?> / <?= $e($c['loader'] ?: '-') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
