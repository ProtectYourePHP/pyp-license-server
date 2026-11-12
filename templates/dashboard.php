<?php use PypServer\View; ?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p class="sub">Your licenses and installations at a glance.</p>
  </div>
  <div class="actions"><a class="btn primary" href="/admin/licenses/new"><?= View::icon('plus', 16) ?>New license</a></div>
</div>

<div class="stats">
  <div class="stat"><div class="label"><?= View::icon('key', 15) ?>Active licenses</div><div class="value"><?= (int)$stats['active'] ?></div><div class="note"><?= (int)$stats['activated'] ?> activated on an installation</div></div>
  <div class="stat"><div class="label"><?= View::icon('calendar', 15) ?>Expiring soon</div><div class="value"><?= (int)$stats['expiring'] ?></div><div class="note">within 30 days</div></div>
  <div class="stat"><div class="label"><?= View::icon('activity', 15) ?>Checks today</div><div class="value"><?= (int)$stats['checks24'] ?></div><div class="note">last 24 hours</div></div>
  <div class="stat"><div class="label"><?= View::icon('shield', 15) ?>Denied</div><div class="value"><?= (int)$stats['denied24'] ?></div><div class="note">last 24 hours</div></div>
</div>

<?php if (!$projects): ?>
  <div class="card"><div class="empty"><?= View::icon('box', 28) ?><b>Create your first project</b>A project holds the keys for one product. Encode it, then hand out licenses.<br><br><a class="btn primary" href="/admin/projects"><?= View::icon('plus', 16) ?>New project</a></div></div>
<?php endif; ?>

<div class="grid cols-main">
  <div class="card">
    <div class="card-head"><h2>Recent activity</h2><a class="btn sm ghost" href="/admin/checks">View all</a></div>
    <?php $compact = true; include __DIR__ . '/_checks_table.php'; ?>
  </div>
  <div class="card">
    <div class="card-head"><h2>Coming up</h2></div>
    <?php if (!$upcoming): ?>
      <div class="empty"><?= View::icon('calendar', 24) ?>Nothing ends in the next 30 days.</div>
    <?php else: ?>
      <ul class="list">
      <?php foreach ($upcoming as $l):
          $events = [];
          foreach (['expires_at' => 'License', 'support_until' => 'Support', 'updates_until' => 'Updates'] as $k => $label) {
              if (View::period($l[$k]) === 'soon') { $events[] = $label . ' ' . View::date($l[$k]); }
          } ?>
        <li><a class="row-link" href="/admin/licenses/<?= $e($l['id']) ?>"><span class="cell-title"><?= $e($l['customer'] ?: $l['id']) ?></span><span class="cell-sub"><?= $e(implode(' · ', $events)) ?></span></a></li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
