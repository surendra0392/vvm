# Two-factor authentication

The required roles default to Super Administrator and Administrator and can be changed through ADMIN_2FA_ROLES. If a signed-in administrator has a required role and no confirmed authenticator, they can only confirm their password, enroll or sign out. This is evaluated on later requests too. A newly provisioned required administrator receives a restricted enrollment session and registers a successful login only after confirmation.

Confirm your password, start setup, open the QR or manual key, and enter the code from a TOTP authenticator. Until the code is verified, enrollment stays pending. The QR/setup key and recovery codes are returned through separate no-store JSON responses, and React keeps revealed values only in component memory. They never enter general serialized props, notification logs or the SSR worker.

For a confirmed account the password step creates a five-minute pending challenge without an authenticated session. A correct TOTP or unused recovery code completes sign-in. Fortify rejects recently used TOTP steps. The administrator row is locked during challenge verification so concurrent recovery-code attempts cannot both consume the same code. Password or account security changes invalidate pending proofs. Regenerating recovery codes replaces all issued codes. Required-role users cannot disable two-factor through self-service.

If an administrator loses all factors, use a separately authorized operator-assisted recovery with identity verification, written approval, credential rotation, revocation of all sessions and an audit record. Treat the old secret and recovery codes as compromised. Require re-enrollment. There is no bypass code or ordinary peer reset endpoint.
