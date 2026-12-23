<?php

use App\Enums\AssetStatus;
use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Mail\AuthorizedSystemTestMail;
use App\Models\ActivityLog;
use App\Models\Enquiry;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Seo\SeoMetadataResolver;
use Database\Seeders\ContactPageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

function activatePublicMediaAssetsForPhase09p(): void
{
    MediaAsset::query()
        ->whereNotIn('asset_key', ['08g-02', '08g-03', '08g-04', '08g-05', '08g-06', '08h-02'])
        ->update([
            'asset_status' => AssetStatus::Active->value,
            'visibility' => Visibility::Public->value,
            'conversion_status' => 'ready',
        ]);
}

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(HomepageSeeder::class);
    $this->seed(PublicCatalogSeeder::class);
    $this->seed(PortfolioPageSeeder::class);
    $this->seed(FilmPromotionsPageSeeder::class);
    $this->seed(ContactPageSeeder::class);
    activatePublicMediaAssetsForPhase09p();
});

it('resolves metadata precedence, prevents duplicate brand suffixes, isolates working drafts, and excludes private OG images', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $digital = Service::query()->where('slug', 'digital-marketing')->firstOrFail();

    app(PublicationService::class)->publish($digital, $superAdmin, null, true);

    // Working draft SEO edit does not alter live public metadata until re-published.
    $this->signInAdmin($superAdmin);
    $this->patch("/admin/seo/metadata/service/{$digital->id}", [
        'meta_title' => 'Draft Unreleased SEO Title',
        'meta_description' => 'Draft description that must not leak live.',
        'robots_mode' => 'index',
        'robots_index' => true,
        'robots_follow' => true,
        'include_in_sitemap' => true,
    ])->assertRedirect();

    $live = $this->get('/services/digital-marketing')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('serviceDetail.seo.title', 'Digital Marketing | Visual Vibe Media'));
    expect($live->getContent())->not->toContain('Draft Unreleased SEO Title');

    // Private OG asset assignment is rejected by controller validation and never leaked.
    $privateAsset = MediaAsset::query()->latest('id')->firstOrFail();
    $privateAsset->update(['visibility' => Visibility::Private]);

    $this->patch("/admin/seo/metadata/service/{$digital->id}", [
        'og_image_media_asset_id' => $privateAsset->id,
        'robots_mode' => 'inherit',
        'robots_index' => true,
        'robots_follow' => true,
        'include_in_sitemap' => true,
    ])->assertSessionHasErrors('og_image_media_asset_id');

    // Duplicate brand suffix prevention on template application.
    $resolver = app(SeoMetadataResolver::class);
    $rendered = $resolver->resolve(
        seoSnap: null,
        liveSeo: null,
        contentTitle: 'About Visual Vibe Media',
        contentDescription: 'Agency profile',
        path: '/about',
        templateKey: 'page',
    );
    expect($rendered['title'])->toBe('About Visual Vibe Media');
    expect($rendered['canonical'])->toBe('https://visualvibemedia.in/about');
});

