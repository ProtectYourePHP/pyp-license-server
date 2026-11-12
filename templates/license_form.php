<?php use PypServer\View; ?>
<div class="page-head">
  <div>
    <a class="crumbs" href="/admin/licenses"><?= View::icon('arrow-left', 15) ?>Licenses</a>
    <h1>New license</h1>
    <p class="sub">The license key is generated when you save.</p>
  </div>
</div>
<form method="post" action="/admin/licenses" class="card">
  <?= $csrf() ?>
  <?php if ($error): ?><div class="card-body" style="padding-bottom:0"><div class="error" role="alert"><?= View::icon('alert') ?><?= $e($error) ?></div></div><?php endif; ?>
  <section class="form-section">
    <div><h3>Project</h3><p>The product this license unlocks.</p></div>
    <div class="fields">
      <div>
        <label for="project">Project</label>
        <select id="project" name="project" required>
          <?php foreach ($projects as $p): ?><option value="<?= $e($p['id']) ?>"<?= ($input['project'] ?? '') === $p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
  </section>
  <?php include __DIR__ . '/_license_fields.php'; ?>
  <div class="card-foot"><a class="btn ghost" href="/admin/licenses">Cancel</a><button class="btn primary" type="submit">Create license</button></div>
</form>
