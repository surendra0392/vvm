# Enquiry Submission Transaction & Atomicity (Phase 09O)

Every committed enquiry passes through a single `DB::transaction(..., 3)` block inside `App\Services\Crm\PublicEnquirySubmissionService::submit()`.

## Transaction Operations (All-or-Nothing)
1. **Unique Non-Sequential Reference Generation**: `generateUniqueReference()` produces `VVM-{YYYYMMDD}-{6 random uppercase chars}` (`VVM-20261215-7K4M9Q`), checking `Enquiry::withTrashed()` with ULID fallback under the database `enquiries_enquiry_reference_unique` index.
2. **Primary Lead Record**: Persists `Enquiry` with server-enforced `status = LeadStatus::New`, `priority = Priority::Normal`, `assigned_admin_id` (null unless configured valid active `enquiries.view` assignee in `settings`), normalized attribution/UTM fields, `privacy_consent_at`, `consent_version`, `privacy_evidence`, `idempotency_key_hash`, and `idempotency_payload_hash`.
3. **Service Pivot Associations**: Syncs `enquiry_service` rows marking index `0` as `is_primary = true` and sequential `sort_order`.
4. **Type-Specific Detail Record**: For `EnquiryType::FilmPromotion`, persists the mandatory 1:1 `FilmEnquiryDetail` row inside the exact same transaction.
5. **History & Audit Trail**: Inserts initial `EnquiryStatusHistory` (`previous_status: null -> new_status: new`), optional `EnquiryAssignmentHistory` if auto-routed, and `Audit::recordModel(AuditEvent::RecordCreated, ...)`.
6. **Durable Email Notification Outbox**: Persists `EnquiryNotification` intent rows (`customer_acknowledgement` marked `queued` when valid email exists or `skipped` for phone-only submissions; one `admin_alert` row per approved recipient).

## Rollback & Post-Commit Guarantees
- If any operation inside the closure throws (for example, a constraint or child `FilmEnquiryDetail` failure), the entire transaction rolls back cleanly: zero `Enquiry`, `enquiry_service`, `EnquiryStatusHistory`, or `EnquiryNotification` rows remain.
- Both `AdminNotificationService::notifyByPermission()` and queued mail jobs (`SendEnquiryCustomerAcknowledgementJob`, `SendEnquiryAdminNotificationJob`) execute strictly inside `DB::afterCommit(...)`, ensuring no confirmation email or admin alert is ever dispatched for a rolled-back transaction.
- Tested explicitly in [`tests/Feature/Phase09oContactEnquiryTest.php`](../tests/Feature/Phase09oContactEnquiryTest.php).
