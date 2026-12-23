<?php

use App\Enums\Confidentiality;
use App\Enums\EnquiryType;
use App\Enums\LeadStatus;
use App\Enums\Visibility;
use App\Jobs\SendEnquiryAdminNotificationJob;
use App\Jobs\SendEnquiryCustomerAcknowledgementJob;
use App\Mail\EnquiryAdminNotificationMail;
use App\Mail\EnquiryCustomerAcknowledgementMail;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryNotification;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\FilmEnquiryDetail;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use Database\Seeders\ContactPageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(HomepageSeeder::class);
    $this->seed(PublicCatalogSeeder::class);
    $this->seed(PortfolioPageSeeder::class);
    $this->seed(FilmPromotionsPageSeeder::class);
    $this->seed(ContactPageSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createPngFixtureForPhase09o(int $width = 32, int $height = 20): string
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09o_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

/** @param iterable<int, MediaAsset> $assets */
function attachAssetsBatchForPhase09o(iterable $assets, bool $makePublic = true): void
{
    $mediaService = app(MediaService::class);
    $file = createPngFixtureForPhase09o(32, 20);

    foreach ($assets as $asset) {
        $asset->clearMediaCollection('original');
        $asset->addMedia($file)
            ->preservingOriginal()
            ->usingFileName("{$asset->asset_key}.png")
            ->toMediaCollection('original', 'local');

        $asset->forceFill([
            'asset_status' => 'active',
            'visibility' => $makePublic ? Visibility::Public : Visibility::Private,
            'conversion_status' => 'ready',
            'width' => 32,
            'height' => 20,
        ])->save();

        if ($makePublic) {
            $mediaService->publishDeliveryCopy($asset);
        }
    }

    @unlink($file);
}

/**
 * @param  list<string>  $serviceSlugs
 * @param  list<string>  $industrySlugs
 */
function attachMediaAndPublishCatalogSubsetForPhase09o(Admin $admin, array $serviceSlugs = [], array $industrySlugs = []): Page
{
    $publisher = app(PublicationService::class);
    $services = $serviceSlugs !== [] ? Service::query()->whereIn('slug', $serviceSlugs)->get() : Service::all();
    $industries = $industrySlugs !== [] ? Industry::query()->whereIn('slug', $industrySlugs)->get() : Industry::all();
    $contactPage = Page::query()->where('slug', 'contact')->firstOrFail();

    $assetIds = [];
    foreach ([$services, $industries, [$contactPage]] as $group) {
        foreach ($group as $model) {
            if (method_exists($model, 'mediaAssignments')) {
                foreach ($model->mediaAssignments()->pluck('media_asset_id')->all() as $id) {
                    $assetIds[] = (int) $id;
                }
            }
            if (method_exists($model, 'sections')) {
                foreach ($model->sections()->with(['items.mediaAssignments', 'mediaAssignments'])->get() as $sec) {
                    foreach ($sec->mediaAssignments as $ma) {
                        $assetIds[] = (int) $ma->media_asset_id;
                    }
                    foreach ($sec->items as $item) {
                        foreach ($item->mediaAssignments as $ma) {
                            $assetIds[] = (int) $ma->media_asset_id;
                        }
                    }
                }
            }
        }
    }

    attachAssetsBatchForPhase09o(
        MediaAsset::query()->whereIn('id', array_values(array_unique($assetIds)))->get(),
        true,
    );

    foreach ($services as $svc) {
        $publisher->publish($svc->fresh(), $admin, null, true);
    }
    foreach ($industries as $ind) {
        $publisher->publish($ind->fresh(), $admin, null, true);
    }
    if ($serviceSlugs === [] && $industrySlugs === []) {
        foreach (Faq::query()->whereHas('faqCategory', fn ($q) => $q->where('slug', 'project-enquiries'))->get() as $faq) {
            $publisher->publish($faq->fresh(), $admin, null, true);
        }
    }

    $publisher->publish($contactPage->fresh(), $admin, null, true);

    return $contactPage->fresh();
}

/** @return array{submission_token: string, idempotency_key: string} */
function getContactSecurityTokens(mixed $testCase, string $url = '/contact'): array
{
    $security = ['submission_token' => '', 'idempotency_key' => ''];
    $testCase->get($url)
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$security): void {
            $props = $page->toArray()['props'] ?? [];
            $security = $props['contactPage']['security'] ?? $security;
        });

    return $security;
}

