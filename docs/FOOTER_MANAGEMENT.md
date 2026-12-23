# Footer Management Architecture

**Component:** `resources/js/components/public/navigation/public-footer.tsx`  
**Data Assembly:** `App\Services\PublicContent\PublicSiteDataService` + `NavigationService`  
**Admin Configuration:** `PATCH /admin/settings/footer` (`website.footer_*`) & `/admin/settings/navigation`

## Configurable Footer Regions
- **Brand Column (`brand`):** Renders approved logo (`branding.footer_logo` or `BrandLogo`), confirmed tagline, editable `website.footer_brand_statement`, and verified social profile icons (`social_media.*`).
- **Explore (`explore`):** Driven by published `footer_company` menu items (`Home`, `About Us`, `Our Work`, `Film Promotions`, `Contact Us`) with live publication gating.
- **Services (`services`):** Driven by published `footer_services` / `publicSite.navigation.services`, preserving `/film-promotions` as the dedicated Film & Entertainment Promotions link.
- **Contact (`contact`):** Displays confirmed email (`info@visualvibemedia.in`), optional confirmed phone/WhatsApp link (`wa.me/...`), office address/hours (omitted when null), and configurable footer CTA (`website.footer_cta_label`, `website.footer_cta_url`).
- **Bottom Legal Bar:** Shows custom `website.footer_copyright`, published legal page links (`footer_legal`), and the interactive **`Privacy Preferences`** trigger opening `PrivacyPreferencesModal`.
- **Column Ordering:** `website.footer_section_order` validates an exact permutation of `['brand', 'explore', 'services', 'contact']`.
