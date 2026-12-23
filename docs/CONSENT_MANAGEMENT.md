# Privacy Consent Management

**Admin Routes:** `GET /admin/settings/privacy`, `PATCH /admin/settings/privacy`  
**Frontend Engine:** `resources/js/lib/consent-manager.ts` (`localStorage` key `vvm_privacy_consent_v1`)  
**UI Components:** `resources/js/components/public/privacy/{ConsentBanner,PrivacyPreferencesModal}.tsx`  
**Footer Trigger:** `PublicFooter` exposes `"Privacy Preferences"` persistently whenever public pages render.

## Zero-Pre-Consent & Withdrawal Flow
1. **Strictly Necessary Always Active:** Session/CSRF integrity (`necessary: true`, locked) requires no opt-in; optional `preferences`, `analytics`, and `marketing` default strictly to `false`.
2. **Versioned Consent Storage:** Visitor selections persist `{ version, decided, necessary: true, preferences, analytics, marketing, updated_at }`. Bumping `privacy.consent_version` invalidates stale opt-in states until reconfirmed.
3. **SSR Hydration Safety:** `ConsentBanner` defers client banner visibility until after React hydration (`mounted`), eliminating server/client HTML mismatches on cached reloads while displaying zero tracking scripts before consent.
4. **Live Revisit & Withdrawal:** Visitors can reopen `PrivacyPreferencesModal` from the footer at any time, toggle categories off, persist withdrawal, and stop downstream tracking via `subscribeConsentChanges()`.