it('renders safe launch fallback when Contact page is draft, enforces private settings & 08H-02 isolation, and renders full preview for admins', function () {
    $super = $this->makeAdminWithRole('super-admin');

    Setting::query()
        ->where('group', 'enquiries')
        ->where('key', 'recipient_email')
        ->update(['value' => 'secret-crm-alerts@visualvibemedia.in']);

    // Direct /contact/thank-you without session receipt redirects safely to /contact
    $this->get('/contact/thank-you')->assertRedirect('/contact');

    $res = $this->get('/contact')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/contact/index')
            ->where('headerVariant', 'solid')
            ->where('contactPage.is_published', false)
            ->where('contactPage.has_hero', false)
            ->where('contactPage.sections', [])
            ->where('contactPage.faqs', [])
            ->where('contactPage.privacy.available', false)
            ->where('contactPage.privacy.is_draft_notice', true)
            ->where('seo.canonical', 'https://visualvibemedia.in/contact')
            ->where('publicSite.contact.email', 'info@visualvibemedia.in')
            ->missing('admin'));

    expect($res->getContent())
        ->not->toContain('secret-crm-alerts@visualvibemedia.in')
        ->not->toContain('08h-portfolio-contact-0a5ada425e1b820f');

    // Authorized admin preview exposes working draft + 08H-02 hero + noindex headers + disables submission tokens
    $contactPage = Page::query()->where('slug', 'contact')->firstOrFail();
    $contactHero = MediaAsset::query()->where('asset_key', '08h-portfolio-contact-0a5ada425e1b820f')->firstOrFail();
    attachAssetsBatchForPhase09o([$contactHero], false);

    $this->signInAdmin($super);
    $preview = $this->get("/admin/pages/{$contactPage->id}/preview")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pages/preview')
            ->where('contactPreview.is_preview', true)
            ->has('contactPreview.sections', 6)
            ->has('contactPreview.faqs', 7)
            ->where('contactPreview.security.submission_token', ''));

    expect($preview->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('private');
});

it('isolates post-publication Contact draft edits, resolves canonical URL across query params, and validates contextual preselection safely', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $contact = attachMediaAndPublishCatalogSubsetForPhase09o($super);

    // Post-publication draft mutation on Contact hero must NOT leak live!
    $hero = $contact->sections()->where('section_key', 'contact-hero')->firstOrFail();
    $hero->update(['heading' => 'UNPUBLISHED DRAFT HEADING']);

    $publicProject = PortfolioProject::factory()->create([
        'title' => 'Horizon Retail Launch',
        'slug' => 'horizon-retail-launch',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => false,
    ]);
    $realEstate = Industry::where('slug', 'real-estate')->firstOrFail();
    $digitalMarketing = Service::where('slug', 'digital-marketing')->firstOrFail();
    $publicProject->services()->attach($digitalMarketing->id, ['sort_order' => 1]);
    $publicProject->industries()->attach($realEstate->id, ['sort_order' => 1]);
    app(PublicationService::class)->publish($publicProject->fresh(), $super, null, true);

    PortfolioProject::factory()->create([
        'title' => 'Confidential Stealth Launch',
        'slug' => 'confidential-stealth-launch',
        'confidentiality_level' => Confidentiality::Confidential,
        'is_demo' => false,
    ]);

    $this->get('/contact?service=digital-marketing&industry=real-estate')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/contact/index')
            ->where('headerVariant', 'transparent')
            ->where('contactPage.is_published', true)
            ->where('contactPage.has_hero', true)
            ->where('contactPage.sections.0.heading', 'Great Ideas Begin')
            ->has('contactPage.services', 9)
            ->where('contactPage.services.8.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->has('contactPage.industries', 6)
            ->has('contactPage.faqs', 7)
            ->where('contactPage.context.initial_type', 'service')
            ->where('contactPage.context.initial_service_ids', [$digitalMarketing->id])
            ->where('contactPage.context.initial_industry_id', $realEstate->id)
            ->where('seo.canonical', 'https://visualvibemedia.in/contact'));

    // Confidential project reference in query params must NEVER disclose existence!
    $secretRes = $this->get('/contact?project=confidential-stealth-launch')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('contactPage.context.project', null)
            ->where('contactPage.context.initial_type', 'general'));

    expect($secretRes->getContent())->not->toContain('Confidential Stealth Launch');

    // Public project preselection & Film Promotions contextual preselection work cleanly
    $this->get('/contact?project=horizon-retail-launch')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('contactPage.context.project.title', 'Horizon Retail Launch')
            ->where('contactPage.context.initial_type', 'service'));

    $this->get('/contact?type=film_promotion&service=film-entertainment-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('contactPage.context.initial_type', 'film_promotion'));
});