it('generates valid XML sitemap with strict inclusions, exclusions, Film Promotions exception, and invalidation', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $pub = app(PublicationService::class);

    $home = Page::query()->where('slug', 'home')->firstOrFail();
    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $filmLanding = Page::query()->where('slug', 'film-promotions')->firstOrFail();
    $filmService = Service::query()->where('slug', 'film-entertainment-promotions')->firstOrFail();
    $digitalService = Service::query()->where('slug', 'digital-marketing')->firstOrFail();

    foreach ([$home, $about, $filmLanding, $filmService, $digitalService] as $record) {
        $pub->publish($record, $superAdmin, null, true);
    }

    // Create 1 public project and 1 demo project + 1 confidential DB row (must NEVER enter sitemap).
    $publicProj = PortfolioProject::query()->create([
        'title' => 'Public Brand Case',
        'slug' => 'public-brand-case',
        'project_type' => 'branding',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => false,
    ]);
    $pub->publish($publicProj, $superAdmin, null, true);

    $demoProj = PortfolioProject::query()->create([
        'title' => 'Demo Studio Showcase',
        'slug' => 'demo-studio-showcase',
        'project_type' => 'branding',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => true,
        'status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    $secretProj = PortfolioProject::query()->create([
        'title' => 'Secret Confidential Project',
        'slug' => 'secret-confidential-project',
        'project_type' => 'film_promotion',
        'confidentiality_level' => Confidentiality::Confidential,
        'is_demo' => false,
        'status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    $res = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $xmlText = $res->getContent();
    $parsed = @simplexml_load_string($xmlText);
    expect($parsed)->not->toBeFalse();

    expect($xmlText)->toContain('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"');
    expect($xmlText)->toContain('https://visualvibemedia.in/</loc>');
    expect($xmlText)->toContain('https://visualvibemedia.in/about</loc>');
    expect($xmlText)->toContain('https://visualvibemedia.in/film-promotions</loc>');
    expect($xmlText)->toContain('https://visualvibemedia.in/services/digital-marketing</loc>');
    expect($xmlText)->toContain('https://visualvibemedia.in/portfolio/public-brand-case</loc>');

    // Strict exclusions: no Film Service alias, no confidential/demo project, no draft contact, no admin/thank-you.
    expect($xmlText)->not->toContain('/services/film-entertainment-promotions');
    expect($xmlText)->not->toContain('secret-confidential-project');
    expect($xmlText)->not->toContain('demo-studio-showcase');
    expect($xmlText)->not->toContain('/contact/thank-you');
    expect($xmlText)->not->toContain('/admin');

    // Unpublishing removes destination from sitemap immediately via cache invalidation.
    $pub->unpublish($publicProj, $superAdmin);
    $afterUnpublish = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($afterUnpublish)->not->toContain('public-brand-case');
});

it('enforces environment-aware robots.txt, X-Robots-Tag, and Super Admin indexing gate with password confirmation', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $seoManager = $this->makeAdminWithRole('seo-manager');

    // Non-production forces Disallow: / and X-Robots-Tag noindex
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Disallow: /');

    // SEO Manager cannot flip global indexing release gate (`seo.indexing.manage` belongs to Super Admin only)
    $this->signInAdmin($seoManager, true);
    $this->patch('/admin/seo/robots', [
        'allow_indexing' => true,
        'robots_custom_rules' => '',
    ])->assertForbidden();

    // Super Admin can update custom robots rules only with recent password confirmation
    $this->signInAdmin($superAdmin, true);
    $this->patch('/admin/seo/robots', [
        'allow_indexing' => false,
        'robots_custom_rules' => 'Disallow: /tmp-preview',
    ])->assertRedirect();

    expect(Setting::query()->where('group', 'seo')->where('key', 'robots_custom_rules')->value('value'))
        ->toBe('Disallow: /tmp-preview');
});

it('manages redirects safely, prevents loops and reserved paths, and creates 301 on published slug change only', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($superAdmin);

    // Reject reserved prefix override
    $this->post('/admin/seo/redirects', [
        'source_path' => '/admin/login',
        'destination' => '/contact',
        'status_code' => 301,
    ])->assertSessionHasErrors('source_path');

    // Reject self-redirect
    $this->post('/admin/seo/redirects', [
        'source_path' => '/old-page',
        'destination' => '/old-page',
        'status_code' => 301,
    ])->assertSessionHasErrors('destination');

    // Create A -> B then attempt B -> A loop -> rejected
    $this->post('/admin/seo/redirects', [
        'source_path' => '/legacy-services',
        'destination' => '/services',
        'status_code' => 301,
        'description' => 'Consolidate legacy URL',
    ])->assertRedirect();

    $this->post('/admin/seo/redirects', [
        'source_path' => '/services',
        'destination' => '/legacy-services',
        'status_code' => 301,
    ])->assertSessionHasErrors('destination');

    // Live GET executes 301 and increments hit_count
    $this->get('/legacy-services')->assertRedirect('/services')->assertStatus(301);
    expect(Redirect::query()->where('source_path', '/legacy-services')->value('hit_count'))->toBe(1);

    // Working draft slug edit on a published industry creates NO redirect until published
    $industry = Industry::query()->where('slug', 'real-estate')->firstOrFail();
    app(PublicationService::class)->publish($industry, $superAdmin, null, true);

    $industry->update(['slug' => 'real-estate-luxury']);
    expect(Redirect::query()->where('source_path', '/industries/real-estate')->exists())->toBeFalse();

    // Publishing the new slug automatically records 301 /industries/real-estate -> /industries/real-estate-luxury
    app(PublicationService::class)->publish($industry, $superAdmin, null, true);
    expect(Redirect::query()->where('source_path', '/industries/real-estate')->value('destination'))
        ->toBe('/industries/real-estate-luxury');

    $this->get('/industries/real-estate')->assertStatus(301)->assertRedirect('/industries/real-estate-luxury');
});

