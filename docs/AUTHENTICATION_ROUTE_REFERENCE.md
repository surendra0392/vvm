# Administrator authentication route reference

Routes below are registered under the admin prefix. GET includes HEAD. Normal protected navigation redirects guests to the administrator login. JSON requests receive 401. Unknown administrator routes return 404.

| Method | Path | Route name |
| --- | --- | --- |
| GET | `/admin/login` | `admin.login` |
| POST | `/admin/login` | `admin.login.store` |
| GET | `/admin/forgot-password` | `admin.password.request` |
| POST | `/admin/forgot-password` | `admin.password.email` |
| GET | `/admin/reset-password/{token}` | `admin.password.reset` |
| GET | `/admin/reset-password` | `admin.password.reset.form` |
| POST | `/admin/reset-password` | `admin.password.update` |
| GET | `/admin/two-factor-challenge` | `admin.two-factor.challenge` |
| POST | `/admin/two-factor-challenge` | `admin.two-factor.challenge.store` |
| POST | `/admin/logout` | `admin.logout` |
| GET | `/admin/confirm-password` | `admin.password.confirm` |
| POST | `/admin/confirm-password` | `admin.password.confirm.store` |
| GET | `/admin/two-factor/enrollment` | `admin.two-factor.enrollment` |
| POST | `/admin/two-factor` | `admin.two-factor.start` |
| GET | `/admin/two-factor/setup` | `admin.two-factor.setup` |
| POST | `/admin/two-factor/confirm` | `admin.two-factor.confirm` |
| GET | `/admin` | `admin.index` |
| GET | `/admin/dashboard` | `admin.dashboard` |
| GET | `/admin/profile` | `admin.profile` |
| PATCH | `/admin/profile` | `admin.profile.update` |
| GET | `/admin/security` | `admin.security` |
| PUT | `/admin/security/password` | `admin.security.password` |
| GET | `/admin/security/recovery-codes` | `admin.security.recovery` |
| POST | `/admin/security/recovery-codes` | `admin.security.recovery.rotate` |
| DELETE | `/admin/security/two-factor` | `admin.security.two-factor.disable` |
| DELETE | `/admin/security/sessions/others` | `admin.security.sessions.others` |
| DELETE | `/admin/security/sessions/{reference}` | `admin.security.sessions.revoke` |

Middleware order and sensitive scopes are described in [administrator authentication](ADMIN_AUTHENTICATION.md). The combined setup endpoint returns the QR and manual setup key. The reset token route exchanges the token for a server-side session context and redirects to the clean form URL.
