# Entity relationships

Solid edges are SQL foreign keys. Dotted edges in the subject diagram represent controlled alias-and-ID references, without a cross-table foreign key. The child side is optional unless an application action creates it. The column and delete action details are in [database schema](DATABASE_SCHEMA.md).

## Overview

```mermaid
erDiagram
    ADMINS ||--o{ ADMIN_ROLE : grants
    ADMINS ||--o{ ADMIN_SESSIONS : owns
    ROLES ||--o{ ADMIN_ROLE : assigned
    PAGES o|--o{ PAGE_SECTIONS : owns
    SERVICES o|--o{ PAGE_SECTIONS : owns
    INDUSTRIES ||--o{ INDUSTRY_SERVICE : organizes
    SERVICES ||--o{ INDUSTRY_SERVICE : applies
    PORTFOLIO_PROJECTS ||--o| CASE_STUDIES : extends
    FILM_CAMPAIGNS ||--o{ FILM_CAMPAIGN_STAGES : plans
    MEDIA_ASSETS ||--o{ MEDIA_ASSIGNMENTS : referenced
    ADMINS o|--o{ ENQUIRIES : assigned
    MEDIA_ASSETS o|--o{ SETTINGS : linked
```

## Administrator IAM

```mermaid
erDiagram
    ADMINS ||--o{ ADMIN_ROLE : "admin_id"
    ROLES ||--o{ ADMIN_ROLE : "role_id"
    PERMISSIONS ||--o{ PERMISSION_ROLE : "permission_id"
    ROLES ||--o{ PERMISSION_ROLE : "role_id"
```

The email-keyed administrator reset table has no FK. The broker will control lookup and expiry.

## CMS

```mermaid
erDiagram
    PORTFOLIO_PROJECTS ||--o| CASE_STUDIES : "portfolio_project_id"
    CASE_STUDIES o|--o{ PAGE_SECTIONS : "case_study_id"
    INDUSTRIES o|--o{ PAGE_SECTIONS : "industry_id"
    PAGES o|--o{ PAGE_SECTIONS : "page_id"
    SERVICES o|--o{ PAGE_SECTIONS : "service_id"
    PAGE_SECTIONS ||--o{ PAGE_SECTION_ITEMS : "page_section_id"
    PAGE_SECTIONS ||--o{ PAGE_SECTION_REUSABLE_BLOCKS : "page_section_id"
    REUSABLE_BLOCKS ||--o{ PAGE_SECTION_REUSABLE_BLOCKS : "reusable_block_id"
    CLIENTS o|--o{ TESTIMONIALS : "client_id"
    PORTFOLIO_PROJECTS o|--o{ TESTIMONIALS : "portfolio_project_id"
    TESTIMONIALS ||--o{ TESTIMONIAL_ASSIGNMENTS : "testimonial_id"
    FAQ_CATEGORIES o|--o{ FAQS : "faq_category_id"
    FAQS ||--o{ FAQ_ASSIGNMENTS : "faq_id"
    INDUSTRIES o|--o{ CLIENTS : "industry_id"
    CLIENTS o|--o{ PORTFOLIO_PROJECTS : "client_id"
```

Exactly one of the four section owner columns must be present, even though each individual FK is nullable.

## Services and industries

```mermaid
erDiagram
    SERVICES ||--o{ RELATED_SERVICES : "related_service_id"
    SERVICES ||--o{ RELATED_SERVICES : "service_id"
    INDUSTRIES ||--o{ INDUSTRY_SERVICE : "industry_id"
    SERVICES ||--o{ INDUSTRY_SERVICE : "service_id"
    INDUSTRIES o|--o{ CLIENTS : "industry_id"
    INDUSTRIES ||--o{ INDUSTRY_PORTFOLIO_PROJECT : "industry_id"
    PORTFOLIO_PROJECTS ||--o{ INDUSTRY_PORTFOLIO_PROJECT : "portfolio_project_id"
    PORTFOLIO_PROJECTS ||--o{ PORTFOLIO_PROJECT_SERVICE : "portfolio_project_id"
    SERVICES ||--o{ PORTFOLIO_PROJECT_SERVICE : "service_id"
    CLIENTS o|--o{ PORTFOLIO_PROJECTS : "client_id"
    INDUSTRIES o|--o{ PAGE_SECTIONS : "industry_id"
    SERVICES o|--o{ PAGE_SECTIONS : "service_id"
    INDUSTRIES o|--o{ ENQUIRIES : "industry_id"
    SERVICES o|--o{ ENQUIRIES : "service_id"
```

Related services are directed. A relationship row cannot refer to the same service on both sides.

