# Database indexes

Inspected in information_schema.STATISTICS. Column order is the actual index order. Implicit foreign-key indexes are included.

| Table | Index | Type | Key columns |
| --- | --- | --- | --- |
| `admin_sessions` | `PRIMARY` | PRIMARY | `id` |
| `admin_sessions` | `admin_sessions_session_digest_unique` | UNIQUE | `session_digest` |
| `admin_sessions` | `admin_sessions_last_seen_at_index` | INDEX | `last_seen_at` |
| `admin_sessions` | `admin_sessions_admin_id_revoked_at_last_seen_at_index` | INDEX | `admin_id`, `revoked_at`, `last_seen_at` |
| `cache` | `cache_expiration_index` | INDEX | `expiration` |
| `cache` | `PRIMARY` | PRIMARY | `key` |
| `cache_locks` | `cache_locks_expiration_index` | INDEX | `expiration` |
| `cache_locks` | `PRIMARY` | PRIMARY | `key` |
| `failed_jobs` | `failed_jobs_connection_queue_failed_at_index` | INDEX | `connection`, `queue`, `failed_at` |
| `failed_jobs` | `failed_jobs_uuid_unique` | UNIQUE | `uuid` |
| `failed_jobs` | `PRIMARY` | PRIMARY | `id` |
| `job_batches` | `PRIMARY` | PRIMARY | `id` |
| `jobs` | `jobs_queue_index` | INDEX | `queue` |
| `jobs` | `PRIMARY` | PRIMARY | `id` |
| `migrations` | `PRIMARY` | PRIMARY | `id` |
| `sessions` | `PRIMARY` | PRIMARY | `id` |
| `sessions` | `sessions_last_activity_index` | INDEX | `last_activity` |
| `sessions` | `sessions_user_id_index` | INDEX | `user_id` |
| `admins` | `admins_email_unique` | UNIQUE | `email` |
| `admins` | `PRIMARY` | PRIMARY | `id` |
| `admin_password_reset_tokens` | `PRIMARY` | PRIMARY | `email` |
| `roles` | `PRIMARY` | PRIMARY | `id` |
| `roles` | `roles_slug_unique` | UNIQUE | `slug` |
| `permissions` | `permissions_key_unique` | UNIQUE | `key` |
| `permissions` | `PRIMARY` | PRIMARY | `id` |
| `admin_role` | `admin_role_index_2` | INDEX | `role_id` |
| `admin_role` | `PRIMARY` | PRIMARY | `admin_id`, `role_id` |
| `permission_role` | `permission_role_index_2` | INDEX | `role_id` |
| `permission_role` | `PRIMARY` | PRIMARY | `permission_id`, `role_id` |
| `pages` | `pages_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `pages` | `pages_fk_published_by_admin` | INDEX | `published_by_admin_id` |
| `pages` | `pages_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `pages` | `pages_index_1` | INDEX | `status`, `published_at` |
| `pages` | `pages_singleton_unique` | UNIQUE | `singleton_page_type` |
| `pages` | `pages_slug_unique` | UNIQUE | `slug` |
| `pages` | `PRIMARY` | PRIMARY | `id` |
| `services` | `PRIMARY` | PRIMARY | `id` |
| `services` | `services_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `services` | `services_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `services` | `services_index_1` | INDEX | `status`, `published_at` |
| `services` | `services_index_2` | INDEX | `is_featured`, `sort_order` |
| `services` | `services_slug_unique` | UNIQUE | `slug` |
| `industries` | `industries_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `industries` | `industries_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `industries` | `industries_index_1` | INDEX | `status`, `published_at` |
| `industries` | `industries_index_2` | INDEX | `is_featured`, `sort_order` |
| `industries` | `industries_slug_unique` | UNIQUE | `slug` |
| `industries` | `PRIMARY` | PRIMARY | `id` |
| `industry_service` | `industry_service_index_2` | INDEX | `industry_id`, `sort_order` |
| `industry_service` | `industry_service_index_3` | INDEX | `service_id` |
| `industry_service` | `PRIMARY` | PRIMARY | `industry_id`, `service_id` |
| `related_services` | `PRIMARY` | PRIMARY | `service_id`, `related_service_id` |
| `related_services` | `related_services_index_2` | INDEX | `related_service_id` |
| `clients` | `clients_fk_industry` | INDEX | `industry_id` |
| `clients` | `clients_index_1` | INDEX | `status`, `is_public` |
| `clients` | `clients_index_2` | INDEX | `is_featured`, `sort_order` |
| `clients` | `clients_slug_unique` | UNIQUE | `slug` |
| `clients` | `PRIMARY` | PRIMARY | `id` |
| `partners` | `partners_index_1` | INDEX | `status`, `is_public` |
| `partners` | `partners_index_2` | INDEX | `is_featured`, `sort_order` |
| `partners` | `partners_slug_unique` | UNIQUE | `slug` |
| `partners` | `PRIMARY` | PRIMARY | `id` |
| `portfolio_categories` | `portfolio_categories_index_1` | INDEX | `is_active`, `sort_order` |
| `portfolio_categories` | `portfolio_categories_slug_unique` | UNIQUE | `slug` |
| `portfolio_categories` | `PRIMARY` | PRIMARY | `id` |
| `portfolio_projects` | `portfolio_projects_fk_client` | INDEX | `client_id` |
| `portfolio_projects` | `portfolio_projects_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `portfolio_projects` | `portfolio_projects_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `portfolio_projects` | `portfolio_projects_index_1` | INDEX | `status`, `published_at` |
| `portfolio_projects` | `portfolio_projects_index_2` | INDEX | `is_featured`, `sort_order` |
| `portfolio_projects` | `portfolio_projects_slug_unique` | UNIQUE | `slug` |
| `portfolio_projects` | `PRIMARY` | PRIMARY | `id` |
| `portfolio_category_project` | `portfolio_category_project_index_2` | INDEX | `portfolio_project_id`, `sort_order` |
| `portfolio_category_project` | `PRIMARY` | PRIMARY | `portfolio_category_id`, `portfolio_project_id` |
| `portfolio_project_service` | `portfolio_project_service_index_2` | INDEX | `portfolio_project_id`, `sort_order` |
| `portfolio_project_service` | `portfolio_project_service_index_3` | INDEX | `service_id` |
| `portfolio_project_service` | `PRIMARY` | PRIMARY | `portfolio_project_id`, `service_id` |
| `industry_portfolio_project` | `industry_portfolio_project_index_2` | INDEX | `industry_id`, `sort_order` |
| `industry_portfolio_project` | `industry_portfolio_project_index_3` | INDEX | `portfolio_project_id` |
| `industry_portfolio_project` | `PRIMARY` | PRIMARY | `industry_id`, `portfolio_project_id` |
| `case_studies` | `case_studies_index_1` | INDEX | `status`, `published_at` |
| `case_studies` | `case_studies_portfolio_project_id_unique` | UNIQUE | `portfolio_project_id` |
| `case_studies` | `PRIMARY` | PRIMARY | `id` |
| `project_metrics` | `PRIMARY` | PRIMARY | `id` |
| `project_metrics` | `project_metrics_fk_verified_by_admin` | INDEX | `verified_by_admin_id` |
| `project_metrics` | `project_metrics_index_1` | INDEX | `portfolio_project_id`, `sort_order` |
| `film_campaigns` | `film_campaigns_fk_client` | INDEX | `client_id` |
| `film_campaigns` | `film_campaigns_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `film_campaigns` | `film_campaigns_fk_portfolio_project` | INDEX | `portfolio_project_id` |
| `film_campaigns` | `film_campaigns_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `film_campaigns` | `film_campaigns_index_1` | INDEX | `campaign_status`, `release_date` |
| `film_campaigns` | `film_campaigns_index_2` | INDEX | `publication_status`, `published_at` |
| `film_campaigns` | `film_campaigns_index_3` | INDEX | `is_featured`, `sort_order` |
| `film_campaigns` | `film_campaigns_slug_unique` | UNIQUE | `slug` |
| `film_campaigns` | `PRIMARY` | PRIMARY | `id` |
| `film_campaign_stages` | `film_campaign_stages_index_2` | INDEX | `film_campaign_id`, `sort_order` |
| `film_campaign_stages` | `film_campaign_stages_unique_1` | UNIQUE | `film_campaign_id`, `id` |
| `film_campaign_stages` | `PRIMARY` | PRIMARY | `id` |
| `film_campaign_activities` | `film_campaign_activities_index_1` | INDEX | `film_campaign_id`, `sort_order` |
| `film_campaign_activities` | `film_campaign_activities_index_2` | INDEX | `film_campaign_stage_id` |
| `film_campaign_activities` | `film_campaign_activities_owner_fk` | INDEX | `film_campaign_id`, `film_campaign_stage_id` |
| `film_campaign_activities` | `PRIMARY` | PRIMARY | `id` |
| `film_campaign_service` | `film_campaign_service_index_2` | INDEX | `film_campaign_id`, `sort_order` |
| `film_campaign_service` | `film_campaign_service_index_3` | INDEX | `service_id` |
| `film_campaign_service` | `PRIMARY` | PRIMARY | `film_campaign_id`, `service_id` |
| `film_campaign_metrics` | `film_campaign_metrics_fk_verified_by_admin` | INDEX | `verified_by_admin_id` |
| `film_campaign_metrics` | `film_campaign_metrics_index_1` | INDEX | `film_campaign_id`, `sort_order` |
| `film_campaign_metrics` | `PRIMARY` | PRIMARY | `id` |
| `page_sections` | `page_sections_index_5` | INDEX | `page_id`, `sort_order` |
| `page_sections` | `page_sections_index_6` | INDEX | `service_id`, `sort_order` |
| `page_sections` | `page_sections_index_7` | INDEX | `industry_id`, `sort_order` |
| `page_sections` | `page_sections_index_8` | INDEX | `case_study_id`, `sort_order` |
| `page_sections` | `page_sections_unique_1` | UNIQUE | `page_id`, `section_key` |
| `page_sections` | `page_sections_unique_2` | UNIQUE | `service_id`, `section_key` |
| `page_sections` | `page_sections_unique_3` | UNIQUE | `industry_id`, `section_key` |
| `page_sections` | `page_sections_unique_4` | UNIQUE | `case_study_id`, `section_key` |
| `page_sections` | `PRIMARY` | PRIMARY | `id` |
| `page_section_items` | `page_section_items_index_1` | INDEX | `page_section_id`, `sort_order` |
| `page_section_items` | `PRIMARY` | PRIMARY | `id` |
| `reusable_blocks` | `PRIMARY` | PRIMARY | `id` |
| `reusable_blocks` | `reusable_blocks_block_key_unique` | UNIQUE | `block_key` |
| `reusable_blocks` | `reusable_blocks_index_1` | INDEX | `status`, `published_at` |
| `page_section_reusable_blocks` | `page_section_reusable_blocks_index_2` | INDEX | `page_section_id`, `sort_order` |
| `page_section_reusable_blocks` | `page_section_reusable_blocks_index_3` | INDEX | `reusable_block_id` |
| `page_section_reusable_blocks` | `PRIMARY` | PRIMARY | `page_section_id`, `reusable_block_id` |
| `content_revisions` | `content_revisions_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `content_revisions` | `content_revisions_unique_1` | UNIQUE | `revisionable_type`, `revisionable_id`, `version_number` |
| `content_revisions` | `PRIMARY` | PRIMARY | `id` |
| `testimonials` | `PRIMARY` | PRIMARY | `id` |
| `testimonials` | `testimonials_fk_client` | INDEX | `client_id` |
| `testimonials` | `testimonials_fk_portfolio_project` | INDEX | `portfolio_project_id` |
| `testimonials` | `testimonials_index_1` | INDEX | `status`, `published_at` |
| `testimonials` | `testimonials_index_2` | INDEX | `is_featured`, `sort_order` |
| `testimonial_assignments` | `PRIMARY` | PRIMARY | `id` |
| `testimonial_assignments` | `testimonial_assignments_index_2` | INDEX | `assignable_type`, `assignable_id`, `sort_order` |
| `testimonial_assignments` | `testimonial_assignments_index_3` | INDEX | `testimonial_id` |
| `testimonial_assignments` | `testimonial_assignments_unique_1` | UNIQUE | `assignable_type`, `assignable_id`, `testimonial_id` |
| `faq_categories` | `faq_categories_index_1` | INDEX | `is_active`, `sort_order` |
| `faq_categories` | `faq_categories_slug_unique` | UNIQUE | `slug` |
| `faq_categories` | `PRIMARY` | PRIMARY | `id` |
| `faqs` | `faqs_index_1` | INDEX | `status`, `published_at` |
| `faqs` | `faqs_index_2` | INDEX | `faq_category_id`, `sort_order` |
| `faqs` | `faqs_index_3` | INDEX | `is_featured`, `sort_order` |
| `faqs` | `PRIMARY` | PRIMARY | `id` |
| `faq_assignments` | `faq_assignments_index_2` | INDEX | `assignable_type`, `assignable_id`, `sort_order` |
| `faq_assignments` | `faq_assignments_index_3` | INDEX | `faq_id` |
| `faq_assignments` | `faq_assignments_unique_1` | UNIQUE | `assignable_type`, `assignable_id`, `faq_id` |
| `faq_assignments` | `PRIMARY` | PRIMARY | `id` |
| `media_assets` | `media_assets_asset_key_unique` | UNIQUE | `asset_key` |
| `media_assets` | `media_assets_fk_uploaded_by_admin` | INDEX | `uploaded_by_admin_id` |
| `media_assets` | `media_assets_index_1` | INDEX | `asset_category`, `asset_status` |
| `media_assets` | `media_assets_index_2` | INDEX | `asset_status`, `visibility` |
| `media_assets` | `PRIMARY` | PRIMARY | `id` |
| `media_assignments` | `media_assignments_index_2` | INDEX | `assignable_type`, `assignable_id`, `collection_key`, `sort_order` |
| `media_assignments` | `media_assignments_index_3` | INDEX | `media_asset_id` |
| `media_assignments` | `media_assignments_singleton_unique` | UNIQUE | `assignable_type`, `assignable_id`, `singleton_collection` |
| `media_assignments` | `media_assignments_unique_1` | UNIQUE | `assignable_type`, `assignable_id`, `collection_key`, `media_asset_id` |
| `media_assignments` | `PRIMARY` | PRIMARY | `id` |
| `media` | `media_model_type_model_id_index` | INDEX | `model_type`, `model_id` |
| `media` | `media_order_column_index` | INDEX | `order_column` |
| `media` | `media_uuid_unique` | UNIQUE | `uuid` |
| `media` | `PRIMARY` | PRIMARY | `id` |
| `enquiries` | `enquiries_enquiry_reference_unique` | UNIQUE | `enquiry_reference` |
| `enquiries` | `enquiries_fk_industry` | INDEX | `industry_id` |
| `enquiries` | `enquiries_fk_service` | INDEX | `service_id` |
| `enquiries` | `enquiries_index_1` | INDEX | `status`, `created_at` |
| `enquiries` | `enquiries_index_2` | INDEX | `assigned_admin_id`, `status` |
| `enquiries` | `PRIMARY` | PRIMARY | `id` |
| `film_enquiry_details` | `film_enquiry_details_enquiry_id_unique` | UNIQUE | `enquiry_id` |
| `film_enquiry_details` | `PRIMARY` | PRIMARY | `id` |
| `enquiry_notes` | `enquiry_notes_fk_admin` | INDEX | `admin_id` |
| `enquiry_notes` | `enquiry_notes_index_1` | INDEX | `enquiry_id`, `created_at` |
| `enquiry_notes` | `PRIMARY` | PRIMARY | `id` |
| `enquiry_status_histories` | `enquiry_status_histories_fk_changed_by_admin` | INDEX | `changed_by_admin_id` |
| `enquiry_status_histories` | `enquiry_status_histories_index_1` | INDEX | `enquiry_id`, `created_at` |
| `enquiry_status_histories` | `PRIMARY` | PRIMARY | `id` |
| `enquiry_assignment_histories` | `enquiry_assignment_histories_fk_assigned_admin` | INDEX | `assigned_admin_id` |
| `enquiry_assignment_histories` | `enquiry_assignment_histories_fk_assigned_by_admin` | INDEX | `assigned_by_admin_id` |
| `enquiry_assignment_histories` | `enquiry_assignment_histories_fk_previous_admin` | INDEX | `previous_admin_id` |
| `enquiry_assignment_histories` | `enquiry_assignment_histories_index_1` | INDEX | `enquiry_id`, `created_at` |
| `enquiry_assignment_histories` | `PRIMARY` | PRIMARY | `id` |
| `enquiry_follow_ups` | `enquiry_follow_ups_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `enquiry_follow_ups` | `enquiry_follow_ups_index_1` | INDEX | `enquiry_id`, `status`, `due_at` |
| `enquiry_follow_ups` | `enquiry_follow_ups_index_2` | INDEX | `assigned_admin_id`, `status`, `due_at` |
| `enquiry_follow_ups` | `enquiry_follow_ups_index_3` | INDEX | `status`, `due_at` |
| `enquiry_follow_ups` | `PRIMARY` | PRIMARY | `id` |
| `enquiry_communications` | `enquiry_communications_fk_admin` | INDEX | `admin_id` |
| `enquiry_communications` | `enquiry_communications_index_1` | INDEX | `enquiry_id`, `occurred_at` |
| `enquiry_communications` | `PRIMARY` | PRIMARY | `id` |
| `menus` | `menus_location_unique` | UNIQUE | `location` |
| `menus` | `menus_menu_key_unique` | UNIQUE | `menu_key` |
| `menus` | `PRIMARY` | PRIMARY | `id` |
| `menu_items` | `menu_items_index_2` | INDEX | `menu_id`, `parent_id`, `sort_order` |
| `menu_items` | `menu_items_index_3` | INDEX | `linkable_type`, `linkable_id` |
| `menu_items` | `menu_items_unique_1` | UNIQUE | `menu_id`, `id` |
| `menu_items` | `PRIMARY` | PRIMARY | `id` |
| `seo_metadata` | `PRIMARY` | PRIMARY | `id` |
| `seo_metadata` | `seo_metadata_fk_og_image_media_asset` | INDEX | `og_image_media_asset_id` |
| `seo_metadata` | `seo_metadata_fk_twitter_image_media_asset` | INDEX | `twitter_image_media_asset_id` |
| `seo_metadata` | `seo_metadata_unique_1` | UNIQUE | `seoable_type`, `seoable_id` |
| `redirects` | `PRIMARY` | PRIMARY | `id` |
| `redirects` | `redirects_fk_created_by_admin` | INDEX | `created_by_admin_id` |
| `redirects` | `redirects_source_path_unique` | UNIQUE | `source_path` |
| `settings` | `PRIMARY` | PRIMARY | `id` |
| `settings` | `settings_fk_updated_by_admin` | INDEX | `updated_by_admin_id` |
| `settings` | `settings_media_asset_id_foreign` | INDEX | `media_asset_id` |
| `settings` | `settings_unique_1` | UNIQUE | `group`, `key` |
| `activity_logs` | `activity_logs_fk_actor` | INDEX | `actor_id` |
| `activity_logs` | `activity_logs_index_1` | INDEX | `event`, `created_at` |
| `activity_logs` | `activity_logs_index_2` | INDEX | `created_at` |
| `activity_logs` | `activity_logs_index_3` | INDEX | `subject_type`, `subject_id` |
| `activity_logs` | `activity_logs_index_4` | INDEX | `request_identifier` |
| `activity_logs` | `PRIMARY` | PRIMARY | `id` |

Publication indexes lead with state and date. Work queues lead with assignee/state or state/due date. Featured listings lead with the feature flag, and owner-first indexes support section placement. Prefix coverage can satisfy foreign-key constraints; add new indexes only for observed access patterns.
