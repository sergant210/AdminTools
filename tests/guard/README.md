# Legacy MODX API guard

Static guard for issue #38. It fails when new legacy MODX 2 / xPDO 1.x API usage appears in code that should stay MODX 2/3 compatible.

## What it checks

- `legacy-model-require`: any `MODX_CORE_PATH . 'model/modx/...'` path reference (including split require patterns; removed in MODX 3).
- `legacy-short-class-api`: short MODX 2/xPDO class names in `extends`, `instanceof`, `new`, type hints, `getService('rest.modRestCurlClient')`, and quoted `newObject/getObject/loadClass/setClassAlias('modAction'|'modX'|...)` calls (`modX`, `modProcessor`, `modObject*Processor`, `modSystemEvent`, `modCacheManager`, `modAction`, `modRestCurlClient`, `xPDO`).
- `xpdo-schema-version-1.1`: xPDO schema `version="1.1"`.
- `xpdo-schema-myisam`: `MyISAM` in xPDO schema/maps.

Scanned paths are defined in `tests/guard/legacy_api_guard.php` (`core/`, `_build/`, model schema/map dirs).

Known limitation: static/constant usage like `modX::LOG_LEVEL_*` or `modSystemEvent::MODE_*` is not covered by rule 2 (issue scope lists extends/instanceof/type hints/getService; extend rules when migrating those call sites).

## Run

```bash
php tests/guard/legacy_api_guard.php
```

Strict mode (ignore allowlist, useful to see full legacy debt / reproduce "fails on current master"):

```bash
php tests/guard/legacy_api_guard.php --strict
```

Custom allowlist:

```bash
php tests/guard/legacy_api_guard.php --allowlist=tests/guard/allowlist.json
```

## Allowlist (known debt)

`tests/guard/allowlist.json` contains known existing violations that are already tracked by issues. The file is an object with `_comment` and `entries`. Each entry must be specific and include an issue reference:

```json
{
  "_comment": "Known legacy MODX 2/xPDO API debt allowlisted for #38 guard.",
  "entries": [
    {
      "rule": "legacy-model-require",
      "file": "_build/build.transport.php",
      "contains": "require_once MODX_CORE_PATH . 'model/modx/modx.class.php';",
      "issue": "#41",
      "note": "Known MODX 2 legacy debt; migrate in milestone 1"
    }
  ]
}
```

Rules:
- Do not add allowlist entries for new code.
- Prefer fixing the code over allowlisting.
- `rule`, `file`, `contains`, `issue`, and `note` are required; invalid/missing allowlist fails the guard.
- When a debt item is fixed, remove its allowlist entry in the same PR (unused entries fail the guard).
- Keep `contains` exact enough to match only the intended line.

## Adding a new compatible implementation

When migrating legacy code:

1. Move version-specific logic into an explicit compat layer (small dedicated file/class), or use namespaced MODX 3 API with MODX 2 fallback.
2. Keep the compat layer narrow and documented.
3. If the compat layer must use a legacy class name internally, add a narrow path exclusion in `legacy_api_guard.php` with a comment explaining why (prefer this only for real compat shims).
4. Remove the corresponding allowlist entry.
5. Run `php tests/guard/legacy_api_guard.php` and `php tests/guard/legacy_api_guard.php --strict` to confirm debt decreased.

## CI

GitHub Actions workflow `.github/workflows/guard.yml` runs the guard on push/PR to `master`.

- CI uses allowlist mode: it blocks new/unallowlisted legacy API usage while allowing already tracked migration debt.
- `--strict` mode fails on current `master` until milestone 1 debt is migrated (acceptance for #38).
- After milestone 1, remove remaining allowlist entries; the same guard should pass in strict/default mode.
