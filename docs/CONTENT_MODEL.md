# Content model

Pages represent top-level website destinations. Seven system types are singletons. Legal and custom types can represent multiple pages with distinct slugs. All initial pages are drafts, including both legal pages.

The shared page_sections table serves pages, service details, industry details and case studies. Exactly one of its four owner foreign keys is required. Each section key is unique within its owner. A backed enum limits section types. Page section items hold repeatable steps, editorial copy, CTA details and media assignments. Use the slide item type within a hero and store approved alignment, overlay and two CTA descriptors as controlled configuration keys. Each slide can reference a desktop hero, mobile hero or video through normalized assignments. Use relational records for services, industries, FAQs, projects and testimonials.

Reusable blocks have independent publication state and ordered placement. A block cannot reference another block. Hard deletion requires detaching its placements. Content revision versions are unique per entity and use stable aliases. Version 1 snapshots take the format `{ schema_version: 1, attributes: { ... } }` and contain allowlisted scalar content attributes. Extend and validate the projection before supporting restoration of child sections or media. Allocate revision numbers while holding a lock on the source entity and save the update and revision in one transaction when the workflow is built.

The Film & Entertainment Promotions service points to `/film-promotions`. A case study uses its parent portfolio project slug. Film stages and activities track operations independently from website publication.
