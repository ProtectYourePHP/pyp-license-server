# PYP License Server

Demo license server for **PYP (ProtectYourePHP)**: manage projects and licenses in a web UI and
answer the license checks of encoded applications
([protocol v1](https://github.com/ProtectYourePHP/pyp-encoder/blob/main/docs/license-protocol.md)).

Plain PHP 8.1+ and SQLite, no framework, no Composer dependencies. Runs on any PHP web hosting
or with Docker.

## Features

* **Projects** - create (same keys as `pyp init`) or import an existing `pyp.project.json`;
  download the project file for the encoder (password confirmation required).
* **Licenses** - customer, e-mail, expiry date, domains (`*.example.com`), server IPs (CIDR),
  MAC addresses, cache time (how long installations may run offline), message shown to the
  customer, internal note; search and filter; revoke / restore / delete.
* **Activity** - every license check with result, domain, client IP, PHP and loader version
  (kept 90 days); "last seen" per license.
* **License API** - `POST /api/v1/license`, Ed25519-signed answers, key share sealed to the
  client's ephemeral key, per-IP rate limit. `GET /api/v1/health` for monitoring.

## Security

* **Secrets encrypted at rest** - project secrets, signing keys, TOTP secrets and license keys are
  encrypted with the app key (`data/app.key` or, better, `PYP_APP_KEY`). License keys are looked up
  by a keyed hash, so a copy of the database alone reveals no usable key. Deleted data is zeroed
  (`secure_delete`).
* **Two-factor authentication** (TOTP, any authenticator app) with ten one-time recovery codes;
  used codes cannot be replayed. `PYP_REQUIRE_2FA=1` makes it mandatory.
* **Sudo mode** - downloading a project file, deleting a license and changing 2FA require a
  password confirmation within the last 15 minutes.
* **Sessions** - `HttpOnly`, `SameSite=Strict`, `__Host-` prefix on HTTPS, idle timeout
  (`PYP_SESSION_IDLE`) and 12 h absolute lifetime. Changing the password signs out all other
  sessions; "Sign out other sessions" does the same on demand.
* **Brute force** - sign-in, 2FA and password confirmation are limited per client address and per
  account; unknown users cost the same time as known ones. Passwords hashed with Argon2id.
* **Audit log** - sign-ins (also failed ones), 2FA changes, project downloads and every license
  change with user and client IP, kept 365 days.
* **Browser hardening** - strict CSP without `unsafe-inline` (no inline CSS/JS), CSRF tokens plus
  an `Origin` check, `X-Frame-Options: DENY`, `Permissions-Policy`, HSTS on HTTPS.
* **Proxies** - with `PYP_TRUST_PROXY=N` the client address is taken from the N-th
  `X-Forwarded-For` entry from the right, so clients cannot forge it to dodge rate limits.
* The web setup requires a one-time token from `data/setup-token.txt`, so nobody can claim a
  freshly deployed instance. Alternatively create the admin with `PYP_ADMIN_EMAIL` /
  `PYP_ADMIN_PASSWORD` or `bin/pyp-server user:create`.
* Only `public/` is the document root; `data/` is never served.

The dashboard shows a security checklist for the running instance, with one-click fixes where the
admin can resolve an item itself (public base URL, guided move of the app key to `PYP_APP_KEY`).

## Quick start

```bash
php bin/pyp-server init                 # creates data/, prints the setup token
php bin/pyp-server serve 127.0.0.1:8080 # open http://127.0.0.1:8080/admin
```

### Docker

```bash
docker compose up -d --build
docker compose exec license-server cat /var/www/app/data/setup-token.txt
# open http://localhost:8080/admin
```

Put a TLS reverse proxy in front of it (set `PYP_TRUST_PROXY=1`) - encoded applications should
use an `https://` license URL.

### Web hosting

Upload the repository and make `data/` writable for PHP. Requires `pdo_sqlite` and `sodium`.

* **Document root = the uploaded folder** (Plesk `httpdocs`, cPanel `public_html`, ...): works as it
  is. The `.htaccess` in the root rewrites every request internally to `public/` (the URL stays
  `/admin`), so `data/`, `src/`, `.git` and all other files outside `public/` are never served.
  Without `mod_rewrite` it blocks everything instead of exposing files.
* **Better:** point the document root to `public/` (Plesk: *Hosting Settings → Document root*
  `httpdocs/public`) and/or set `PYP_DATA_DIR` to a directory outside the web root.
* **nginx without Apache** ignores `.htaccess`: there the document root **must** be `public/`.

## Using it with the encoder

1. Create a project and download `pyp.project.json`.
2. Encode: `php bin/pyp encode --project-file=pyp.project.json --src=app --out=dist --server=https://licenses.example.com/api/v1/license`
3. Create a license and send the key to your customer. Unlicensed installations redirect to
   `/pyp/activate.php`, where the customer enters the key.

## Configuration

| Variable | Default | |
|---|---|---|
| `PYP_DATA_DIR` | `./data` | SQLite database, app key, sessions |
| `PYP_APP_KEY` | `data/app.key` | base64, 32 bytes; encrypts project secrets - back it up with the database |
| `PYP_APP_NAME` | `PYP License Server` | shown in the UI |
| `PYP_RATE_LIMIT` | `120` | license API requests per IP and minute (`0` = off) |
| `PYP_TRUST_PROXY` | `0` | number of reverse proxies in front (`1` = one); enables `X-Forwarded-For` / `-Proto` |
| `PYP_BASE_URL` | from request | public URL, e.g. `https://licenses.example.com`; can also be set under Settings > Server |
| `PYP_SESSION_IDLE` | `3600` | admin sign-out after this many idle seconds |
| `PYP_REQUIRE_2FA` | `0` | `1` = every admin must set up two-factor authentication |
| `PYP_ADMIN_EMAIL`, `PYP_ADMIN_PASSWORD` | | create the first admin automatically |

## Maintenance CLI

```bash
php bin/pyp-server user:password admin@example.com   # new password, ends all sessions
php bin/pyp-server user:2fa-reset admin@example.com  # lost authenticator and recovery codes
```

## Tests

```bash
php tests/e2e.php                                 # admin UI + API
PYP_MAIN=../pyp-encoder php tests/e2e.php     # plus a real encode/run round trip
```

## License

MIT
