<?php

use App\Enums\AssetStatus;
use App\Enums\Visibility;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Service;
use App\Services\Editorial\PublicationService;
use App\Services\PublicContent\PublicHomepageResolver;
use Database\Seeders\ContactPageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(HomepageSeeder::class);
    $this->seed(PublicCatalogSeeder::class);
    $this->seed(PortfolioPageSeeder::class);
    $this->seed(FilmPromotionsPageSeeder::class);
    $this->seed(ContactPageSeeder::class);

    MediaAsset::query()
        ->whereNotIn('asset_key', ['08g-02', '08g-03', '08g-04', '08g-05', '08g-06', '08h-02'])
        ->update([
            'asset_status' => AssetStatus::Active->value,
            'visibility' => Visibility::Public->value,
            'conversion_status' => 'ready',
        ]);
});

it('resolves the published homepage with batched media preloading and bounded database queries', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin');
    $publication = app(PublicationService::class);

    $home = Page::query()->where('slug', 'home')->firstOrFail();
    $publication->publish($home, $superAdmin, null, true);
    Service::query()->each(fn (Service $service) => $publication->publish($service, $superAdmin, null, true));
    Industry::query()->each(fn (Industry $industry) => $publication->publish($industry, $superAdmin, null, true));

    DB::flushQueryLog();
    DB::enableQueryLog();

    $resolved = app(PublicHomepageResolver::class)->resolvePublic();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($resolved['is_published'])->toBeTrue()
        ->and(count($resolved['collections']['services']))->toBe(9)
        ->and(count($resolved['collections']['industries']))->toBe(6)
        ->and(count($queries))->toBeLessThanOrEqual(40);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('08h-02');
});

it('preserves draft isolation and zero admin leakage across public HTTP responses', function () {
    $this->get('/film-promotions')
        ->assertOk()
        ->assertDontSee('08g-02')
        ->assertDontSee('/admin/dashboard');

    $this->get('/contact')
        ->assertOk()
        ->assertDontSee('08h-02')
        ->assertDontSee('/admin/settings');
});

it('enforces targeted reduced-motion rules, overflow wrapping, and modular vendor chunk splitting in build config', function () {
    $css = File::get(resource_path('css/app.css'));
    $vite = File::get(base_path('vite.config.ts'));
    $appTsx = File::get(resource_path('js/app.tsx'));

    expect($css)
        ->toContain('overflow-wrap: anywhere')
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->toContain('[data-parallax-media]');

    expect($vite)
        ->toContain('vendor-gsap')
        ->toContain('vendor-icons')
        ->toContain('build: isSsrBuild');

    expect($appTsx)
        ->toContain('LazyMotion')
        ->toContain('domAnimation')
        ->toContain('reducedMotion="user"');
});
