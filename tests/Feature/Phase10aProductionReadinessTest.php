<?php

use App\Enums\SettingGroup;
use App\Models\MediaAsset;
use App\Models\Setting;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\AuthenticatesAdmin;
use Tests\Support\Scenarios\VvmTestScenarios;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(FoundationSeeder::class);
    VvmTestScenarios::activatePublicMediaForTests();
});

it('applies strict CSP, host verification, and HTTP security headers on public, admin, and error responses while emitting HSTS only over production HTTPS', function () {
    $super = $this->makeAdminWithRole('super-admin', true);
    VvmTestScenarios::publishedPage($super, 'home');

    $publicRes = $this->get('/')->assertOk();
    $publicRes->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $publicCsp = (string) $publicRes->headers->get('Content-Security-Policy');
    expect($publicCsp)
        ->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("script-src 'self'")
        ->not->toContain("'unsafe-eval'")
        ->and($publicRes->headers->has('Strict-Transport-Security'))->toBeFalse();

    $notFoundRes = $this->get('/non-existent-phase10a-page')->assertNotFound();
    $notFoundRes->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->signInAdmin($super, true);
    $adminRes = $this->get('/admin/dashboard')->assertOk();
    $adminRes->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect((string) $adminRes->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'none'")
        ->toContain("frame-src 'none'");

    // In production, untrusted host headers are rejected (400) while trusted canonical HTTPS receives HSTS
    app()->detectEnvironment(fn () => 'production');
    $this->get('https://evil-untrusted-host.test/')->assertStatus(400);

    $prodHttps = $this->get('https://visualvibemedia.in/')->assertOk();
    expect((string) $prodHttps->headers->get('Strict-Transport-Security'))
        ->toContain('max-age=31536000');
    app()->detectEnvironment(fn () => 'testing');
});

it('serves branded error views including 419 session expiry without stack trace exposure', function () {
    $html419 = view('errors.419')->render();
    $html500 = view('errors.500')->render();
    $html503 = view('errors.503')->render();

    expect($html419)->toContain('419')->toContain('Page session expired')
        ->and($html500)->toContain('500')->not->toContain('APP_KEY')
        ->and($html503)->toContain('503');
});

it('returns admins directly to SEO, email, and analytics settings after recent-password confirmation and isolates PDF downloads', function () {
    Storage::fake('local');
    Storage::fake('public');

    $super = $this->makeAdminWithRole('super-admin', true);
    $this->signInAdmin($super, false);

    // Clear password confirmation timestamp and confirm targeted return routes
    session()->forget('admin.confirmed_at');
    $this->patch('/admin/seo/robots', ['allow_indexing' => false])
        ->assertRedirect('/admin/confirm-password');
    expect(session('admin.confirm_return'))->toBe('admin.seo.sitemap-robots');

    session()->forget('admin.confirmed_at');
    $this->patch('/admin/settings/analytics', ['enabled' => false])
        ->assertRedirect('/admin/confirm-password');
    expect(session('admin.confirm_return'))->toBe('admin.settings.analytics');

    session()->forget('admin.confirmed_at');
    $this->post('/admin/settings/email/test-mail', ['recipient' => 'qa@example.test'])
        ->assertRedirect('/admin/confirm-password');
    expect(session('admin.confirm_return'))->toBe('admin.settings.email');

    // Upload a valid PDF and verify private attachment disposition + sandbox CSP header
    $pdf = UploadedFile::fake()->createWithContent(
        'proposal-brief.pdf',
        "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n",
    );
    $this->post('/admin/media/upload', [
        'files' => [$pdf],
        'title' => 'Proposal Brief PDF',
        'visibility' => 'private',
    ])->assertRedirect();

    $asset = MediaAsset::query()->where('title', 'Proposal Brief PDF')->firstOrFail();
    $fileResponse = $this->get("/admin/media/{$asset->id}/file")->assertOk();
    $fileResponse->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', 'sandbox');
    expect((string) $fileResponse->headers->get('Content-Disposition'))->toStartWith('attachment;');
});

it('disallows thank-you route in production robots.txt while locking indexing in non-production', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

    Setting::query()->where('group', SettingGroup::Seo->value)->where('key', 'allow_indexing')->update(['value' => true]);
    app()->detectEnvironment(fn () => 'production');

    $prodRobots = $this->get('https://visualvibemedia.in/robots.txt')->assertOk()->getContent();
    expect($prodRobots)
        ->toContain('Allow: /')
        ->toContain('Disallow: /admin/')
        ->toContain('Disallow: /contact/thank-you');

    // Development showcase must return 404 in production even if config flag is true
    $this->get('https://visualvibemedia.in/dev/design-system')->assertNotFound();

    app()->detectEnvironment(fn () => 'testing');
});
