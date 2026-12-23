# Password recovery

Forgot-password requests always show the same confirmation. Only an active administrator can receive a token through Laravel's admins password broker. The token is hashed at rest, expires after 60 minutes and is deleted after use. The reset URL uses the configured APP_URL, never the incoming Host header.

An accepted link places the token and normalized email in the encrypted server-side session and redirects to a clean form URL. The token is passed back to the broker from that session. Reset locks and rechecks the account, hashes the new password, rotates the remember token, revokes all sessions and preserves the existing authenticator configuration. A new sign-in is required.

Use an explicitly approved non-logging mailer in production. Local log or stack configuration falls back to the in-memory array mailer for this notification. Production SMTP is pending. Keep URL tokens out of reverse-proxy request logs. The application tests verify the administrator notification, broker separation, reset URL, time limit, token reuse and generic responses.
