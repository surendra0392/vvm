<?php

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Industry;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use App\Services\PublicContent\PublicContentResolver;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function makePngFixtureForPhase09j(string $name = 'hero.png', int $width = 1200, int $height = 675): UploadedFile
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09j_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return new UploadedFile($tmp, $name, 'image/png', null, true);
}

it('shares explicit publicSite layout data on public routes without leaking admin or private settings', function () {
    // Seed a private setting to ensure it never leaks into publicSite!
    Setting::query()->where('group', 'enquiries')->where('key', 'recipient_email')->update([
        'value' => 'secret-internal-crm@visualvibemedia.in',
        'is_public' => false,
    ]);

    $response = $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->where('publicSite.brand.name', 'Visual Vibe Media')
            ->where('publicSite.brand.tagline', 'We Create. We Connect. We Make Brands Visible.')
            ->where('publicSite.contact.email', 'info@visualvibemedia.in')
            ->where('publicSite.contact.phone', null)
            ->where('publicSite.contact.address', null)
            ->where('publicSite.social', [])
            ->where('publicSite.cta.href', '/contact')
            ->where('publicSite.cta.route_available', true)
            ->has('publicSite.navigation.primary', 7)
            ->where('publicSite.navigation.primary.0.key', 'home')
            ->where('publicSite.navigation.primary.0.available', true)
            ->where('publicSite.navigation.primary.1.available', true)
            ->where('publicSite.navigation.primary.2.available', true)
            ->where('publicSite.navigation.primary.3.available', true)
            ->where('publicSite.navigation.primary.4.available', true)
            ->where('publicSite.navigation.primary.5.key', 'film-promotions')
            ->where('publicSite.navigation.primary.5.available', true)
            ->where('publicSite.navigation.services', [])
            ->where('publicSite.navigation.industries', [])
            ->missing('admin')
            ->missing('adminStatus')
            ->missing('auth')
            ->missing('sidebarOpen'));

    $content = $response->getContent();
    expect($content)
        ->not->toContain('secret-internal-crm@visualvibemedia.in')
        ->not->toContain('two_factor')
        ->not->toContain('google_analytics_measurement_id');
});

it('exposes only published services and industries in publicSite navigation with canonical Film Promotions URL', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    // Leave most services/industries as Draft; publish only Film Promotions, N-HOUSE PR, and Real Estate.
    $filmService = Service::query()->where('slug', 'film-entertainment-promotions')->firstOrFail();
    $nhouseService = Service::query()->where('slug', 'n-house-pr-public-relations')->firstOrFail();
    $draftService = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    expect($draftService->status)->toBe(PublicationStatus::Draft);

    $publisher->publish($filmService, $super, null, true);
    $publisher->publish($nhouseService, $super, null, true);

    $industry = Industry::query()->where('slug', 'real-estate')->firstOrFail();
    $publisher->publish($industry, $super, null, true);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('publicSite.navigation.services', 2)
            ->where('publicSite.navigation.services.0.slug', 'film-entertainment-promotions')
            ->where('publicSite.navigation.services.0.href', '/film-promotions')
            ->where('publicSite.navigation.services.1.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->where('publicSite.navigation.services.1.href', '/services/n-house-pr-public-relations')
            ->has('publicSite.navigation.industries', 1)
            ->where('publicSite.navigation.industries.0.slug', 'real-estate')
            ->where('publicSite.navigation.industries.0.href', '/industries/real-estate'));
});

it('validates verified external social links and ignores unsafe URLs in publicSite settings', function () {
    $instagram = Setting::query()->where('group', 'social_media')->where('key', 'instagram')->firstOrFail();
    $instagram->update(['value' => 'https://instagram.com/visualvibemedia']);

    $facebook = Setting::query()->where('group', 'social_media')->where('key', 'facebook')->firstOrFail();
    $facebook->update(['value' => 'javascript:alert(1)']);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('publicSite.social', 1)
            ->where('publicSite.social.0.platform', 'instagram')
            ->where('publicSite.social.0.href', 'https://instagram.com/visualvibemedia'));
});

it('emits accurate non-upscaled srcset descriptors for public media and excludes private assets', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $media = app(MediaService::class);
    $resolver = app(PublicContentResolver::class);

    $publicAsset = $media->upload(
        makePngFixtureForPhase09j('public-hero.png', 1200, 675),
        $super,
        ['visibility' => Visibility::Public->value, 'alt_text' => 'Public cinema frame'],
    );
    $privateAsset = $media->upload(
        makePngFixtureForPhase09j('private-nda.png', 1200, 675),
        $super,
        ['visibility' => Visibility::Private->value],
    );

    $descriptor = $resolver->resolveMediaDescriptor($publicAsset->fresh());
    expect($descriptor)->not->toBeNull()
        ->and($descriptor['alt'])->toBe('Public cinema frame')
        ->and($descriptor['is_decorative'])->toBeFalse()
        ->and($descriptor['srcset'])->not->toBeEmpty();

    foreach ($descriptor['srcset'] as $entry) {
        expect($entry['width'])->toBeLessThanOrEqual(1200)
            ->and($entry['url'])->toBeString()->not->toBeEmpty();
    }

    expect($resolver->resolveMediaDescriptor($privateAsset->fresh()))->toBeNull();
});

it('serves the development-only design system showcase in testing with noindex headers and blocks it with 404 in production', function () {
    config()->set('site.enable_design_showcase', true);

    $this->get('/dev/design-system')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/dev/design-system')
            ->where('seo.robots_index', false)
            ->where('seo.robots_follow', false)
            ->has('fixtures.services', 9)
            ->where('fixtures.services.2.href', '/film-promotions')
            ->where('fixtures.services.8.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->has('fixtures.industries', 6));

    // Production environment MUST return 404!
    app()->instance('env', 'production');
    $this->get('/dev/design-system')->assertNotFound();

    // Disabled config flag MUST also return 404!
    app()->instance('env', 'testing');
    config()->set('site.enable_design_showcase', false);
    $this->get('/dev/design-system')->assertNotFound();
});

it('renders branded database-independent public error templates with accurate status codes', function () {
    $this->get('/does-not-exist-anywhere')
        ->assertNotFound()
        ->assertSee('Page not found')
        ->assertSee('Visual Vibe Media')
        ->assertSee('info@visualvibemedia.in')
        ->assertDontSee('Stack trace');

    foreach (['403', '404', '500', '503'] as $code) {
        $html = view("errors.{$code}")->render();
        expect($html)
            ->toContain("Error {$code}")
            ->toContain('Visual Vibe Media')
            ->toContain('noindex, nofollow');
    }
});
