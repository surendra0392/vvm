# Environment setup

## Local setup

1. Install PHP 8.4 with Laravel's standard extensions, `pdo_mysql`, `pdo_sqlite` for tests, `exif`, `fileinfo` and `gd`. Install Composer 2, Node.js 24 LTS (or a compatible runtime in `package.json`) and npm.
2. Run `composer install` and `npm ci`. Copy `.env.example` to `.env` and run `php artisan key:generate`.
3. Provision a dedicated MySQL 8.4 LTS schema named `visual_vibe_media` and an application-specific account. Fill in `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in the ignored `.env`. Run `php artisan migrate` against the dedicated schema and verify with `php artisan migrate:status`.
4. Run `php artisan serve` and `npm run dev` in separate terminals. Set `APP_URL` to the address you use, including when serving with Herd or HTTPS.
5. Use `php artisan queue:work` when testing database-backed jobs. Local mail is logged. Obtain real SMTP settings before enabling SMTP.

Normal runs use MySQL for persistence, sessions, cache and queues. Tests use isolated in-memory SQLite, array sessions/cache/mail and synchronous queues per `phpunit.xml`. Store UTC and convert presentation to Asia/Kolkata.

After migrating an intended development schema, run `php artisan db:seed` for Phase 09B defaults. Standard tests are forced to in-memory SQLite. The opt-in MySQL test file accepts only the dedicated schema `visual_vibe_media_phase09b_test` with a schema-scoped account `vvm_phase09b_test` on loopback port 33409. Provision, migrate and seed that separate schema before setting `VVM_PHASE09B_TEST_MYSQL_PASSWORD` in the test process. Use a distinct password and keep it outside Git.

Provision the first approved administrator using the [interactive command](ADMIN_PROVISIONING.md). See [administrator security policy](ADMIN_SECURITY_POLICY.md) for the timeouts, cache and mail transport. Production administrator mail requires an explicitly approved non-logging mailer.

## SSR and checks

The Vite dev server provides development SSR. To verify the production-style bundle locally, stop the Vite dev server, run `npm run build:ssr`, start `php artisan inertia:start-ssr` in a terminal, and run `php artisan inertia:check-ssr`. Verify the heading and metadata in the HTTP HTML of a normal visit. Use a supervisor to manage the worker for future deployment.

Run `php artisan about`, `php artisan route:list`, `php artisan migrate:status`, `composer test`, `npm run types:check`, `npm run lint`, `npm run format:check`, `npm run build`, `npm run build:ssr`, `composer audit` and `npm audit`.

## Filesystem and production

The default `local` disk uses `storage/app/private`. The `public` disk uses `storage/app/public`. Run `php artisan storage:link` when serving approved output from the public local disk. The `s3` disk supports AWS and R2-compatible endpoints via `AWS_*` variables. For R2, set the account endpoint and region `auto`, and configure the URL or path-style addressing for the selected access model.

For production, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://visualvibemedia.in` and `SESSION_SECURE_COOKIE=true`. Inject a secret application key, serve over HTTPS and point the web server document root at `public/`. The trusted-host policy follows the hostname in `APP_URL`. Configure explicit trusted proxies only where your infrastructure requires them. Supply production database, mail and optional storage credentials through the environment. Verify these settings during the deployment phase.
