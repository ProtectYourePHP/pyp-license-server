<div class="head">
  <div><h1>Licenses</h1><p class="sub">Create, restrict, extend and revoke licenses.</p></div>
  <a class="btn primary" href="/admin/licenses/new">New license</a>
</div>
<form class="filters" method="get" action="/admin/licenses" role="search">
  <input type="search" name="q" value="<?= $e($filter['q']) ?>" placeholder="Search customer, e-mail, key, domain, note" aria-label="Search">
  <select name="project" aria-label="Project">
    <option value="">All projects</option>
    <?php foreach ($projects as $p): ?><option value="<?= $e($p['id']) ?>"<?= $filter['project'] === $p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="status" aria-label="Status">
    <?php foreach (['' => 'Any status', 'active' => 'Active', 'expired' => 'Expired', 'revoked' => 'Revoked'] as $k => $label): ?>
      <option value="<?= $k ?>"<?= $filter['status'] === $k ? ' selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="card flush"><?php include __DIR__ . '/_licenses_table.php'; ?></div>
