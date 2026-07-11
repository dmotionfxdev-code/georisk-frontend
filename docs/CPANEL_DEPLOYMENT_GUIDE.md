# NOVA GeoRisk Frontend — cPanel Deployment Guide (RC2)

This guide covers deploying `NOVA_GEORISK_FRONTEND_RC2.zip` to a cPanel/shared-hosting environment. It supersedes `docs/FRONTEND_DEPLOYMENT.md` (RC1) with the production backend now deployed and the production `.env.example` finalized.

**Production API:** `https://georisk-api-e6h7.onrender.com/api/v1` — already baked in as this package's default (`config/georisk.php`, `.env.example`).

---

## 1. What's in the ZIP

`NOVA_GEORISK_FRONTEND_RC2.zip` extracts to a single `georisk-frontend/` folder containing:

- The full Laravel application source (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`)
- `vendor/` — already built via `composer install --no-dev --optimize-autoloader` (no Composer needed on the server unless your PHP version differs from the build machine's — see §7 troubleshooting)
- `public/build/` — already-compiled Vite assets (no Node.js/npm needed on the server at all)
- `storage/` — an empty, correctly-structured tree (real log/session/cache files are never shipped)
- `.env.example` — a production-postured template (not a local-dev template — see §3)
- `docs/` — this guide plus every other project report

**Deliberately excluded** (not needed to run the app, or unsafe to ship): `node_modules/`, `tests/`, `scripts/` (Playwright dev-tooling scripts that talk to a local backend), `.git/`, any real `.env`, and any accumulated log/session/cache files from development.

---

## 2. Requirements

| Requirement | Version |
|---|---|
| PHP | 8.2 or higher (built/verified on 8.4.23) |
| Web server | Apache (cPanel default) or Nginx, document root at `public/` |
| Composer | Only needed if your server's PHP version differs from the build machine's (see §7) |
| Node.js | **Not required at all** — `public/build/` ships pre-compiled |

Required PHP extensions (standard Laravel 12 baseline — enable via cPanel's "MultiPHP INI Editor" / "Select PHP Version → Extensions"): `openssl`, `pdo`, `mbstring`, `tokenizer`, `dom`, `xmlwriter`, `xmlreader`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `sodium`, `zip` (build-time only, not required at runtime).

No relational database is required for application data — this frontend owns no domain-data Eloquent models; every read/write goes through the real `georisk-platform` FastAPI backend over HTTP. Laravel's own session/cache use the `file` driver by default (no database needed for those either).

---

## 3. Upload Steps

1. **Choose/verify PHP version** — cPanel → "MultiPHP Manager" → select PHP 8.2+ for the domain/subdomain.
2. **Upload** `NOVA_GEORISK_FRONTEND_RC2.zip` via cPanel's File Manager (or FTP/SFTP), then extract it. Two layouts, pick based on what your host allows:
   - **Preferred — document root outside `public_html`:** extract to `~/georisk-frontend/` and point the domain/subdomain's document root directly at `~/georisk-frontend/public/` (WHM → Domains, or ask your host). This is the clean, standard Laravel layout.
   - **Single `public_html`, no document-root control:** extract to `~/georisk-frontend/` (a sibling of `public_html`, not inside it), then move the *contents* of `~/georisk-frontend/public/` into `~/public_html/`. Edit the copied `~/public_html/index.php` so its two `require` lines point at `~/georisk-frontend/vendor/autoload.php` and `~/georisk-frontend/bootstrap/app.php` respectively.
3. **Create `.env`** — copy `.env.example` to `.env` inside the application root (not the public/document root):
   ```
   cp .env.example .env
   ```
4. **Fill in the values marked `REQUIRED`** in `.env` (see §4 below).
5. **Generate the application key**, on the server, with real PHP:
   ```
   php artisan key:generate
   ```
6. **Set folder permissions** (§5).
7. **Create the storage symlink** (§6).
8. **Prime the framework caches** (§7) — on the server itself, after `.env` is real.
9. Visit `https://your-domain/login` to confirm the app boots and can reach `https://georisk-api-e6h7.onrender.com`.

---

## 4. Environment Variables

`.env.example` already ships production-postured (`APP_ENV=production`, `APP_DEBUG=false`, the real Render API URL). Fill in these `REQUIRED` values:

| Variable | Purpose |
|---|---|
| `APP_KEY` | Generate fresh on the server: `php artisan key:generate`. Never reuse a key from another environment. |
| `APP_URL` | This frontend's real public URL (e.g. `https://georisk.yourdomain.com`) — must match the actual domain cPanel serves it on. |
| `GEORISK_JWT_SECRET` | **Must exactly match** the deployed backend's own JWT signing secret. This is a real secret — get it from whoever manages the Render deployment (`georisk-platform`'s own `GEORISK_JWT_SECRET`/`jwt_secret_key` setting). Never guess, invent, or reuse a dev-only value — a mismatch means every login silently fails signature verification. |

Everything else in `.env.example` already has a sensible, real production default:

