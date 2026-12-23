# Enquiry Type Mapping (Phase 09O)

## Authoritative Enum vs Visitor-Facing Options
The `App\Enums\EnquiryType` PHP enum remains unchanged (`general`, `service`, `film_promotion`, `business_partnership`, `other`) to preserve full MySQL CHECK constraint compatibility (`enquiries_check_2`).

| Visitor-Facing Option | Form Label | Description | URL Parameter / Alias Inputs | Authoritative `EnquiryType` | Type-Specific Storage |
| --- | --- | --- | --- | --- | --- |
| **General Enquiry** | `General Enquiry` | Questions about Visual Vibe Media or its services. | `?type=general` (or default `/contact`) | `general` | `enquiries.subject` |
| **Project / Service Enquiry** | `Project / Service Enquiry` | Discuss a digital marketing, creative, branding, media or business project. | `?type=service`, `?type=project`, `?service=...`, `?industry=...`, `?project=...` | `service` | `enquiries.project_name`, `enquiry_service` pivot, `budget_*`, `project_timeline`, `expected_start_date`, `project_objectives` |
| **Film Promotion Enquiry** | `Film Promotion Enquiry` | Discuss pre-release, theatrical release or post-release marketing. | `?type=film_promotion`, `?type=film-promotion`, `?service=film-entertainment-promotions`, `?campaign=...` | `film_promotion` | `film_enquiry_details` (1:1), `enquiry_service` pivot, `budget_*` |
| **Business / Partnership Enquiry** | `Business / Partnership Enquiry` | Discuss professional collaborations and business opportunities. | `?type=business_partnership`, `?type=partnership` | `business_partnership` | `enquiries.collaboration_type`, `enquiries.website_url` |

## Normalization & Security Boundaries
- `EnquiryFormSchema::normalizeType()` normalizes all aliases cleanly on both page load (`PublicContactResolver`) and form submission (`PublicEnquirySubmissionService`).
- Selecting a Service, Industry, or Portfolio contextual CTA never forks a competing CRM table or sub-type; instead, Industry/Portfolio preselection routes cleanly into `service` (Project / Service Enquiry) while retaining `initial_context`, `portfolio_project_id`, and `film_campaign_id` for CRM qualification.
- Unknown query `?type=` values safely ignore invalid values and fall back to the resolved default without exposing errors or database state.
