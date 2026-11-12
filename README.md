# PYP License Server

Demo license server for **PYP (ProtectYourePHP)**: manage projects and licenses in a web UI and
answer the license checks of encoded applications
([protocol v1](https://github.com/ProtectYourePHP/ProtectYourePHP/blob/main/docs/license-protocol.md)).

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

* Project secrets and signing keys are encrypted at rest with an app key (`data/app.key` or `PYP_APP_KEY`).
* Admin UI: session cookies `HttpOnly` + `SameSite`, CSRF tokens on every form, CSP,
  `X-Frame-Options: DENY`, login rate limit, passwords hashed with `password_hash()`.
* The web setup requires a one-time token from `data/setup-token.txt`, so nobody can claim a
  freshly deployed instance. Alternatively create the admin with `PYP_ADMIN_EMAIL` /
  `PYP_ADMIN_PASSWORD` or `bin/pyp-server user:create`.
* Only `public/` is the document root; `data/` is never served.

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

Upload the repository, point the document root to `public/` and make `data/` writable for PHP
(or set `PYP_DATA_DIR` to a directory outside the web root). Requires `pdo_sqlite` and `sodium`.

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
| `PYP_TRUST_PROXY` | `0` | use `X-Forwarded-For` / `X-Forwarded-Proto` |
| `PYP_ADMIN_EMAIL`, `PYP_ADMIN_PASSWORD` | | create the first admin automatically |

## Tests

```bash
php tests/e2e.php                                 # admin UI + API
PYP_MAIN=../ProtectYourePHP php tests/e2e.php     # plus a real encode/run round trip
```

## License

MIT
