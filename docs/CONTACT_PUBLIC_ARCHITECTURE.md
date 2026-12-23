# Contact Public Page Architecture (Phase 09O)

## Overview
`GET /contact` (`public.contact.show`) is Visual Vibe Media's dedicated public Contact and Enquiry experience. It is assembled server-side by `App\Services\PublicContent\PublicContactResolver`, served through `App\Http\Controllers\Public\ContactPublicController`, rendered via `resources/js/pages/public/contact/index.tsx` (`PublicLayout`), and composed by `ContactComposition.tsx`.

## Design & Brand Integration
- Palette tokens: Signature Gold (`#D9B978`), Obsidian Black (`#0E0E0E`), Ivory White (`#FAF8F3`), Graphite (`#242424`), Neutral Silver (`#A6A6A6`), and Soft Champagne (`#E9D8B4`).
- Typography: Montserrat (`font-display`) for headings/eyebrows/references; Poppins (`font-sans`) for body copy, form labels, controls, and direct studio channels.
- Hero asset: `08H-02-contact-hero` (`MediaAsset` `id = 53`, `asset_key = '08h-portfolio-contact-0a5ada425e1b820f'`, `1672×941`) assigned to `contact-hero` (`hero` collection), kept strictly `private` until editorial publication sign-off.
- Reuses Phase 09J components (`CinematicHero`, `SectionHeading`, `PublicSection`, `FaqAccordion`, `PublicButton`, `PublicInput`, `PublicSelect`, `PublicMultiSelect`, `PublicTextarea`, `PublicCheckbox`, `PublicRadioGroup`, `PublicFormAlert`, `ScrollReveal`).

## Published Content Isolation & Honest Launch Fallback
- While `pages.slug = 'contact'` remains in `draft` status, `GET /contact` serves `is_published = false`, excludes all draft CMS sections, excludes private `08H-02` media, omits draft FAQs, and omits internal `settings` (`enquiries.recipient_email`, `enquiries.notification_preferences`).
- Visitors can still submit genuine enquiries across all 4 enquiry types using live published `services` (9), `industries` (6), allowlisted `publicSite.contact` settings (`info@visualvibemedia.in` + official website), and the interactive form.
- Once published via the Phase 09E.1 editorial review workflow (`published_revision_id`), `PublicContactResolver` reads exclusively from immutable `ContentRevision` snapshots so subsequent working-draft edits never leak prematurely.

## Authorized Admin Preview
- `/admin/pages/{page}/preview` (`PageType::Contact`) delegates to `PublicContactResolver::resolveAdminPreview()`, sets `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`, renders working-draft or historical revisions with `08H-02`, and sets `is_preview = true` with empty security tokens and a disabled submit control so staff cannot accidentally create production leads during review.

## SEO & SSR Behavior
- Canonical URL is strictly pinned to `https://visualvibemedia.in/contact` across all contextual query parameter combinations (`?type=`, `?service=`, `?industry=`, `?project=`, `?campaign=`, `utm_*`) to prevent duplicate indexable URLs.
- Emits `BreadcrumbList`, `ContactPage` (with `Organization`), and optional `FAQPage` JSON-LD when published FAQs exist.
- `GET /contact/thank-you` (`public.contact.thank-you`) is added to `HandleInertiaRequests::$withoutSsr`, carries `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`, and redirects to `/contact` unless a session-bound `public_enquiry_receipt` is present.
