# Project Video & Agency Showreel Integration

**Component:** `resources/js/components/public/media/video-presentation.tsx`  
**Resolvers:** `PublicPortfolioResolver::collectProjectVideos()` & `resolveShowreelFromSections()`

---

## 1. Supported Video Sources & Security Validation
1. **Managed Media Library Video Files:** Verified `video/*` `MediaAsset` entries assigned to `video` collection (`mime_type`, paired optional `poster` / `thumbnail`), served publicly only when `asset_status = active && visibility = public` (or authorized admin preview URLs).
2. **Validated External Embeds (`YouTube` & `Vimeo`):** `PublicContentResolver::isApprovedVideoUrl()` and `resolveApprovedVideoEmbedUrl()` (`resources/js/lib/public/links.ts`) strictly permit HTTPS URLs from approved hosts (`youtube.com`, `www.youtube.com`, `youtu.be`, `youtube-nocookie.com`, `vimeo.com`, `player.vimeo.com`), rewriting embeds onto privacy-enhanced `youtube-nocookie.com/embed/...` or `player.vimeo.com/video/...?dnt=1`. Raw `<iframe>` HTML strings and arbitrary URLs are rejected.

---

## 2. Playback, Privacy & Showreel Rules
- Videos never autoplay with audio and never download large video payloads before visitor interaction (poster + accessible `Play video` trigger rendered initially; modal mode uses `useFocusTrap`).
- `Our Work` renders `Agency Showreel` **only** when the published `agency-showreel` CMS section references an approved playable video. No generated or stock footage is substituted as a fake agency reel.