it('submits General, multi-service Project, Contextual Portfolio, Phone-only Film Promotion, and Partnership enquiries with CRM persistence and mail queues', function () {
    $super = $this->makeAdminWithRole('super-admin');
    attachMediaAndPublishCatalogSubsetForPhase09o(
        $super,
        ['digital-marketing', 'creative-designing-branding', 'n-house-pr-public-relations', 'film-entertainment-promotions'],
        ['real-estate', 'film-entertainment'],
    );

    Setting::query()
        ->where('group', 'enquiries')
        ->where('key', 'recipient_email')
        ->update(['value' => 'leads-desk@visualvibemedia.in']);

    $branding = Service::where('slug', 'creative-designing-branding')->firstOrFail();
    $nhouse = Service::where('slug', 'n-house-pr-public-relations')->firstOrFail();
    $realEstate = Industry::where('slug', 'real-estate')->firstOrFail();

    Bus::fake();

    // 1. General Enquiry
    $t1 = getContactSecurityTokens($this);
    $this->post('/enquiries', [
        'enquiry_type' => 'general',
        'full_name' => 'Meera Nair',
        'email' => 'meera@example.test',
        'subject' => 'general_business',
        'message' => 'We would like an introduction to your branding and digital retainers.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $t1['submission_token'],
        'idempotency_key' => $t1['idempotency_key'],
        'source_page' => '/',
        'utm_source' => 'homepage_cta',
        // Attempted client tampering of protected CRM fields -> must be ignored!
        'status' => 'won',
        'priority' => 'urgent',
        'assigned_admin_id' => $super->id,
    ])->assertStatus(303)->assertRedirect('/contact/thank-you');

    $generalEnq = Enquiry::where('email', 'meera@example.test')->firstOrFail();
    expect($generalEnq->enquiry_type)->toBe(EnquiryType::General)
        ->and($generalEnq->status)->toBe(LeadStatus::New)
        ->and($generalEnq->priority->value)->toBe('normal')
        ->and($generalEnq->assigned_admin_id)->toBeNull()
        ->and($generalEnq->utm_source)->toBe('homepage_cta')
        ->and($generalEnq->statusHistory()->count())->toBe(1);

    Bus::assertDispatched(SendEnquiryCustomerAcknowledgementJob::class);
    Bus::assertDispatched(SendEnquiryAdminNotificationJob::class);

    // Thank You confirmation renders exact reference and sets noindex/no-store headers
    $thankYou = $this->get('/contact/thank-you')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/contact/thank-you')
            ->where('receipt.enquiry_reference', $generalEnq->enquiry_reference)
            ->where('receipt.email_acknowledgement_status', 'queued'));
    expect($thankYou->headers->get('Cache-Control'))->toContain('no-store');

    // 2. Multi-service Contextual Project Enquiry overriding preselected service while preserving context
    $t2 = getContactSecurityTokens($this, '/contact?service=digital-marketing&industry=real-estate');
    $this->post('/enquiries', [
        'enquiry_type' => 'service',
        'full_name' => 'Vikram Reddy',
        'email' => 'vikram@skyline.example.test',
        'phone' => '+91 9848011122',
        'project_name' => 'Skyline Towers Brand Campaign',
        'service_ids' => [$branding->id, $nhouse->id],
        'industry_id' => $realEstate->id,
        'project_objectives' => ['build_brand_awareness', 'generate_enquiries'],
        'budget_range_key' => '100k_250k',
        'project_timeline' => '1_to_3_months',
        'context_service' => 'digital-marketing',
        'context_industry' => 'real-estate',
        'source_page' => '/industries/real-estate',
        'message' => 'Need brand identity and PR launch support ahead of Q2 tower showcase.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $t2['submission_token'],
        'idempotency_key' => $t2['idempotency_key'],
    ])->assertStatus(303);

    $serviceEnq = Enquiry::where('email', 'vikram@skyline.example.test')->with('services')->firstOrFail();
    expect($serviceEnq->service_id)->toBe($branding->id)
        ->and($serviceEnq->services)->toHaveCount(2)
        ->and((float) $serviceEnq->budget_min)->toBe(100000.0)
        ->and((float) $serviceEnq->budget_max)->toBe(249999.99)
        ->and($serviceEnq->initial_context['context_service'])->toBe('digital-marketing');

    // 3. Phone-only Post-Release Film Promotion Enquiry (past release date allowed + customer ack skipped!)
    $t3 = getContactSecurityTokens($this, '/contact?type=film_promotion');
    $this->post('/enquiries', [
        'enquiry_type' => 'film_promotion',
        'full_name' => 'Surya Producer',
        'phone' => '+91 9848055566',
        'preferred_contact_method' => 'phone',
        'company_name' => 'Deccan Cinema Banner',
        'budget_range_key' => '250k_500k',
        'message' => 'Post-release theatrical & OTT amplification requirements across Telugu and Tamil.',
        'film_details' => [
            'film_title' => 'Untitled Action Drama 2026',
            'production_house' => 'Deccan Cinema Banner',
            'language' => 'telugu',
            'genre' => 'action',
            'film_status' => 'released',
            'release_type' => 'theatrical_release',
            'release_date' => '2025-11-14', // Past release date MUST succeed!
            'target_audience' => 'Pan-South theatrical and OTT digital audiences',
            'selected_stages' => ['post_release'],
            'selected_requirements' => ['meme_marketing', 'campaign_reporting'],
        ],
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $t3['submission_token'],
        'idempotency_key' => $t3['idempotency_key'],
    ])->assertStatus(303);

    $filmEnq = Enquiry::where('phone', '+91 9848055566')->with('filmDetails')->firstOrFail();
    expect($filmEnq->enquiry_type)->toBe(EnquiryType::FilmPromotion)
        ->and($filmEnq->filmDetails)->not->toBeNull()
        ->and($filmEnq->filmDetails->film_title)->toBe('Untitled Action Drama 2026')
        ->and($filmEnq->filmDetails->current_campaign_stage->value)->toBe('post_release')
        ->and(FilmCampaign::count())->toBe(0); // Never auto-creates public campaign!

    $custAck = $filmEnq->emailNotifications()->where('notification_type', EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT)->firstOrFail();
    expect($custAck->status)->toBe(EnquiryNotification::STATUS_SKIPPED);

    // 4. Partnership Enquiry never auto-creates verified Partner record
    $t4 = getContactSecurityTokens($this);
    $this->post('/enquiries', [
        'enquiry_type' => 'business_partnership',
        'full_name' => 'Ananya Studio',
        'email' => 'partners@ananya.example.test',
        'collaboration_type' => 'production_collaboration',
        'website_url' => 'https://ananyastudio.example.test',
        'message' => 'Exploring co-production and branded documentary collaboration opportunities.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $t4['submission_token'],
        'idempotency_key' => $t4['idempotency_key'],
    ])->assertStatus(303);

    expect(Enquiry::where('email', 'partners@ananya.example.test')->exists())->toBeTrue()
        ->and(Partner::count())->toBe(0);
});

