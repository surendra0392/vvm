# Phase 09C implementation report

Verification date 12 December 2026.

## Summary and compatibility audit

Phase 09C adds dedicated administration sign-in, password recovery and confirmation, TOTP enrollment and challenge, recovery codes, guard-aware sessions and revocation, database-backed permissions, provisioning, security auditing, and the minimal React administration screens. The public Inertia website remains independent.

Before implementation, the workspace contained an uncommitted Laravel 13.46.0 application with Fortify 1.45.0, an isolated MySQL 8.4.13 database containing 58 tables and 11 migrations, no administrator accounts, and eight roles with 83 permission keys and 240 grants. The Phase 09B administrator, role, permission, token and audit schemas were reused. The existing encrypted 2FA casts were retained. The Fortify TOTP provider and recovery generator were used without its route registration or double-encrypting model trait. No dependencies needed upgrading.

The development connection was checked against the dedicated schema at loopback port 33384. The Windows MySQL 8.0 instance was outside the changes. The 64 pending private images remain registered, with zero managed media files.

## Implemented security

| Capability | Result |
| --- | --- |
| Guard, provider and broker | Session guard admin, Eloquent provider admins, Admin model and admins password broker on admin_password_reset_tokens |
| Routes and middleware | 27 named administrator routes under /admin. Session/status, mandatory two-factor, permission, confirmation and throttle checks are applied at their appropriate boundaries. Public account endpoints remain absent. |
| Sign-in, status, logout | Normalized email, Laravel guard verification, generic failures, throttling, rotated session ID and CSRF, fresh eligibility checks, optional intended targets, no remember me |
| Recovery and password policy | Hashed expiring single-use tokens, trusted reset origin, clean reset form URL, admin-only notification, 12-character minimum and explicit bcrypt byte cap, reset revocation with factor preserved |
| Two-factor | Confirmed enrollment, no-store QR/manual key, TOTP challenge, single-use recovery codes, protected regeneration and optional disable. Super Administrator and Administrator require enrollment. |
| Sessions | Owner-aware HMAC digest registry, opaque ULID for self-service, idle/absolute expiry, individual and other-session revocation |
| RBAC | Eight seeded roles and 91 keys with 263 grants. Runtime reads are uncached. Viewer is read-only and lead export is a separate Super Administrator grant. |
| Provisioning and privilege safeguards | Hidden interactive admin:create, transactional role assignment and audit, no self-escalation, scoped capability checks and role locking for the last active Super Administrator. Administrator CRUD remains future work. |
| Audit and data handling | Audit covers login, failures, limits, logout, recovery, factor and session events and initial provisioning. Source/global sampling bounds repeated failures. Admin props are explicitly projected, protected pages bypass SSR, and logout invalidates encrypted history. |

A signed-in administrator without dashboard permission lands on their profile by default and receives 403 if they visit the dashboard. Preserved intended destinations are limited to known self-service routes. The QR and manual key share one JSON endpoint. The public User model remains dormant. Primary email changes clear verification state and outstanding reset links. An email verification flow is outside this phase.

## Schema, seeders and files

The schema now has **59 tables and 13 migrations**. The session table migration introduces the opaque ID, administrator FK, unique digest and expiry/ownership indexes. The second migration widens the existing audit event check. Both rolled back and replayed on the disposable MySQL instance, with the development schema upgraded through forward migrations only. A rollback of the audit constraint intentionally refuses existing Phase 09C-only events, protecting the audit trail.

AdminPermissionAdditionsSeeder adds narrowly scoped keys and first-run read grants without resetting existing custom mappings. The project still has **zero administrator accounts**. Its account owner can use the interactive command once an approved identity is available. The Admin factory supports status, role, factor and revoked-session test fixtures.

Changes are in administrator controllers, middleware, Form Request, policies, models, notification, console command and support classes. Additional files include the administrator and Fortify configuration, two migrations, seeder and factory updates, administrator React layouts/pages/components, Pest coverage, and the project and database documentation.

## Verification

| Check | Result |
| --- | --- |
| Laravel about, route:list and migrate:status | Passed. The public home and health endpoint remain, and every admin route uses the named admin prefix. |
| Disposable MySQL migration rollback and replay | Passed for both Phase 09C migrations. Includes the expanded MySQL audit check. |
| Automated tests | 110 passed with 706 assertions including the isolated MySQL checks. The old route contract assertions were updated for the new approved endpoints. |
| Pint and Larastan | Passed. |
| TypeScript, ESLint, Prettier, production build and SSR build | Passed. |
| Live SSR and access checks | Public home, login and forgot-password rendered actual server HTML. A guest receives an admin login redirect with noindex on dashboard access. |
| Browser | Passed in Chrome at desktop, tablet and 390 px. Verified keyboard entry, password toggle, validation, forgot/reset views, enrollment, TOTP, recovery challenge and simultaneous recovery submissions to two independent Laravel servers sharing disposable MySQL. Only one submission consumed the recovery code. Verified dashboard, profile, security, confirmation dialog, logout and browser history protection. |
| Dependency audits | Composer and npm reported zero known advisories. |
| Secrets | No real administrator, production credentials or authentication material added to tracked files. The test account used disposable credentials. |

## Handoff

- [Authentication and middleware](ADMIN_AUTHENTICATION.md)
- [Exact routes](AUTHENTICATION_ROUTE_REFERENCE.md)
- [Authorization](ADMIN_AUTHORIZATION.md) and [permission matrix](ADMIN_PERMISSION_MATRIX.md)
- [Session ownership](ADMIN_SESSION_MANAGEMENT.md) and [security settings](ADMIN_SECURITY_POLICY.md)
- [Password recovery](PASSWORD_RECOVERY.md), [two-factor recovery](TWO_FACTOR_AUTHENTICATION.md) and [provisioning](ADMIN_PROVISIONING.md)
- [Authentication testing](AUTHENTICATION_TESTING.md)

Production SMTP has not been verified. An approved administrator identity, production mailer and environment configuration are required before production use. Phase 09D dashboard work has not started.
