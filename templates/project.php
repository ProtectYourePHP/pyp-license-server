<?php use PypServer\View; $purl = '/admin/projects/' . $e(rawurlencode($project['id'])); ?>
<div class="page-head">
  <div>
    <a class="crumbs" href="/admin/projects"><?= View::icon('arrow-left', 15) ?>Projects</a>
    <h1><?= $e($project['name']) ?></h1>
    <p class="sub mono"><?= $e($project['id']) ?></p>
  </div>
  <div class="actions"><a class="btn primary" href="/admin/licenses/new?project=<?= $e(rawurlencode($project['id'])) ?>"><?= View::icon('plus', 16) ?>New license</a></div>
</div>

<div class="grid cols-main">
  <div>
    <div class="card">
      <div class="card-head"><h2>1 · Encode your application</h2></div>
      <div class="card-body">
        <p style="margin-top:0" class="muted">Download the project file and run the PYP encoder with this server as license URL.</p>
        <pre>php bin/pyp encode --project-file=pyp.project.json \
  --src=./app --out=./dist \
  --server=<?= $e($apiUrl) ?> \
  --product=<?= $e(escapeshellarg($project['name'])) ?></pre>
      </div>
      <form method="post" action="<?= $purl ?>/download" class="card-foot" style="justify-content:space-between;flex-wrap:wrap">
        <?= $csrf() ?>
        <input name="password" type="password" required autocomplete="current-password" placeholder="Your password" aria-label="Your password" style="max-width:260px">
        <button class="btn" type="submit"><?= View::icon('download', 16) ?>Download pyp.project.json</button>
      </form>
    </div>
    <div class="card">
      <div class="card-head"><h2>2 · Licenses</h2><span class="faint"><?= count($licenses) ?></span></div>
      <?php $showProject = false; include __DIR__ . '/_licenses_table.php'; ?>
    </div>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h2>Details</h2></div>
      <div class="card-body">
        <dl class="kv">
          <dt>License URL</dt><dd class="mono"><?= $e($apiUrl) ?></dd>
          <dt>Public key</dt><dd class="mono"><?= $e($project['sign_public']) ?></dd>
          <dt>Created</dt><dd><?= View::date($project['created_at']) ?></dd>
        </dl>
        <p class="hint">The project file contains the secrets - keep it private and never ship it.</p>
      </div>
    </div>
    <form class="card" method="post" action="<?= $purl ?>">
      <?= $csrf() ?>
      <div class="card-head"><h2>Rename</h2></div>
      <div class="card-body"><input name="name" type="text" required maxlength="120" value="<?= $e($project['name']) ?>" aria-label="Project name"></div>
      <div class="card-foot"><button class="btn" type="submit">Save</button></div>
    </form>
  </div>
</div>
