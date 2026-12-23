# Branding Settings (Logos, Favicon & Default Social Image)

**Admin Route:** `PATCH /admin/settings/branding` (`admin.settings.branding.update`)  
**UI:** `resources/js/pages/admin/settings/company.tsx` (`Logos & Favicon` tab)  
**Permission:** `settings.branding.update`

## Brand Asset Slots (`MediaAsset` via `MediaPicker`)
- `branding.primary_logo` (dark surface header)
- `branding.alternate_logo` (light surface header variant)
- `branding.dark_logo`, `branding.horizontal_logo`, `branding.brand_symbol`
- `branding.footer_logo` (rendered cleanly in `PublicFooter` via `BrandLogo`)
- `branding.email_logo` (rendered in customer acknowledgement emails when public)
- `branding.favicon` (rendered in `<link rel="icon">` & `apple-touch-icon` inside `resources/views/app.blade.php` with existing `favicon.*` fallback)
- `branding.default_social_image` (global fallback Open Graph image)

## Eligibility & Palette Locks
- `WebsiteSettingsController::updateBranding()` verifies every selected `MediaAsset` satisfies `isPubliclyDeliverable()` (`Visibility::Public` and `AssetStatus::Active`), rejecting private/source/pending files.
- Approved colors (`#D9B978`, `#0E0E0E`, `#FAF8F3`, `#242424`, `#A6A6A6`, `#E9D8B4`) and typography (`Montserrat`, `Poppins`) remain non-editable read-only brand system references.