| Variable | Default (already set) | Note |
|---|---|---|
| `GEORISK_API_BASE_URL` | `https://georisk-api-e6h7.onrender.com/api/v1` | Only change this if the backend moves to a different URL. |
| `GEORISK_API_TIMEOUT` / `GEORISK_API_CONNECT_TIMEOUT` | `60` / `10` (seconds) | Sized for Render's free-tier cold-start behavior — see §8's troubleshooting entry. Lower these if the backend is on an always-on/paid Render plan. |
| `LOG_LEVEL` | `error` | Avoid `debug` in production. |
| `SESSION_DRIVER`, `SESSION_ENCRYPT` | `file` / `true` | Keep these — the session holds the encrypted GeoRisk access/refresh tokens, never localStorage. |

Never commit or ship a real `.env` — only `.env.example` travels in the release package.

---

## 5. Storage Permissions

`storage/` and `bootstrap/cache/` must be writable by the web server's PHP process:

```
chmod -R 775 storage bootstrap/cache
```

The owner/group must match the cPanel account's PHP-FPM/suexec user (ask your host if unsure which user that is — on most cPanel setups it's the same Linux user that owns the account, not a shared `www-data`).

---

## 6. Artisan Commands

Run these **on the production server itself**, in this order, after `.env` is in place with real values:

```
php artisan key:generate       # only if APP_KEY is still blank
php artisan storage:link       # creates public/storage -> storage/app/public
```

`storage:link` backs Livewire's file-upload features (used by the Data Acquisition module's Local Upload provider). On hosts that block symlinks (rare), configure the `public` filesystem disk to serve `storage/app/public` directly via a web server alias instead, or copy files rather than symlinking — confirm with your host first; a missing symlink 404s on any uploaded file's public URL.

If your host's PHP version differs from the build machine's (8.4.23), re-run Composer instead of trusting the shipped `vendor/`:

```
composer install --no-dev --optimize-autoloader
```

---

## 7. Cache Commands

Run these **after** `.env` is real and `key:generate` has run — never trust cache files copied from a different machine or path (they embed the machine's own absolute filesystem path):

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

This exact sequence was verified against this release's own staged build (including the one closure-based route, `POST /theme` — Laravel 12's route cache handles it correctly; a quick request came back `419` for a bare request with no CSRF token, confirming the router itself is reached, not 404/500).

To clear all caches at any time (e.g. after changing `.env`):

```
php artisan optimize:clear
```

---

## 8. Vite Assets

`public/build/` is already compiled and included in the ZIP — no build step runs on the server. Confirm assets load correctly:

1. Open the browser devtools Network tab on `https://your-domain/login`.
2. Confirm `build/assets/app-*.css` and `build/assets/app-*.js` return `200`, not `404`.
3. If they 404: confirm `public/build/manifest.json` exists and `public/` is genuinely the web server's document root (a common cPanel misconfiguration is serving the app root instead of `public/` — see §3's two layout options).

---

## 9. Common Troubleshooting

| Symptom | Cause / Fix |
|---|---|
| White screen / 500 with no detail | `APP_DEBUG` is correctly `false` in production — check `storage/logs/laravel.log` for the real error instead of expecting it on-screen. |
| "GeoRisk is unavailable right now" on the very first request after a period of inactivity | **Expected with Render's free tier.** A dormant free-tier service takes 40+ seconds to spin back up on its next request — confirmed directly against this backend (`https://georisk-api-e6h7.onrender.com/health/live` took 42s cold, 0.6s warm). `GEORISK_API_TIMEOUT=60` is sized for this. If it still times out, either retry once (the backend will be warm by then) or ask whoever manages the Render deployment to upgrade to an always-on plan. |
| Login/register succeed against the API but immediately show "Session is no longer valid" | `GEORISK_JWT_SECRET` doesn't match the backend's real signing secret — this app verifies the token's signature locally and rejects anything that doesn't match. Confirm the exact value with whoever manages the Render deployment. |
| Uploaded file / dataset shows a 404 on its public URL | `storage:link` wasn't run, or symlinks are blocked on this host — see §6. |
| CSS/JS not loading (unstyled page) | `public/` isn't the actual document root, or `public/build/manifest.json` is missing — see §8. |
| Route/config cache commands fail with a path-related error | You copied cache files from a different machine/path instead of running the commands on the server itself — run `php artisan optimize:clear` then re-run §7's sequence on the server. |
| A real backend rejection (e.g. "already registered", weak password) doesn't show a specific message | This should never happen — every real backend `400`/`422`/`403`/`404` is surfaced verbatim by this app's own `ApiClient`. If you see only a generic message, check `storage/logs/laravel.log` for the real trace ID and report it. |
| Backend itself returns a `500` on login/registration (not a frontend issue) | This is a **backend-side** problem (e.g. an un-migrated/un-seeded production database) — this frontend cannot fix it. Confirm via `curl https://georisk-api-e6h7.onrender.com/health/ready` (should report `database: ok`, `redis: ok`) and check the Render service's own deploy logs / migration status. See `docs/PRODUCTION_DEPLOYMENT_REPORT_RC2.md` for exactly how this was diagnosed. |

---

## 10. Post-Deployment Smoke Test

1. `https://your-domain/login` loads and shows the login form.
2. `https://your-domain/register` → create a real tenant end-to-end → confirm it lands on a Dashboard showing genuine zero-data empty states.
3. Log in with a real account — confirms `GEORISK_API_BASE_URL`/`GEORISK_JWT_SECRET` are correctly configured and the backend is reachable.
4. Open an Assessment → confirm the AOI map tile layer and any existing polygon render (confirms `public/build` assets are served correctly).
5. Check `storage/logs/laravel.log` for unexpected errors after the above.
