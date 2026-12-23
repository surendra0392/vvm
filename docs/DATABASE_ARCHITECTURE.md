# Database architecture

Phase 09B uses MySQL 8.4 LTS, InnoDB, utf8mb4 with utf8mb4_0900_ai_ci, strict SQL mode and explicit foreign keys. Store timestamps in UTC and present them in Asia/Kolkata. Most records use unsigned BIGINT identities. Composite pivot keys, Laravel's framework keys and the email-keyed administrator reset table are exceptions.

| Domain | Administrative ownership | Tables |
| --- | --- | --- |
| IAM | Administrator, role and permission management | admins, admin_sessions, admin_password_reset_tokens, roles, permissions, admin_role, permission_role |
| Catalogue | Website, catalogue and client/partner editors | pages, services, industries, industry_service, related_services, clients, partners |
| Portfolio and film | Portfolio, case-study and film managers | portfolio_categories, portfolio_projects, portfolio_category_project, portfolio_project_service, industry_portfolio_project, case_studies, project_metrics, film_campaigns, film_campaign_stages, film_campaign_activities, film_campaign_service, film_campaign_metrics |
| CMS | Page sections, shared content, testimonials and FAQ editors | page_sections, page_section_items, reusable_blocks, page_section_reusable_blocks, content_revisions, testimonials, testimonial_assignments, faq_categories, faqs, faq_assignments |
| Media | Media managers and approved publishers | media_assets, media_assignments, media |
| Enquiries | Assigned lead managers | enquiries, film_enquiry_details, enquiry_notes, enquiry_status_histories, enquiry_assignment_histories, enquiry_follow_ups, enquiry_communications |
| Navigation, SEO and settings | Site, SEO and authorized settings administrators | menus, menu_items, seo_metadata, redirects, settings, activity_logs |
| Framework | Application operations | migrations, sessions, cache, cache_locks, jobs, job_batches, failed_jobs |

Eloquent models define writable fields, enum and date casts and navigable relationships. Association tables carry placement order where applicable. Eager-load bounded relationships for each screen and select explicit public fields. Use relational records for shared site content and restrict JSON to structured editorial configuration and snapshots.

Core page and media collection singleton constraints use generated nullable columns with unique indexes. MySQL restricts check constraints involving auto-increment IDs and foreign-key columns with explicit referential actions. Implicit NO ACTION on section owners and related services allows both SQL checks and safe hard deletion. Menu cycles use model validation under a row lock. Cross-menu parents and cross-campaign stages use composite foreign keys. [MySQL CHECK constraints](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html)

Use transactions for content changes and their history, privileged role assignment and lead transitions. Use after-commit operations for storage side effects. Foreign-key actions apply to physical deletes. See [data retention](DATA_RETENTION.md).

- [Actual MySQL schema](DATABASE_SCHEMA.md)
- [Actual MySQL indexes](DATABASE_INDEXES.md)
- [Entity relationships](ENTITY_RELATIONSHIPS.md)
- [Data dictionary and controlled fields](DATA_DICTIONARY.md)
