<?php

use App\Enums\ActivityType;
use App\Enums\CampaignStage;
use App\Enums\EnquiryType;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignStage;
use App\Models\FilmEnquiryDetail;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\Service;
use App\Services\Database\DatabaseIntegrityService;
use App\Services\Database\DemoSeedingGuard;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('runs FoundationSeeder idempotently twice while preserving existing admin edits and genuine records', function () {
    config()->set('site.allow_demo_seed', false);

    $this->seed(FoundationSeeder::class);

    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $about->update(['title' => 'Preserved Custom About Headline']);

    $genuineClient = Client::factory()->publicApproved()->create(['slug' => 'genuine-client-preserved']);
    $genuineEnquiry = Enquiry::factory()->create(['enquiry_reference' => 'GEN-2026-001', 'email' => 'genuine@example.test']);

    $this->seed(FoundationSeeder::class);

    expect($about->fresh()?->title)->toBe('Preserved Custom About Headline')
        ->and(Page::query()->count())->toBe(9)
        ->and(Service::query()->count())->toBe(9)
        ->and(Client::query()->where('slug', 'genuine-client-preserved')->exists())->toBeTrue()
        ->and(Enquiry::query()->where('enquiry_reference', 'GEN-2026-001')->exists())->toBeTrue()
        ->and(PortfolioProject::query()->where('is_demo', true)->count())->toBe(0)
        ->and(Enquiry::query()->where('enquiry_reference', 'like', 'DEMO-2026-%')->count())->toBe(0);
});

it('blocks demonstration seeding in production, unflagged, prod-named, or unconfirmed live databases', function () {
    $guard = app(DemoSeedingGuard::class);

    config()->set('site.allow_demo_seed', false);
    expect(fn () => $guard->assertSafeToSeed(true))->toThrow(RuntimeException::class);

    config()->set('site.allow_demo_seed', true);
    config()->set('database.default', 'mysql');
    config()->set('database.connections.mysql.database', 'visual_vibe_media_prod');
    expect(fn () => $guard->assertSafeToSeed(true))->toThrow(RuntimeException::class);

    config()->set('database.connections.mysql.database', 'visual_vibe_media');
    expect(fn () => $guard->assertSafeToSeed(false))->toThrow(RuntimeException::class);

    config()->set('database.default', 'sqlite');
    config()->set('database.connections.sqlite.database', ':memory:');
    app()->detectEnvironment(fn () => 'production');
    expect(fn () => $guard->assertSafeToSeed(true))->toThrow(RuntimeException::class);

    app()->detectEnvironment(fn () => 'testing');
});

it('populates deterministic Layer 2 demo datasets without sending mail and purges cleanly on request', function () {
    Mail::fake();
    config()->set('site.allow_demo_seed', true);

    // Seed an unrelated genuine client first to verify purge targets strictly demo provenance
    $this->seed(FoundationSeeder::class);
    $genuineClient = Client::factory()->publicApproved()->create(['slug' => 'preserved-real-client']);

    $exit1 = Artisan::call('vvm:seed:demo', ['--verify' => true]);
    $exit2 = Artisan::call('vvm:seed:demo', ['--verify' => true]);

    expect($exit1)->toBe(0)
        ->and($exit2)->toBe(0)
        ->and(Admin::query()->where('email', 'like', '%@vvm-demo.example.test')->count())->toBe(12)
        ->and(Client::query()->where('slug', 'like', 'demo-client-%')->count())->toBe(18)
        ->and(PortfolioProject::query()->where('is_demo', true)->count())->toBe(24)
        ->and(FilmCampaign::query()->where('is_demo', true)->count())->toBe(12)
        ->and(FilmCampaignStage::query()->count())->toBe(36)
        ->and(FilmCampaignActivity::query()->count())->toBe(90)
        ->and(Enquiry::query()->where('enquiry_reference', 'like', 'DEMO-2026-%')->count())->toBe(120)
        ->and(FilmEnquiryDetail::query()->count())->toBe(30)
        ->and(Redirect::query()->where('source_path', 'like', '/demo-legacy-campaign-%')->count())->toBe(15);

    Mail::assertNothingSent();

    // Dry-run deletes zero rows
    $dry = Artisan::call('vvm:demo:purge', ['--dry-run' => true]);
    expect($dry)->toBe(0)
        ->and(Enquiry::query()->count())->toBe(120);

    // Force-purge deletes strictly demo records and spares genuine client & Layer 1 foundation
    $purge = Artisan::call('vvm:demo:purge', ['--force-purge' => true]);
    expect($purge)->toBe(0)
        ->and(Enquiry::query()->count())->toBe(0)
        ->and(PortfolioProject::query()->count())->toBe(0)
        ->and(FilmCampaign::query()->count())->toBe(0)
        ->and(Client::query()->where('slug', 'preserved-real-client')->exists())->toBeTrue()
        ->and(Service::query()->count())->toBe(9);
});

it('detects injected relational, publication, and private-media anomalies via vvm:integrity:check', function () {
    $this->seed(FoundationSeeder::class);

    $cleanExit = Artisan::call('vvm:integrity:check');
    expect($cleanExit)->toBe(0);

    // Inject broken published_revision_id (null on published record), inconsistent FilmEnquiryDetail, and mismatched campaign stage activity
    Page::query()->where('slug', 'about')->update(['status' => 'published', 'published_revision_id' => null]);

    $generalEnq = Enquiry::factory()->create(['enquiry_type' => EnquiryType::General]);
    DB::table('film_enquiry_details')->insert([
        'enquiry_id' => $generalEnq->getKey(),
        'film_title' => 'Invalid General Film Detail',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $c1 = FilmCampaign::factory()->create();
    $c2 = FilmCampaign::factory()->create();
    $s2 = FilmCampaignStage::create([
        'film_campaign_id' => $c2->getKey(),
        'stage_type' => CampaignStage::PreRelease,
        'title' => 'Stage 2',
    ]);

    // Composite DB FK rejects cross-campaign activity at schema level
    expect(fn () => FilmCampaignActivity::create([
        'film_campaign_id' => $c1->getKey(),
        'film_campaign_stage_id' => $s2->getKey(),
        'activity_type' => ActivityType::TeaserPromotion,
        'title' => 'Cross-campaign corrupt activity',
    ]))->toThrow(QueryException::class);

    // Self-redirect & orphan checkable via integrity service
    DB::table('redirects')->insert([
        'source_path' => '/demo-loop',
        'destination' => '/demo-loop',
        'status_code' => 301,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $privateAsset = MediaAsset::factory()->active()->privateAsset()->create();
    $privateAsset->media()->create([
        'model_type' => $privateAsset->getMorphClass(),
        'model_id' => $privateAsset->getKey(),
        'uuid' => (string) Str::uuid(),
        'collection_name' => 'public_delivery',
        'name' => 'leak',
        'file_name' => 'leak.webp',
        'mime_type' => 'image/webp',
        'disk' => 'public',
        'conversions_disk' => 'public',
        'size' => 123,
        'manipulations' => [],
        'custom_properties' => [],
        'generated_conversions' => [],
        'responsive_images' => [],
    ]);

    $report = app(DatabaseIntegrityService::class)->audit();
    $codes = collect($report['critical_issues'])->pluck('code')->all();

    expect($report['healthy'])->toBeFalse()
        ->and($codes)->toContain('broken_published_revision_pointers')
        ->and($codes)->toContain('inconsistent_film_enquiry_details')
        ->and($codes)->toContain('self_redirects')
        ->and($codes)->toContain('private_media_public_leak')
        ->and(Artisan::call('vvm:integrity:check'))->toBe(1);
});
