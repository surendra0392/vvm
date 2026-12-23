# Industry Detail Template Architecture (Phase 09L)

## Reusable Sector Composition
- **Component**: [`IndustryDetailComposition.tsx`](file:///d:/Herd/vvm/resources/js/components/public/industries/IndustryDetailComposition.tsx)
- **Page Wrapper**: [`resources/js/pages/public/industries/show.tsx`](file:///d:/Herd/vvm/resources/js/pages/public/industries/show.tsx)
- **Template Keys** (`industry.template_key`):
  - `entertainment-showcase` (`Film & Entertainment`)
  - `architectural-editorial` (`Real Estate` — displays compact dark capability cards for recommended services)
  - `luxury-lookbook` (`Fashion & Lifestyle`)
  - `hospitality-experience` (`Food & Hospitality`)
  - `executive-brief` (`Corporate & Business` — displays compact executive service cards including `N-HOUSE PR & PUBLIC RELATIONS`)
  - `consumer-growth` (`Consumer Brands`)

## Supported Structured Sections & Eligibility
1. Cinematic Sector Hero with `Breadcrumbs` (`Home / Industries / {Industry Name}`), `08F` sector hero imagery, contextual enquiry CTA, and `All Industries` secondary button.
2. Sector Overview (`overview`) in responsive 5/7 editorial split.
3. Communication Challenges (`market_challenges`) on Graphite with numbered focus blocks.
4. Creative Growth Opportunities (`marketing_opportunities`) on Obsidian with hairline column dividers.
5. Tailored Creative Solutions (`offerings`) on Ivory White with bordered solution cards.
6. Recommended Agency Services (`services`) resolving live published pivot relationships with canonical `/services/{slug}` and `/film-promotions` routing.
7. Sector Working Approach (`working_process`) horizontal rail.
8. Genuine Related Portfolio Projects (`portfolio_projects`) — automatically omitted when empty; confidential and demo projects are blocked on the server.
9. Industry FAQs (`FaqAccordion`) & Contextual Enquiry CTA (`Champagne`).
