# Company Settings

**Admin Route:** `GET /admin/settings/company` -> `PATCH /admin/settings/company` (`admin.settings.company.update`)  
**UI:** `resources/js/pages/admin/settings/company.tsx` (`Company & Contact` tab)  
**Permission:** `settings.update`

## Approved & Editable Fields
- Identity & Brand Statement: `company.name` (`Visual Vibe Media`), `company.legal_name`, `company.tagline` (`We Create. We Connect. We Make Brands Visible.`), `company.description`, `company.website_url` (`https://visualvibemedia.in/`).
- Contact Channels: `company.primary_email` (`info@visualvibemedia.in`), `company.phone_number`, `company.whatsapp_number` (international digits formatted safely into `https://wa.me/{digits}?text=...`), `company.whatsapp_default_message`.
- Address & Hours: `company.office_address`, `company.city`, `company.state`, `company.postal_code`, `company.country`, `company.business_hours`, `company.map_url` (`https://` validated).
- **Zero Fabrication Rule:** Unconfirmed fields stay `null` in `visual_vibe_media` and are omitted gracefully from the public footer, Contact page, and `Organization` JSON-LD until entered by an authorized administrator.
