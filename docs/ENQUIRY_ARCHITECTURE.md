# Enquiry architecture

Enquiries use a unique reference, one optional primary service and one optional industry. Budget decimals are individually optional, nonnegative and ordered when both exist. INR is the default currency. When applicable record consent time and statement version. The schema does not collect visitor IPs.

Film promotion enquiries can have one detail record. Notes, status transitions, assignment transitions, follow-ups and communications are separate operational records. A follow-up is overdue if pending and past due. Completion time is required for completed entries and empty otherwise. Enquiry history remains after soft deletion and restricts physical deletion of its parent. Optional administrator references are nulled by authorized staff purges.

Later workflow changes must lock the enquiry and save new status or assignment and history in one transaction. Contact details, notes, budgets and communications require authorized projections.

### Phase 09O Public Submission, Multi-Service Pivot & Notification Outbox

- **Nullable Email Support:** `enquiries.email` is nullable when a valid phone number is provided; at least one valid contact channel (matching `preferred_contact_method`) is enforced server-side.
- **Additional Qualification & Traceability Fields:** `city`, `project_name`, `collaboration_type`, `budget_range_key`, `project_objectives`, optional `portfolio_project_id` / `film_campaign_id`, JSON `initial_context`, JSON `privacy_evidence`, and unique `idempotency_key_hash` + `idempotency_payload_hash`.
- **Multi-Service Selection (`enquiry_service`):** Primary service continues on `enquiries.service_id` while multiple selected services are stored in `enquiry_service` (`enquiry_id`, `service_id`).
- **Film Specifications (`film_enquiry_details`):** Extended with `film_status`, `release_type`, `promotional_start_date`, `target_audience`, `selected_stages`, and `selected_requirements`.
- **Durable Email Outbox (`enquiry_notifications`):** Every persisted enquiry records `customer_acknowledgement` and `admin_alert` rows dispatched post-commit via `SendEnquiryCustomerAcknowledgementJob` and `SendEnquiryAdminNotificationJob` with manual CRM retry via `POST /admin/enquiries/{enquiry}/notifications/{notification}/retry`. See [Public Enquiry Architecture](PUBLIC_ENQUIRY_ARCHITECTURE.md) and [Enquiry Email Notifications](ENQUIRY_EMAIL_NOTIFICATIONS.md).

### Phase 09P Privacy Notice Revision Integration & Production Gate

- **Immutable Legal Evidence:** `PublicContactResolver` & `PublicEnquirySubmissionService` resolve the currently published `privacy-policy` revision (`privacy_policy_page_id`, `privacy_policy_revision_id`, `privacy_policy_version`, `privacy_policy_published_at`) into `enquiries.consent_version` and `enquiries.privacy_evidence`.
- **Production Legal Gate:** `privacy.require_published_privacy_policy_in_production` (`true` by default) blocks live public `POST /enquiries` submission in `production` until an approved Privacy Policy revision is published. See [Privacy Notice Versioning](PRIVACY_NOTICE_VERSIONING.md).
