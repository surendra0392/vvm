<?php

namespace Database\Seeders;

use App\Enums\MediaCollection;
use App\Enums\PageType;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\SitemapFrequency;
use App\Enums\Theme;
use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\FaqCategory;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\SeoMetadata;
use App\Models\Setting;
use App\Support\Crm\EnquiryFormSchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent foundational seeder for the public Contact & Enquiry experience (`pages.slug = contact`).
 *
 * Non-destructive guarantees:
 * - Preserves existing administrator edits, existing sections, published revisions, and settings values.
 * - Keeps `pages.slug = 'contact'` and all 7 proposed FAQs in `draft` status, and keeps `08H-02` `private`.
 * - Seeds ZERO fake customer enquiries or synthetic CRM records.
 */
class ContactPageSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            /** @var Page $page */
            $page = Page::query()
                ->where('page_type', PageType::Contact->value)
                ->orWhere('slug', 'contact')
                ->first() ?? Page::create([
                    'title' => 'Contact Us',
                    'slug' => 'contact',
                    'page_type' => PageType::Contact,
                    'template_key' => 'contact',
                    'excerpt' => 'Connect with Visual Vibe Media to discuss digital marketing, branding, media production, influencer collaborations or film promotion requirements.',
                    'status' => 'draft',
                ]);

            if (! is_string($page->excerpt) || trim($page->excerpt) === '') {
                $page->forceFill([
                    'excerpt' => 'Connect with Visual Vibe Media to discuss digital marketing, branding, media production, influencer collaborations or film promotion requirements.',
                ])->save();
            }

            if ($page->seo()->doesntExist()) {
                SeoMetadata::create([
                    'seoable_type' => 'page',
                    'seoable_id' => $page->id,
                    'meta_title' => 'Contact Us | Visual Vibe Media',
                    'meta_description' => 'Get in touch with Visual Vibe Media to discuss digital marketing, creative branding, media production, influencer marketing and film promotion requirements.',
                    'canonical_url' => rtrim(config()->string('site.canonical_url'), '/').'/contact',
                    'og_title' => 'Contact Us | Visual Vibe Media',
                    'og_description' => 'Start a conversation with Visual Vibe Media for brand strategy, digital campaigns, media production and film promotions.',
                    'robots_index' => true,
                    'robots_follow' => true,
                    'include_in_sitemap' => true,
                    'sitemap_priority' => 0.85,
                    'sitemap_change_frequency' => SitemapFrequency::Monthly,
                ]);
            }

            /** @var list<array<string, mixed>> $sections */
            $sections = [
                [
                    'section_key' => 'contact-hero',
                    'section_type' => SectionType::Hero,
                    'eyebrow' => 'CONTACT VISUAL VIBE MEDIA',
                    'heading' => 'Great Ideas Begin',
                    'subheading' => 'BRAND STRATEGY · MEDIA PRODUCTION · FILM PROMOTIONS',
                    'description' => "Tell us what you want to achieve. Whether you are building a brand, planning a digital campaign, creating media content or promoting a film, let's explore the possibilities together.",
                    'theme_variant' => Theme::Dark,
                    'configuration' => [
                        'highlighted_phrase' => 'With a Conversation.',
                        'hero_variant' => 'compact',
                        'secondary_cta_label' => 'Email Us',
                        'secondary_cta_url' => 'mailto:info@visualvibemedia.in',
                    ],
                    'sort_order' => 1,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Cta,
                            'title' => 'Start a Project',
                            'link_label' => 'Start a Project',
                            'link_url' => '/contact#enquiry-form',
                            'sort_order' => 1,
                        ],
                    ],
                    'media' => [
                        [
                            'collection' => MediaCollection::Hero,
                            'asset_key' => '08h-portfolio-contact-0a5ada425e1b820f',
                            'alt' => 'Architectural studio lounge welcoming prospective clients and film production teams to Visual Vibe Media',
                        ],
                    ],
                ],
                [
                    'section_key' => 'contact-introduction',
                    'section_type' => SectionType::Introduction,
                    'eyebrow' => 'START A CONVERSATION',
                    'heading' => 'Choose the Right Way to',
                    'description' => 'Select the enquiry type that best matches your requirement. Share only the details you are ready to discuss so our team can prepare for a focused, productive conversation.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Reach Our Team.'],
                    'sort_order' => 2,
                ],
                [
                    'section_key' => 'contact-enquiry-form',
                    'section_type' => SectionType::EnquiryForm,
                    'eyebrow' => 'SHARE YOUR BRIEF',
                    'heading' => 'Send Us an',
                    'description' => 'Choose a General, Project & Service, Film Promotion or Business Partnership enquiry below. Required fields adapt cleanly to your selection.',
                    'theme_variant' => Theme::Light,
                    'configuration' => [
                        'highlighted_phrase' => 'Enquiry.',
                        'success_heading' => 'Thank You for Reaching Out.',
                        'success_description' => 'Your enquiry has been received successfully. Our team will review your requirements and contact you.',
                    ],
                    'sort_order' => 3,
                ],
                [
                    'section_key' => 'contact-information',
                    'section_type' => SectionType::ContactInformation,
                    'eyebrow' => 'DIRECT CONTACT',
                    'heading' => 'Direct Studio',
                    'description' => 'Prefer to reach out directly? Use the verified contact details below for business enquiries, production discussions and collaboration requests.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'Channels.'],
                    'sort_order' => 4,
                ],
                [
                    'section_key' => 'contact-process',
                    'section_type' => SectionType::WorkingProcess,
                    'eyebrow' => 'WHAT HAPPENS NEXT',
                    'heading' => 'How We Review',
                    'description' => 'Every enquiry is logged securely in our internal team workspace so the relevant strategists and producers can review your objectives before connecting.',
                    'theme_variant' => Theme::Dark,
                    'configuration' => ['highlighted_phrase' => 'Your Enquiry.'],
                    'sort_order' => 5,
                    'items' => [
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Share Your Requirements',
                            'subtitle' => 'Step 01',
                            'description' => 'Submit your enquiry details, objectives, industry or film campaign stage through the form.',
                            'sort_order' => 1,
                        ],
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Our Team Reviews Your Enquiry',
                            'subtitle' => 'Step 02',
                            'description' => 'The relevant creative, digital, or film promotions lead reviews your brief and background context.',
                            'sort_order' => 2,
                        ],
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Discuss Your Project',
                            'subtitle' => 'Step 03',
                            'description' => 'We connect using your preferred contact method to understand scope, timelines and creative priorities.',
                            'sort_order' => 3,
                        ],
                        [
                            'item_type' => SectionItemType::Step,
                            'title' => 'Define the Next Steps',
                            'subtitle' => 'Step 04',
                            'description' => 'Together we shape the recommended deliverables, roadmap and commercial proposal for your team.',
                            'sort_order' => 4,
                        ],
                    ],
                ],
                [
                    'section_key' => 'contact-faqs',
                    'section_type' => SectionType::Faqs,
                    'eyebrow' => 'ENQUIRY GUIDANCE',
                    'heading' => 'Frequently Asked',
                    'description' => 'Helpful answers on preparing your brief, selecting multiple services, film campaign confidentiality and what follows submission.',
                    'theme_variant' => Theme::Light,
                    'configuration' => ['highlighted_phrase' => 'Questions.'],
                    'sort_order' => 6,
                ],
            ];

            foreach ($sections as $def) {
                $existingSection = PageSection::query()
                    ->where('page_id', $page->id)
                    ->where('section_key', $def['section_key'])
                    ->first();

                if ($existingSection !== null) {
                    continue;
                }

                $section = PageSection::create([
                    'page_id' => $page->id,
                    'section_key' => $def['section_key'],
                    'section_type' => $def['section_type'],
                    'internal_label' => $def['heading'] ?? $def['section_key'],
                    'eyebrow' => $def['eyebrow'] ?? null,
                    'heading' => $def['heading'] ?? null,
                    'subheading' => $def['subheading'] ?? null,
                    'description' => $def['description'] ?? null,
                    'layout_variant' => $def['layout_variant'] ?? null,
                    'theme_variant' => $def['theme_variant'],
                    'configuration' => $def['configuration'] ?? null,
                    'sort_order' => $def['sort_order'],
                    'is_enabled' => true,
                ]);

                /** @var list<array<string, mixed>> $itemsDef */
                $itemsDef = is_array($def['items'] ?? null) ? array_values($def['items']) : [];
                foreach ($itemsDef as $itemDef) {
                    $section->items()->create([
                        'item_type' => $itemDef['item_type'],
                        'title' => $itemDef['title'],
                        'subtitle' => $itemDef['subtitle'] ?? null,
                        'description' => $itemDef['description'] ?? null,
                        'icon_key' => $itemDef['icon_key'] ?? null,
                        'link_label' => $itemDef['link_label'] ?? null,
                        'link_url' => $itemDef['link_url'] ?? null,
                        'configuration' => $itemDef['configuration'] ?? null,
                        'sort_order' => $itemDef['sort_order'],
                        'is_enabled' => true,
                    ]);
                }

                /** @var list<array<string, mixed>> $mediaDefList */
                $mediaDefList = is_array($def['media'] ?? null) ? array_values($def['media']) : [];
                foreach ($mediaDefList as $idx => $mediaDef) {
                    $asset = MediaAsset::query()->where('asset_key', $mediaDef['asset_key'])->first();
                    if ($asset !== null) {
                        MediaAssignment::firstOrCreate(
                            [
                                'assignable_type' => 'page-section',
                                'assignable_id' => $section->id,
                                'media_asset_id' => $asset->id,
                                'collection_key' => $mediaDef['collection']->value,
                            ],
                            [
                                'sort_order' => $idx + 1,
                                'alt_text_override' => $mediaDef['alt'],
                            ],
                        );
                    }
                }
            }

            /** @var FaqCategory $faqCategory */
            $faqCategory = FaqCategory::query()->firstOrCreate(
                ['slug' => 'project-enquiries'],
                ['name' => 'Project Enquiries', 'description' => 'Frequently asked questions regarding enquiries and project onboarding.'],
            );

            $proposedFaqs = [
                [
                    'question' => 'What information should I provide when submitting an enquiry?',
                    'answer' => '<p>Share your name, at least one contact method (email or phone number), and a concise summary of your objectives or campaign timeline. If specific details are not finalized yet, that can be explored during our discussion.</p>',
                ],
                [
                    'question' => 'Can I request multiple services in a single enquiry?',
                    'answer' => '<p>Yes. Under Project / Service Enquiry, you can select one primary service as well as any additional Visual Vibe Media capabilities needed for your campaign.</p>',
                ],
                [
                    'question' => 'Do I need a finalized project budget before reaching out?',
                    'answer' => '<p>No. You may select an indicative qualification range or choose "Not Decided / Discuss With Us" so we can understand your priorities first before preparing a formal scope and commercial proposal.</p>',
                ],
                [
                    'question' => 'Can I enquire about an upcoming film with a working title?',
                    'answer' => '<p>Yes. The Film Promotion Enquiry accepts working titles and optional release dates, and keeps all submitted film information private inside our internal CRM without creating any public listings.</p>',
                ],
                [
                    'question' => 'How are project requirements discussed after submission?',
                    'answer' => '<p>Once your enquiry is recorded, the appropriate team lead reviews your submission and reaches out via your preferred contact method to schedule an initial project conversation.</p>',
                ],
                [
                    'question' => 'What happens after I submit the contact form?',
                    'answer' => '<p>You receive a unique enquiry reference on screen immediately, and an acknowledgement email is queued when an email address is provided. Please retain your reference for follow-up correspondence.</p>',
                ],
                [
                    'question' => 'How can I share supporting briefs or additional documents later?',
                    'answer' => '<p>Quote your enquiry reference when replying to our team or emailing <a href="mailto:info@visualvibemedia.in">info@visualvibemedia.in</a> so any supporting documents can be attached privately to your CRM record.</p>',
                ],
            ];

            foreach ($proposedFaqs as $idx => $faqDef) {
                $faq = Faq::query()->firstOrCreate(
                    ['question' => $faqDef['question']],
                    [
                        'faq_category_id' => $faqCategory->id,
                        'answer' => $faqDef['answer'],
                        'status' => 'draft',
                        'sort_order' => $idx + 1,
                    ],
                );

                FaqAssignment::query()->firstOrCreate(
                    [
                        'faq_id' => $faq->id,
                        'assignable_type' => 'page',
                        'assignable_id' => $page->id,
                    ],
                    ['sort_order' => $idx + 1],
                );
            }

            // Initialize consent_version and controlled form config ONLY when currently null (never overwrite admin edits).
            $consentSetting = Setting::query()->where('group', 'enquiries')->where('key', 'consent_version')->first();
            if ($consentSetting !== null && $consentSetting->value === null) {
                $consentSetting->forceFill(['value' => '2026-12-draft-v1'])->save();
            }

            $formConfigSetting = Setting::query()->where('group', 'enquiries')->where('key', 'public_form_configuration')->first();
            if ($formConfigSetting !== null && $formConfigSetting->value === null) {
                $formConfigSetting->forceFill([
                    'value' => [
                        'visible_enquiry_types' => EnquiryFormSchema::optionValues(EnquiryFormSchema::enquiryTypes()),
                        'general_subjects' => EnquiryFormSchema::generalSubjects(),
                        'project_timelines' => EnquiryFormSchema::projectTimelines(),
                        'film_languages' => EnquiryFormSchema::filmLanguages(),
                        'collaboration_types' => EnquiryFormSchema::collaborationTypes(),
                    ],
                ])->save();
            }
        });
    }
}
