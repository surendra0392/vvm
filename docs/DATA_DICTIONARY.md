# Data dictionary

[Database schema](DATABASE_SCHEMA.md) lists every inspected column, including SQL type, nullable policy, default, key and generated expression. [Index catalogue](DATABASE_INDEXES.md) lists the actual ordered key columns.

## Conventions and sensitive fields

| Field or group | Interpretation |
| --- | --- |
| slug, key, asset_key, enquiry_reference | Stable business identifier. Keep seeded keys stable because idempotent seeders match on them. |
| status and publication_status | Fields with different responsibilities use separate backed types. Published dates are UTC. |
| sort_order | Nonnegative display position. Use the row ID as a stable tiebreaker. |
| deleted_at | Optional marker available on recoverable records. Unique keys remain reserved while a row is soft-deleted. |
| JSON content, configuration, structured_data | Typed editorial structures only. Validate allowlisted keys before writing or rendering. |
| Admin password, 2FA secret/recovery codes, tokens | Hash passwords, encrypt 2FA values and exclude these data from output. Login auditing and reset activation belong to Phase 09C. |
| Enquiry identity, contact data, budget, notes and communications | Internal unless deliberately returned to an explicitly authorized workflow. |
| Settings value and media_asset_id | Hidden from normal serialization. Use the explicit allowlist for public values. |
| Media source checksum, visibility and lifecycle | SHA-256 of the inventoried bytes. Private/pending and absent files have no public URL. |
| Audit old_values and new_values | Allowlisted state, relevant record IDs and booleans. Disallow arbitrary diagnostic data. |
| Revision snapshot | Versioned allowlist of editable scalar content attributes. |

## Eloquent models

| Table | Model |
| --- | --- |
| `admins` | `Admin` |
| `admin_sessions` | `AdminSession` |
| `roles` | `Role` |
| `permissions` | `Permission` |
| `pages` | `Page` |
| `services` | `Service` |
| `industries` | `Industry` |
| `clients` | `Client` |
| `partners` | `Partner` |
| `portfolio_categories` | `PortfolioCategory` |
| `portfolio_projects` | `PortfolioProject` |
| `case_studies` | `CaseStudy` |
| `project_metrics` | `ProjectMetric` |
| `film_campaigns` | `FilmCampaign` |
| `film_campaign_stages` | `FilmCampaignStage` |
| `film_campaign_activities` | `FilmCampaignActivity` |
| `film_campaign_metrics` | `FilmCampaignMetric` |
| `page_sections` | `PageSection` |
| `page_section_items` | `PageSectionItem` |
| `reusable_blocks` | `ReusableBlock` |
| `content_revisions` | `ContentRevision` |
| `testimonials` | `Testimonial` |
| `testimonial_assignments` | `TestimonialAssignment` |
| `faq_categories` | `FaqCategory` |
| `faqs` | `Faq` |
| `faq_assignments` | `FaqAssignment` |
| `media_assets` | `MediaAsset` |
| `media_assignments` | `MediaAssignment` |
| `enquiries` | `Enquiry` |
| `film_enquiry_details` | `FilmEnquiryDetail` |
| `enquiry_notes` | `EnquiryNote` |
| `enquiry_status_histories` | `EnquiryStatusHistory` |
| `enquiry_assignment_histories` | `EnquiryAssignmentHistory` |
| `enquiry_follow_ups` | `EnquiryFollowUp` |
| `enquiry_communications` | `EnquiryCommunication` |
| `menus` | `Menu` |
| `menu_items` | `MenuItem` |
| `seo_metadata` | `SeoMetadata` |
| `redirects` | `Redirect` |
| `settings` | `Setting` |
| `activity_logs` | `ActivityLog` |

Spatie supplies the Media model for the package-owned media table. Composite pivots use Eloquent relationships rather than separate CRUD models. The reset token table is reserved for Laravel's administrator broker.

## Controlled states

