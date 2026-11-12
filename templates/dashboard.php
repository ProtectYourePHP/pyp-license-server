<div class="head">
  <div><h1>Dashboard</h1><p class="sub">Licenses and license checks at a glance.</p></div>
  <a class="btn primary" href="/admin/licenses/new">New license</a>
</div>
<div class="stats">
  <div class="stat"><b><?= (int)$stats['active'] ?></b><span>active licenses</span></div>
  <div class="stat"><b><?= (int)$stats['expiring'] ?></b><span>expire within 30 days</span></div>
  <div class="stat"><b><?= (int)$stats['checks24'] ?></b><span>checks in the last 24 h</span></div>
  <div class="stat"><b><?= (int)$stats['denied24'] ?></b><span>denied in the last 24 h</span></div>
</div>
<?php if (!$projects): ?>
  <div class="card">
    <h2>Get started</h2>
    <p>Create a project, download its project file and encode your application with the PYP encoder pointing at this server.</p>
    <a class="btn primary" href="/admin/projects">Create a project</a>
  </div>
<?php endif; ?>
<div class="card flush">
  <div style="padding:16px 20px 0" class="head"><h2>Latest checks</h2><a href="/admin/checks">All activity</a></div>
  <?php include __DIR__ . '/_checks_table.php'; ?>
</div>