## Portfolio and case studies

```mermaid
erDiagram
    CLIENTS o|--o{ PORTFOLIO_PROJECTS : "client_id"
    ADMINS o|--o{ PORTFOLIO_PROJECTS : "created_by_admin_id"
    ADMINS o|--o{ PORTFOLIO_PROJECTS : "updated_by_admin_id"
    PORTFOLIO_CATEGORIES ||--o{ PORTFOLIO_CATEGORY_PROJECT : "portfolio_category_id"
    PORTFOLIO_PROJECTS ||--o{ PORTFOLIO_CATEGORY_PROJECT : "portfolio_project_id"
    PORTFOLIO_PROJECTS ||--o{ PORTFOLIO_PROJECT_SERVICE : "portfolio_project_id"
    SERVICES ||--o{ PORTFOLIO_PROJECT_SERVICE : "service_id"
    INDUSTRIES ||--o{ INDUSTRY_PORTFOLIO_PROJECT : "industry_id"
    PORTFOLIO_PROJECTS ||--o{ INDUSTRY_PORTFOLIO_PROJECT : "portfolio_project_id"
    ADMINS o|--o{ SERVICES : "created_by_admin_id"
    ADMINS o|--o{ SERVICES : "updated_by_admin_id"
    ADMINS o|--o{ INDUSTRIES : "created_by_admin_id"
    ADMINS o|--o{ INDUSTRIES : "updated_by_admin_id"
    PORTFOLIO_PROJECTS ||--o| CASE_STUDIES : "portfolio_project_id"
    PORTFOLIO_PROJECTS ||--o{ PROJECT_METRICS : "portfolio_project_id"
    ADMINS o|--o{ PROJECT_METRICS : "verified_by_admin_id"
    INDUSTRIES o|--o{ CLIENTS : "industry_id"
    CLIENTS o|--o{ TESTIMONIALS : "client_id"
    PORTFOLIO_PROJECTS o|--o{ TESTIMONIALS : "portfolio_project_id"
    CASE_STUDIES o|--o{ PAGE_SECTIONS : "case_study_id"
    INDUSTRIES o|--o{ PAGE_SECTIONS : "industry_id"
    SERVICES o|--o{ PAGE_SECTIONS : "service_id"
```

## Film campaigns

```mermaid
erDiagram
    CLIENTS o|--o{ FILM_CAMPAIGNS : "client_id"
    ADMINS o|--o{ FILM_CAMPAIGNS : "created_by_admin_id"
    PORTFOLIO_PROJECTS o|--o{ FILM_CAMPAIGNS : "portfolio_project_id"
    ADMINS o|--o{ FILM_CAMPAIGNS : "updated_by_admin_id"
    FILM_CAMPAIGNS ||--o{ FILM_CAMPAIGN_STAGES : "film_campaign_id"
    FILM_CAMPAIGNS ||--o{ FILM_CAMPAIGN_ACTIVITIES : "film_campaign_id"
    FILM_CAMPAIGN_STAGES o|--o{ FILM_CAMPAIGN_ACTIVITIES : "film_campaign_stage_id"
    FILM_CAMPAIGNS ||--o{ FILM_CAMPAIGN_SERVICE : "film_campaign_id"
    SERVICES ||--o{ FILM_CAMPAIGN_SERVICE : "service_id"
    FILM_CAMPAIGNS ||--o{ FILM_CAMPAIGN_METRICS : "film_campaign_id"
    ADMINS o|--o{ FILM_CAMPAIGN_METRICS : "verified_by_admin_id"
    ADMINS o|--o{ SERVICES : "created_by_admin_id"
    ADMINS o|--o{ SERVICES : "updated_by_admin_id"
    CLIENTS o|--o{ PORTFOLIO_PROJECTS : "client_id"
    ADMINS o|--o{ PORTFOLIO_PROJECTS : "created_by_admin_id"
    ADMINS o|--o{ PORTFOLIO_PROJECTS : "updated_by_admin_id"
```

The stage reference on activities is a composite campaign-and-stage FK. Cross-campaign assignment is rejected.

## Media

```mermaid
erDiagram
    ADMINS o|--o{ MEDIA_ASSETS : "uploaded_by_admin_id"
    MEDIA_ASSETS ||--o{ MEDIA_ASSIGNMENTS : "media_asset_id"
    MEDIA_ASSETS o|--o{ SEO_METADATA : "og_image_media_asset_id"
    MEDIA_ASSETS o|--o{ SEO_METADATA : "twitter_image_media_asset_id"
    ADMINS o|--o{ SETTINGS : "updated_by_admin_id"
    MEDIA_ASSETS o|--o{ SETTINGS : "media_asset_id"
    MEDIA_ASSETS ||..o{ MEDIA : "package model alias"
    PAGES ||..o{ MEDIA_ASSIGNMENTS : "example assignable alias"
```

