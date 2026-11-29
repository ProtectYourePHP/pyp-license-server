<?php
use PypServer\View;
/** @var array $checks */
$compact = $compact ?? false;          // narrow column: result, installation, time
$showLicense = $showLicense ?? true;   // hide on the license's own page
?>
<?php if (!$checks): ?>
  <div class="Box-empty">No license checks yet. They appear here when an encoded application contacts this server.</div>
<?php else: ?>
<div class="table-wrap" tabindex="0" role="region" aria-label="License checks"><table>
  <thead><tr>
    <th scope="col">Result</th>
    <?php if ($showLicense): ?><th scope="col">License</th><?php endif; ?>
    <th scope="col">Installation</th>
    <?php if (!$compact): ?><th scope="col">Client</th><th scope="col">PHP / loader</th><?php endif; ?>
    <th scope="col" class="right">When</th>
  </tr></thead>
  <tbody>
  <?php foreach ($checks as $c): ?>
    <tr>
      <td><?= View::pill($c['status']) ?></td>
      <?php if ($showLicense): ?>
      <td><?php if ($c['license_id']): ?><a class="cell-link" href="/admin/licenses/<?= $e($c['license_id']) ?>"><span class="cell-title"><?= $e($c['customer'] ?: $c['license_id']) ?></span></a><?php else: ?><span class="faint">Unknown key</span><?php endif; ?></td>
      <?php endif; ?>
      <td><span class="cell-title"><?= $e($c['domain'] ?: '-') ?></span><?php if (!empty($c['path'])): ?><span class="cell-sub mono"><?= $e($c['path']) ?></span><?php endif; ?></td>
      <?php if (!$compact): ?>
      <td class="mono muted"><?= $e($c['remote_addr']) ?></td>
      <td class="muted nowrap"><?= $e($c['php'] ?: '-') ?> <span class="faint">/</span> <?= $e($c['loader'] ?: '-') ?></td>
      <?php endif; ?>
      <td class="muted right nowrap"><?= View::ago($c['at']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
