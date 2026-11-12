<?php use PypServer\View; ?>
<div class="head">
  <div><h1><?= $e($project['name']) ?></h1><p class="sub mono"><?= $e($project['id']) ?></p></div>
  <a class="btn primary" href="/admin/licenses/new?project=<?= $e(rawurlencode($project['id'])) ?>">New license</a>
</div>
<div class="grid g2">
  <div class="card">
    <h2>1. Encode your application</h2>
    <p style="margin-top:0">Download the project file and run the PYP encoder with this server as license URL:</p>
    <pre>php bin/pyp encode --project-file=pyp.project.json \
  --src=./app --out=./dist \
  --server=<?= $e($apiUrl) ?> \
  --product=<?= $e(escapeshellarg($project['name'])) ?></pre>
    <form method="post" action="/admin/projects/<?= $e(rawurlencode($project['id'])) ?>/download" style="margin-top:16px">
      <?= $csrf() ?>
      <div class="field">
        <label for="password">Your password <span class="hint">- the file contains the project secrets, keep it private</span></label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button class="btn" type="submit">Download pyp.project.json</button>
    </form>
  </div>
  <div class="card">
    <h2>2. Hand out licenses</h2>
    <p style="margin-top:0">Your customers enter the key on <code>/pyp/activate.php</code> of their installation
      (they are redirected there automatically) or set <code>PYP_LICENSE</code>.</p>
    <dl class="kv">
      <dt>License URL</dt><dd class="mono"><?= $e($apiUrl) ?></dd>
      <dt>Public key</dt><dd class="mono"><?= $e($project['sign_public']) ?></dd>
      <dt>Created</dt><dd><?= View::ago($project['created_at']) ?></dd>
    </dl>
    <details style="margin-top:16px"><summary>Rename project</summary>
      <form method="post" action="/admin/projects/<?= $e(rawurlencode($project['id'])) ?>" style="margin-top:12px">
        <?= $csrf() ?>
        <div class="field"><input name="name" type="text" required maxlength="120" value="<?= $e($project['name']) ?>" aria-label="Project name"></div>
        <button class="btn" type="submit">Save</button>
      </form>
    </details>
  </div>
</div>
<div class="card flush">
  <div style="padding:16px 20px 0"><h2>Licenses (<?= count($licenses) ?>)</h2></div>
  <?php $showProject = false; include __DIR__ . '/_licenses_table.php'; ?>
</div>
