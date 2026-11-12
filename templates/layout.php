<?php
/** @var callable $e */
use PypServer\Config;
use PypServer\Http;

$flash = Http::flash();
$nav = $nav ?? '';
$items = ['dashboard' => ['/admin', 'Dashboard'], 'projects' => ['/admin/projects', 'Projects'], 'licenses' => ['/admin/licenses', 'Licenses'], 'checks' => ['/admin/checks', 'Activity']];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $e($title ?? '') ?> · <?= $e(Config::appName()) ?></title>
<?php include __DIR__ . '/_style.php'; ?>
</head>
<body>
<?php if (isset($user)): ?>
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="/admin"><span class="logo">PYP</span><span class="brand-name"><?= $e(Config::appName()) ?></span></a>
    <nav class="nav">
      <?php foreach ($items as $k => [$href, $label]): ?>
        <a href="<?= $href ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="me">
      <a href="/admin/account"<?= $nav === 'account' ? ' aria-current="page"' : '' ?>><?= $e($user['email']) ?></a>
      <form method="post" action="/admin/logout"><?= $csrf() ?><button class="link" type="submit">Sign out</button></form>
    </div>
  </div>
</header>
<?php endif; ?>
<main class="wrap">
  <?php if ($flash): ?><div class="flash <?= $e($flash['type']) ?>" role="status"><?= $e($flash['text']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