## Enquiry management

```mermaid
erDiagram
    ADMINS o|--o{ SERVICES : "created_by_admin_id"
    ADMINS o|--o{ SERVICES : "updated_by_admin_id"
    ADMINS o|--o{ INDUSTRIES : "created_by_admin_id"
    ADMINS o|--o{ INDUSTRIES : "updated_by_admin_id"
    ADMINS o|--o{ ENQUIRIES : "assigned_admin_id"
    INDUSTRIES o|--o{ ENQUIRIES : "industry_id"
    SERVICES o|--o{ ENQUIRIES : "service_id"
    ENQUIRIES ||--o| FILM_ENQUIRY_DETAILS : "enquiry_id"
    ADMINS o|--o{ ENQUIRY_NOTES : "admin_id"
    ENQUIRIES ||--o{ ENQUIRY_NOTES : "enquiry_id"
    ADMINS o|--o{ ENQUIRY_STATUS_HISTORIES : "changed_by_admin_id"
    ENQUIRIES ||--o{ ENQUIRY_STATUS_HISTORIES : "enquiry_id"
    ADMINS o|--o{ ENQUIRY_ASSIGNMENT_HISTORIES : "assigned_admin_id"
    ADMINS o|--o{ ENQUIRY_ASSIGNMENT_HISTORIES : "assigned_by_admin_id"
    ENQUIRIES ||--o{ ENQUIRY_ASSIGNMENT_HISTORIES : "enquiry_id"
    ADMINS o|--o{ ENQUIRY_ASSIGNMENT_HISTORIES : "previous_admin_id"
    ADMINS o|--o{ ENQUIRY_FOLLOW_UPS : "assigned_admin_id"
    ADMINS o|--o{ ENQUIRY_FOLLOW_UPS : "created_by_admin_id"
    ENQUIRIES ||--o{ ENQUIRY_FOLLOW_UPS : "enquiry_id"
    ADMINS o|--o{ ENQUIRY_COMMUNICATIONS : "admin_id"
    ENQUIRIES ||--o{ ENQUIRY_COMMUNICATIONS : "enquiry_id"
```

Status, assignment, note, follow-up and communication history restrict a physical enquiry delete.

## SEO, navigation and settings

```mermaid
erDiagram
    ADMINS o|--o{ MEDIA_ASSETS : "uploaded_by_admin_id"
    MENUS ||--o{ MENU_ITEMS : "menu_id"
    MENU_ITEMS o|--o{ MENU_ITEMS : "parent_id"
    MEDIA_ASSETS o|--o{ SEO_METADATA : "og_image_media_asset_id"
    MEDIA_ASSETS o|--o{ SEO_METADATA : "twitter_image_media_asset_id"
    ADMINS o|--o{ REDIRECTS : "created_by_admin_id"
    ADMINS o|--o{ SETTINGS : "updated_by_admin_id"
    MEDIA_ASSETS o|--o{ SETTINGS : "media_asset_id"
    ADMINS o|--o{ ACTIVITY_LOGS : "actor_id"
    PAGES ||..o| SEO_METADATA : "example seoable alias"
    PAGES ||..o{ MENU_ITEMS : "example linkable alias"
```

## Controlled polymorphic targets

| Association | Allowed target aliases | Integrity |
| --- | --- | --- |
| Content revision | page, service, industry, portfolio-project, film-campaign, reusable-block | Validated target and unique entity/version |
| SEO metadata | page, service, industry, portfolio-project, film-campaign | Validated target and unique entity |
| Media assignment | page, page-section, page-section-item, service, industry, portfolio-project, case-study, film-campaign, film-campaign-activity, reusable-block, client, partner, testimonial | Validated target, unique assignment, singleton slots |
| FAQ assignment | page, service, industry, film-campaign | Validated target and unique assignment |
| Testimonial assignment | page, service, industry, portfolio-project | Validated target and unique assignment |
| Menu target | page, service, industry, portfolio-project | Matched to the link type |
| Package media model | media-asset in this application | Resolved by Spatie and the enforced morph map |
| Audit subject | Registered aliases in ContentTargets::MAP | Optional historical subject. Administrator actor uses a separate real FK. |

All groups use the enforced ContentTargets morph map. See [retention and orphan handling](DATA_RETENTION.md) before using a physical delete.