it('enforces idempotent replay, rejects conflicting token reuse, enforces spam/honeypot/token/validation rules, and rolls back failed transactions', function () {
    config()->set('site.enquiry_limits.per_minute', 50);
    Bus::fake();
    $tokens = getContactSecurityTokens($this);

    $payload = [
        'enquiry_type' => 'general',
        'full_name' => 'Idempotent User',
        'email' => 'idempotent@example.test',
        'message' => 'Consistent message for idempotent replay test.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $tokens['submission_token'],
        'idempotency_key' => $tokens['idempotency_key'],
    ];

    $this->post('/enquiries', $payload)->assertStatus(303);
    expect(Enquiry::where('email', 'idempotent@example.test')->count())->toBe(1);

    // Exact replay with same token + idempotency_key returns existing receipt & adds ZERO duplicate enquiries or jobs!
    $this->post('/enquiries', $payload)->assertStatus(303);
    expect(Enquiry::where('email', 'idempotent@example.test')->count())->toBe(1);
    Bus::assertDispatchedTimes(SendEnquiryCustomerAcknowledgementJob::class, 1);

    // Reusing same idempotency_key with conflicting payload is rejected!
    $this->from('/contact')->post('/enquiries', [
        ...$payload,
        'message' => 'Completely different conflicting payload message.',
    ])->assertSessionHasErrors('submission_token');

    // Fresh tokens allow same email to submit another genuine enquiry
    $freshTokens = getContactSecurityTokens($this);
    $this->post('/enquiries', [
        ...$payload,
        'message' => 'Second legitimate distinct enquiry from the same contact.',
        'submission_token' => $freshTokens['submission_token'],
        'idempotency_key' => $freshTokens['idempotency_key'],
    ])->assertStatus(303);
    expect(Enquiry::where('email', 'idempotent@example.test')->count())->toBe(2);

    // Invalidating the session clears the receipt so /contact/thank-you redirects back to /contact cleanly
    app('session')->invalidate();
    $this->get('/contact/thank-you')
        ->assertRedirect('/contact');

    // Validation & security checks create ZERO records
    $beforeCount = Enquiry::count();
    $tSec = getContactSecurityTokens($this);

    // Honeypot filled
    $this->post('/enquiries', [
        ...$payload,
        'submission_token' => $tSec['submission_token'],
        'idempotency_key' => $tSec['idempotency_key'],
        'website_hp' => 'spam-bot.invalid',
    ])->assertSessionHasErrors('website_hp');

    // Missing both email & phone
    $this->post('/enquiries', [
        'enquiry_type' => 'general',
        'full_name' => 'No Contact Info',
        'message' => 'Valid message length but missing email and phone.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $tSec['submission_token'],
        'idempotency_key' => 'k-nocontact',
    ])->assertSessionHasErrors(['email', 'phone']);

    // Tampered submission_token
    $this->post('/enquiries', [
        ...$payload,
        'submission_token' => 'tampered.token',
        'idempotency_key' => 'k-tamper',
    ])->assertSessionHasErrors('submission_token');

    // HTTP (non-HTTPS) website URL + CRLF email header injection blocked
    $this->post('/enquiries', [
        'enquiry_type' => 'business_partnership',
        'full_name' => "Bad\r\nHeader",
        'email' => 'safe@example.test',
        'collaboration_type' => 'media_partnership',
        'website_url' => 'http://insecure.example.test',
        'message' => 'Testing header injection and insecure URL rejection.',
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $tSec['submission_token'],
        'idempotency_key' => 'k-hdr',
    ])->assertSessionHasErrors(['full_name', 'website_url']);

    expect(Enquiry::count())->toBe($beforeCount);

    // Atomic transaction rollback test: simulate FilmEnquiryDetail persistence throwing inside DB::transaction
    FilmEnquiryDetail::creating(static function (): void {
        throw new RuntimeException('Simulated child failure');
    });
    $tRollback = getContactSecurityTokens($this);
    try {
        $this->post('/enquiries', [
            'enquiry_type' => 'film_promotion',
            'full_name' => 'Rollback Test',
            'email' => 'rollback@example.test',
            'message' => 'Testing complete transaction rollback when child record fails.',
            'privacy_consent' => true,
            'consent_version' => '2026-12-draft-v1',
            'submission_token' => $tRollback['submission_token'],
            'idempotency_key' => $tRollback['idempotency_key'],
        ]);
    } catch (Throwable) {
        // Expected rollback exception
    } finally {
        FilmEnquiryDetail::flushEventListeners();
        FilmEnquiryDetail::clearBootedModels();
    }

    expect(Enquiry::where('email', 'rollback@example.test')->exists())->toBeFalse()
        ->and(EnquiryNotification::count())->toBe(EnquiryNotification::query()->whereHas('enquiry')->count());
});

