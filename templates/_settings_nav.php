<?php /** @var string $nav */ ?>
<nav class="SubNav" aria-label="Settings">
  <a href="/admin/account"<?= $nav === 'account' ? ' aria-current="page"' : '' ?>>Account</a>
  <a href="/admin/account/security"<?= $nav === 'security' ? ' aria-current="page"' : '' ?>>Security</a>
  <a href="/admin/settings/server"<?= $nav === 'server' ? ' aria-current="page"' : '' ?>>Server</a>
</nav>
