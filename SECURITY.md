# Security policy

The license server holds project secrets and decides who may run protected software, so security
reports are very welcome.

## Reporting a vulnerability

Please **do not open a public issue**. Report it privately via
[GitHub Security Advisories](https://github.com/ProtectYourePHP/pyp-license-server/security/advisories/new).
Issues in the encoder, the loader or the license protocol belong to
[pyp-encoder](https://github.com/ProtectYourePHP/pyp-encoder/security/advisories/new).

Include the affected version or commit, a description and steps to reproduce. You get an answer
within a few days; fixes are released as soon as possible and credited if you wish.

## Hardening checklist for operators

The admin dashboard shows a security checklist. In short: serve it over HTTPS, enable two-factor
authentication (`PYP_REQUIRE_2FA=1` for all admins), keep the app key in `PYP_APP_KEY` instead of
`data/app.key`, set `PYP_BASE_URL`, and only expose `public/` as document root.
