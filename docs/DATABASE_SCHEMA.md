# MySQL schema

Inspected on MySQL 8.4.13. All 59 tables use InnoDB and utf8mb4_0900_ai_ci. The index catalogue identifies composite primary/unique keys.

## Framework

### cache

Stores database cache entries with expiry.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `key` | `varchar(255)` | no | — | Primary |
| `value` | `mediumtext` | no | — | — |
| `expiration` | `bigint` | no | — | Indexed |

### cache_locks

Coordinates cache locks and their owners.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `key` | `varchar(255)` | no | — | Primary |
| `owner` | `varchar(255)` | no | — | — |
| `expiration` | `bigint` | no | — | Indexed |

### failed_jobs

Records jobs that exhausted retries.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `uuid` | `varchar(255)` | no | — | Unique |
| `connection` | `varchar(255)` | no | — | Indexed |
| `queue` | `varchar(255)` | no | — | — |
| `payload` | `longtext` | no | — | — |
| `exception` | `longtext` | no | — | — |
| `failed_at` | `timestamp` | no | `CURRENT_TIMESTAMP` | DEFAULT_GENERATED |

### job_batches

Tracks progress and failure IDs for job batches.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `varchar(255)` | no | — | Primary |
| `name` | `varchar(255)` | no | — | — |
| `total_jobs` | `int` | no | — | — |
| `pending_jobs` | `int` | no | — | — |
| `failed_jobs` | `int` | no | — | — |
| `failed_job_ids` | `longtext` | no | — | — |
| `options` | `mediumtext` | yes | NULL | — |
| `cancelled_at` | `int` | yes | NULL | — |
| `created_at` | `int` | no | — | — |
| `finished_at` | `int` | yes | NULL | — |

### jobs

Queues database-backed Laravel jobs.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `queue` | `varchar(255)` | no | — | Indexed |
| `payload` | `longtext` | no | — | — |
| `attempts` | `smallint unsigned` | no | — | — |
| `reserved_at` | `int unsigned` | yes | NULL | — |
| `available_at` | `int unsigned` | no | — | — |
| `created_at` | `int unsigned` | no | — | — |

### migrations

Tracks applied migration names and batches.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `int unsigned` | no | — | Primary auto_increment |
| `migration` | `varchar(255)` | no | — | — |
| `batch` | `int` | no | — | — |

### sessions

Persists Laravel browser sessions.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `varchar(255)` | no | — | Primary |
| `user_id` | `bigint unsigned` | yes | NULL | Indexed |
| `ip_address` | `varchar(45)` | yes | NULL | — |
| `user_agent` | `text` | yes | NULL | — |
| `payload` | `longtext` | no | — | — |
| `last_activity` | `int` | no | — | Indexed |

## Administrator IAM

### admin_sessions

Binds the admin guard to a keyed Laravel session ID digest.

| Column | MySQL type | Nullable | Default | Key |
| --- | --- | --- | --- | --- |
| id | CHAR(26) | no | — | ULID primary key |
| admin_id | BIGINT UNSIGNED | no | — | FK to admins.id, ON DELETE CASCADE |
| session_digest | CHAR(64) | no | — | Unique HMAC digest |
| authenticated_at | TIMESTAMP | no | — | UTC |
| last_seen_at | TIMESTAMP | no | — | Indexed, UTC |
| revoked_at | TIMESTAMP | yes | NULL | UTC |
| device | VARCHAR(80) | no | — | Coarse browser/device label |

The ownership index orders admin_id, revoked_at and last_seen_at. Phase 09C also widens the activity_logs event check to the administrator security states listed in the [data dictionary](DATA_DICTIONARY.md).

### admins

Stores the dedicated administrative identity and security state.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `email` | `varchar(255)` | no | — | Unique |
| `email_verified_at` | `timestamp` | yes | NULL | — |
| `password` | `varchar(255)` | no | — | — |
| `phone` | `varchar(40)` | yes | NULL | — |
| `job_title` | `varchar(255)` | yes | NULL | — |
| `status` | `varchar(40)` | no | `active` | — |
| `last_login_at` | `timestamp` | yes | NULL | — |
| `last_login_ip` | `varchar(45)` | yes | NULL | — |
| `password_changed_at` | `timestamp` | yes | NULL | — |
| `remember_token` | `varchar(100)` | yes | NULL | — |
| `two_factor_secret` | `text` | yes | NULL | — |
| `two_factor_recovery_codes` | `text` | yes | NULL | — |
| `two_factor_confirmed_at` | `timestamp` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `admins_check_1` requires `(status in (_utf8mb4\'active\',_utf8mb4\'inactive\',_utf8mb4\'suspended\'))`.

### admin_password_reset_tokens

Reserves email-keyed reset token storage for the future administrator broker.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `email` | `varchar(255)` | no | — | Primary |
| `token` | `varchar(255)` | no | — | — |
| `created_at` | `timestamp` | yes | NULL | — |

### roles

Defines configurable administrative roles.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `description` | `text` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

### permissions

Defines granular module and action keys.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `key` | `varchar(255)` | no | — | Unique |
| `description` | `text` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

### admin_role

