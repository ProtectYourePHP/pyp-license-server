<?php use PypServer\View; ?>
<div class="page-head">
  <div><h1>Licenses</h1><p class="sub">Create, restrict, extend and revoke licenses.</p></div>
  <div class="actions"><a class="btn primary" href="/admin/licenses/new"><?= View::icon('plus', 16) ?>New license</a></div>
</div>
<div class="card">
  <form class="toolbar" method="get" action="/admin/licenses" role="search">
    <div class="search"><?= View::icon('search', 16) ?><input type="search" name="q" value="<?= $e($filter['q']) ?>" placeholder="Search customer, e-mail, key, domain, note" aria-label="Search"></div>
    <select name="status" aria-label="Status">
      <?php foreach (['' => 'All statuses', 'active' => 'Active', 'expired' => 'Expired', 'revoked' => 'Revoked'] as $k => $label): ?>
        <option value="<?= $k ?>"<?= $filter['status'] === $k ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
    <select name="type" aria-label="Type">
      <option value="">All types</option>
      <?php foreach ($types as $t): ?><option value="<?= $e($t) ?>"<?= $filter['type'] === $t ? ' selected' : '' ?>><?= $e($t) ?></option><?php endforeach; ?>
    </select>
    <select name="project" aria-label="Project">
      <option value="">All projects</option>
      <?php foreach ($projects as $p): ?><option value="<?= $e($p['id']) ?>"<?= $filter['project'] === $p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Apply</button>
  </form>
  <?php include __DIR__ . '/_licenses_table.php'; ?>
</div>
