<?php /** @var array $input */ $v = static fn(string $k) => (string)($input[$k] ?? ''); ?>
<div class="row">
  <div class="field"><label for="customer">Customer</label><input id="customer" name="customer" type="text" maxlength="200" value="<?= $e($v('customer')) ?>"></div>
  <div class="field"><label for="email">E-mail <span class="hint">(optional)</span></label><input id="email" name="email" type="email" value="<?= $e($v('email')) ?>"></div>
</div>
<div class="row">
  <div class="field"><label for="expires">Valid until <span class="hint">(empty = unlimited)</span></label><input id="expires" name="expires" type="date" value="<?= $e($v('expires')) ?>"></div>
  <div class="field"><label for="ttl">Cache time in seconds <span class="hint">(how long installations may run offline)</span></label><input id="ttl" name="ttl" type="number" min="0" max="604800" value="<?= $e($v('ttl') !== '' ? $v('ttl') : '3600') ?>"></div>
</div>
<div class="row">
  <div class="field"><label for="domains">Domains <span class="hint">(one per line, *.example.com allowed)</span></label><textarea id="domains" name="domains" spellcheck="false"><?= $e($v('domains')) ?></textarea></div>
  <div class="field"><label for="ips">Server IPs <span class="hint">(one per line, CIDR allowed)</span></label><textarea id="ips" name="ips" spellcheck="false"><?= $e($v('ips')) ?></textarea></div>
  <div class="field"><label for="macs">MAC addresses <span class="hint">(one per line)</span></label><textarea id="macs" name="macs" spellcheck="false"><?= $e($v('macs')) ?></textarea></div>
</div>
<div class="field"><label for="message">Message for the customer <span class="hint">(shown when the license is refused, optional)</span></label><input id="message" name="message" type="text" maxlength="500" value="<?= $e($v('message')) ?>"></div>
<div class="field"><label for="note">Internal note</label><textarea id="note" name="note" style="font-family:inherit"><?= $e($v('note')) ?></textarea></div>
