<?php
use PypServer\View;
/** @var array $checks */
$compact = $compact ?? false;          // narrow column: result, installation, time
$showLicense = $showLicense ?? true;   // hide on the license's own page
?>
<?php if (!$checks): ?>
  <div class="empty"><?= View::icon('activity', 28) ?><b>No license checks yet</b>They appear here as soon as an encoded application contacts this server.</div>
<?php else: ?>
<div class="table-wrap"><table>
  <thead><tr>
    <th>Result</th>
    <?php if ($showLicense): ?><th>License</th><?php endif; ?>
    <th>Installation</th>
    <?php if (!$compact): ?><th>Client</th><th>PHP / loader</th><?php endif; ?>
    <th style="text-align:right">When</th>
  </tr></thead>
  <tbody>
  <?php foreach ($checks as $c): ?>
    <tr>
      <td><?= View::pill($c['status']) ?></td>
      <?php if ($showLicense): ?>
      <td><?php if ($c['license_id']): ?><a class="row-link" href="/admin/licenses/<?= $e($c['license_id']) ?>"><span class="cell-title"><?= $e($c['customer'] ?: $c['license_id']) ?></span></a><?php else: ?><span class="faint">Unknown key</span><?php endif; ?></td>
      <?php endif; ?>
      <td><span class="cell-title"><?= $e($c['domain'] ?: '-') ?></span><?php if (!empty($c['path'])): ?><span class="cell-sub mono"><?= $e($c['path']) ?></span><?php endif; ?></td>
      <?php if (!$compact): ?>
      <td class="mono muted"><?= $e($c['remote_addr']) ?></td>
      <td class="muted" style="white-space:nowrap"><?= $e($c['php'] ?: '-') ?> <span class="faint">/</span> <?= $e($c['loader'] ?: '-') ?></td>
      <?php endif; ?>
      <td class="muted" style="text-align:right;white-space:nowrap"><?= View::ago($c['at']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
