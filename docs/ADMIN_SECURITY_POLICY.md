# Administrator security policy

| Control | Default |
| --- | --- |
| Invalid logins | 5 per normalized email/IP and 30 per IP per minute |
| Reset requests | 3 per normalized email and 15 per IP per 15 minutes |
| Pending challenge | 5 per administrator/IP per minute, expires after 5 minutes |
| Incorrect confirmation | 5 per administrator/IP per minute |
| Sensitive requests | 15 per administrator/IP per minute |
| Password | Minimum 12 characters, bounded by the hash driver's byte limit |
| Inactivity and absolute lifetime | 120 minutes and 12 hours |
| Recent password confirmation | 15 minutes |

Bcrypt accepts up to 72 bytes including multi-byte text. Validation rejects larger values to prevent silent truncation. The policy accepts paste and password managers, checks confirmation, rejects a small set of obvious weak choices and has no external breach-service dependency. Remember me is disabled.

Use HTTPS, secure HttpOnly cookies, SameSite Lax, an explicit trusted host and trusted proxy addresses only when the infrastructure requires them. IP-based limits use Laravel's request IP. Production needs a durable shared database/cache, a protected application key and debug disabled. Leave request bodies and reset paths out of infrastructure access/diagnostic logging. The app excludes passwords, OTPs, recovery codes and reset tokens from validation flashes.

Authentication events use append-only activity logs with an admin ID where reliably known. Failed and throttled requests are sampled with both per-source and global ceilings. Administrator last-login IP is private. Exact events are enumerated in `App\Enums\AuditEvent`, including sign-in, sign-out, recovery, factor and session transitions.
