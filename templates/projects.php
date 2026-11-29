<?php use PypServer\View; ?>
<div class="PageHead">
  <div><h1>Projects</h1><p class="sub">A project is one product you encode. Each project has its own keys.</p></div>
</div>
<div class="Box mb-3">
  <?php if (!$projects): ?>
    <div class="Box-empty">No projects yet. Create one below or import an existing <code>pyp.project.json</code>.</div>
  <?php else: ?>
  <div class="table-wrap" tabindex="0" role="region" aria-label="Projects"><table>
    <thead><tr><th scope="col">Project</th><th scope="col">Project id</th><th scope="col" class="num">Licenses</th><th scope="col">Created</th></tr></thead>
    <tbody>
    <?php foreach ($projects as $p): ?>
      <tr>
        <td><a class="cell-link" href="/admin/projects/<?= $e(rawurlencode($p['id'])) ?>"><span class="cell-title"><?= $e($p['name']) ?></span></a></td>
        <td class="mono muted"><?= $e($p['id']) ?></td>
        <td class="num"><?= (int)$p['licenses'] ?></td>
        <td class="muted"><?= View::date($p['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<div class="cols-2">
  <form class="Box" method="post" action="/admin/projects">
    <?= $csrf() ?>
    <div class="Box-header"><h2 class="Box-title">New project</h2></div>
    <div class="Box-body fields">
      <div><label for="name">Product name</label><input id="name" name="name" type="text" required maxlength="120" placeholder="My Shop" aria-describedby="name-hint"><span class="hint" id="name-hint">Creates a project secret and signing keys, like <code>pyp init</code>.</span></div>
    </div>
    <div class="Box-footer"><button class="btn btn-primary" type="submit">Create project</button></div>
  </form>
  <form class="Box" method="post" action="/admin/projects/import" enctype="multipart/form-data">
    <?= $csrf() ?>
    <div class="Box-header"><h2 class="Box-title">Import project</h2></div>
    <div class="Box-body fields">
      <div><label for="file">pyp.project.json</label><input id="file" name="file" type="file" accept=".json,application/json" aria-describedby="file-hint"><span class="hint" id="file-hint">Files you encoded with this project keep working.</span></div>
      <div><label for="json">or paste the JSON</label><textarea id="json" name="json" spellcheck="false"></textarea></div>
    </div>
    <div class="Box-footer"><button class="btn" type="submit">Import</button></div>
  </form>
</div>
