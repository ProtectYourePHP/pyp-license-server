<div class="head"><div><h1>Activity</h1><p class="sub">Every request of an encoded application to the license URL (kept for 90 days).</p></div></div>
<form class="filters" method="get" action="/admin/checks">
  <select name="status" aria-label="Result">
    <?php foreach (['' => 'All results', 'ok' => 'OK', 'invalid' => 'Invalid', 'expired' => 'Expired', 'not_authorized' => 'Not authorized', 'revoked' => 'Revoked', 'unknown_project' => 'Unknown project'] as $k => $label): ?>
      <option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="card flush"><?php include __DIR__ . '/_checks_table.php'; ?></div>
