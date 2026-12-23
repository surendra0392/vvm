# Administrator identity and RBAC

Admins have their own identity table. The framework User model remains for session housekeeping. Admin email is unique across active and soft-deleted records. Laravel hashes passwords. Encrypted casts protect the 2FA secret and recovery-code array. These values, remember tokens, last-login IP and private phone data are hidden from serialization. The separate email-keyed reset table stores hashed tokens for the admins broker.

Fortify route registration stays disabled. Its installed two-factor trait decrypts ciphertext itself. Phase 09C uses Fortify’s TOTP provider and the existing encrypted Eloquent casts. See [two-factor authentication](TWO_FACTOR_AUTHENTICATION.md).

The eight configurable initial roles are super-admin, administrator, content-manager, creative-manager, film-campaign-manager, lead-manager, seo-manager and viewer. Pivot uniqueness prevents duplicate grants. Viewer receives view permissions only. Role definitions and grants are administrator-owned after seeding. There are no direct administrator permission overrides. Use the dedicated guard, reject inactive/suspended identities, rotate sessions and enforce permissions in server policies. The seeders create no admin account.

Phase 09P added 7 granular governance permissions (`seo.indexing.manage`, `seo.sitemap.manage`, `settings.branding.update`, `settings.analytics.update`, `settings.privacy.update`, `settings.notifications.update`, `settings.system.update`), restricting `seo.indexing.manage` and Google Tag Manager configuration strictly to `super-admin`.
