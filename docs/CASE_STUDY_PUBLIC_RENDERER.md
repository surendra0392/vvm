# Case Study Public Renderer (`CaseStudyRenderer`)

**Component:** `resources/js/components/public/portfolio/CaseStudyRenderer.tsx`  
**Backend Source:** `App\Services\PublicContent\PublicContentResolver::resolvePortfolioProject()`

---

## 1. Independent Publication & Confidentiality Rules
- `PortfolioProject` and `CaseStudy` maintain independent `status`, `published_at`, and `published_revision_id` workflows.
- `case_study` resolves publicly **only when**:
  1. Parent `PortfolioProject` is `Published`, non-demo (`is_demo = false`), and `confidentiality_level = Public`; AND
  2. Child `CaseStudy` is independently `Published` (`status = published`, `published_at <= now()`).
- Draft case study text or draft edits never appear on a published portfolio project page. If a confidential parent project is unpublished or demoted to `Private`, child case study visibility is immediately blocked across all routes.

---

## 2. Structured Narrative Chapters & Section Allowlist
- Six editorial chapters (`challenge`, `objectives`, `strategy`, `execution`, `outcomes`, `conclusion`) are sanitized into AST arrays (`RichTextSanitizer::toAst()`) and rendered sequentially via `<RichTextRenderer />` with alternating dark/ivory/graphite visual rhythm. Empty chapters omit cleanly.
- Structured `CaseStudy` child sections (`research`, `creative_direction`, `execution_timeline`, `deliverables`, `video`, `gallery`, etc.) read from the immutable published revision snapshot (when Schema v2 is present) and dispatch through `CmsSectionRenderer` or typed extractors (`collectCaseStudyDeliverables`, `collectProjectVideos`, `collectProjectGallery`) without arbitrary component injection.
