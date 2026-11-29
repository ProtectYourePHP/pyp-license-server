<?php
use PypServer\View;
$purl = '/admin/projects/' . $e(rawurlencode($project['id']));
$encodeCmd = "php bin/pyp encode --project-file=pyp.project.json \\\n  --src=./app --out=./dist \\\n  --server=" . $apiUrl . " \\\n  --product=" . escapeshellarg($project['name']);
?>
<div class="PageHead">
  <div>
    <p class="breadcrumbs"><a href="/admin/projects">Projects</a> / <?= $e($project['name']) ?></p>
    <h1><?= $e($project['name']) ?></h1>
    <p class="sub mono"><?= $e($project['id']) ?></p>
  </div>
  <div class="PageHead-actions"><a class="btn btn-primary" href="/admin/licenses/new?project=<?= $e(rawurlencode($project['id'])) ?>"><?= View::icon('plus', 16) ?>New license</a></div>
</div>

<div class="cols">
  <div class="stack">
    <div class="Box">
      <div class="Box-header"><h2 class="Box-title" id="encode-title">Encode your application</h2></div>
      <div class="Box-body">
        <p class="mt-0 muted">Download the project file and run the PYP encoder with this server as license URL.</p>
        <div class="pre-wrap"><pre><?= $e($encodeCmd) ?></pre><button class="btn btn-sm" type="button" data-copy="<?= $e($encodeCmd) ?>" aria-describedby="encode-title" hidden><?= View::icon('copy', 14) ?><span class="copy-label">Copy</span></button></div>
      </div>
      <form method="post" action="<?= $purl ?>/download" class="Box-footer">
        <?= $csrf() ?>
        <button class="btn" type="submit"><?= View::icon('download', 16) ?>Download pyp.project.json</button>
      </form>
    </div>
    <div class="Box">
      <div class="Box-header"><h2 class="Box-title">Licenses <span class="Counter"><?= count($licenses) ?></span></h2></div>
      <?php $showProject = false; include __DIR__ . '/_licenses_table.php'; ?>
    </div>
  </div>
  <div class="stack">
    <div class="Box">
      <div class="Box-header"><h2 class="Box-title">Details</h2></div>
      <div class="Box-body">
        <dl class="kv">
          <dt id="url-label">License URL</dt><dd><span class="copyline"><code><?= $e($apiUrl) ?></code><button class="btn btn-sm" type="button" data-copy="<?= $e($apiUrl) ?>" aria-describedby="url-label" hidden><span class="copy-label">Copy</span></button></span></dd>
          <dt>Public key</dt><dd class="mono"><?= $e($project['sign_public']) ?></dd>
          <dt>Created</dt><dd><?= View::date($project['created_at']) ?></dd>
        </dl>
        <p class="hint">The project file contains the secrets. Keep it private and never ship it.</p>
      </div>
    </div>
    <form class="Box" method="post" action="<?= $purl ?>">
      <?= $csrf() ?>
      <div class="Box-header"><h2 class="Box-title">Rename</h2></div>
      <div class="Box-body"><input name="name" type="text" required maxlength="120" value="<?= $e($project['name']) ?>" aria-label="Project name"></div>
      <div class="Box-footer"><button class="btn" type="submit">Save</button></div>
    </form>
  </div>
</div>
