# Authentication testing

Run the standard suite with `php artisan test`. The tests use SQLite unless the dedicated MySQL integrity fixture is configured as documented in [environment setup](ENVIRONMENT_SETUP.md). Keep the browser fixture on a separate local database with generated credentials. Use the same seeded permission names as local development.

Authentication tests exercise separate public and admin guards, login state, secure redirect choices, generic errors, throttling, audit events, CSRF, reset expiry/reuse, password confirmation, enrollment, challenge, recovery codes, role changes and session ownership. Security tests track the actual encrypted cookie between requests. The Phase 09A route assertions now reflect the intended 09C routes while continuing to test the missing public routes and undefined administrator paths.

Browser checks use desktop and reduced viewports and validate sign-in, visibility controls, recovery forms, enrollment, protected screens and logout. See the [implementation report](PHASE_09C_REPORT.md) for executed checks and any limits.
