`pyp-loader.php` is a verbatim copy of
[`loader/pyp-loader.php`](https://github.com/ProtectYourePHP/ProtectYourePHP/blob/main/loader/pyp-loader.php)
from the main repository. The server uses its protocol helpers (`Loader::canonical()`,
`Loader::projectShare()`, `Loader::checkRestrictions()`, `Loader::normalizeKey()`), so server and
loader always agree on signatures, key shares and restriction rules.

Update it together with the main repository (CI checks the copy is unchanged):

```bash
curl -fsSLo lib/pyp-loader.php https://raw.githubusercontent.com/ProtectYourePHP/ProtectYourePHP/main/loader/pyp-loader.php
```