Grants a role to an administrator.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `admin_id` | `bigint unsigned` | no | — | Primary |
| `role_id` | `bigint unsigned` | no | — | Primary |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `admin_role_fk_admin` links `admin_id` to `admins(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `admin_role_fk_role` links `role_id` to `roles(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### permission_role

Grants a permission to a role.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `permission_id` | `bigint unsigned` | no | — | Primary |
| `role_id` | `bigint unsigned` | no | — | Primary |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `permission_role_fk_permission` links `permission_id` to `permissions(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `permission_role_fk_role` links `role_id` to `roles(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

## Site catalogue

### pages

Stores top-level website and legal page records.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `title` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `internal_name` | `varchar(255)` | yes | NULL | — |
| `page_type` | `varchar(40)` | no | — | — |
| `template_key` | `varchar(80)` | no | — | — |
| `excerpt` | `text` | yes | NULL | — |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `published_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |
| `singleton_page_type` | `varchar(40)` | yes | NULL | Unique `(case when (page_type in (_utf8mb4\'home\',_utf8mb4\'about\',_utf8mb4\'services\',_utf8mb4\'industries\',_utf8mb4\'portfolio\',_utf8mb4\'film-promotions\',_utf8mb4\'contact\')) then page_type else NULL end)` |

- `pages_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `pages_fk_published_by_admin` links `published_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `pages_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `pages_check_1` requires `(page_type in (_utf8mb4\'home\',_utf8mb4\'about\',_utf8mb4\'services\',_utf8mb4\'industries\',_utf8mb4\'portfolio\',_utf8mb4\'film-promotions\',_utf8mb4\'contact\',_utf8mb4\'legal\',_utf8mb4\'custom\'))`.
- `pages_check_2` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### services

Stores service catalogue and hero content, with a canonical destination option.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `short_description` | `text` | yes | NULL | — |
| `introduction` | `text` | yes | NULL | — |
| `description` | `longtext` | yes | NULL | — |
| `eyebrow` | `varchar(255)` | yes | NULL | — |
| `hero_heading` | `varchar(255)` | yes | NULL | — |
| `hero_description` | `text` | yes | NULL | — |
| `icon_key` | `varchar(80)` | yes | NULL | — |
| `template_key` | `varchar(80)` | no | — | — |
| `destination_type` | `varchar(40)` | no | `detail` | — |
| `destination_url` | `varchar(2048)` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `services_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `services_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `services_check_3` requires `(((destination_type = _utf8mb4\'detail\') and (destination_url is null)) or ((destination_type = _utf8mb4\'dedicated_page\') and (destination_url is not null)))`.
- `services_check_4` requires `(destination_type in (_utf8mb4\'detail\',_utf8mb4\'dedicated_page\'))`.
- `services_check_5` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### industries

Stores verticals and industry detail content.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `short_description` | `text` | yes | NULL | — |
| `introduction` | `text` | yes | NULL | — |
| `description` | `longtext` | yes | NULL | — |
| `eyebrow` | `varchar(255)` | yes | NULL | — |
| `hero_heading` | `varchar(255)` | yes | NULL | — |
| `hero_description` | `text` | yes | NULL | — |
| `icon_key` | `varchar(80)` | yes | NULL | — |
| `template_key` | `varchar(80)` | no | — | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `industries_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `industries_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `industries_check_6` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### industry_service

Curates service applicability and ordering within an industry.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `industry_id` | `bigint unsigned` | no | — | Primary |
| `service_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `is_highlighted` | `tinyint(1)` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `industry_service_fk_industry` links `industry_id` to `industries(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `industry_service_fk_service` links `service_id` to `services(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### related_services

Curates directional recommendations between services.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `service_id` | `bigint unsigned` | no | — | Primary |
| `related_service_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `related_services_fk_related_service` links `related_service_id` to `services(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.
- `related_services_fk_service` links `service_id` to `services(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.

- `related_services_check_7` requires `(service_id <> related_service_id)`.

### clients

Stores client identity and logo publication approval.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `short_description` | `text` | yes | NULL | — |
| `industry_id` | `bigint unsigned` | yes | NULL | Indexed |
| `website_url` | `varchar(2048)` | yes | NULL | — |
| `location` | `varchar(255)` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `logo_publication_approved_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `status` | `varchar(40)` | no | `active` | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `clients_fk_industry` links `industry_id` to `industries(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `clients_check_8` requires `(status in (_utf8mb4\'active\',_utf8mb4\'inactive\',_utf8mb4\'archived\'))`.

### partners

Stores distinct business partners and logo publication approval.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `partner_type` | `varchar(80)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `website_url` | `varchar(2048)` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `logo_publication_approved_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `status` | `varchar(40)` | no | `active` | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `partners_check_9` requires `(status in (_utf8mb4\'active\',_utf8mb4\'inactive\',_utf8mb4\'archived\'))`.

## Portfolio and film

### portfolio_categories

Defines configurable portfolio categories.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `description` | `text` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `is_active` | `tinyint(1)` | no | `1` | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

### portfolio_projects

Stores projects, client references, classification and publication state.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `title` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `client_id` | `bigint unsigned` | yes | NULL | Indexed |
| `display_client_name` | `varchar(255)` | yes | NULL | — |
| `short_description` | `text` | yes | NULL | — |
| `overview` | `longtext` | yes | NULL | — |
| `project_type` | `varchar(80)` | no | — | — |
| `location` | `varchar(255)` | yes | NULL | — |
| `project_date` | `date` | yes | NULL | — |
| `started_at` | `date` | yes | NULL | — |
| `completed_at` | `date` | yes | NULL | — |
| `external_project_url` | `varchar(2048)` | yes | NULL | — |
| `confidentiality_level` | `varchar(40)` | no | `private` | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `is_demo` | `tinyint(1)` | no | `0` | — |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `portfolio_projects_fk_client` links `client_id` to `clients(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `portfolio_projects_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `portfolio_projects_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `portfolio_projects_check_1` requires `((completed_at is null) or (started_at is null) or (completed_at >= started_at))`.
- `portfolio_projects_check_2` requires `(confidentiality_level in (_utf8mb4\'public\',_utf8mb4\'private\',_utf8mb4\'confidential\'))`.
- `portfolio_projects_check_3` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### portfolio_category_project

Categorizes projects and preserves placement order.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `portfolio_category_id` | `bigint unsigned` | no | — | Primary |
| `portfolio_project_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `portfolio_category_project_fk_portfolio_category` links `portfolio_category_id` to `portfolio_categories(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `portfolio_category_project_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### portfolio_project_service

Connects projects to services they demonstrate.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `portfolio_project_id` | `bigint unsigned` | no | — | Primary |
| `service_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `portfolio_project_service_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `portfolio_project_service_fk_service` links `service_id` to `services(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### industry_portfolio_project

Connects projects to their markets.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `industry_id` | `bigint unsigned` | no | — | Primary |
| `portfolio_project_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `industry_portfolio_project_fk_industry` links `industry_id` to `industries(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `industry_portfolio_project_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### case_studies

Stores at most one editorial case study per portfolio project.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `portfolio_project_id` | `bigint unsigned` | no | — | Unique |
| `challenge` | `longtext` | yes | NULL | — |
| `objectives` | `longtext` | yes | NULL | — |
| `strategy` | `longtext` | yes | NULL | — |
| `execution` | `longtext` | yes | NULL | — |
| `outcomes` | `longtext` | yes | NULL | — |
| `conclusion` | `longtext` | yes | NULL | — |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `case_studies_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

- `case_studies_check_4` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### project_metrics

Stores quantitative or display metrics and their verification state.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `portfolio_project_id` | `bigint unsigned` | no | — | Indexed |
| `label` | `varchar(255)` | no | — | — |
| `numeric_value` | `decimal(18,4)` | yes | NULL | — |
| `display_value` | `varchar(255)` | yes | NULL | — |
| `unit` | `varchar(40)` | yes | NULL | — |
| `measurement_period` | `varchar(255)` | yes | NULL | — |
| `source_description` | `text` | yes | NULL | — |
| `verification_status` | `varchar(40)` | no | `pending` | — |
| `verified_at` | `timestamp` | yes | NULL | — |
| `verified_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `project_metrics_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `project_metrics_fk_verified_by_admin` links `verified_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `project_metrics_check_5` requires `(verification_status in (_utf8mb4\'pending\',_utf8mb4\'verified\',_utf8mb4\'rejected\'))`.

### film_campaigns

Tracks campaign identity, public content and independent operational state.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `title` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `film_title` | `varchar(255)` | no | — | — |
| `production_house` | `varchar(255)` | yes | NULL | — |
| `client_id` | `bigint unsigned` | yes | NULL | Indexed |
| `portfolio_project_id` | `bigint unsigned` | yes | NULL | Indexed |
| `language` | `varchar(80)` | yes | NULL | — |
| `genre` | `varchar(80)` | yes | NULL | — |
| `release_date` | `date` | yes | NULL | — |
| `campaign_start_date` | `date` | yes | NULL | — |
| `campaign_end_date` | `date` | yes | NULL | — |
| `campaign_overview` | `longtext` | yes | NULL | — |
| `campaign_objectives` | `text` | yes | NULL | — |
| `distribution_notes` | `text` | yes | NULL | — |
| `campaign_status` | `varchar(40)` | no | `planned` | Indexed |
| `publication_status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `is_demo` | `tinyint(1)` | no | `0` | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `film_campaigns_fk_client` links `client_id` to `clients(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `film_campaigns_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `film_campaigns_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `film_campaigns_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `film_campaigns_check_6` requires `((campaign_end_date is null) or (campaign_start_date is null) or (campaign_end_date >= campaign_start_date))`.
- `film_campaigns_check_7` requires `(campaign_status in (_utf8mb4\'planned\',_utf8mb4\'in_progress\',_utf8mb4\'completed\',_utf8mb4\'cancelled\',_utf8mb4\'archived\'))`.
- `film_campaigns_check_8` requires `(publication_status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### film_campaign_stages

Defines planned campaign stages and dates.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `film_campaign_id` | `bigint unsigned` | no | — | Indexed |
| `stage_type` | `varchar(40)` | no | — | — |
| `title` | `varchar(255)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `start_date` | `date` | yes | NULL | — |
| `end_date` | `date` | yes | NULL | — |
| `status` | `varchar(40)` | no | `planned` | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `film_campaign_stages_fk_film_campaign` links `film_campaign_id` to `film_campaigns(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

- `film_campaign_stages_check_10` requires `(stage_type in (_utf8mb4\'pre_release\',_utf8mb4\'theatrical_release\',_utf8mb4\'post_release\'))`.
- `film_campaign_stages_check_11` requires `(status in (_utf8mb4\'planned\',_utf8mb4\'in_progress\',_utf8mb4\'completed\',_utf8mb4\'cancelled\'))`.
- `film_campaign_stages_check_9` requires `((end_date is null) or (start_date is null) or (end_date >= start_date))`.

### film_campaign_activities

Tracks promotion activities and optional same-campaign stages.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `film_campaign_id` | `bigint unsigned` | no | — | Indexed |
| `film_campaign_stage_id` | `bigint unsigned` | yes | NULL | Indexed |
| `activity_type` | `varchar(40)` | no | — | — |
| `title` | `varchar(255)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `scheduled_at` | `timestamp` | yes | NULL | — |
| `completed_at` | `timestamp` | yes | NULL | — |
| `status` | `varchar(40)` | no | `planned` | — |
| `external_url` | `varchar(2048)` | yes | NULL | — |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `film_campaign_activities_fk_film_campaign` links `film_campaign_id` to `film_campaigns(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `film_campaign_activities_owner_fk` links `film_campaign_id, film_campaign_stage_id` to `film_campaign_stages(film_campaign_id, id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `film_campaign_activities_check_12` requires `(activity_type in (_utf8mb4\'first_look_launch\',_utf8mb4\'poster_launch\',_utf8mb4\'teaser_promotion\',_utf8mb4\'trailer_promotion\',_utf8mb4\'social_media_campaign\',_utf8mb4\'influencer_collaboration\',_utf8mb4\'celebrity_collaboration\',_utf8mb4\'press_meet\',_utf8mb4\'media_interview\',_utf8mb4\'premiere_event\',_utf8mb4\'theatrical_promotion\',_utf8mb4\'audience_reaction_campaign\',_utf8mb4\'post_release_promotion\'))`.
- `film_campaign_activities_check_13` requires `(status in (_utf8mb4\'planned\',_utf8mb4\'in_progress\',_utf8mb4\'completed\',_utf8mb4\'cancelled\'))`.

### film_campaign_service

Connects film campaigns to related services.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `film_campaign_id` | `bigint unsigned` | no | — | Primary |
| `service_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `film_campaign_service_fk_film_campaign` links `film_campaign_id` to `film_campaigns(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `film_campaign_service_fk_service` links `service_id` to `services(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### film_campaign_metrics

Records campaign metrics and verification evidence.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `film_campaign_id` | `bigint unsigned` | no | — | Indexed |
| `label` | `varchar(255)` | no | — | — |
| `numeric_value` | `decimal(18,4)` | yes | NULL | — |
| `display_value` | `varchar(255)` | yes | NULL | — |
| `unit` | `varchar(40)` | yes | NULL | — |
| `measurement_period` | `varchar(255)` | yes | NULL | — |
| `source_description` | `text` | yes | NULL | — |
| `verification_status` | `varchar(40)` | no | `pending` | — |
| `verified_at` | `timestamp` | yes | NULL | — |
| `verified_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `film_campaign_metrics_fk_film_campaign` links `film_campaign_id` to `film_campaigns(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `film_campaign_metrics_fk_verified_by_admin` links `verified_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `film_campaign_metrics_check_14` requires `(verification_status in (_utf8mb4\'pending\',_utf8mb4\'verified\',_utf8mb4\'rejected\'))`.

## CMS

### page_sections

Stores typed sections shared by pages, services, industries and case studies.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `page_id` | `bigint unsigned` | yes | NULL | Indexed |
| `service_id` | `bigint unsigned` | yes | NULL | Indexed |
| `industry_id` | `bigint unsigned` | yes | NULL | Indexed |
| `case_study_id` | `bigint unsigned` | yes | NULL | Indexed |
| `section_key` | `varchar(120)` | no | — | — |
| `section_type` | `varchar(40)` | no | — | — |
| `internal_label` | `varchar(255)` | no | — | — |
| `eyebrow` | `varchar(255)` | yes | NULL | — |
| `heading` | `varchar(255)` | yes | NULL | — |
| `subheading` | `varchar(255)` | yes | NULL | — |
| `description` | `text` | yes | NULL | — |
| `body` | `longtext` | yes | NULL | — |
| `layout_variant` | `varchar(80)` | yes | NULL | — |
| `theme_variant` | `varchar(40)` | no | `default` | — |
| `content` | `json` | yes | NULL | — |
| `configuration` | `json` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `is_enabled` | `tinyint(1)` | no | `1` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `page_sections_fk_case_study` links `case_study_id` to `case_studies(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.
- `page_sections_fk_industry` links `industry_id` to `industries(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.
- `page_sections_fk_page` links `page_id` to `pages(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.
- `page_sections_fk_service` links `service_id` to `services(id)`, ON DELETE NO ACTION and ON UPDATE NO ACTION.

- `page_sections_check_1` requires `(((((case when (page_id is null) then 0 else 1 end) + (case when (service_id is null) then 0 else 1 end)) + (case when (industry_id is null) then 0 else 1 end)) + (case when (case_study_id is null) then 0 else 1 end)) = 1)`.
- `page_sections_check_2` requires `(section_type in (_utf8mb4\'hero\',_utf8mb4\'introduction\',_utf8mb4\'business_verticals\',_utf8mb4\'services_grid\',_utf8mb4\'industries_grid\',_utf8mb4\'portfolio_showcase\',_utf8mb4\'featured_projects\',_utf8mb4\'statistics\',_utf8mb4\'why_choose_us\',_utf8mb4\'mission_vision\',_utf8mb4\'core_values\',_utf8mb4\'working_process\',_utf8mb4\'film_promotion_lifecycle\',_utf8mb4\'testimonials\',_utf8mb4\'client_logos\',_utf8mb4\'faqs\',_utf8mb4\'image_text\',_utf8mb4\'video\',_utf8mb4\'gallery\',_utf8mb4\'cta\',_utf8mb4\'contact_information\',_utf8mb4\'enquiry_form\',_utf8mb4\'custom_structured\',_utf8mb4\'overview\',_utf8mb4\'capabilities\',_utf8mb4\'offerings\',_utf8mb4\'benefits\',_utf8mb4\'deliverables\',_utf8mb4\'market_challenges\',_utf8mb4\'marketing_opportunities\',_utf8mb4\'portfolio_highlights\',_utf8mb4\'campaign_background\',_utf8mb4\'research\',_utf8mb4\'creative_direction\',_utf8mb4\'execution_timeline\',_utf8mb4\'results\',_utf8mb4\'client_feedback\'))`.
- `page_sections_check_3` requires `(theme_variant in (_utf8mb4\'default\',_utf8mb4\'light\',_utf8mb4\'dark\'))`.

### page_section_items

Stores ordered repeatable items and layout data inside a section.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `page_section_id` | `bigint unsigned` | no | — | Indexed |
| `item_type` | `varchar(40)` | no | — | — |
| `title` | `varchar(255)` | yes | NULL | — |
| `subtitle` | `varchar(255)` | yes | NULL | — |
| `description` | `text` | yes | NULL | — |
| `body` | `longtext` | yes | NULL | — |
| `icon_key` | `varchar(80)` | yes | NULL | — |
| `link_label` | `varchar(255)` | yes | NULL | — |
| `link_url` | `varchar(2048)` | yes | NULL | — |
| `content` | `json` | yes | NULL | — |
| `configuration` | `json` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `is_enabled` | `tinyint(1)` | no | `1` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `page_section_items_fk_page_section` links `page_section_id` to `page_sections(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

- `page_section_items_check_4` requires `(item_type in (_utf8mb4\'text\',_utf8mb4\'slide\',_utf8mb4\'feature\',_utf8mb4\'statistic\',_utf8mb4\'step\',_utf8mb4\'value\',_utf8mb4\'mission\',_utf8mb4\'vision\',_utf8mb4\'cta\',_utf8mb4\'link\',_utf8mb4\'media\'))`.

### reusable_blocks

Stores reusable typed content with independent publication state.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `block_key` | `varchar(255)` | no | — | Unique |
| `block_type` | `varchar(40)` | no | — | — |
| `heading` | `varchar(255)` | yes | NULL | — |
| `body` | `longtext` | yes | NULL | — |
| `content` | `json` | yes | NULL | — |
| `configuration` | `json` | yes | NULL | — |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `reusable_blocks_check_5` requires `(block_type in (_utf8mb4\'hero\',_utf8mb4\'introduction\',_utf8mb4\'business_verticals\',_utf8mb4\'services_grid\',_utf8mb4\'industries_grid\',_utf8mb4\'portfolio_showcase\',_utf8mb4\'featured_projects\',_utf8mb4\'statistics\',_utf8mb4\'why_choose_us\',_utf8mb4\'mission_vision\',_utf8mb4\'core_values\',_utf8mb4\'working_process\',_utf8mb4\'film_promotion_lifecycle\',_utf8mb4\'testimonials\',_utf8mb4\'client_logos\',_utf8mb4\'faqs\',_utf8mb4\'image_text\',_utf8mb4\'video\',_utf8mb4\'gallery\',_utf8mb4\'cta\',_utf8mb4\'contact_information\',_utf8mb4\'enquiry_form\',_utf8mb4\'custom_structured\',_utf8mb4\'overview\',_utf8mb4\'capabilities\',_utf8mb4\'offerings\',_utf8mb4\'benefits\',_utf8mb4\'deliverables\',_utf8mb4\'market_challenges\',_utf8mb4\'marketing_opportunities\',_utf8mb4\'portfolio_highlights\',_utf8mb4\'campaign_background\',_utf8mb4\'research\',_utf8mb4\'creative_direction\',_utf8mb4\'execution_timeline\',_utf8mb4\'results\',_utf8mb4\'client_feedback\'))`.
- `reusable_blocks_check_6` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### page_section_reusable_blocks

Orders reusable block placements within sections.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `page_section_id` | `bigint unsigned` | no | — | Primary |
| `reusable_block_id` | `bigint unsigned` | no | — | Primary |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `page_section_reusable_blocks_fk_page_section` links `page_section_id` to `page_sections(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `page_section_reusable_blocks_fk_reusable_block` links `reusable_block_id` to `reusable_blocks(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

### content_revisions

Stores immutable versioned content snapshots.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `revisionable_type` | `varchar(40)` | no | — | Indexed |
| `revisionable_id` | `bigint unsigned` | no | — | — |
| `version_number` | `int unsigned` | no | — | — |
| `snapshot` | `json` | no | — | — |
| `change_summary` | `text` | yes | NULL | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | no | — | — |

- `content_revisions_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `content_revisions_check_7` requires `(version_number > 0)`.

### testimonials

Stores feedback and publication approval evidence.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `client_id` | `bigint unsigned` | yes | NULL | Indexed |
| `portfolio_project_id` | `bigint unsigned` | yes | NULL | Indexed |
| `author_name` | `varchar(255)` | no | — | — |
| `author_designation` | `varchar(255)` | yes | NULL | — |
| `organization_name` | `varchar(255)` | yes | NULL | — |
| `testimonial` | `longtext` | no | — | — |
| `rating` | `tinyint unsigned` | yes | NULL | — |
| `source_url` | `varchar(2048)` | yes | NULL | — |
| `approval_status` | `varchar(40)` | no | `pending` | — |
| `publication_permission_at` | `timestamp` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `testimonials_fk_client` links `client_id` to `clients(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `testimonials_fk_portfolio_project` links `portfolio_project_id` to `portfolio_projects(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `testimonials_check_10` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.
- `testimonials_check_8` requires `((rating is null) or (rating between 1 and 5))`.
- `testimonials_check_9` requires `(approval_status in (_utf8mb4\'pending\',_utf8mb4\'approved\',_utf8mb4\'rejected\'))`.

### testimonial_assignments

Places existing testimonials on approved content.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `testimonial_id` | `bigint unsigned` | no | — | Indexed |
| `assignable_type` | `varchar(40)` | no | — | Indexed |
| `assignable_id` | `bigint unsigned` | no | — | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `testimonial_assignments_fk_testimonial` links `testimonial_id` to `testimonials(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

### faq_categories

Organizes reusable questions.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `slug` | `varchar(255)` | no | — | Unique |
| `description` | `text` | yes | NULL | — |
| `is_active` | `tinyint(1)` | no | `1` | Indexed |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

### faqs

Stores editable questions and answers.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `faq_category_id` | `bigint unsigned` | yes | NULL | Indexed |
| `question` | `varchar(255)` | no | — | — |
| `answer` | `longtext` | no | — | — |
| `status` | `varchar(40)` | no | `draft` | Indexed |
| `published_at` | `timestamp` | yes | NULL | — |
| `is_featured` | `tinyint(1)` | no | `0` | Indexed |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `faqs_fk_faq_category` links `faq_category_id` to `faq_categories(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `faqs_check_11` requires `(status in (_utf8mb4\'draft\',_utf8mb4\'in_review\',_utf8mb4\'published\',_utf8mb4\'archived\'))`.

### faq_assignments

Places existing FAQs on approved content.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `faq_id` | `bigint unsigned` | no | — | Indexed |
| `assignable_type` | `varchar(40)` | no | — | Indexed |
| `assignable_id` | `bigint unsigned` | no | — | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `faq_assignments_fk_faq` links `faq_id` to `faqs(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

## Media

### media_assets

Registers editorial assets, source metadata, visibility and lifecycle.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `asset_key` | `varchar(255)` | no | — | Unique |
| `title` | `varchar(255)` | no | — | — |
| `original_filename` | `varchar(255)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `alt_text` | `text` | yes | NULL | — |
| `caption` | `text` | yes | NULL | — |
| `credit` | `varchar(255)` | yes | NULL | — |
| `copyright_information` | `text` | yes | NULL | — |
| `source_type` | `varchar(40)` | no | `other` | — |
| `asset_category` | `varchar(80)` | no | — | Indexed |
| `asset_status` | `varchar(40)` | no | `pending_import` | Indexed |
| `mime_type` | `varchar(120)` | yes | NULL | — |
| `width` | `int unsigned` | yes | NULL | — |
| `height` | `int unsigned` | yes | NULL | — |
| `file_size` | `bigint unsigned` | yes | NULL | — |
| `checksum` | `varchar(64)` | yes | NULL | — |
| `focal_point_x` | `decimal(5,4)` | yes | NULL | — |
| `focal_point_y` | `decimal(5,4)` | yes | NULL | — |
| `visibility` | `varchar(40)` | no | `private` | — |
| `uploaded_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `media_assets_fk_uploaded_by_admin` links `uploaded_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `media_assets_check_1` requires `(((focal_point_x is null) or (focal_point_x between 0 and 1)) and ((focal_point_y is null) or (focal_point_y between 0 and 1)))`.
- `media_assets_check_2` requires `(source_type in (_utf8mb4\'generated\',_utf8mb4\'client_supplied\',_utf8mb4\'licensed_stock\',_utf8mb4\'original_production\',_utf8mb4\'other\'))`.
- `media_assets_check_3` requires `(asset_status in (_utf8mb4\'pending_import\',_utf8mb4\'active\',_utf8mb4\'archived\'))`.
- `media_assets_check_4` requires `(visibility in (_utf8mb4\'public\',_utf8mb4\'private\'))`.

### media_assignments

Places shared assets in ordered collections across content models.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `media_asset_id` | `bigint unsigned` | no | — | Indexed |
| `assignable_type` | `varchar(40)` | no | — | Indexed |
| `assignable_id` | `bigint unsigned` | no | — | — |
| `collection_key` | `varchar(40)` | no | — | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `alt_text_override` | `text` | yes | NULL | — |
| `caption_override` | `text` | yes | NULL | — |
| `configuration` | `json` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `singleton_collection` | `varchar(40)` | yes | NULL | `(case when (collection_key in (_utf8mb4\'hero\',_utf8mb4\'mobile_hero\',_utf8mb4\'card\',_utf8mb4\'featured\',_utf8mb4\'logo\',_utf8mb4\'poster\',_utf8mb4\'thumbnail\',_utf8mb4\'avatar\',_utf8mb4\'video\')) then collection_key else NULL end)` |

- `media_assignments_fk_media_asset` links `media_asset_id` to `media_assets(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `media_assignments_check_5` requires `(collection_key in (_utf8mb4\'hero\',_utf8mb4\'mobile_hero\',_utf8mb4\'card\',_utf8mb4\'featured\',_utf8mb4\'logo\',_utf8mb4\'video\',_utf8mb4\'poster\',_utf8mb4\'thumbnail\',_utf8mb4\'avatar\',_utf8mb4\'gallery\',_utf8mb4\'document\',_utf8mb4\'artwork\',_utf8mb4\'press\'))`.

### media

Stores package-owned managed file metadata and conversion information.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `model_type` | `varchar(255)` | no | — | Indexed |
| `model_id` | `bigint unsigned` | no | — | — |
| `uuid` | `char(36)` | yes | NULL | Unique |
| `collection_name` | `varchar(255)` | no | — | — |
| `name` | `varchar(255)` | no | — | — |
| `file_name` | `varchar(255)` | no | — | — |
| `mime_type` | `varchar(255)` | yes | NULL | — |
| `disk` | `varchar(255)` | no | — | — |
| `conversions_disk` | `varchar(255)` | yes | NULL | — |
| `size` | `bigint unsigned` | no | — | — |
| `manipulations` | `json` | no | — | — |
| `custom_properties` | `json` | no | — | — |
| `generated_conversions` | `json` | no | — | — |
| `responsive_images` | `json` | no | — | — |
| `order_column` | `int unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

## Enquiries

### enquiries

Stores lead identity, primary interest, consent and assignment.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_reference` | `varchar(64)` | no | — | Unique |
| `enquiry_type` | `varchar(40)` | no | `general` | — |
| `full_name` | `varchar(255)` | no | — | — |
| `email` | `varchar(255)` | no | — | — |
| `phone` | `varchar(40)` | yes | NULL | — |
| `company_name` | `varchar(255)` | yes | NULL | — |
| `designation` | `varchar(255)` | yes | NULL | — |
| `website_url` | `varchar(2048)` | yes | NULL | — |
| `service_id` | `bigint unsigned` | yes | NULL | Indexed |
| `industry_id` | `bigint unsigned` | yes | NULL | Indexed |
| `subject` | `varchar(255)` | yes | NULL | — |
| `message` | `longtext` | no | — | — |
| `budget_min` | `decimal(14,2)` | yes | NULL | — |
| `budget_max` | `decimal(14,2)` | yes | NULL | — |
| `currency` | `varchar(3)` | no | `INR` | — |
| `preferred_contact_method` | `varchar(40)` | yes | NULL | — |
| `expected_start_date` | `date` | yes | NULL | — |
| `project_timeline` | `varchar(255)` | yes | NULL | — |
| `status` | `varchar(40)` | no | `new` | Indexed |
| `priority` | `varchar(40)` | no | `normal` | — |
| `assigned_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `source_page` | `varchar(2048)` | yes | NULL | — |
| `source_channel` | `varchar(80)` | yes | NULL | — |
| `utm_source` | `varchar(255)` | yes | NULL | — |
| `utm_medium` | `varchar(255)` | yes | NULL | — |
| `utm_campaign` | `varchar(255)` | yes | NULL | — |
| `utm_term` | `varchar(255)` | yes | NULL | — |
| `utm_content` | `varchar(255)` | yes | NULL | — |
| `privacy_consent_at` | `timestamp` | yes | NULL | — |
| `consent_version` | `varchar(60)` | yes | NULL | — |
| `contacted_at` | `timestamp` | yes | NULL | — |
| `qualified_at` | `timestamp` | yes | NULL | — |
| `closed_at` | `timestamp` | yes | NULL | — |
| `last_activity_at` | `timestamp` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |
| `deleted_at` | `timestamp` | yes | NULL | — |

- `enquiries_fk_assigned_admin` links `assigned_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiries_fk_industry` links `industry_id` to `industries(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiries_fk_service` links `service_id` to `services(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `enquiries_check_1` requires `(((budget_min is null) or (budget_min >= 0)) and ((budget_max is null) or (budget_max >= 0)) and ((budget_min is null) or (budget_max is null) or (budget_min <= budget_max)))`.
- `enquiries_check_2` requires `(enquiry_type in (_utf8mb4\'general\',_utf8mb4\'service\',_utf8mb4\'film_promotion\',_utf8mb4\'business_partnership\',_utf8mb4\'other\'))`.
- `enquiries_check_3` requires `(preferred_contact_method in (_utf8mb4\'email\',_utf8mb4\'phone\',_utf8mb4\'whatsapp\',_utf8mb4\'other\'))`.
- `enquiries_check_4` requires `(status in (_utf8mb4\'new\',_utf8mb4\'contacted\',_utf8mb4\'qualified\',_utf8mb4\'proposal_sent\',_utf8mb4\'negotiation\',_utf8mb4\'won\',_utf8mb4\'lost\',_utf8mb4\'spam\',_utf8mb4\'archived\'))`.
- `enquiries_check_5` requires `(priority in (_utf8mb4\'low\',_utf8mb4\'normal\',_utf8mb4\'high\',_utf8mb4\'urgent\'))`.

### film_enquiry_details

Stores optional planning details for film promotion enquiries.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Unique |
| `film_title` | `varchar(255)` | yes | NULL | — |
| `production_house` | `varchar(255)` | yes | NULL | — |
| `language` | `varchar(80)` | yes | NULL | — |
| `genre` | `varchar(80)` | yes | NULL | — |
| `release_date` | `date` | yes | NULL | — |
| `current_campaign_stage` | `varchar(40)` | yes | NULL | — |
| `promotional_requirements` | `longtext` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `film_enquiry_details_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.

- `film_enquiry_details_check_6` requires `(current_campaign_stage in (_utf8mb4\'pre_release\',_utf8mb4\'theatrical_release\',_utf8mb4\'post_release\'))`.

**Phase 09O Migration Addendum (`2026_12_16_000001_add_phase09o_enquiry_support`):**
- `enquiries`: `email` altered to nullable; added `city` (`varchar(120)`), `project_name` (`varchar(255)`), `collaboration_type` (`varchar(120)`), `budget_range_key` (`varchar(80)`), `project_objectives` (`text`), `portfolio_project_id` (`bigint unsigned`, FK `SET NULL`), `film_campaign_id` (`bigint unsigned`, FK `SET NULL`), `initial_context` (`json`), `privacy_evidence` (`json`), `idempotency_key_hash` (`char(64)`, unique), and `idempotency_payload_hash` (`char(64)`).
- `film_enquiry_details`: added `film_status` (`varchar(80)`), `release_type` (`varchar(80)`), `promotional_start_date` (`date`), `target_audience` (`varchar(255)`), `selected_stages` (`json`), and `selected_requirements` (`json`).

### enquiry_service

Stores Phase 09O multi-service selections on an enquiry (`enquiry_id` FK CASCADE, `service_id` FK RESTRICT, unique pair `(enquiry_id, service_id)`, timestamps).

### enquiry_notifications

Stores durable outbound customer acknowledgement and administrator alert email delivery records (`id`, `enquiry_id` FK RESTRICT, `recipient_type` CHECK `('customer_acknowledgement','admin_alert')`, `recipient_email`, `recipient_name`, `mailable_class`, `status` CHECK `('pending','sent','failed','skipped')`, `attempts`, `queued_at`, `sent_at`, `failed_at`, `last_error`, `context`, `timestamps`).

### enquiry_notes

Stores private lead notes and their staff authors.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Indexed |
| `admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `note` | `longtext` | no | — | — |
| `note_type` | `varchar(40)` | no | `internal` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `enquiry_notes_fk_admin` links `admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_notes_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `enquiry_notes_check_7` requires `(note_type in (_utf8mb4\'internal\',_utf8mb4\'sales\',_utf8mb4\'follow_up\'))`.

### enquiry_status_histories

Records lead state changes.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Indexed |
| `previous_status` | `varchar(40)` | yes | NULL | — |
| `new_status` | `varchar(40)` | no | — | — |
| `changed_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `remarks` | `text` | yes | NULL | — |
| `created_at` | `timestamp` | no | — | — |

- `enquiry_status_histories_fk_changed_by_admin` links `changed_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_status_histories_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `enquiry_status_histories_check_8` requires `(previous_status in (_utf8mb4\'new\',_utf8mb4\'contacted\',_utf8mb4\'qualified\',_utf8mb4\'proposal_sent\',_utf8mb4\'negotiation\',_utf8mb4\'won\',_utf8mb4\'lost\',_utf8mb4\'spam\',_utf8mb4\'archived\'))`.
- `enquiry_status_histories_check_9` requires `(new_status in (_utf8mb4\'new\',_utf8mb4\'contacted\',_utf8mb4\'qualified\',_utf8mb4\'proposal_sent\',_utf8mb4\'negotiation\',_utf8mb4\'won\',_utf8mb4\'lost\',_utf8mb4\'spam\',_utf8mb4\'archived\'))`.

### enquiry_assignment_histories

Records changes to the administrator responsible for a lead.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Indexed |
| `previous_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `assigned_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `assigned_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `reason` | `text` | yes | NULL | — |
| `created_at` | `timestamp` | no | — | — |

- `enquiry_assignment_histories_fk_assigned_admin` links `assigned_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_assignment_histories_fk_assigned_by_admin` links `assigned_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_assignment_histories_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.
- `enquiry_assignment_histories_fk_previous_admin` links `previous_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

### enquiry_follow_ups

Tracks work reminders, due dates and completion.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Indexed |
| `assigned_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `title` | `varchar(255)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `due_at` | `timestamp` | no | — | — |
| `completed_at` | `timestamp` | yes | NULL | — |
| `status` | `varchar(40)` | no | `pending` | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `enquiry_follow_ups_fk_assigned_admin` links `assigned_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_follow_ups_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_follow_ups_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `enquiry_follow_ups_check_10` requires `(((status = _utf8mb4\'completed\') and (completed_at is not null)) or ((status <> _utf8mb4\'completed\') and (completed_at is null)))`.
- `enquiry_follow_ups_check_11` requires `(status in (_utf8mb4\'pending\',_utf8mb4\'completed\',_utf8mb4\'cancelled\'))`.

### enquiry_communications

Records authorized contact summaries.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `enquiry_id` | `bigint unsigned` | no | — | Indexed |
| `admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `channel` | `varchar(40)` | no | — | — |
| `direction` | `varchar(40)` | no | — | — |
| `summary` | `text` | no | — | — |
| `occurred_at` | `timestamp` | no | — | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `enquiry_communications_fk_admin` links `admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `enquiry_communications_fk_enquiry` links `enquiry_id` to `enquiries(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `enquiry_communications_check_12` requires `(channel in (_utf8mb4\'email\',_utf8mb4\'phone\',_utf8mb4\'whatsapp\',_utf8mb4\'other\'))`.
- `enquiry_communications_check_13` requires `(direction in (_utf8mb4\'inbound\',_utf8mb4\'outbound\'))`.

## Navigation, SEO and settings

### menus

Defines configurable navigation locations.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `name` | `varchar(255)` | no | — | — |
| `menu_key` | `varchar(80)` | no | — | Unique |
| `location` | `varchar(40)` | no | — | Unique |
| `is_active` | `tinyint(1)` | no | `1` | — |
| `draft_items` | `json` | yes | NULL | — |
| `has_unpublished_changes` | `tinyint(1)` | no | `0` | — |
| `published_at` | `timestamp` | yes | NULL | — |
| `published_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `menus_check_1` requires `(location in (_utf8mb4\'primary_header\',_utf8mb4\'footer_services\',_utf8mb4\'footer_company\',_utf8mb4\'footer_legal\'))`.

### menu_items

Stores ordered hierarchical links and typed targets.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `menu_id` | `bigint unsigned` | no | — | Indexed |
| `parent_id` | `bigint unsigned` | yes | NULL | — |
| `label` | `varchar(255)` | no | — | — |
| `link_type` | `varchar(40)` | no | — | — |
| `linkable_type` | `varchar(40)` | yes | NULL | Indexed |
| `linkable_id` | `bigint unsigned` | yes | NULL | — |
| `url` | `varchar(2048)` | yes | NULL | — |
| `icon_key` | `varchar(80)` | yes | NULL | — |
| `css_variant` | `varchar(80)` | yes | NULL | — |
| `target` | `varchar(40)` | no | `_self` | — |
| `rel` | `varchar(120)` | yes | NULL | — |
| `sort_order` | `int unsigned` | no | `0` | — |
| `is_enabled` | `tinyint(1)` | no | `1` | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `menu_items_fk_menu` links `menu_id` to `menus(id)`, ON DELETE CASCADE and ON UPDATE NO ACTION.
- `menu_items_owner_fk` links `menu_id, parent_id` to `menu_items(menu_id, id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `menu_items_check_2` requires `(((linkable_type is null) and (linkable_id is null)) or ((linkable_type is not null) and (linkable_id is not null)))`.
- `menu_items_check_3` requires `(link_type in (_utf8mb4\'internal_page\',_utf8mb4\'service\',_utf8mb4\'industry\',_utf8mb4\'portfolio_project\',_utf8mb4\'internal_url\',_utf8mb4\'external_url\'))`.
- `menu_items_check_4` requires `(target in (_utf8mb4\'_self\',_utf8mb4\'_blank\'))`.

### seo_metadata

Stores one set of search/social overrides per supported published entity.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `seoable_type` | `varchar(40)` | no | — | Indexed |
| `seoable_id` | `bigint unsigned` | no | — | — |
| `meta_title` | `varchar(255)` | yes | NULL | — |
| `meta_description` | `text` | yes | NULL | — |
| `canonical_url` | `varchar(2048)` | yes | NULL | — |
| `og_title` | `varchar(255)` | yes | NULL | — |
| `og_description` | `text` | yes | NULL | — |
| `og_image_media_asset_id` | `bigint unsigned` | yes | NULL | Indexed |
| `twitter_title` | `varchar(255)` | yes | NULL | — |
| `twitter_description` | `text` | yes | NULL | — |
| `twitter_card_type` | `varchar(40)` | yes | NULL | — |
| `twitter_image_media_asset_id` | `bigint unsigned` | yes | NULL | Indexed |
| `robots_index` | `tinyint(1)` | no | `0` | — |
| `robots_follow` | `tinyint(1)` | no | `0` | — |
| `robots_mode` | `varchar(20)` | no | `inherit` | Check (`inherit`,`index`,`noindex`) |
| `include_in_sitemap` | `tinyint(1)` | no | `0` | — |
| `structured_data` | `json` | yes | NULL | — |
| `sitemap_priority` | `decimal(5,4)` | yes | NULL | — |
| `sitemap_change_frequency` | `varchar(40)` | yes | NULL | — |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `seo_metadata_fk_og_image_media_asset` links `og_image_media_asset_id` to `media_assets(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `seo_metadata_fk_twitter_image_media_asset` links `twitter_image_media_asset_id` to `media_assets(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `seo_metadata_check_5` requires `((sitemap_priority is null) or (sitemap_priority between 0 and 1))`.
- `seo_metadata_check_6` requires `(sitemap_change_frequency in (_utf8mb4\'always\',_utf8mb4\'hourly\',_utf8mb4\'daily\',_utf8mb4\'weekly\',_utf8mb4\'monthly\',_utf8mb4\'yearly\',_utf8mb4\'never\'))`.

### redirects

Records approved local paths, status codes and hit counts.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `source_path` | `varchar(255)` | no | — | Unique |
| `destination` | `varchar(2048)` | no | — | — |
| `status_code` | `smallint unsigned` | no | `301` | — |
| `description` | `varchar(500)` | yes | NULL | — |
| `is_active` | `tinyint(1)` | no | `1` | — |
| `hit_count` | `bigint unsigned` | no | `0` | — |
| `last_hit_at` | `timestamp` | yes | NULL | — |
| `created_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `redirects_fk_created_by_admin` links `created_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `redirects_check_7` requires `(status_code in (301,302))`.
- `redirects_check_8` requires `(source_path <> destination)`.

### settings

Stores type-checked global settings and optional media references.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `group` | `varchar(40)` | no | — | Indexed |
| `key` | `varchar(120)` | no | — | — |
| `value` | `json` | yes | NULL | — |
| `value_type` | `varchar(40)` | no | — | — |
| `media_asset_id` | `bigint unsigned` | yes | NULL | Indexed |
| `description` | `text` | yes | NULL | — |
| `is_public` | `tinyint(1)` | no | `0` | — |
| `is_editable` | `tinyint(1)` | no | `1` | — |
| `updated_by_admin_id` | `bigint unsigned` | yes | NULL | Indexed |
| `created_at` | `timestamp` | yes | NULL | — |
| `updated_at` | `timestamp` | yes | NULL | — |

- `settings_fk_updated_by_admin` links `updated_by_admin_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.
- `settings_media_asset_id_foreign` links `media_asset_id` to `media_assets(id)`, ON DELETE RESTRICT and ON UPDATE NO ACTION.

- `settings_check_10` requires `(value_type in (_utf8mb4\'string\',_utf8mb4\'integer\',_utf8mb4\'boolean\',_utf8mb4\'object\',_utf8mb4\'array\',_utf8mb4\'media_asset\'))`.
- `settings_check_9` requires `(group in (_utf8mb4\'company\',_utf8mb4\'branding\',_utf8mb4\'social_media\',_utf8mb4\'website\',_utf8mb4\'seo\',_utf8mb4\'enquiries\',_utf8mb4\'analytics\',_utf8mb4\'privacy\',_utf8mb4\'system\'))`.

### activity_logs

Stores append-only, redacted administrative activity.

| Column | MySQL type | Nullable | Default | Key or generated expression |
| --- | --- | --- | --- | --- |
| `id` | `bigint unsigned` | no | — | Primary auto_increment |
| `actor_type` | `varchar(40)` | yes | NULL | — |
| `actor_id` | `bigint unsigned` | yes | NULL | Indexed |
| `event` | `varchar(40)` | no | — | Indexed |
| `subject_type` | `varchar(40)` | yes | NULL | Indexed |
| `subject_id` | `bigint unsigned` | yes | NULL | — |
| `module` | `varchar(80)` | no | — | — |
| `description` | `text` | yes | NULL | — |
| `old_values` | `json` | yes | NULL | — |
| `new_values` | `json` | yes | NULL | — |
| `request_identifier` | `varchar(80)` | yes | NULL | Indexed |
| `created_at` | `timestamp` | no | — | Indexed |

- `activity_logs_fk_actor` links `actor_id` to `admins(id)`, ON DELETE SET NULL and ON UPDATE NO ACTION.

- `activity_logs_check_11` requires `(event in (_utf8mb4\'record_created\',_utf8mb4\'record_updated\',_utf8mb4\'record_deleted\',_utf8mb4\'record_restored\',_utf8mb4\'content_published\',_utf8mb4\'content_unpublished\',_utf8mb4\'administrator_created\',_utf8mb4\'role_assigned\',_utf8mb4\'permission_changed\',_utf8mb4\'enquiry_assigned\',_utf8mb4\'lead_status_changed\',_utf8mb4\'settings_updated\',_utf8mb4\'media_uploaded\',_utf8mb4\'media_removed\'))`.
