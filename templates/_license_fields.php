<?php
/** @var array $input @var array $types */
$v = static fn(string $k): string => (string)($input[$k] ?? '');
$lockInput = (array)($input['lock'] ?? []);
$suggest = array_values(array_unique(array_merge(['regular', 'extended', 'premium'], $types ?? [])));
?>
<section class="form-section">
  <div><h3>Customer</h3><p>Who the license is for and which edition they bought.</p></div>
  <div class="fields">
    <div class="row">
      <div><label for="customer">Customer</label><input id="customer" name="customer" type="text" maxlength="200" value="<?= $e($v('customer')) ?>" placeholder="Muster AG"></div>
      <div><label for="email">E-mail</label><input id="email" name="email" type="email" value="<?= $e($v('email')) ?>" placeholder="optional"></div>
    </div>
    <div>
      <label for="type">Type</label>
      <input id="type" name="type" type="text" maxlength="50" list="license-types" value="<?= $e($v('type')) ?>" placeholder="e.g. regular, extended, premium">
      <datalist id="license-types"><?php foreach ($suggest as $t): ?><option value="<?= $e($t) ?>"><?php endforeach; ?></datalist>
      <span class="hint">Free text. Your application can read it with <code>\Pyp\Loader::license()['type']</code>.</span>
    </div>
  </div>
</section>

<section class="form-section">
  <div><h3>Periods</h3><p>All dates are optional and end at 23:59 UTC.</p></div>
  <div class="fields">
    <div class="row three">
      <div><label for="expires">License valid until</label><input id="expires" name="expires" type="date" value="<?= $e($v('expires')) ?>"><span class="hint">Empty = unlimited. The software stops after this date.</span></div>
      <div><label for="support_until">Support until</label><input id="support_until" name="support_until" type="date" value="<?= $e($v('support_until')) ?>"><span class="hint">Informational, readable by the application.</span></div>
      <div><label for="updates_until">Updates until</label><input id="updates_until" name="updates_until" type="date" value="<?= $e($v('updates_until')) ?>"><span class="hint">Versions built after this date do not run with this license.</span></div>
    </div>
  </div>
</section>

<section class="form-section">
  <div><h3>Activation lock</h3><p>On the first successful activation, the license is locked to that installation. You can reset it later.</p></div>
  <div class="fields">
    <div class="checks" role="group" aria-label="Lock on first activation">
      <?php foreach (['domain' => 'Domain', 'ip' => 'Server IP', 'mac' => 'MAC address', 'path' => 'Installation path'] as $k => $label): ?>
        <label class="check"><input type="checkbox" name="lock[]" value="<?= $k ?>"<?= in_array($k, $lockInput, true) ? ' checked' : '' ?>><?= $label ?></label>
      <?php endforeach; ?>
    </div>
    <span class="hint">Values the installation does not report (e.g. MAC addresses on restricted hosting) are not locked.</span>
  </div>
</section>

<section class="form-section">
  <div><h3>Restrictions</h3><p>Allowed in addition to the lock. One entry per line, empty = no restriction.</p></div>
  <div class="fields">
    <div class="row">
      <div><label for="domains">Domains</label><textarea id="domains" name="domains" spellcheck="false" placeholder="shop.example.com&#10;*.example.com"><?= $e($v('domains')) ?></textarea></div>
      <div><label for="paths">Installation paths</label><textarea id="paths" name="paths" spellcheck="false" placeholder="/var/www/vhosts/example.com/httpdocs&#10;/srv/apps/*"><?= $e($v('paths')) ?></textarea><span class="hint">Exact path, or ending in <code>/*</code> for everything below.</span></div>
    </div>
    <div class="row">
      <div><label for="ips">Server IPs</label><textarea id="ips" name="ips" spellcheck="false" placeholder="203.0.113.10&#10;10.0.0.0/8"><?= $e($v('ips')) ?></textarea></div>
      <div><label for="macs">MAC addresses</label><textarea id="macs" name="macs" spellcheck="false" placeholder="aa:bb:cc:dd:ee:ff"><?= $e($v('macs')) ?></textarea></div>
    </div>
  </div>
</section>

<section class="form-section">
  <div><h3>Advanced</h3><p>Offline behaviour and notes.</p></div>
  <div class="fields">
    <div class="row">
      <div><label for="ttl">Cache time (seconds)</label><input id="ttl" name="ttl" type="number" min="0" max="604800" value="<?= $e($v('ttl') !== '' ? $v('ttl') : '3600') ?>"><span class="hint">How long an installation runs without reaching this server. Changes apply after this time.</span></div>
      <div><label for="message">Message for the customer</label><input id="message" name="message" type="text" maxlength="500" value="<?= $e($v('message')) ?>" placeholder="optional"><span class="hint">Shown when the license is refused.</span></div>
    </div>
    <div><label for="note">Internal note</label><textarea id="note" name="note" class="prose" placeholder="Order number, contact person, ..."><?= $e($v('note')) ?></textarea></div>
  </div>
</section>
