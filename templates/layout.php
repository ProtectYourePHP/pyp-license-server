<?php
/** @var callable $e */
use PypServer\Config;
use PypServer\Http;
use PypServer\View;

$flash = Http::flash();
$nav = $nav ?? '';
$sections = [
    'Overview' => ['dashboard' => ['/admin', 'home', 'Dashboard']],
    'Licensing' => [
        'licenses' => ['/admin/licenses', 'key', 'Licenses'],
        'projects' => ['/admin/projects', 'box', 'Projects'],
        'checks' => ['/admin/checks', 'activity', 'Activity'],
    ],
];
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
<input type="checkbox" id="nav" class="nav-toggle" aria-label="Toggle navigation">
<aside class="side" aria-label="Main navigation">
  <a class="side-brand" href="/admin">
    <span class="mark">PYP</span>
    <span><b><?= $e(Config::appName()) ?></b><small>ProtectYourePHP</small></span>
  </a>
  <nav class="side-nav">
    <?php foreach ($sections as $label => $items): ?>
      <div class="side-label"><?= $e($label) ?></div>
      <?php foreach ($items as $key => [$href, $icon, $text]): ?>
        <a href="<?= $href ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= View::icon($icon) ?><?= $e($text) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <span class="avatar"><?= $e(strtoupper(substr($user['email'], 0, 1))) ?></span>
    <span class="who">
      <a href="/admin/account"<?= $nav === 'account' ? ' aria-current="page"' : '' ?>><?= $e($user['email']) ?></a>
      <small>Administrator</small>
    </span>
    <form method="post" action="/admin/logout"><?= $csrf() ?><button class="icon-btn" type="submit" title="Sign out" aria-label="Sign out"><?= View::icon('logout') ?></button></form>
  </div>
</aside>
<label for="nav" class="scrim" aria-hidden="true"></label>
<div class="main">
  <header class="mobilebar">
    <label for="nav" class="icon-btn" aria-label="Open navigation"><?= View::icon('menu', 20) ?></label>
    <span class="mark">PYP</span> License Server
  </header>
  <main class="content">
    <?php if ($flash): ?><div class="flash <?= $e($flash['type']) ?>" role="status"><?= View::icon($flash['type'] === 'err' ? 'alert' : 'check') ?><?= $e($flash['text']) ?></div><?php endif; ?>
    <?= $content ?>
  </main>
</div>
<?php else: ?>
<main class="auth"><div class="auth-card"><?= $content ?></div></main>
<?php endif; ?>
</body>
</html>
