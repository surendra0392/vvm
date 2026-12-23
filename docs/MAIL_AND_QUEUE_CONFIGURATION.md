# Mail & Queue Configuration Architecture (Phase 09O)

## Current Local Environment vs Production Requirements
- **Queue Driver**: Configured via `QUEUE_CONNECTION=database` using existing `jobs`, `job_batches`, and `failed_jobs` tables.
- **Mail Driver (Local Development)**: Currently uses `MAIL_MAILER=log` (`config/mail.php`) with verified `MAIL_FROM_ADDRESS=info@visualvibemedia.in` and `MAIL_FROM_NAME="Visual Vibe Media"`.
- **Important Honesty Note**: Automated tests (`Mail::fake()` / `Queue::fake()`) and local Blade HTML rendering (`email_ack.html`, `email_admin.html`) verify Mailable construction, job deduplication, failure tracking, and confidentiality locally. **Live SMTP email delivery is NOT verified** until production SMTP credentials, queue worker supervision, and DNS sender authentication (SPF, DKIM, DMARC for `visualvibemedia.in`) are provisioned on the host environment.

## Production Deployment Checklist (External Infrastructure Required)
1. Configure valid production `MAIL_MAILER=smtp` (or verified API transport) credentials in ignored `.env` / secret manager.
2. Verify SPF, DKIM, and DMARC records for `info@visualvibemedia.in` (`visualvibemedia.in`).
3. Run supervised Laravel queue worker processes (`php artisan queue:work --queue=default --tries=3 --backoff=30,120,300`) and monitor `failed_jobs` plus `enquiry_notifications` inside the CRM.
