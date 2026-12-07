# AdminTools smoke test

Smoke script for issue #37.

## What it checks

- Bootstraps MODX (2.x/3.x) from `--modx`.
- Optionally installs a previous package (`--upgrade-from`) then installs current package.
- Scans MODX error log for fatal/AdminTools markers (`modcachemanager.class.php`, fatal/uncaught errors).
- Logs into manager via connector endpoint and loads `/manager/`.
- Calls key AdminTools connector processors and fails on PHP fatal / invalid JSON response.

## Local run

Prerequisites: running MODX 2.8.8-pl or MODX 3.2.x-pl, built transport package.

```bash
php -S 127.0.0.1:8080 -t /path/to/modx >/tmp/modx-php-server.log 2>&1 &
php tests/smoke/run.php \
  --modx=/path/to/modx/ \
  --url=http://127.0.0.1:8080 \
  --package=/path/to/admintools-<version>-pl.transport.zip \
  --upgrade-from=/path/to/admintools-1.15.3-pl.transport.zip \
  --user=admin --password=AdminAdmin1
```

Expected on current codebase:
- MODX 2.8.8-pl: should pass.
- MODX 3.2.x-pl: should fail (red) because of known MODX 3 incompatibilities (e.g. #30).

CI runs the same script in `.github/workflows/smoke.yml` matrix (`2.8.8-pl`, `3.2.4-pl`).
