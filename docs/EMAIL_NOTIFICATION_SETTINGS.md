# Email & Notification Settings

**Admin Route:** `GET /admin/settings/email`, `PATCH /admin/settings/email`, `POST /admin/settings/email/test` (`[Confirmed::class, 'throttle:admin-security']`)  
**UI:** `resources/js/pages/admin/settings/email.tsx`  
**Mailable:** `App\Mail\AuthorizedSystemTestMail` + `resources/views/emails/system-test-mail{,-text}.blade.php`  
**Permissions:** `settings.notifications.update` (and `settings.view` read-only)

## Security & Operational Separation
- **Editable Business Settings (`enquiries` group):** Internal recipient routing email (`enquiries.recipient_email`), sender display name (`enquiries.sender_name`), sender/reply-to addresses (`enquiries.sender_email`, `enquiries.reply_to_email`), `customer_acknowledgement_enabled`, `admin_alert_enabled`, and `notification_preferences`.
- **Read-Only Server Infrastructure Status:** Displays current `MAIL_MAILER` driver (`log` locally), queue connection (`database`), whether SMTP credentials are configured (`smtp_configured`), and live `enquiry_notifications` outbox counts (`sent`, `pending`, `failed`). Mail host passwords/API keys NEVER live in database `settings` and NEVER pass to Inertia props.
- **Authorized Test Email:** `sendTestMail()` validates the destination email, requires recent password confirmation + security throttle, sends a clearly labeled operational verification email via `Mail::to(...)->sendNow()`, and records a redacted audit event.