it('protects private settings from public inertia props and records redacted audit logs on settings updates', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $viewer = $this->makeAdminWithRole('viewer');

    $this->signInAdmin($viewer);
    $this->get('/admin/settings/company')->assertForbidden();

    $this->signInAdmin($superAdmin);
    $this->patch('/admin/settings/company', [
        'section' => 'company',
        'name' => 'Visual Vibe Media',
        'tagline' => 'We Create. We Connect. We Make Brands Visible.',
        'website_url' => 'https://visualvibemedia.in/',
        'primary_email' => 'info@visualvibemedia.in',
        'phone_number' => '+91 98765 43210',
        'whatsapp_number' => '+91 98765 43210',
    ])->assertRedirect();

    // Verify private settings (`enquiries.recipient_email`, `analytics.*` when disabled) NEVER appear in public props
    Setting::query()->updateOrCreate(
        ['group' => 'enquiries', 'key' => 'recipient_email'],
        ['value_type' => 'string', 'value' => 'secret-crm@visualvibemedia.in', 'is_public' => false, 'is_editable' => true],
    );

    $home = $this->get('/')->assertOk();
    expect($home->getContent())->not->toContain('secret-crm@visualvibemedia.in');
    $home->assertInertia(fn (Assert $page) => $page
        ->where('publicSite.contact.phone', '+91 98765 43210')
        ->where('publicSite.analytics.enabled', false)
        ->where('publicSite.analytics.ga4_id', null));

    expect(ActivityLog::query()->where('module', 'settings')->exists())->toBeTrue();
});

it('supports menu draft isolation, circular nesting rejection, and atomic menu publication', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($superAdmin);

    $headerMenu = Menu::query()->where('location', 'primary_header')->firstOrFail();
    $aboutPage = Page::query()->where('slug', 'about')->firstOrFail();

    // Saving a working draft preserves the live menu unchanged
    $this->patch("/admin/settings/navigation/{$headerMenu->id}/draft", [
        'items' => [
            [
                'client_id' => 'draft-about',
                'parent_client_id' => null,
                'label' => 'About The Studio (Draft)',
                'link_type' => 'internal_page',
                'linkable_id' => $aboutPage->id,
                'url' => null,
                'target' => '_self',
                'sort_order' => 1,
                'is_enabled' => true,
            ],
        ],
    ])->assertRedirect();

    $headerMenu->refresh();
    expect($headerMenu->has_unpublished_changes)->toBeTrue();
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('publicSite.navigation.primary.0.label', 'Home'));

    // Self-referencing parent is rejected cleanly
    $this->patch("/admin/settings/navigation/{$headerMenu->id}/draft", [
        'items' => [
            [
                'client_id' => 'self-loop',
                'parent_client_id' => 'self-loop',
                'label' => 'Loop Item',
                'link_type' => 'internal_page',
                'linkable_id' => $aboutPage->id,
                'url' => null,
                'target' => '_self',
                'sort_order' => 1,
                'is_enabled' => true,
            ],
        ],
    ])->assertSessionHasErrors('items.0.parent_client_id');

    // Publishing applies draft atomically and invalidates public navigation cache
    $this->post("/admin/settings/navigation/{$headerMenu->id}/publish")->assertRedirect();
    $headerMenu->refresh();
    expect($headerMenu->has_unpublished_changes)->toBeFalse();
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('publicSite.navigation.primary.0.label', 'About The Studio (Draft)'));
});