it('verifies rate limiting, email content confidentiality, failure resilience, admin retry, and complete CRM workflow', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $leadMgr = $this->makeAdminWithRole('lead-manager');
    attachMediaAndPublishCatalogSubsetForPhase09o($super, ['film-entertainment-promotions'], ['film-entertainment']);

    Setting::query()
        ->where('group', 'enquiries')
        ->where('key', 'recipient_email')
        ->update(['value' => 'crm-alerts@visualvibemedia.in']);

    // Guest cannot access admin CRM endpoints
    $this->get('/admin/enquiries')->assertRedirect('/admin/login');

    Mail::fake();
    $tokens = getContactSecurityTokens($this);

    $secretFilmMessage = 'ULTRA CONFIDENTIAL RELEASE PLAN AND INTERNAL BUDGET 99L';
    $this->post('/enquiries', [
        'enquiry_type' => 'film_promotion',
        'full_name' => 'Rohan Producer',
        'email' => 'rohan@cinema.example.test',
        'message' => $secretFilmMessage,
        'film_details' => [
            'film_title' => 'Project Secret Moon',
            'language' => 'hindi',
            'selected_stages' => ['pre_release'],
        ],
        'privacy_consent' => true,
        'consent_version' => '2026-12-draft-v1',
        'submission_token' => $tokens['submission_token'],
        'idempotency_key' => $tokens['idempotency_key'],
    ])->assertStatus(303);

    $enquiry = Enquiry::where('email', 'rohan@cinema.example.test')->firstOrFail();

    // Execute queued notification jobs and inspect Mailable confidentiality
    Mail::assertSent(EnquiryCustomerAcknowledgementMail::class, function (EnquiryCustomerAcknowledgementMail $mail) use ($enquiry, $secretFilmMessage): bool {
        $rendered = $mail->render();

        return $mail->hasTo('rohan@cinema.example.test')
            && str_contains($rendered, $enquiry->enquiry_reference)
            && ! str_contains($rendered, $secretFilmMessage)
            && ! str_contains($rendered, 'Project Secret Moon');
    });

    Mail::assertSent(EnquiryAdminNotificationMail::class, function (EnquiryAdminNotificationMail $mail) use ($enquiry, $secretFilmMessage): bool {
        $rendered = $mail->render();

        return str_contains($mail->envelope()->subject, $enquiry->enquiry_reference)
            && str_contains($rendered, "/admin/enquiries/{$enquiry->id}")
            && ! str_contains($rendered, $secretFilmMessage)
            && ! str_contains($rendered, 'Project Secret Moon');
    });

    // Simulate failed customer acknowledgement & verify enquiry persists + admin retry restores Sent status without duplicating enquiry
    $ackNote = $enquiry->emailNotifications()->where('notification_type', EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT)->firstOrFail();
    $job = new SendEnquiryCustomerAcknowledgementJob($ackNote->id);
    $job->failed(new RuntimeException('Simulated SMTP timeout'));

    expect($ackNote->fresh()->status)->toBe(EnquiryNotification::STATUS_FAILED)
        ->and(Enquiry::find($enquiry->id))->not->toBeNull();

    $this->signInAdmin($super);
    $this->post("/admin/enquiries/{$enquiry->id}/notifications/{$ackNote->id}/retry")
        ->assertRedirect();

    expect($ackNote->fresh()->status)->toBe(EnquiryNotification::STATUS_SENT)
        ->and(Enquiry::where('email', 'rohan@cinema.example.test')->count())->toBe(1);

    // Complete CRM Detail, Dashboard & Status Lifecycle (new -> contacted -> qualified -> proposal_sent -> negotiation -> won)
    $this->get("/admin/enquiries/{$enquiry->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/enquiries/show')
            ->where('enquiry.film_details.film_title', 'Project Secret Moon')
            ->has('enquiry.email_notifications'));

    $this->patch("/admin/enquiries/{$enquiry->id}/assign", ['assigned_admin_id' => $leadMgr->id])->assertRedirect();
    foreach (['contacted', 'qualified', 'proposal_sent', 'negotiation', 'won'] as $stage) {
        $this->patch("/admin/enquiries/{$enquiry->id}/status", ['status' => $stage])->assertRedirect();
    }

    expect($enquiry->fresh()->status)->toBe(LeadStatus::Won)
        ->and($enquiry->statusHistory()->count())->toBe(6)
        ->and($enquiry->assignmentHistory()->count())->toBe(1);

    $this->get('/admin/crm')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/crm/dashboard')
            ->where('analytics.total_enquiries', 1)
            ->where('analytics.film_enquiries', 1)
            ->where('analytics.won_leads', 1));

    // Public rate limiter rejects burst spam at per_minute threshold (429) without persisting
    $limit = (int) config('site.enquiry_limits.per_minute', 5);
    config()->set('site.enquiry_limits.per_minute', 1);
    $this->post('/enquiries', ['enquiry_type' => 'general']); // hit 1
    $this->post('/enquiries', ['enquiry_type' => 'general'])->assertStatus(429);
    config()->set('site.enquiry_limits.per_minute', $limit);
    unset($limit);
});

