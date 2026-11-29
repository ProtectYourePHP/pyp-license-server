<?php use PypServer\View; $security = $security ?? []; ?>
<div class="PageHead">
  <h1>Dashboard</h1>
  <div class="PageHead-actions"><a class="btn btn-primary" href="/admin/licenses/new"><?= View::icon('plus', 16) ?>New license</a></div>
</div>

<div class="Box stats">
  <div><div class="stat-label"><?= View::icon('key', 14) ?>Active licenses</div><div class="stat-value"><?= (int)$stats['active'] ?></div><div class="stat-note"><?= (int)$stats['activated'] ?> activated</div></div>
  <div><div class="stat-label"><?= View::icon('calendar', 14) ?>Expiring soon</div><div class="stat-value"><?= (int)$stats['expiring'] ?></div><div class="stat-note">within 30 days</div></div>
  <div><div class="stat-label"><?= View::icon('activity', 14) ?>Checks</div><div class="stat-value"><?= (int)$stats['checks24'] ?></div><div class="stat-note">last 24 hours</div></div>
  <div><div class="stat-label"><?= View::icon('shield', 14) ?>Denied</div><div class="stat-value"><?= (int)$stats['denied24'] ?></div><div class="stat-note">last 24 hours</div></div>
</div>

<?php if ($security): ?>
<div class="Box mb-3">
  <div class="Box-header"><h2 class="Box-title">Security checklist</h2></div>
  <?php foreach ($security as $s): ?>
    <div class="Box-row <?= !empty($s['ok']) ? 'good' : 'attn' ?>">
      <?= View::icon(!empty($s['ok']) ? 'check' : 'alert', 16) ?>
      <div class="text"><b><?= $e($s['label']) ?></b><?php if (!empty($s['hint'])): ?><span><?= $e($s['hint']) ?></span><?php endif; ?></div>
      <?php if (empty($s['ok']) && !empty($s['action'])): $a = $s['action']; ?>
        <?php if (isset($a['post'])): ?>
          <form method="post" action="<?= $e($a['post']) ?>"<?= isset($a['confirm']) ? ' data-confirm="' . $e($a['confirm']) . '"' : '' ?>>
            <?= $csrf() ?>
            <?php foreach ($a['fields'] ?? [] as $fk => $fv): ?><input type="hidden" name="<?= $e($fk) ?>" value="<?= $e($fv) ?>"><?php endforeach; ?>
            <button class="btn btn-sm" type="submit"><?= $e($a['label']) ?></button>
          </form>
        <?php else: ?>
          <a class="btn btn-sm" href="<?= $e($a['href']) ?>"><?= $e($a['label']) ?></a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$projects): ?>
  <div class="flash flash-info"><?= View::icon('info') ?><div>No projects yet. A project holds the keys for one product. <a href="/admin/projects">Create your first project</a>.</div></div>
<?php endif; ?>

<div class="cols">
  <div class="Box">
    <div class="Box-header"><h2 class="Box-title">Recent activity</h2><a class="btn btn-sm btn-invisible" href="/admin/checks">View all</a></div>
    <?php $compact = true; include __DIR__ . '/_checks_table.php'; ?>
  </div>
  <div class="Box">
    <div class="Box-header"><h2 class="Box-title">Coming up</h2></div>
    <?php if (!$upcoming): ?>
      <div class="Box-empty">Nothing ends in the next 30 days.</div>
    <?php else: ?>
      <?php foreach ($upcoming as $l):
          $events = [];
          foreach (['expires_at' => 'License', 'support_until' => 'Support', 'updates_until' => 'Updates'] as $k => $label) {
              if (View::period($l[$k]) === 'soon') { $events[] = $label . ' ' . View::date($l[$k]); }
          } ?>
        <div class="Box-row"><a class="cell-link text" href="/admin/licenses/<?= $e($l['id']) ?>"><span class="cell-title"><?= $e($l['customer'] ?: $l['id']) ?></span><span class="cell-sub"><?= $e(implode(' · ', $events)) ?></span></a></div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
