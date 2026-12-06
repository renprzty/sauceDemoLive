# Rendy’s QA portfolio

Single-project Laravel 13 application for the independent SauceDemo manual QA report dated 17 October 2026. Edit content in `config/portfolio.php`. The application under test belongs to Sauce Labs. The PDF and eight execution screenshots come from the tester’s existing report. No external site is framed or loaded. No project repository, automation framework, pipeline run or demo recording was supplied. Add a verified HTTPS project link using PROJECT_REPO_URL. The pipeline shown on the page belongs to this portfolio.

## Local setup

Use PHP 8.3+, Composer 2, Node 22.12+, SQLite, and the PHP extensions required by Composer. Run from the project root. These POSIX commands assume a development workstation.

```sh
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open http://localhost:8000. Rebuild assets after editing. Production-style bundles keep CSP identical across environments. For local delivery, point SMTP and CONTACT_RECIPIENT at a local mail catcher, set QUEUE_CONNECTION=sync, and run `php artisan contact:deliver` after submitting. With Redis, run the production worker and scheduler described below. There is no public message viewer.

## Production deployment on an Nginx VPS

1. Install PHP-FPM 8.3+, mbstring, XML, ctype, curl, PDO MySQL, OpenSSL, Redis and the phpredis extension. Configure MySQL with a dedicated application user. Provision Redis on a private interface. Install the TLS certificate for the final hostname. Set the document root to public/ only.
2. Install the release in /srv/portfolio/current. Supply a private persistent .env and shared storage. Grant the PHP user write access only to storage and bootstrap/cache. Set APP_ENV=production, APP_DEBUG=false, APP_URL to the HTTPS origin, SESSION_SECURE_COOKIE=true, SESSION_HTTP_ONLY=true, SESSION_SAME_SITE=lax, SESSION_ENCRYPT=true, DB_CONNECTION=mysql and the DB credentials, CACHE_STORE=redis, QUEUE_CONNECTION=redis, SESSION_DRIVER=redis. Configure transactional SMTP, MAIL_FROM_ADDRESS and CONTACT_RECIPIENT. Use a monitored mailbox. Add a mailbox retention rule if desired and document its duration on the privacy page.
3. Generate a fresh APP_KEY **once on first install** with `php artisan key:generate --force`. Preserve it in the secret store across releases. Encrypted messages and cookies depend on it. Back up the database and the key separately before migrations.
4. Run the release commands below. Build assets in CI instead if Node is unavailable on the server, and transfer public/build with the same release.
5. Adapt deploy/nginx.conf, validate it with nginx -t, then reload. If using a TLS-terminating reverse proxy, configure only your known proxy addresses as trusted proxies and verify HTTPS detection and client IP throttling.
6. Install the worker as a supervised service under the app user in the release directory. Use `php artisan queue:work redis --sleep=3 --tries=3 --timeout=60 --max-time=3600` and configure automatic restart. Add `* * * * * cd /srv/portfolio/current && php artisan schedule:run >> /dev/null 2>&1` to that user's crontab. Monitor worker failures and undelivered records. A successful form response means the message is stored. A minute task dispatches pending IDs and daily cleanup removes expired messages.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

## Security controls

| Control | Implementation |
|---|---|
| CSRF and session | Laravel web middleware verifies the form token. Encrypted cookies, encrypted server-side sessions, HttpOnly, SameSite=Lax and production Secure cookies protect the session. |
| Input and rendering | StoreContact requires bounded text and an RFC email address. Header-control characters are rejected. Blade escapes contact input, findings and example code. The mail envelope and subject use operator configuration only. |
| Spam | A hidden field must stay empty. A session timestamp enforces a three-second minimum. Named limits cap submissions at five per minute and twenty per day per client IP. |
| Storage | Eloquent allowlists three encrypted fields. Only contact messages use application database storage. Public routes offer no admin or registration. |
| Mail | A queue job receives only a database ID. It loads the encrypted fields when sending a plain-text message, then records delivery. Failed messages remain eligible for retry. SMTP delivery has at-least-once semantics if the worker loses its acknowledgement after sending. |
| Browser policy | Per-request CSP nonces, same-origin scripts and assets, frame restrictions, nosniff, referrer and permissions policies apply to Laravel responses. HSTS and HTTPS redirects are enabled in production. |
| Failure and retention | Production debug stays off. Error views show no exception details. The app avoids content logging. Database retention is 30 days plus the interval to daily cleanup. Mailbox copies and backups have their own lifecycle. |
| Dependencies | Composer and npm lockfiles record exact resolutions. CI builds assets, runs tests and formatting, and checks both ecosystems for advisories. Review and update lockfiles before each release. |

## Pre-launch checks

- Run composer validate --strict, vendor/bin/phpunit, vendor/bin/pint --test, composer audit, npm ci, npm run build and npm audit. Resolve CI failures before promoting the release.
- Test a valid message, invalid input, the rate limit and delivery to the configured mailbox. Check pending messages clear after the worker runs. Verify scheduler cadence, retention and backups.
- Confirm redirects, certificate renewal, response headers, cookie attributes, canonical URLs, sitemap, error pages and APP_DEBUG=false on the public origin.
- Navigate with keyboard and a screen reader. Test menu, theme persistence, filters, form errors and Escape/focus return on each gallery image. Inspect 360, 768, 1280 and 1920 px layouts, reduced motion and both themes.
- Measure the deployed site with Lighthouse on mobile and desktop. Targets are 95+ in all four categories, LCP below 2.5 s and CLS 0. Record measured results for the deployed host.
- Verify the original PDF, selected evidence and profile photo are suitable for public release. Confirm the recipient, retention and project links before launch.