it('activates contextual Contact CTAs across Homepage, About, Services, Industries, Portfolio, Film Promotions, Header, and Footer', function () {
    $super = $this->makeAdminWithRole('super-admin');
    attachMediaAndPublishCatalogSubsetForPhase09o($super, ['digital-marketing', 'film-entertainment-promotions'], ['real-estate']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('publicSite.cta.href', '/contact')
            ->where('publicSite.cta.route_available', true)
            ->where('publicSite.navigation.primary.6.href', '/contact')
            ->where('publicSite.navigation.primary.6.available', true)
            ->where('publicSite.navigation.footer_explore.4.href', '/contact')
            ->where('publicSite.navigation.footer_explore.4.available', true));

    $this->get('/about')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('about.contextual_cta.href', '/contact')
            ->where('about.contextual_cta.is_external', false));

    $this->get('/services/digital-marketing')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('serviceDetail.contextual_cta.href', '/contact?service=digital-marketing')
            ->where('serviceDetail.contextual_cta.is_external', false));

    $this->get('/industries/real-estate')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('industryDetail.contextual_cta.href', '/contact?industry=real-estate')
            ->where('industryDetail.contextual_cta.is_external', false));

    $this->get('/portfolio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('portfolioIndex.contextual_cta.href', '/contact')
            ->where('portfolioIndex.contextual_cta.is_external', false));

    $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filmPromotions.contextual_cta.href', '/contact?type=film_promotion&service=film-entertainment-promotions')
            ->where('filmPromotions.contextual_cta.is_external', false));
});
