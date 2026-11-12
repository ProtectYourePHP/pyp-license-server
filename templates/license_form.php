<div class="head"><div><h1>New license</h1><p class="sub">The license key is generated when you save.</p></div></div>
<div class="card">
  <?php if ($error): ?><div class="error" role="alert"><?= $e($error) ?></div><?php endif; ?>
  <form method="post" action="/admin/licenses">
    <?= $csrf() ?>
    <div class="field">
      <label for="project">Project</label>
      <select id="project" name="project" required>
        <?php foreach ($projects as $p): ?><option value="<?= $e($p['id']) ?>"<?= ($input['project'] ?? '') === $p['id'] ? ' selected' : '' ?>><?= $e($p['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php include __DIR__ . '/_license_fields.php'; ?>
    <div class="btn-row"><button class="btn primary" type="submit">Create license</button><a class="btn" href="/admin/licenses">Cancel</a></div>
  </form>
</div>
