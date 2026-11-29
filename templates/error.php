<?php use PypServer\View; ?>
<div class="Box maxw-md">
  <div class="Box-header"><h1 class="Box-title"><?= View::icon('alert', 16) ?><?= $e($title) ?></h1></div>
  <div class="Box-body">
    <p class="mt-0"><?= $e($message) ?></p>
    <a class="btn" href="/admin">Back to the dashboard</a>
  </div>
</div>
