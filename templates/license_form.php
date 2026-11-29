<?php use PypServer\View; ?>
<div class="PageHead">
  <div>
    <p class="breadcrumbs"><a href="/admin/licenses">Licenses</a> / New license</p>
    <h1>New license</h1>
    <p class="sub">The license key is generated when you save.</p>
  </div>
</div>
<form method="post" action="/admin/licenses" class="maxw-form">
  <?= $csrf() ?>
  <?php if ($error): ?><div class="flash flash-err" role="alert"><?= View::icon('alert') ?><div><?= $e($error) ?></div></div><?php endif; ?>
  <section class="form-section">
    <div class="Subhead"><h2>Project</h2></div>
    <div>
      <label for="project">Project</label>
      <select id="project" name="project" required aria-describedby="project-hint">
        <?php foreach ($projects as $p): ?><option value="<?= $e($p['id']) ?>"<?= ($input['project'] ?? '') === $p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
      </select>
      <span class="hint" id="project-hint">The product this license unlocks.</span>
    </div>
  </section>
  <?php include __DIR__ . '/_license_fields.php'; ?>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Create license</button><a class="btn" href="/admin/licenses">Cancel</a></div>
</form>
