<?php
/** @var callable $e */
use PypServer\Config;
use PypServer\Http;
use PypServer\View;

$flash = Http::flash();
$nav = $nav ?? '';
$tabs = [
    'dashboard' => ['/admin', 'home', 'Dashboard', null],
    'licenses' => ['/admin/licenses', 'key', 'Licenses', $navCounts['licenses'] ?? null],
    'projects' => ['/admin/projects', 'box', 'Projects', $navCounts['projects'] ?? null],
    'checks' => ['/admin/checks', 'activity', 'Activity', null],
    'audit' => ['/admin/audit', 'log', 'Audit log', null],
];
$flashIcon = ['ok' => 'check', 'err' => 'alert', 'warn' => 'alert', 'info' => 'info'];
$flashHtml = '';
if ($flash) {
    $ft = in_array($flash['type'], ['ok', 'err', 'warn', 'info'], true) ? $flash['type'] : 'info';
    $flashHtml = '<div class="flash flash-' . $ft . '" role="status">' . View::icon($flashIcon[$ft]) . '<div>' . $e($flash['text']) . '</div></div>';
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $e($title ?? '') ?> · <?= $e(Config::appName()) ?></title>
<link rel="stylesheet" href="<?= $e(View::asset('app.css')) ?>">
<script src="<?= $e(View::asset('app.js')) ?>" defer></script>
</head>
<body>
<?php if (isset($user)): ?>
<header class="AppHeader">
  <div class="AppHeader-inner">
    <a class="AppHeader-brand" href="/admin"><?= View::icon('key', 24) ?><span><?= $e(Config::appName()) ?></span></a>
    <details class="usermenu">
      <summary><?= View::icon('user', 18) ?><span><?= $e($user['email']) ?></span><?= View::icon('chevron-down', 14) ?></summary>
      <div class="menu">
        <div class="menu-head">Signed in as<b><?= $e($user['email']) ?></b></div>
        <a href="/admin/account">Account</a>
        <a href="/admin/account/security">Security</a>
        <hr>
        <form method="post" action="/admin/logout"><?= $csrf() ?><button type="submit">Sign out</button></form>
      </div>
    </details>
  </div>
</header>
<div class="NavBar">
  <nav class="UnderlineNav" aria-label="Main navigation">
    <?php foreach ($tabs as $key => [$href, $icon, $text, $count]): ?>
      <a href="<?= $href ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= View::icon($icon, 16) ?><?= $e($text) ?><?php if ($count !== null): ?> <span class="Counter"><?= (int)$count ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
</div>
<?php if (empty($user['totp_enabled']) && $nav !== 'security'): ?>
<div class="banner"><div><?= View::icon('alert', 16) ?><span>Two-factor authentication is off. Protect this server: <a href="/admin/account/security">Enable 2FA</a></span></div></div>
<?php endif; ?>
<main class="container">
  <?= $flashHtml ?>
  <?= $content ?>
</main>
<?php else: ?>
<main class="auth"><div class="auth-card">
  <?= $flashHtml ?>
  <?= $content ?>
</div></main>
<?php endif; ?>
</body>
</html>
