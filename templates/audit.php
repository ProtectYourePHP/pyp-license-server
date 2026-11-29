<?php
use PypServer\View;
$action = $action ?? '';
$actions = $actions ?? [];
?>
<div class="PageHead">
  <div><h1>Audit log</h1><p class="sub">Security-relevant actions in this admin, kept for 365 days.</p></div>
</div>
<div class="Box">
  <?php if ($actions): ?>
  <form class="toolbar" method="get" action="/admin/audit">
    <select name="action" aria-label="Action">
      <option value="">All actions</option>
      <?php foreach ($actions as $a): ?><option value="<?= $e($a) ?>"<?= $action === $a ? ' selected' : '' ?>><?= $e($a) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Apply</button>
  </form>
  <?php endif; ?>
  <?php if (!$events): ?>
    <div class="Box-empty">No events recorded.</div>
  <?php else: ?>
  <div class="table-wrap" tabindex="0" role="region" aria-label="Audit log events"><table>
    <thead><tr><th scope="col">When</th><th scope="col">Actor</th><th scope="col">Action</th><th scope="col">Target</th><th scope="col">IP</th><th scope="col">Detail</th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev):
        $target = (string)($ev['target'] ?? '');
        $href = null;
        if (strncmp($target, 'lic_', 4) === 0) { $href = '/admin/licenses/' . rawurlencode($target); }
        elseif (strncmp($target, 'prj_', 4) === 0) { $href = '/admin/projects/' . rawurlencode($target); }
        $failed = (bool)preg_match('/\.failed$/', (string)$ev['action']); ?>
      <tr>
        <td class="muted nowrap"><?= View::ago($ev['at']) ?></td>
        <td><?= ($ev['user_email'] ?? '') !== '' ? $e($ev['user_email']) : '<span class="faint">-</span>' ?></td>
        <td><?= View::label((string)$ev['action'], $failed ? 'red' : 'gray', 'Label--mono') ?></td>
        <td class="mono"><?php if ($target === ''): ?><span class="faint">-</span><?php elseif ($href): ?><a href="<?= $e($href) ?>"><?= $e($target) ?></a><?php else: ?><?= $e($target) ?><?php endif; ?></td>
        <td class="mono muted"><?= $e($ev['ip']) ?></td>
        <td class="muted break"><?= ($ev['detail'] ?? '') !== '' ? $e($ev['detail']) : '<span class="faint">-</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
