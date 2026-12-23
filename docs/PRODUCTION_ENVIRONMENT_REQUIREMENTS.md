# Production Environment Requirements (Phase 10A)

Target infrastructure specification and `.env` controls verified against the Visual Vibe Media Laravel 13 monolith and [`.env.example`](../.env.example).

## 1. Runtime & System Services

| Component | Verified Requirement | Operational Command / Notes |
| --- | --- | --- |
| **PHP Runtime** | PHP `8.4` (`ext-pdo_mysql`, `ext-mbstring`, `ext-openssl`, `ext-fileinfo`, `ext-gd` WebP support, `ext-intl`) | OPcache enabled (`validate_timestamps=0` recommended on immutable deploys). |
| **Database** | MySQL `8.4 LTS` (`InnoDB`, `utf8mb4`, `utf8mb4_0900_ai_ci`) | Automated daily encrypted logical backups prior to migrations or releases. |
| **Node.js (SSR + Build)** | Node.js `22.13+` / `24 LTS` | Persistent systemd/Supervisor process running `php artisan inertia:start-ssr` (`127.0.0.1:13714`). |
| **Queue Worker** | `QUEUE_CONNECTION=database` | Persistent systemd/Supervisor worker: `php artisan queue:work database --sleep=3 --tries=3 --max-time=3600` (handles public enquiry acknowledgements, admin notifications, and async tasks). |
| **Task Scheduler** | System cron `* * * * *` | `php artisan schedule:run >> /dev/null 2>&1` (executes `content:publish-scheduled` every minute and `crm:send-follow-up-reminders` hourly). |
| **Web Server & TLS** | Nginx / Caddy / Cloudflare proxy with TLS 1.3 | Forward `X-Forwarded-For`, `X-Forwarded-Host`, `X-Forwarded-Port`, `X-Forwarded-Proto`; ensure `/storage` resolves cleanly to `public/storage` if serving local public assets. |

## 2. Mandatory `.env` Production Settings (Never Commit Secrets)

- **Core App & Security:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=` (fresh 32-byte key), `APP_URL=https://visualvibemedia.in`, `SITE_CANONICAL_URL=https://visualvibemedia.in`, `TRUSTED_HOSTS=visualvibemedia.in,www.visualvibemedia.in`, `TRUSTED_PROXIES=<LB/Cloudflare IPs or *>`, `VVM_ALLOW_DEMO_SEED=false`, `VVM_DESIGN_SHOWCASE=false`.
- **Sessions & Cookies:** `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_LIFETIME=120`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`.
- **Security Headers:** `SECURITY_CSP_ENABLED=true`, `SECURITY_CSP_REPORT_ONLY=false`, `SECURITY_HSTS_ENABLED=true` (emits `max-age=31536000; includeSubDomains` automatically over production HTTPS).
- **Logging & Monitoring:** `LOG_CHANNEL=daily`, `LOG_LEVEL=warning` (or `error`), `LOG_DAILY_DAYS=14`.
- **Mail Delivery:** `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME=tls`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS=info@visualvibemedia.in`, `ADMIN_RESET_MAILER=smtp` with verified SPF, DKIM, and DMARC DNS records.
- **Media Storage (Local or Cloudflare R2/S3):** Default local split uses `MEDIA_PRIVATE_DISK=local` + `MEDIA_PUBLIC_DISK=public` (`php artisan storage:link`). For Cloudflare R2/S3 public delivery, set `MEDIA_PUBLIC_DISK=s3` along with `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=auto`, `AWS_BUCKET`, `AWS_URL` (CDN origin automatically added to `Content-Security-Policy` `img-src`/`media-src`), and `AWS_ENDPOINT`.

## 3. Post-Deploy Cache & Verification Sequence

Run safely on deploy (no destructive DB wipes):
1. `php artisan migrate --force`
2. `php artisan vvm:seed:foundation`
3. `php artisan vvm:integrity:check --strict-media`
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. `php artisan inertia:stop-ssr` (Supervisor restarts with updated `bootstrap/ssr/app.js`)
6. `php artisan queue:restart`
