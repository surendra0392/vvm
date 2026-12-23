# Enquiry Source & Campaign Attribution (Phase 09O)

## Attribution Separation
Visual Vibe Media keeps visitor acquisition attribution distinct from final CRM selections:
- **Originating Page (`enquiries.source_page`)**: Resolved safely via `SafeDestination::internal()` from `?source_page=` or same-origin `Referer` header, defaulting cleanly to `/contact`.
- **Acquisition Channel (`enquiries.source_channel`)**: Defaults to `'website'`, or `'campaign_utm'` when valid UTM parameters are present; internal admin entries use `'manual'`.
- **Validated Initial Context (`enquiries.initial_context`, `portfolio_project_id`, `film_campaign_id`)**: Stores the verified slug/ID context from which the visitor initiated the enquiry (`context_service`, `context_industry`, `context_project`, `context_campaign`) separately from what the visitor chooses in `service_ids` / `industry_id`. If a user opens `/contact?service=digital-marketing` and switches to `Branding`, `enquiries.service_id` stores Branding while `initial_context.context_service` preserves `digital-marketing`.
- **UTM Parameters (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`)**: Plain-text sanitized, trimmed, capped at 255 characters, and treated strictly as untrusted user input (never evaluated as code or used for public personalization/tracking scripts).
