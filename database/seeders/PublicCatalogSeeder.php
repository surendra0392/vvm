<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PageType;
use App\Enums\PublicationStatus;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\SitemapFrequency;
use App\Enums\Theme;
use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\FaqCategory;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\SeoMetadata;
use App\Models\Service;
use Database\Seeders\Support\PublicCatalogData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent foundational seeder for Phase 09L pages (`about`, `services`, `industries`),
 * the 8 ordinary service details, 6 industry details, relationships, and draft FAQs.
 *
 * Non-destructive guarantees:
 * - Never overwrites existing administrator edits, existing sections, or published revisions.
 * - Never flips existing private MediaAssets to `public`.
 * - Preserves `film-entertainment-promotions` (/film-promotions) and `N-HOUSE PR & PUBLIC RELATIONS`.
 * - Preserves unassigned 08B (`08b-about-0f93c7b76d690eee`) and 7 08D alternative hero candidates.
 */
class PublicCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $servicesCategory = FaqCategory::query()->where('slug', 'services')->first();
            $industriesCategory = FaqCategory::query()->where('slug', 'industries')->first();

            $this->seedServicesCatalog($servicesCategory);
            $this->seedIndustriesCatalog($industriesCategory);
            $this->seedServiceIndustryPivots();
            $this->seedAboutPage();
            $this->seedServicesOverviewPage($servicesCategory);
            $this->seedIndustriesOverviewPage($industriesCategory);
        });
    }

    private function seedServicesCatalog(?FaqCategory $category): void
    {
        $definitions = PublicCatalogData::services();
        $bySlug = Service::query()->get()->keyBy('slug');

        foreach ($definitions as $slug => $data) {
            /** @var Service|null $service */
            $service = $bySlug->get($slug);
            if ($service === null) {
                continue;
            }

            $updates = [];
            foreach (['eyebrow', 'hero_heading', 'hero_description', 'introduction', 'description', 'template_key'] as $field) {
                if (! is_string($service->getAttribute($field)) || trim((string) $service->getAttribute($field)) === '') {
                    $updates[$field] = $data[$field];
                }
            }
            if ($updates !== []) {
                $service->forceFill($updates)->save();
            }

            if (! $service->mediaAssignments()->where('collection_key', MediaCollection::Hero->value)->exists()) {
                $this->assignMediaByKey($service, 'service', MediaCollection::Hero, (string) $data['hero_asset_key'], (string) $data['hero_alt']);
            }

            if ($service->seo()->doesntExist()) {
                SeoMetadata::create([
                    'seoable_type' => 'service',
                    'seoable_id' => $service->id,
                    'meta_title' => "{$service->name} | Visual Vibe Media",
                    'meta_description' => $service->short_description ?? $data['hero_description'],
                    'canonical_url' => rtrim(config()->string('site.canonical_url'), '/')."/services/{$slug}",
                    'og_title' => "{$service->name} — {$data['hero_heading']}",
                    'og_description' => $data['hero_description'],
                    'robots_index' => true,
                    'robots_follow' => true,
                    'include_in_sitemap' => true,
                    'sitemap_priority' => 0.85,
                    'sitemap_change_frequency' => SitemapFrequency::Monthly,
                ]);
            }

            if (! $service->sections()->exists()) {
                $this->createServiceSections($service, $data);
            }

            if ($service->relatedServices()->doesntExist()) {
                $sort = 1;
                foreach ($data['related_services'] as $relatedSlug) {
                    /** @var Service|null $peer */
                    $peer = $bySlug->get($relatedSlug);
                    if ($peer !== null && $peer->id !== $service->id) {
                        $service->relatedServices()->attach($peer->id, ['sort_order' => $sort++]);
                    }
                }
            }

            $this->seedEntityFaqs($service, 'service', $category, $data['faqs']);
        }
    }

    private function seedIndustriesCatalog(?FaqCategory $category): void
    {
        $definitions = PublicCatalogData::industries();
        $bySlug = Industry::query()->get()->keyBy('slug');

        foreach ($definitions as $slug => $data) {
            /** @var Industry|null $industry */
            $industry = $bySlug->get($slug);
            if ($industry === null) {
                continue;
            }

            $updates = [];
            foreach (['eyebrow', 'hero_heading', 'hero_description', 'introduction', 'description', 'template_key'] as $field) {
                if (! is_string($industry->getAttribute($field)) || trim((string) $industry->getAttribute($field)) === '') {
                    $updates[$field] = $data[$field];
                }
            }
            if ($updates !== []) {
                $industry->forceFill($updates)->save();
            }

            if (! $industry->mediaAssignments()->where('collection_key', MediaCollection::Hero->value)->exists()) {
                $this->assignMediaByKey($industry, 'industry', MediaCollection::Hero, (string) $data['hero_asset_key'], (string) $data['hero_alt']);
            }

            if ($industry->seo()->doesntExist()) {
                SeoMetadata::create([
                    'seoable_type' => 'industry',
                    'seoable_id' => $industry->id,
                    'meta_title' => "{$industry->name} — Creative & Media Solutions | Visual Vibe Media",
                    'meta_description' => $industry->short_description ?? $data['hero_description'],
                    'canonical_url' => rtrim(config()->string('site.canonical_url'), '/')."/industries/{$slug}",
                    'og_title' => "{$industry->name} — {$data['hero_heading']}",
                    'og_description' => $data['hero_description'],
                    'robots_index' => true,
                    'robots_follow' => true,
                    'include_in_sitemap' => true,
                    'sitemap_priority' => 0.85,
                    'sitemap_change_frequency' => SitemapFrequency::Monthly,
                ]);
            }

            if (! $industry->sections()->exists()) {
                $this->createIndustrySections($industry, $data);
            }

            $this->seedEntityFaqs($industry, 'industry', $category, $data['faqs']);
        }
    }

    private function seedServiceIndustryPivots(): void
    {
        $servicesBySlug = Service::query()->get()->keyBy('slug');
        $industriesBySlug = Industry::query()->get()->keyBy('slug');

        foreach (PublicCatalogData::industries() as $indSlug => $data) {
            /** @var Industry|null $industry */
            $industry = $industriesBySlug->get($indSlug);
            if ($industry === null || $industry->services()->exists()) {
                continue;
            }

            $sort = 1;
            foreach ($data['services'] as $idx => $svcSlug) {
                /** @var Service|null $service */
                $service = $servicesBySlug->get($svcSlug);
                if ($service !== null) {
                    $industry->services()->attach($service->id, [
                        'sort_order' => $sort++,
                        'is_highlighted' => $idx < 3,
                    ]);
                }
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function createServiceSections(Service $service, array $data): void
    {
        $overview = $service->sections()->create([
            'section_key' => 'service-overview',
            'section_type' => SectionType::Overview,
            'internal_label' => 'Service Positioning Overview',
            'eyebrow' => 'SERVICE OVERVIEW',
            'heading' => $service->name,
            'description' => (string) $data['introduction'],
            'body' => (string) $data['description'],
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        $overview->items()->create([
            'item_type' => SectionItemType::Text,
            'title' => 'Focused Strategy & Craft',
            'description' => $service->short_description ?? (string) $data['hero_description'],
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $caps = $service->sections()->create([
            'section_key' => 'service-capabilities',
            'section_type' => SectionType::Capabilities,
            'internal_label' => 'Core Capabilities',
            'eyebrow' => 'CORE CAPABILITIES',
            'heading' => 'What We Deliver Within '.$service->name,
            'layout_variant' => 'numbered',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'dark'],
            'sort_order' => 2,
            'is_enabled' => true,
        ]);
        foreach ($data['capabilities'] as $idx => [$title, $icon, $desc]) {
            $caps->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => $icon,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $deliverables = $service->sections()->create([
            'section_key' => 'service-deliverables',
            'section_type' => SectionType::Deliverables,
            'internal_label' => 'Key Deliverables',
            'eyebrow' => 'DELIVERABLES & OUTPUTS',
            'heading' => 'Structured Outputs Built Around Your Goals',
            'layout_variant' => 'bordered',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 3,
            'is_enabled' => true,
        ]);
        foreach ($data['deliverables'] as $idx => [$title, $desc]) {
            $deliverables->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('Output 0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => 'check-circle-2',
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $process = $service->sections()->create([
            'section_key' => 'service-process',
            'section_type' => SectionType::WorkingProcess,
            'internal_label' => 'Working Process',
            'eyebrow' => 'OUR PROCESS',
            'heading' => 'How We Execute '.$service->name,
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'graphite'],
            'sort_order' => 4,
            'is_enabled' => true,
        ]);
        foreach ($data['process'] as $idx => [$title, $desc]) {
            $process->items()->create([
                'item_type' => SectionItemType::Step,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $cta = $service->sections()->create([
            'section_key' => 'service-cta',
            'section_type' => SectionType::Cta,
            'internal_label' => 'Service Enquiry CTA',
            'eyebrow' => 'NEXT STEP',
            'heading' => (string) $data['cta_heading'],
            'description' => (string) $data['cta_description'],
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'champagne',
                'highlighted_phrase' => (string) $data['cta_highlight'],
            ],
            'sort_order' => 5,
            'is_enabled' => true,
        ]);
        $cta->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => (string) $data['cta_label'],
            'link_label' => (string) $data['cta_label'],
            'link_url' => '/contact',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function createIndustrySections(Industry $industry, array $data): void
    {
        $overview = $industry->sections()->create([
            'section_key' => 'industry-overview',
            'section_type' => SectionType::Overview,
            'internal_label' => 'Industry Context Overview',
            'eyebrow' => 'SECTOR PERSPECTIVE',
            'heading' => $industry->name,
            'description' => (string) $data['introduction'],
            'body' => (string) $data['description'],
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        $overview->items()->create([
            'item_type' => SectionItemType::Text,
            'title' => 'Audience & Market Context',
            'description' => (string) $data['hero_description'],
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        $challenges = $industry->sections()->create([
            'section_key' => 'industry-challenges',
            'section_type' => SectionType::MarketChallenges,
            'internal_label' => 'Communication Challenges',
            'eyebrow' => 'SECTOR CHALLENGES',
            'heading' => 'Key Communication Hurdles in '.$industry->name,
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'graphite'],
            'sort_order' => 2,
            'is_enabled' => true,
        ]);
        foreach ($data['challenges'] as $idx => [$title, $desc]) {
            $challenges->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => 'alert-circle',
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $opportunities = $industry->sections()->create([
            'section_key' => 'industry-opportunities',
            'section_type' => SectionType::MarketingOpportunities,
            'internal_label' => 'Creative Opportunities',
            'eyebrow' => 'GROWTH OPPORTUNITIES',
            'heading' => 'Where Thoughtful Storytelling Creates Advantage',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'dark'],
            'sort_order' => 3,
            'is_enabled' => true,
        ]);
        foreach ($data['opportunities'] as $idx => [$title, $desc]) {
            $opportunities->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => 'sparkles',
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $solutions = $industry->sections()->create([
            'section_key' => 'industry-solutions',
            'section_type' => SectionType::Offerings,
            'internal_label' => 'Tailored Creative Solutions',
            'eyebrow' => 'TAILORED SOLUTIONS',
            'heading' => 'Recommended Focus Areas for '.$industry->name,
            'layout_variant' => 'bordered',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 4,
            'is_enabled' => true,
        ]);
        foreach ($data['solutions'] as $idx => [$title, $desc]) {
            $solutions->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => 'layers',
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $process = $industry->sections()->create([
            'section_key' => 'industry-process',
            'section_type' => SectionType::WorkingProcess,
            'internal_label' => 'Sector Working Approach',
            'eyebrow' => 'OUR APPROACH',
            'heading' => str_ends_with($industry->name, 'Brands')
                ? 'How We Partner With '.$industry->name
                : 'How We Partner With '.$industry->name.' Brands',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'graphite'],
            'sort_order' => 5,
            'is_enabled' => true,
        ]);
        foreach ($data['process'] as $idx => [$title, $desc]) {
            $process->items()->create([
                'item_type' => SectionItemType::Step,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        $cta = $industry->sections()->create([
            'section_key' => 'industry-cta',
            'section_type' => SectionType::Cta,
            'internal_label' => 'Industry Enquiry CTA',
            'eyebrow' => 'START A CONVERSATION',
            'heading' => (string) $data['cta_heading'],
            'description' => (string) $data['cta_description'],
            'theme_variant' => Theme::Light,
            'configuration' => [
                'surface_theme' => 'champagne',
                'highlighted_phrase' => (string) $data['cta_highlight'],
            ],
            'sort_order' => 6,
            'is_enabled' => true,
        ]);
        $cta->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => (string) $data['cta_label'],
            'link_label' => (string) $data['cta_label'],
            'link_url' => '/contact',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
    }

    private function seedAboutPage(): void
    {
        $about = Page::query()->where('slug', 'about')->first();
        if ($about === null) {
            $about = Page::create([
                'title' => 'About Us',
                'slug' => 'about',
                'page_type' => PageType::About,
                'template_key' => 'about',
                'status' => PublicationStatus::Draft,
            ]);
        }

        if ($about->seo()->doesntExist()) {
            SeoMetadata::create([
                'seoable_type' => 'page',
                'seoable_id' => $about->id,
                'meta_title' => 'About Visual Vibe Media | Multidisciplinary Creative & Media Agency',
                'meta_description' => 'Learn about Visual Vibe Media, our multidisciplinary creative philosophy, business verticals and collaborative approach across marketing, production and film promotions.',
                'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/about',
                'og_title' => 'About Visual Vibe Media — We Create. We Connect. We Make Brands Visible.',
                'og_description' => 'Bringing strategy, design, digital communication and media production together with purposeful impact.',
                'robots_index' => true,
                'robots_follow' => true,
                'include_in_sitemap' => true,
                'sitemap_priority' => 0.9,
                'sitemap_change_frequency' => SitemapFrequency::Monthly,
            ]);
        }

        if ($about->sections()->exists()) {
            return;
        }

        // 01 Hero (proposed 08b-about-0256e1f5f1f8cd51; leave 08b-about-0f93c7b76d690eee unassigned)
        $hero = $this->createPageSection($about, [
            'section_key' => 'about-hero',
            'section_type' => SectionType::Hero,
            'internal_label' => 'About Us Hero',
            'eyebrow' => 'ABOUT VISUAL VIBE MEDIA',
            'heading' => 'Creativity With Purpose.',
            'description' => 'Bringing strategy, design, digital communication and media production together to create meaningful brand experiences.',
            'theme_variant' => Theme::Dark,
            'configuration' => [
                'surface_theme' => 'dark',
                'highlighted_phrase' => 'Communication With Impact.',
            ],
            'sort_order' => 1,
        ]);
        $this->assignMediaByKey($hero, 'page-section', MediaCollection::Hero, '08b-about-0256e1f5f1f8cd51', 'Cinematic creative studio workspace at Visual Vibe Media');
        $hero->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore Our Services',
            'link_label' => 'Explore Our Services',
            'link_url' => '/services',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 02 Company Introduction
        $intro = $this->createPageSection($about, [
            'section_key' => 'company-introduction',
            'section_type' => SectionType::Introduction,
            'internal_label' => 'Company Introduction',
            'eyebrow' => 'WHO WE ARE',
            'heading' => 'More Than a Marketing Agency. Your',
            'description' => 'Visual Vibe Media is a multidisciplinary creative and media agency connecting digital strategy, visual storytelling and purposeful communication.',
            'body' => '<p>Visual Vibe Media brings creative designing, branding, content production, digital marketing and entertainment promotions together to support the communication needs of modern businesses. Rather than fragmenting strategy and visual craft across separate vendors, we work as one coordinated creative unit.</p>',
            'layout_variant' => 'asymmetric',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light', 'highlighted_phrase' => 'Creative Growth Partners.'],
            'sort_order' => 2,
        ]);
        $this->assignMediaByKey($intro, 'page-section', MediaCollection::Featured, '08b-about-87037f0c602573f1', 'Creative studio direction, craft and collaborative planning');
        $intro->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Explore Industries',
            'link_label' => 'Explore Industries',
            'link_url' => '/industries',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);

        // 03 Our Story (present-day positioning — no invented timelines/founding year)
        $story = $this->createPageSection($about, [
            'section_key' => 'our-story',
            'section_type' => SectionType::ImageText,
            'internal_label' => 'Our Story & Perspective',
            'eyebrow' => 'OUR STORY',
            'heading' => 'Built Around Integrated Creative Execution',
            'description' => 'We founded Visual Vibe Media around a simple conviction: modern brands and films do not live in isolated silos.',
            'body' => '<p>Audience attention moves rapidly across design, video, creators, digital strategy and public relations. Visual Vibe Media bridges those disciplines with atmospheric craft and strategic discipline so every brand touchpoint feels unmistakable.</p>',
            'layout_variant' => 'image-left',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'dark'],
            'sort_order' => 3,
        ]);
        $this->assignMediaByKey($story, 'page-section', MediaCollection::Featured, '08b-about-8a1b942e051cfa9f', 'Cinematic film studio camera and lighting gear in golden light');

        // 04 Vision & Mission
        $vm = $this->createPageSection($about, [
            'section_key' => 'vision-mission',
            'section_type' => SectionType::MissionVision,
            'internal_label' => 'Vision & Mission',
            'eyebrow' => 'PURPOSE & DIRECTION',
            'heading' => 'Guided by Shared Vision and Practical Craft',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 4,
        ]);
        $vm->items()->create([
            'item_type' => SectionItemType::Feature,
            'title' => 'Our Vision',
            'subtitle' => 'VISION',
            'description' => 'To bring creativity, strategy and media together in ways that make brands more visible, meaningful and connected.',
            'icon_key' => 'eye',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
        $vm->items()->create([
            'item_type' => SectionItemType::Feature,
            'title' => 'Our Mission',
            'subtitle' => 'MISSION',
            'description' => 'To develop thoughtful creative communication and coordinated media solutions that help businesses express their identity and connect with their audiences.',
            'icon_key' => 'compass',
            'sort_order' => 2,
            'is_enabled' => true,
        ]);

        // 05 Business Verticals (consistent with Homepage verticals)
        $verticals = $this->createPageSection($about, [
            'section_key' => 'about-business-verticals',
            'section_type' => SectionType::BusinessVerticals,
            'internal_label' => 'Our Three Business Verticals',
            'eyebrow' => 'THREE DISCIPLINES',
            'heading' => 'Digital Strategy. Creative Media. Entertainment Promotions.',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'graphite'],
            'sort_order' => 5,
        ]);
        foreach ([
            ['01', 'Digital Marketing', 'trending-up', 'Strategic digital communication, audience engagement, influencer marketing and performance marketing.', '/services/digital-marketing'],
            ['02', 'Creative Media', 'palette', 'Branding, creative designing, video production, content creation, podcast and media production.', '/services/video-production-content-creation'],
            ['03', 'Film & Entertainment', 'film', 'Film promotions, entertainment publicity and promotional communication across the release lifecycle.', '/film-promotions'],
        ] as $idx => [$num, $title, $icon, $desc, $url]) {
            $verticals->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => $num,
                'description' => $desc,
                'icon_key' => $icon,
                'link_label' => 'Explore Discipline',
                'link_url' => $url,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 06 Core Values & Creative Philosophy
        $values = $this->createPageSection($about, [
            'section_key' => 'core-values',
            'section_type' => SectionType::CoreValues,
            'internal_label' => 'Creative Philosophy & Values',
            'eyebrow' => 'CREATIVE PHILOSOPHY & VALUES',
            'heading' => 'Principles Behind Every Engagement',
            'layout_variant' => 'numbered',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 6,
        ]);
        foreach ([
            ['Creativity With Purpose', 'lightbulb', 'Design and storytelling directed at real brand meaning rather than surface decoration.'],
            ['Strategic Thinking', 'compass', 'Positioning decisions grounded in audience comprehension and communication clarity.'],
            ['Meaningful Storytelling', 'book-open', 'Visuals and messaging engineered to earn genuine attention and recall.'],
            ['Collaborative Partnership', 'handshake', 'Open, responsive communication with founders, marketing teams and film units.'],
            ['Attention to Detail', 'sparkles', 'Disciplined typography, framing, color treatment and editorial accuracy.'],
            ['Continuous Improvement', 'trending-up', 'Measured learning from real audience reception to sharpen each cycle.'],
        ] as $idx => [$title, $icon, $desc]) {
            $values->items()->create([
                'item_type' => SectionItemType::Value,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => $icon,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 07 Working Approach
        $process = $this->createPageSection($about, [
            'section_key' => 'about-working-approach',
            'section_type' => SectionType::WorkingProcess,
            'internal_label' => 'Our Working Approach',
            'eyebrow' => 'HOW WE WORK',
            'heading' => 'From Discovery to Cohesive Execution',
            'theme_variant' => Theme::Dark,
            'configuration' => ['surface_theme' => 'dark'],
            'sort_order' => 7,
        ]);
        foreach ([
            ['Immersion & Discovery', 'Listen carefully to brand context, audience realities and campaign ambitions.'],
            ['Strategic Positioning', 'Define core narratives, channel priorities and visual creative territories.'],
            ['Multidisciplinary Creation', 'Align designers, production teams, copywriters and campaign planners seamlessly.'],
            ['Coordinated Rollout', 'Deploy assets and communications cleanly across digital, creator, paid and PR channels.'],
            ['Review & Refinement', 'Evaluate verified campaign signals and refine future creative momentum.'],
        ] as $idx => [$title, $desc]) {
            $process->items()->create([
                'item_type' => SectionItemType::Step,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 08 Creative Capabilities (no fictional team bios/portraits)
        $capabilities = $this->createPageSection($about, [
            'section_key' => 'creative-capabilities',
            'section_type' => SectionType::Capabilities,
            'internal_label' => 'Multidisciplinary Creative Capabilities',
            'eyebrow' => 'CAPABILITIES',
            'heading' => 'Design, Production, Digital Strategy & Publicity Under One Roof',
            'description' => 'Our creative teams unite visual brand direction, digital communication, studio production and entertainment promotion without handoff friction.',
            'layout_variant' => 'image-right',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 8,
        ]);
        $this->assignMediaByKey($capabilities, 'page-section', MediaCollection::Featured, '08b-about-f821c65e047900cc', 'Creative production editing suite in warm ambient lighting');
        foreach ([
            ['Brand & Design Direction', 'palette', 'Visual identities, guidelines, campaign artwork and print collateral.'],
            ['Film, Video & Podcast Production', 'video', 'Concept-to-post visual storytelling and studio media conversations.'],
            ['Digital & Paid Growth', 'trending-up', 'Organic social, SEO visibility and objective-led paid campaigns.'],
            ['PR & Entertainment Releases', 'megaphone', 'Publicity, N-HOUSE PR voice stewardship and film release campaigns.'],
        ] as $idx => [$title, $icon, $desc]) {
            $capabilities->items()->create([
                'item_type' => SectionItemType::Feature,
                'title' => $title,
                'subtitle' => sprintf('0%d', $idx + 1),
                'description' => $desc,
                'icon_key' => $icon,
                'sort_order' => $idx + 1,
                'is_enabled' => true,
            ]);
        }

        // 09 Optional Social Proof placeholder
        $this->createPageSection($about, [
            'section_key' => 'about-social-proof',
            'section_type' => SectionType::ClientLogos,
            'internal_label' => 'Approved Collaborations',
            'eyebrow' => 'COLLABORATIONS',
            'heading' => 'Approved Client & Partner Perspectives',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'light'],
            'sort_order' => 9,
        ]);

        // 10 Final CTA
        $cta = $this->createPageSection($about, [
            'section_key' => 'about-cta',
            'section_type' => SectionType::Cta,
            'internal_label' => 'About Page Enquiry CTA',
            'eyebrow' => 'WORK WITH US',
            'heading' => "Let's Build Something",
            'description' => 'Whether launching a brand identity, digital campaign or entertainment release, start a conversation with Visual Vibe Media.',
            'theme_variant' => Theme::Light,
            'configuration' => ['surface_theme' => 'champagne', 'highlighted_phrase' => 'Unmistakable.'],
            'sort_order' => 10,
        ]);
        $this->assignMediaByKey($cta, 'page-section', MediaCollection::Featured, '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background');
        $cta->items()->create([
            'item_type' => SectionItemType::Cta,
            'title' => 'Start a Project',
            'link_label' => 'Start a Project',
            'link_url' => '/contact',
            'sort_order' => 1,
            'is_enabled' => true,
        ]);
    }

    private function seedServicesOverviewPage(?FaqCategory $servicesCategory): void
    {
        $page = Page::query()->where('slug', 'services')->first();
        if ($page === null) {
            $page = Page::create([
                'title' => 'Services',
                'slug' => 'services',
                'page_type' => PageType::Services,
                'template_key' => 'services-index',
                'status' => PublicationStatus::Draft,
            ]);
        }

        if ($page->seo()->doesntExist()) {
            SeoMetadata::create([
                'seoable_type' => 'page',
                'seoable_id' => $page->id,
                'meta_title' => 'Services | Visual Vibe Media — Digital Marketing, Creative Media & PR',
                'meta_description' => 'Explore Visual Vibe Media services across digital marketing, influencer collaborations, film promotions, video production, branding, performance marketing, podcasts and PR.',
                'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/services',
                'og_title' => 'Our Services — Creative Solutions. Built Around Your Brand.',
                'og_description' => 'Nine integrated capabilities spanning digital strategy, creative production and entertainment publicity.',
                'robots_index' => true,
                'robots_follow' => true,
                'include_in_sitemap' => true,
                'sitemap_priority' => 0.9,
                'sitemap_change_frequency' => SitemapFrequency::Monthly,
            ]);
        }

        if (! $page->sections()->exists()) {
            $hero = $this->createPageSection($page, [
                'section_key' => 'services-hero',
                'section_type' => SectionType::Hero,
                'internal_label' => 'Services Overview Hero',
                'eyebrow' => 'OUR SERVICES',
                'heading' => 'Creative Solutions.',
                'description' => 'An integrated range of digital marketing, creative production and entertainment promotion services designed around the communication needs of modern businesses.',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'dark', 'highlighted_phrase' => 'Built Around Your Brand.'],
                'sort_order' => 1,
            ]);
            $this->assignMediaByKey($hero, 'page-section', MediaCollection::Hero, '08c-services-9c662709a50fd9fd', 'Visual Vibe Media creative services studio');
            $hero->items()->create([
                'item_type' => SectionItemType::Cta,
                'title' => 'Discuss Your Project',
                'link_label' => 'Discuss Your Project',
                'link_url' => '/contact',
                'sort_order' => 1,
                'is_enabled' => true,
            ]);

            $this->createPageSection($page, [
                'section_key' => 'services-intro',
                'section_type' => SectionType::Introduction,
                'internal_label' => 'Integrated Approach Intro',
                'eyebrow' => 'INTEGRATED APPROACH',
                'heading' => 'Nine Specialized Capabilities Connected Under One Vision',
                'description' => 'Engage an individual discipline or unite branding, production, digital strategy and publicity around a shared roadmap.',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'light'],
                'sort_order' => 2,
            ]);

            $this->createPageSection($page, [
                'section_key' => 'services-catalog',
                'section_type' => SectionType::ServicesGrid,
                'internal_label' => 'Complete Nine-Service Catalog',
                'eyebrow' => 'SERVICE CATALOG',
                'heading' => 'Explore Our Nine Core Services',
                'description' => 'Select any capability below to explore deliverables, working approach and relevant sector applications.',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'light'],
                'sort_order' => 3,
            ]);

            $process = $this->createPageSection($page, [
                'section_key' => 'services-process',
                'section_type' => SectionType::WorkingProcess,
                'internal_label' => 'How We Work',
                'eyebrow' => 'HOW WE WORK',
                'heading' => 'Consistent Rigor Across Every Discipline',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'graphite'],
                'sort_order' => 4,
            ]);
            foreach ([
                ['Strategic Immersion', 'Align closely on audience context, brand voice and practical business goals.'],
                ['Coordinated Scope', 'Select the exact mix of creative, digital, production or publicity capabilities needed.'],
                ['Crafted Execution', 'Produce cohesive visual assets, content calendars and media assets without silos.'],
                ['Review & Momentum', 'Track real audience signals and refine creative direction across milestones.'],
            ] as $idx => [$title, $desc]) {
                $process->items()->create([
                    'item_type' => SectionItemType::Step,
                    'title' => $title,
                    'subtitle' => sprintf('0%d', $idx + 1),
                    'description' => $desc,
                    'sort_order' => $idx + 1,
                    'is_enabled' => true,
                ]);
            }

            $this->createPageSection($page, [
                'section_key' => 'services-industries',
                'section_type' => SectionType::IndustriesGrid,
                'internal_label' => 'Relevant Industries Bridge',
                'eyebrow' => 'SECTOR APPLICATIONS',
                'heading' => 'Industries We Support',
                'description' => 'See how these capabilities come together for specific markets.',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'dark'],
                'sort_order' => 5,
            ]);

            $this->createPageSection($page, [
                'section_key' => 'services-faqs',
                'section_type' => SectionType::Faqs,
                'internal_label' => 'Service FAQs',
                'eyebrow' => 'QUESTIONS ANSWERED',
                'heading' => 'Frequently Asked Questions',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'light'],
                'sort_order' => 6,
            ]);

            $cta = $this->createPageSection($page, [
                'section_key' => 'services-cta',
                'section_type' => SectionType::Cta,
                'internal_label' => 'Services Page CTA',
                'eyebrow' => 'START A PROJECT',
                'heading' => 'Not Sure Which Mix Fits Best?',
                'description' => 'Share your brand goals and we will recommend a focused scope across design, media, digital or PR.',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'champagne', 'highlighted_phrase' => 'Let Us Scope Together.'],
                'sort_order' => 7,
            ]);
            $this->assignMediaByKey($cta, 'page-section', MediaCollection::Featured, '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background');
            $cta->items()->create([
                'item_type' => SectionItemType::Cta,
                'title' => 'Discuss Your Requirements',
                'link_label' => 'Discuss Your Requirements',
                'link_url' => '/contact',
                'sort_order' => 1,
                'is_enabled' => true,
            ]);
        }

        $this->seedEntityFaqs($page, 'page', $servicesCategory, [
            [
                'question' => 'Can we engage Visual Vibe Media for multiple services together?',
                'answer' => '<p>Yes. Many clients combine Creative Designing &amp; Branding, Video Production, Digital Marketing or PR so all channels tell one coherent brand story.</p>',
            ],
            [
                'question' => 'How are timelines and budgets discussed for a service project?',
                'answer' => '<p>Every scope depends on deliverables, production requirements and campaign window. After an initial brief, we share a transparent proposal outlining clear phases and milestones.</p>',
            ],
        ]);
    }

    private function seedIndustriesOverviewPage(?FaqCategory $industriesCategory): void
    {
        $page = Page::query()->where('slug', 'industries')->first();
        if ($page === null) {
            $page = Page::create([
                'title' => 'Industries',
                'slug' => 'industries',
                'page_type' => PageType::Industries,
                'template_key' => 'industries-index',
                'status' => PublicationStatus::Draft,
            ]);
        }

        if ($page->seo()->doesntExist()) {
            SeoMetadata::create([
                'seoable_type' => 'page',
                'seoable_id' => $page->id,
                'meta_title' => 'Industries We Serve | Visual Vibe Media',
                'meta_description' => 'Discover how Visual Vibe Media shapes creative, digital marketing, media production and publicity strategies for Film & Entertainment, Real Estate, Fashion, Food, Corporate and Consumer Brands.',
                'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/industries',
                'og_title' => 'Industries We Serve — Different Industries. One Creative Vision.',
                'og_description' => 'Tailored brand communication, visual production and digital visibility across six core industries.',
                'robots_index' => true,
                'robots_follow' => true,
                'include_in_sitemap' => true,
                'sitemap_priority' => 0.9,
                'sitemap_change_frequency' => SitemapFrequency::Monthly,
            ]);
        }

        if (! $page->sections()->exists()) {
            $hero = $this->createPageSection($page, [
                'section_key' => 'industries-hero',
                'section_type' => SectionType::Hero,
                'internal_label' => 'Industries Overview Hero',
                'eyebrow' => 'INDUSTRIES WE SERVE',
                'heading' => 'Different Industries.',
                'description' => 'Every industry has its own audience, challenges and communication needs. We bring creative strategy and media together to develop an approach around those requirements.',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'dark', 'highlighted_phrase' => 'One Creative Vision.'],
                'sort_order' => 1,
            ]);
            $this->assignMediaByKey($hero, 'page-section', MediaCollection::Hero, '08f-industries-56aeb5f7adc99779', 'Luxury architectural boulevard at blue hour');
            $hero->items()->create([
                'item_type' => SectionItemType::Cta,
                'title' => 'Discuss Your Sector Goals',
                'link_label' => 'Discuss Your Sector Goals',
                'link_url' => '/contact',
                'sort_order' => 1,
                'is_enabled' => true,
            ]);

            $this->createPageSection($page, [
                'section_key' => 'industries-catalog',
                'section_type' => SectionType::IndustriesGrid,
                'internal_label' => 'Six Core Industries',
                'eyebrow' => 'SIX SPECIALIZED SECTORS',
                'heading' => 'Sector-Tailored Creative & Media Perspective',
                'description' => 'Select a sector below to review industry communication hurdles, opportunities and relevant agency capabilities.',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'light'],
                'sort_order' => 2,
            ]);

            $approach = $this->createPageSection($page, [
                'section_key' => 'industries-approach',
                'section_type' => SectionType::Capabilities,
                'internal_label' => 'Industry-Focused Creative Approach',
                'eyebrow' => 'SECTOR METHODOLOGY',
                'heading' => 'Built Around Audience Nuance, Not Generic Templates',
                'layout_variant' => 'numbered',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'graphite'],
                'sort_order' => 3,
            ]);
            foreach ([
                ['Audience Empathy', 'users', 'Understanding how buyers, diners, viewers or stakeholders evaluate trust in your sector.'],
                ['Visual Differentiation', 'palette', 'Establishing art direction that stands unmistakably above category clichés.'],
                ['Connected Channel Choice', 'compass', 'Recommending only the creative, digital or publicity disciplines your market truly rewards.'],
            ] as $idx => [$title, $icon, $desc]) {
                $approach->items()->create([
                    'item_type' => SectionItemType::Feature,
                    'title' => $title,
                    'subtitle' => sprintf('0%d', $idx + 1),
                    'description' => $desc,
                    'icon_key' => $icon,
                    'sort_order' => $idx + 1,
                    'is_enabled' => true,
                ]);
            }

            $this->createPageSection($page, [
                'section_key' => 'industries-services',
                'section_type' => SectionType::ServicesGrid,
                'internal_label' => 'Cross-Sector Capabilities',
                'eyebrow' => 'CAPABILITIES IN ACTION',
                'heading' => 'Core Services Supporting These Industries',
                'theme_variant' => Theme::Dark,
                'configuration' => ['surface_theme' => 'dark'],
                'sort_order' => 4,
            ]);

            $this->createPageSection($page, [
                'section_key' => 'industries-faqs',
                'section_type' => SectionType::Faqs,
                'internal_label' => 'Industry FAQs',
                'eyebrow' => 'COMMON QUESTIONS',
                'heading' => 'Industry Engagement Questions',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'light'],
                'sort_order' => 5,
            ]);

            $cta = $this->createPageSection($page, [
                'section_key' => 'industries-cta',
                'section_type' => SectionType::Cta,
                'internal_label' => 'Industries Page CTA',
                'eyebrow' => 'NEXT STEP',
                'heading' => 'Have a Sector-Specific',
                'description' => 'Tell us about your market context and launch schedule to explore relevant service combinations.',
                'theme_variant' => Theme::Light,
                'configuration' => ['surface_theme' => 'champagne', 'highlighted_phrase' => 'Brief in Mind?'],
                'sort_order' => 6,
            ]);
            $this->assignMediaByKey($cta, 'page-section', MediaCollection::Featured, '08j-section-backgrounds-c5b2229e8ed07072', 'Champagne gold satin texture background');
            $cta->items()->create([
                'item_type' => SectionItemType::Cta,
                'title' => 'Start a Sector Conversation',
                'link_label' => 'Start a Sector Conversation',
                'link_url' => '/contact',
                'sort_order' => 1,
                'is_enabled' => true,
            ]);
        }

        $this->seedEntityFaqs($page, 'page', $industriesCategory, [
            [
                'question' => 'Do we need to fit strictly into one industry category to work together?',
                'answer' => '<p>Not at all. These six sectors capture our core creative and promotional focus, and we adapt our strategy and production workflows to businesses operating across overlapping spaces.</p>',
            ],
            [
                'question' => 'How do you combine services differently across industries?',
                'answer' => '<p>A real estate launch may pair identity design, architectural film and performance marketing, while an entertainment project combines creator waves, social video and media publicity.</p>',
            ],
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function createPageSection(Page $page, array $attributes): PageSection
    {
        return $page->sections()->create($attributes + ['is_enabled' => true]);
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faqs
     */
    private function seedEntityFaqs(Page|Service|Industry $owner, string $alias, ?FaqCategory $category, array $faqs): void
    {
        if ($owner->faqAssignments()->exists()) {
            return;
        }

        foreach ($faqs as $idx => $entry) {
            $faq = Faq::query()->where('question', $entry['question'])->first();
            if ($faq === null) {
                $faq = Faq::create([
                    'faq_category_id' => $category?->id,
                    'question' => $entry['question'],
                    'answer' => $entry['answer'],
                    'is_featured' => false,
                    'status' => PublicationStatus::Draft,
                    'sort_order' => $idx + 1,
                ]);
            }

            FaqAssignment::firstOrCreate(
                [
                    'faq_id' => $faq->id,
                    'assignable_type' => $alias,
                    'assignable_id' => $owner->getKey(),
                ],
                ['sort_order' => $idx + 1],
            );
        }
    }

    private function assignMediaByKey(
        Page|PageSection|Service|Industry $owner,
        string $alias,
        MediaCollection $collection,
        string $assetKey,
        string $altText,
    ): void {
        /** @var MediaAsset|null $asset */
        $asset = MediaAsset::query()->where('asset_key', $assetKey)->first();
        if ($asset === null) {
            return;
        }

        if (! is_string($asset->alt_text) || trim($asset->alt_text) === '') {
            $asset->forceFill(['alt_text' => $altText])->save();
        }

        MediaAssignment::firstOrCreate(
            [
                'assignable_type' => $alias,
                'assignable_id' => $owner->getKey(),
                'collection_key' => $collection->value,
                'media_asset_id' => $asset->id,
            ],
            [
                'sort_order' => 0,
                'alt_text_override' => $altText,
            ],
        );
    }
}