it('keeps draft legal pages inaccessible publicly, publishes legal pages safely, and preserves historical enquiry privacy evidence', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $pub = app(PublicationService::class);
    $privacy = Page::query()->where('slug', 'privacy-policy')->firstOrFail();

    // Unpublished Privacy Policy must return 404 publicly
    $this->get('/privacy-policy')->assertNotFound();
    $this->get('/terms-and-conditions')->assertNotFound();

    // Admin preview works on draft legal page with noindex safety
    $this->signInAdmin($superAdmin);
    $this->get("/admin/pages/{$privacy->id}/preview")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('legalPreview.page.slug', 'privacy-policy'));

    // Publish Revision 1 of Privacy Policy
    $pub->publish($privacy, $superAdmin, null, true);
    $rev1Id = $privacy->fresh()->published_revision_id;

    $this->get('/privacy-policy')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('legal.page.slug', 'privacy-policy')
            ->where('legal.seo.canonical', 'https://visualvibemedia.in/privacy-policy'));

    // Contact submission records Revision 1 immutably
    $contactRes = $this->get('/contact')->assertOk();
    $contactProps = $contactRes->viewData('page')['props']['contactPage'];

    $this->post('/enquiries', [
        'enquiry_type' => 'general',
        'full_name' => 'Legal Notice Test User',
        'email' => 'legal-v1@example.com',
        'message' => 'Confirming immutable privacy version linkage for v1.',
        'privacy_consent' => true,
        'consent_version' => $contactProps['privacy']['consent_version'],
        'submission_token' => $contactProps['security']['submission_token'],
        'idempotency_key' => $contactProps['security']['idempotency_key'],
        'website_hp' => '',
    ])->assertRedirect('/contact/thank-you');

    $firstEnquiry = Enquiry::query()->latest('id')->firstOrFail();
    expect($firstEnquiry->consent_version)->toBe('privacy-policy:v1');
    expect($firstEnquiry->privacy_evidence['privacy_policy_revision_id'])->toBe($rev1Id);

    // Edit & publish Revision 2 of Privacy Policy via independent reviewer -> older enquiry preserves v1 immutably
    $privacy->update(['excerpt' => 'Updated v2 privacy overview']);
    $reviewer = $this->makeAdminWithRole('administrator');
    $reviewSvc = app(EditorialReviewService::class);
    $rev2 = $reviewSvc->submitForReview($privacy->fresh(), $reviewer, 'Privacy v2 update');
    $reviewSvc->approve($rev2, $superAdmin);
    $pub->publish($privacy->fresh(), $superAdmin, $rev2->revision, true);

    expect($firstEnquiry->fresh()->consent_version)->toBe('privacy-policy:v1');
    expect($firstEnquiry->fresh()->privacy_evidence['privacy_policy_revision_id'])->toBe($rev1Id);

    $contactRes2 = $this->get('/contact')->assertOk();
    $contactProps2 = $contactRes2->viewData('page')['props']['contactPage'];
    expect($contactProps2['privacy']['consent_version'])->toBe('privacy-policy:v2');
});

it('validates analytics provider IDs and blocks GTM for non-super-admins', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $regularAdmin = $this->makeAdminWithRole('administrator');

    // Invalid GA4 format rejected cleanly
    $this->signInAdmin($superAdmin, true);
    $this->patch('/admin/settings/analytics', [
        'enabled' => true,
        'require_consent' => true,
        'google_analytics_measurement_id' => '<script>alert(1)</script>',
        'google_tag_manager_container_id' => '',
        'meta_pixel_id' => '',
        'allowed_events' => ['page_view'],
    ])->assertSessionHasErrors('google_analytics_measurement_id');

    // Regular administrator cannot configure GTM container ID (Super Admin privilege)
    $this->signInAdmin($regularAdmin, true);
    $this->patch('/admin/settings/analytics', [
        'enabled' => false,
        'require_consent' => true,
        'google_analytics_measurement_id' => '',
        'google_tag_manager_container_id' => 'GTM-ABC1234',
        'meta_pixel_id' => '',
        'allowed_events' => ['page_view'],
    ])->assertForbidden();
});

it('executes authorized test verification emails cleanly with password confirmation', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    Mail::fake();
    $this->signInAdmin($superAdmin, true);

    $this->from('/admin/settings/email')
        ->post('/admin/settings/email/test-mail', [
            'test_recipient' => 'info@visualvibemedia.in',
        ])
        ->assertRedirect('/admin/settings/email')
        ->assertSessionHas('admin_status');

    Mail::assertSent(AuthorizedSystemTestMail::class, fn (AuthorizedSystemTestMail $mail): bool => $mail->hasTo('info@visualvibemedia.in'));
});
