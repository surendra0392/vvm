# Social Media Settings

**Admin Route:** `PATCH /admin/settings/social` (`admin.settings.social.update`)  
**UI:** `resources/js/pages/admin/settings/company.tsx` (`Social Profiles` tab)  
**Settings Group:** `social_media` (`instagram`, `facebook`, `linkedin`, `youtube`, `x`)

## Validation & Rendering Rules
- Each profile accepts an optional verified HTTPS URL (`SafeDestination::external()`, rejecting `http://`, `javascript:`, or placeholder handles).
- Empty or `null` profiles are omitted automatically from `publicSite.social` (`PublicFooter`) and `Organization.sameAs` (`StructuredDataBuilder`) so zero fabricated social icons render publicly before verified accounts exist.
