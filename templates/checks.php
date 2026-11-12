<div class="page-head">
  <div><h1>Activity</h1><p class="sub">Every license check of an encoded application, kept for 90 days.</p></div>
</div>
<div class="card">
  <form class="toolbar" method="get" action="/admin/checks">
    <select name="status" aria-label="Result">
      <?php foreach (['' => 'All results', 'ok' => 'OK', 'invalid' => 'Invalid', 'expired' => 'Expired', 'not_authorized' => 'Not authorized', 'revoked' => 'Revoked', 'unknown_project' => 'Unknown project'] as $k => $label): ?>
        <option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Apply</button>
  </form>
  <?php include __DIR__ . '/_checks_table.php'; ?>
</div>
