# Deaktiver — agent notes

WordPress plugin that turns **off** native features. Config key `true` = that feature is disabled.

PHP 8.0+, WordPress 6.0+, namespace `Deaktiver\`. Main file: `deaktiver.php`. Human docs and changelog: `README.md`.

## Architecture

- `Deaktiver\Deaktive\Deaktiver::init()` runs at plugin load. It reads config, instantiates one class per enabled key, then calls `disable()` on each.
- Key → class: strip `-` / `_`, camel-case, prefix `Deaktive`. Example: `powered-by` → `Deaktiver\Deaktive\DeaktivePoweredBy`. Missing class = skip, no fatal.
- Config: `{active-theme}/config/deaktiver.php` if it exists (form locked). Else option `deaktiver_config` + 24h transient. Labels: `config/options.php`.
- Admin page: `src/Options/OptionsPage.php` (capability `activate_plugins`). Save: AJAX `save_dkr_config` in `OptionsServices`.
- Admin UI assets: Alpine + Vite in `admin-app/` (dev port 9980). Do not hand-edit `admin-app/dist/`.

Keep files small and one concern per class. Comments and docblocks in English.

## Adding or changing an option

Do all of this in the same change:

1. Key in `config/options.php` and `config/deaktiver.php`.
2. Class `src/Deaktive/Deaktive{Name}.php` extending `DeaktiveBase`.
3. Only the requested behaviour — no extra options, roles, or limits.
4. If the change ships: bump `Version` in `deaktiver.php` (patch for fixes) and add a `README.md` Changelog entry.

`disable()` should only register hooks. Header mutations must no-op when `headers_sent()` is true (page cache can flush before `wp` / `send_headers`).

## Invariants

- **`posts`:** block native `post` / `category` / `post_tag` only. Custom post types on `post.php` / `post-new.php` must keep working. Resolve type from GET `post_type`, then POST `post_type`, then `get_post_type()` of the edited ID (classic save has no query string).
- **`jquery`:** deregister on the front for guests only — not admin, not logged-in, not `wp-login.php`.
- **`powered-by`:** remove `X-Powered-By` at load and on `send_headers` priority 0; never call `header_remove()` after output has started.
- Theme config file wins over the database; do not write options when it is present.

## Tests and admin build

```bash
composer test
# php tests/DeaktivePostsResolveTest.php
```

Tests are CLI-only with stubs in `tests/bootstrap.php` — they do not boot WordPress. Add a test next to that file when behaviour is resolvable without WP.

```bash
cd admin-app && npm run dev    # HMR
cd admin-app && npm run build  # dist/
```

Do not commit unless asked. Do not invent features outside the request.
