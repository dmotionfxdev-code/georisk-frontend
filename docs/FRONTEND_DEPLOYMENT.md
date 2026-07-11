# NOVA GeoRisk Frontend — Deployment Guide (RC1)

This guide covers deploying `georisk-frontend` (Laravel 12 + Livewire 3) to a shared-hosting/cPanel environment, and the general Laravel requirements that apply to any host.

---

## 1. Laravel Requirements

| Requirement | Version |
|---|---|
| PHP | **8.2 or higher** (built/tested on 8.4.23) |
| Composer | 2.x |
| Node.js | 18+ (build-time only — **not required on the production server**; `npm run build`'s output in `public/build/` is shipped pre-compiled) |
| Web server | Apache (cPanel default) or Nginx, document root at `public/` |
| Laravel | 12.x (pinned via `composer.lock`) |
| Livewire | 3.x |

No relational database is required for application data — this frontend owns no Eloquent models for domain data; all durable state lives behind the FastAPI backend (`georisk-platform`). Laravel's own housekeeping (sessions, cache) is configured to use the **file** driver by default, which needs no database at all.

## 2. Required PHP Extensions

Standard Laravel 12 baseline, all present in this build's tested PHP 8.4 environment:

- `openssl`
- `pdo` (only needed if you switch `DB_CONNECTION` away from `sqlite`/`file`-based sessions — not required for the default config)
- `mbstring`
- `tokenizer`
- `xml` (`dom`, `xmlwriter`, `xmlreader`)
- `ctype`
- `json`
- `bcmath`
- `fileinfo`
- `curl` (used by the GeoRisk API SDK's HTTP client)
- `sodium` (Laravel's optional encryption/session-encryption support — `SESSION_ENCRYPT=true` in `.env.example`)
- `zip` (only needed at build time, not runtime)

On cPanel, these are enabled via **MultiPHP INI Editor** or **Select PHP Version → Extensions** in WHM/cPanel — confirm each is checked for the PHP version assigned to the domain before deploying.

## 3. cPanel Deployment Steps

1. **Choose/verify PHP version**: cPanel → "MultiPHP Manager" → select PHP 8.2+ for the domain/subdomain.
2. **Upload and extract** `NOVA_GEORISK_FRONTEND_RC1.zip` outside the public web root if your hosting layout allows it (e.g. `~/georisk-frontend/`), with only `public/` exposed to the web — see §3a. If your host only allows a single `public_html`, see §3b.
3. **Point the domain's document root at `public/`** (WHM → "Domains" → set document root), OR use the `public_html` symlink approach below.
4. **Copy environment file**: rename `.env.example` to `.env` inside the application root and fill in real values (see §4).
5. **Generate the application key** (required once, on the server, with real PHP):
   ```
   php artisan key:generate
   ```
6. **Install dependencies** — this package ships with `vendor/` already built (`composer install --no-dev --optimize-autoloader`) and `public/build/` already compiled (`npm run build`), so no Composer or Node install is required on the server. If your host's PHP version differs from the build machine's, re-run `composer install --no-dev --optimize-autoloader` on the server instead of trusting the shipped `vendor/`.
7. **Create the storage symlink** (§6).
8. **Prime the framework caches** (§7) — **do this on the server itself**, after step 4/5, never trust cache files copied from another machine (see the warning in §7).
9. **Set folder permissions**: `storage/` and `bootstrap/cache/` must be writable by the web server user (typically `chmod -R 775 storage bootstrap/cache`, owner matching the cPanel account's PHP-FPM/suexec user).
10. Visit `https://your-domain/login` to confirm the app boots and can reach the configured `GEORISK_API_BASE_URL`.

### 3a. Document root outside `public_html`

Preferred: point the domain/subdomain's document root directly at the app's `public/` folder (WHM → Domains, or ask your host to adjust it). This is the cleanest, standard Laravel layout.

### 3b. Single `public_html`, no document-root control

If your cPanel plan only serves `~/public_html`:
1. Place the application at `~/georisk-frontend` (sibling to `public_html`, not inside it).
2. Move the **contents** of `~/georisk-frontend/public/` into `~/public_html/`.
3. Edit the copied `~/public_html/index.php`, updating the two `require` paths to point at `~/georisk-frontend/vendor/autoload.php` and `~/georisk-frontend/bootstrap/app.php` respectively.

## 4. Environment Variables

Start from `.env.example` (included in this package) and set real values for at least:

| Variable | Purpose |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` — **must** be false in production (debug mode leaks stack traces) |
| `APP_URL` | The real public URL of this frontend |
| `APP_KEY` | Generate fresh on the server via `php artisan key:generate` — never reuse a key from another environment |
| `GEORISK_API_BASE_URL` | The real `georisk-platform` FastAPI backend's base URL, e.g. `https://api.yourdomain.com/api/v1` |
| `GEORISK_API_TIMEOUT` / `GEORISK_API_CONNECT_TIMEOUT` | HTTP timeouts to the backend (defaults: 10s / 3s) |
| `GEORISK_API_RETRY_TIMES` / `GEORISK_API_RETRY_SLEEP_MS` | GET-request retry count and delay on connection failure (defaults: 1 retry, 200ms) |
| `GEORISK_JWT_SECRET` / `GEORISK_JWT_ALGO` | **Must exactly match** the FastAPI backend's own JWT signing secret/algorithm — this app verifies backend-issued JWTs locally against this shared secret |
| `SESSION_DRIVER`, `SESSION_ENCRYPT` | Keep `file` + `true` unless you have a specific reason to change them (session holds the encrypted GeoRisk access/refresh tokens — never localStorage) |
| `LOG_LEVEL` | `error` or `warning` in production (avoid `debug`) |

Never commit or ship a real `.env` — this release package intentionally contains only `.env.example`.

## 5. Queue Configuration

This application ships with `QUEUE_CONNECTION=sync` by default — **every queued job (if any are ever added) runs inline, synchronously, in the same request**. No queue worker process is required to run this release. If a future release introduces real background jobs, switch `QUEUE_CONNECTION` to `database` or `redis` and run `php artisan queue:work` under a process supervisor (cPanel's "Setup Node.js/Python App" equivalent for PHP is a cron-triggered `queue:work --stop-when-empty`, since most shared hosts don't allow persistent daemons).

## 6. Storage Symlink

Livewire's file uploads (used by the Data Acquisition module's Local Upload provider) and any public file storage rely on the standard Laravel `storage:link`:

```
php artisan storage:link
```

This creates `public/storage` → `storage/app/public`. On hosts where symlinks aren't permitted (rare, but some restrictive shared-hosting setups block them), instead configure the `public` filesystem disk to serve directly from `storage/app/public` via a web server alias, or copy files instead of symlinking as a fallback — confirm with your host first, since a missing symlink will 404 on any uploaded file's public URL.

## 7. Cache Configuration

Run these **on the production server itself, after `.env` is in place with real values** — never copy cache files built on a different machine or path:

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

**Why these aren't pre-baked into this release package:** `config:cache` and `route:cache` embed the *absolute filesystem path* of the machine they were built on into the cached PHP files. This package was built and verified locally; if those cache files were shipped as-is, the application would fail immediately upon deployment to a different path/server. This release's build process explicitly ran all four commands to **verify they succeed with no errors** (see `docs/QA_REPORT.md`), then cleared them back out (`php artisan optimize:clear`) before packaging, specifically so this exact sequence can be re-run safely on the real deployment target.

To clear all caches at any time (e.g. after changing `.env`):

```
php artisan optimize:clear
```

## 8. Post-Deployment Smoke Test

1. `https://your-domain/login` loads and shows the login form.
2. Log in with a real GeoRisk account — confirms `GEORISK_API_BASE_URL`/`GEORISK_JWT_SECRET` are correctly configured and the backend is reachable.
3. Open an Assessment → confirm the AOI map tile layer and any existing polygon render (confirms `public/build` assets are being served correctly).
4. `https://your-domain/register` → create a brand-new tenant end-to-end (real `POST /tenants`) → confirm it lands on a Dashboard showing genuine zero-data empty states, not an error.
5. Check `storage/logs/laravel.log` for unexpected errors after the above.
