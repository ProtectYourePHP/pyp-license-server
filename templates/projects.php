<?php use PypServer\View; ?>
<div class="head"><div><h1>Projects</h1><p class="sub">A project is one product you encode. Each has its own keys.</p></div></div>
<div class="card flush">
  <?php if (!$projects): ?>
    <div class="empty">No projects yet.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Project id</th><th>Licenses</th><th>Created</th></tr></thead>
    <tbody>
    <?php foreach ($projects as $p): ?>
      <tr>
        <td><a href="/admin/projects/<?= $e(rawurlencode($p['id'])) ?>"><?= $e($p['name']) ?></a></td>
        <td class="mono"><?= $e($p['id']) ?></td>
        <td class="num"><?= (int)$p['licenses'] ?></td>
        <td><?= View::ago($p['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<div class="grid g2">
  <div class="card">
    <h2>New project</h2>
    <form method="post" action="/admin/projects">
      <?= $csrf() ?>
      <div class="field"><label for="name">Product name</label><input id="name" name="name" type="text" required maxlength="120" placeholder="My Shop"></div>
      <button class="btn primary" type="submit">Create project</button>
    </form>
  </div>
  <div class="card">
    <h2>Import existing project</h2>
    <p class="muted" style="margin-top:0">Already ran <code>pyp init</code>? Import its <code>pyp.project.json</code> so files you encoded earlier keep working.</p>
    <form method="post" action="/admin/projects/import" enctype="multipart/form-data">
      <?= $csrf() ?>
      <div class="field"><label for="file">pyp.project.json</label><input id="file" name="file" type="file" accept=".json,application/json"></div>
      <details class="field"><summary>or paste the JSON</summary><textarea name="json" aria-label="Project JSON"></textarea></details>
      <button class="btn" type="submit">Import</button>
    </form>
  </div>
</div>
