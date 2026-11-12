<?php use PypServer\View; ?>
<div class="card" style="max-width:480px;margin:8vh auto 0">
  <div class="empty">
    <?= View::icon('alert', 28) ?>
    <b><?= $e($title) ?></b>
    <p><?= $e($message) ?></p>
    <a class="btn" href="/admin"><?= View::icon('arrow-left', 16) ?>Back to the dashboard</a>
  </div>
</div>
