<?php
/** @var array $input @var array $types */
$v = static fn(string $k): string => (string)($input[$k] ?? '');
$lockInput = (array)($input['lock'] ?? []);
$suggest = array_values(array_unique(array_merge(['regular', 'extended', 'premium'], $types ?? [])));
?>
<section class="form-section">
  <div class="Subhead"><h2>Customer</h2></div>
  <div class="fields">
    <div class="form-row">
      <div><label for="customer">Customer</label><input id="customer" name="customer" type="text" maxlength="200" value="<?= $e($v('customer')) ?>" placeholder="Muster AG"></div>
      <div><label for="email">E-mail</label><input id="email" name="email" type="email" value="<?= $e($v('email')) ?>" placeholder="optional"></div>
    </div>
    <div>
      <label for="type">Type</label>
      <input id="type" name="type" type="text" maxlength="50" list="license-types" value="<?= $e($v('type')) ?>" placeholder="e.g. regular, extended, premium" aria-describedby="type-hint">
      <datalist id="license-types"><?php foreach ($suggest as $t): ?><option value="<?= $e($t) ?>"><?php endforeach; ?></datalist>
      <span class="hint" id="type-hint">Free text. Your application can read it with <code>\Pyp\Loader::license()['type']</code>.</span>
    </div>
  </div>
</section>

<section class="form-section">
  <div class="Subhead"><h2>Periods</h2></div>
  <p class="Subhead-desc">All dates are optional and end at 23:59 UTC.</p>
  <div class="form-row three">
    <div><label for="expires">License valid until</label><input id="expires" name="expires" type="date" value="<?= $e($v('expires')) ?>" aria-describedby="expires-hint"><span class="hint" id="expires-hint">Empty = unlimited. The software stops after this date.</span></div>
    <div><label for="support_until">Support until</label><input id="support_until" name="support_until" type="date" value="<?= $e($v('support_until')) ?>" aria-describedby="support-hint"><span class="hint" id="support-hint">Informational, readable by the application.</span></div>
    <div><label for="updates_until">Updates until</label><input id="updates_until" name="updates_until" type="date" value="<?= $e($v('updates_until')) ?>" aria-describedby="updates-hint"><span class="hint" id="updates-hint">Versions built after this date do not run with this license.</span></div>
  </div>
</section>

<section class="form-section">
  <div class="Subhead"><h2>Activation lock</h2></div>
  <p class="Subhead-desc">On the first successful activation, the license is locked to that installation. You can reset it later.</p>
  <div class="checks" role="group" aria-label="Lock on first activation" aria-describedby="lock-hint">
    <?php foreach (['domain' => 'Domain', 'ip' => 'Server IP', 'mac' => 'MAC address', 'path' => 'Installation path'] as $k => $label): ?>
      <label class="check"><input type="checkbox" name="lock[]" value="<?= $k ?>"<?= in_array($k, $lockInput, true) ? ' checked' : '' ?>><?= $label ?></label>
    <?php endforeach; ?>
  </div>
  <span class="hint" id="lock-hint">Values the installation does not report (e.g. MAC addresses on restricted hosting) are not locked.</span>
  <div class="checks checks-cli">
    <label class="check"><input type="checkbox" name="cli" value="1" aria-describedby="cli-hint"<?= !empty($input['cli']) ? ' checked' : '' ?>>Allow CLI runs without a domain</label>
  </div>
  <span class="hint" id="cli-hint">Cron jobs and console commands have no domain. Unchecked (recommended), they must set <code>PYP_DOMAIN</code> to pass a domain restriction or domain lock. Needs loader 1.6+ for the offline re-check.</span>
</section>

<section class="form-section">
  <div class="Subhead"><h2>Restrictions</h2></div>
  <p class="Subhead-desc">Allowed in addition to the lock. One entry per line, empty = no restriction.</p>
  <div class="fields">
    <div class="form-row">
      <div><label for="domains">Domains</label><textarea id="domains" name="domains" spellcheck="false" placeholder="shop.example.com&#10;*.example.com"><?= $e($v('domains')) ?></textarea></div>
      <div><label for="paths">Installation paths</label><textarea id="paths" name="paths" spellcheck="false" aria-describedby="paths-hint" placeholder="/var/www/vhosts/example.com/httpdocs&#10;/srv/apps/*"><?= $e($v('paths')) ?></textarea><span class="hint" id="paths-hint">Exact path, or ending in <code>/*</code> for everything below.</span></div>
    </div>
    <div class="form-row">
      <div><label for="ips">Server IPs</label><textarea id="ips" name="ips" spellcheck="false" placeholder="203.0.113.10&#10;10.0.0.0/8"><?= $e($v('ips')) ?></textarea></div>
      <div><label for="macs">MAC addresses</label><textarea id="macs" name="macs" spellcheck="false" placeholder="aa:bb:cc:dd:ee:ff"><?= $e($v('macs')) ?></textarea></div>
    </div>
  </div>
</section>

<section class="form-section">
  <div class="Subhead"><h2>Advanced</h2></div>
  <p class="Subhead-desc">Offline behaviour and notes.</p>
  <div class="fields">
    <div class="form-row">
      <div><label for="ttl">Cache time (seconds)</label><input id="ttl" name="ttl" type="number" min="0" max="604800" value="<?= $e($v('ttl') !== '' ? $v('ttl') : '3600') ?>" aria-describedby="ttl-hint"><span class="hint" id="ttl-hint">How long an installation runs without reaching this server. Changes apply after this time.</span></div>
      <div><label for="message">Message for the customer</label><input id="message" name="message" type="text" maxlength="500" value="<?= $e($v('message')) ?>" placeholder="optional" aria-describedby="message-hint"><span class="hint" id="message-hint">Shown when the license is refused.</span></div>
    </div>
    <div><label for="note">Internal note</label><textarea id="note" name="note" class="prose" placeholder="Order number, contact person, ..."><?= $e($v('note')) ?></textarea></div>
  </div>
</section>
