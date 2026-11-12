<?php use PypServer\View; ?>
<div class="page-head">
  <div><h1>Projects</h1><p class="sub">A project is one product you encode. Each project has its own keys.</p></div>
</div>
<div class="card">
  <?php if (!$projects): ?>
    <div class="empty"><?= View::icon('box', 28) ?><b>No projects yet</b>Create one below or import an existing <code>pyp.project.json</code>.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Project</th><th>Project id</th><th style="text-align:right">Licenses</th><th>Created</th></tr></thead>
    <tbody>
    <?php foreach ($projects as $p): ?>
      <tr>
        <td><a class="row-link" href="/admin/projects/<?= $e(rawurlencode($p['id'])) ?>"><span class="cell-title"><?= $e($p['name']) ?></span></a></td>
        <td class="mono muted"><?= $e($p['id']) ?></td>
        <td class="num"><?= (int)$p['licenses'] ?></td>
        <td class="muted"><?= View::date($p['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<div class="grid cols-2">
  <form class="card" method="post" action="/admin/projects">
    <?= $csrf() ?>
    <div class="card-head"><h2><?= View::icon('plus', 16) ?>New project</h2></div>
    <div class="card-body fields">
      <div><label for="name">Product name</label><input id="name" name="name" type="text" required maxlength="120" placeholder="My Shop"><span class="hint">Creates a project secret and signing keys, like <code>pyp init</code>.</span></div>
    </div>
    <div class="card-foot"><button class="btn primary" type="submit">Create project</button></div>
  </form>
  <form class="card" method="post" action="/admin/projects/import" enctype="multipart/form-data">
    <?= $csrf() ?>
    <div class="card-head"><h2><?= View::icon('download', 16) ?>Import project</h2></div>
    <div class="card-body fields">
      <div><label for="file">pyp.project.json</label><input id="file" name="file" type="file" accept=".json,application/json"><span class="hint">Files you encoded with this project keep working.</span></div>
      <div><label for="json">or paste the JSON</label><textarea id="json" name="json" spellcheck="false"></textarea></div>
    </div>
    <div class="card-foot"><button class="btn" type="submit">Import</button></div>
  </form>
</div>
