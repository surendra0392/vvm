# Administrator session management

The Laravel sessions table stores normal encrypted session payloads. The separate admin_sessions table binds the dedicated owner to a keyed digest of the regenerated Laravel session ID. It stores authentication and last-seen times, revocation time, and a coarse browser/device label. The browser gets an opaque ULID only. Overlapping public and admin numeric identifiers are never used for session ownership.

A protected request reloads the administrator, requires the corresponding registry row and checks revocation, inactivity and absolute expiry. Activity writes are coalesced within a minute. Password changes revoke other sessions. Password resets and status changes revoke all sessions. Suspension, deactivation, soft deletion and restoration do not restore old sessions. Logout revokes the registry row, invalidates the Laravel session, replaces the CSRF token and clears encrypted Inertia history.

Active session listing queries the current administrator only. Individual revocation checks ownership, and other-session revocation preserves the current digest. Both require recent confirmation. Coarse session descriptors are informational. There is no precise location tracking.

Set Laravel's SESSION_LIFETIME equal to or above ADMIN_IDLE_MINUTES when choosing custom values. The shorter backend timeout applies first. Set a production retention policy for expired/revoked registry rows and schedule an authorized cleanup.