| Enum | Values |
| --- | --- |
| `AdminStatus` | `active`, `inactive`, `suspended` |
| `PublicationStatus` | `draft`, `in_review`, `published`, `archived` |
| `PageType` | `home`, `about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`, `legal`, `custom` |
| `ServiceDestination` | `detail`, `dedicated_page` |
| `RecordStatus` | `active`, `inactive`, `archived` |
| `Confidentiality` | `public`, `private`, `confidential` |
| `VerificationStatus` | `pending`, `verified`, `rejected` |
| `CampaignStatus` | `planned`, `in_progress`, `completed`, `cancelled`, `archived` |
| `CampaignStage` | `pre_release`, `theatrical_release`, `post_release` |
| `WorkStatus` | `planned`, `in_progress`, `completed`, `cancelled` |
| `ActivityType` | `first_look_launch`, `poster_launch`, `teaser_promotion`, `trailer_promotion`, `social_media_campaign`, `influencer_collaboration`, `celebrity_collaboration`, `press_meet`, `media_interview`, `premiere_event`, `theatrical_promotion`, `audience_reaction_campaign`, `post_release_promotion` |
| `SectionType` | `hero`, `introduction`, `business_verticals`, `services_grid`, `industries_grid`, `portfolio_showcase`, `featured_projects`, `statistics`, `why_choose_us`, `mission_vision`, `core_values`, `working_process`, `film_promotion_lifecycle`, `testimonials`, `client_logos`, `faqs`, `image_text`, `video`, `gallery`, `cta`, `contact_information`, `enquiry_form`, `custom_structured`, `overview`, `capabilities`, `offerings`, `benefits`, `deliverables`, `market_challenges`, `marketing_opportunities`, `portfolio_highlights`, `campaign_background`, `research`, `creative_direction`, `execution_timeline`, `results`, `client_feedback` |
| `SectionItemType` | `text`, `slide`, `feature`, `statistic`, `step`, `value`, `mission`, `vision`, `cta`, `link`, `media` |
| `Theme` | `default`, `light`, `dark` |
| `ApprovalStatus` | `pending`, `approved`, `rejected` |
| `AssetSource` | `generated`, `client_supplied`, `licensed_stock`, `original_production`, `other` |
| `AssetStatus` | `pending_import`, `active`, `archived` |
| `Visibility` | `public`, `private` |
| `MediaCollection` | `hero`, `mobile_hero`, `card`, `featured`, `logo`, `video`, `poster`, `thumbnail`, `avatar`, `gallery`, `document`, `artwork`, `press` |
| `EnquiryType` | `general`, `service`, `film_promotion`, `business_partnership`, `other` |
| `ContactMethod` | `email`, `phone`, `whatsapp`, `other` |
| `LeadStatus` | `new`, `contacted`, `qualified`, `proposal_sent`, `negotiation`, `won`, `lost`, `spam`, `archived` |
| `Priority` | `low`, `normal`, `high`, `urgent` |
| `EnquiryNoteType` | `internal`, `sales`, `follow_up` |
| `FollowUpStatus` | `pending`, `completed`, `cancelled` |
| `CommunicationDirection` | `inbound`, `outbound` |
| `MenuLocation` | `primary_header`, `footer_services`, `footer_company`, `footer_legal` |
| `MenuLinkType` | `internal_page`, `service`, `industry`, `portfolio_project`, `internal_url`, `external_url` |
| `LinkTarget` | `_self`, `_blank` |
| `SitemapFrequency` | `always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, `never` |
| `SettingGroup` | `company`, `branding`, `social_media`, `website`, `seo`, `enquiries`, `analytics` |
| `SettingType` | `string`, `integer`, `boolean`, `object`, `array`, `media_asset` |
| `AuditEvent` | `record_created`, `record_updated`, `record_deleted`, `record_restored`, `content_published`, `content_unpublished`, `administrator_created`, `role_assigned`, `permission_changed`, `enquiry_assigned`, `lead_status_changed`, `settings_updated`, `media_uploaded`, `media_removed`, `admin_login`, `admin_login_failed`, `admin_throttled`, `admin_logout`, `admin_reset_requested`, `admin_reset_completed`, `admin_password_changed`, `admin_confirm_failed`, `admin_mfa_started`, `admin_mfa_confirmed`, `admin_mfa_failed`, `admin_recovery_used`, `admin_recovery_rotated`, `admin_mfa_disabled`, `admin_session_revoked`, `admin_other_sessions_revoked`, `admin_status_denied`, `admin_access_denied` |
