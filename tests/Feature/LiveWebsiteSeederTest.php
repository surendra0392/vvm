<?php

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use Database\Seeders\ContactPageSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\LiveWebsiteSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeTinyPngPath(): string
{
    $img = imagecreatetruecolor(16, 9);
    imagefilledrectangle($img, 0, 0, 16, 9, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_seed_').'.png';
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

it('keeps baseline DatabaseSeeder in draft isolation under phpunit default config', function () {
    expect(config('site.seed_live_website'))->toBeFalse();

    $this->seed(DatabaseSeeder::class);

    expect(Page::query()->where('status', PublicationStatus::Published)->count())->toBe(0)
        ->and(Service::query()->where('status', PublicationStatus::Published)->count())->toBe(0)
        ->and(Industry::query()->where('status', PublicationStatus::Published)->count())->toBe(0);
});

it('publishes the complete live website with 47 public assets and 53 assignments idempotently', function () {
    Storage::fake('local');
    Storage::fake('public');

    // Run baseline + content seeders first, attach tiny physical PNG fixtures to avoid importing 100MB in tests
    $this->seed([
        DatabaseSeeder::class,
        HomepageSeeder::class,
        PublicCatalogSeeder::class,
        PortfolioPageSeeder::class,
        FilmPromotionsPageSeeder::class,
        ContactPageSeeder::class,
    ]);

    $fixture = makeTinyPngPath();
    foreach (MediaAsset::query()->get() as $asset) {
        $asset->addMedia($fixture)
            ->preservingOriginal()
            ->usingFileName("{$asset->asset_key}.png")
            ->toMediaCollection('original', 'local');
    }
    @unlink($fixture);

    $this->seed(LiveWebsiteSeeder::class);

    expect(Page::query()->where('status', PublicationStatus::Published)->count())->toBe(7)
        ->and(Page::query()->whereIn('slug', ['privacy-policy', 'terms-and-conditions'])->where('status', PublicationStatus::Draft)->count())->toBe(2)
        ->and(Service::query()->where('status', PublicationStatus::Published)->count())->toBe(9)
        ->and(Industry::query()->where('status', PublicationStatus::Published)->count())->toBe(6)
        ->and(Faq::query()->where('status', PublicationStatus::Published)->count())->toBe(35)
        ->and(MediaAsset::query()->where('visibility', Visibility::Public)->count())->toBe(47)
        ->and(MediaAsset::query()->where('visibility', Visibility::Private)->count())->toBe(17)
        ->and(MediaAssignment::query()->count())->toBe(53)
        ->and(Admin::query()->count())->toBe(0)
        ->and(Client::query()->count())->toBe(0)
        ->and(PortfolioProject::query()->count())->toBe(0)
        ->and(FilmCampaign::query()->count())->toBe(0)
        ->and(Enquiry::query()->count())->toBe(0);

    foreach ([
        '/',
        '/about',
        '/services',
        '/services/digital-marketing',
        '/services/n-house-pr-public-relations',
        '/industries',
        '/industries/film-entertainment',
        '/portfolio',
        '/film-promotions',
        '/contact',
    ] as $url) {
        $this->get($url)->assertOk();
    }

    $this->get('/privacy-policy')->assertNotFound();
    $this->get('/terms-and-conditions')->assertNotFound();
    $this->get('/services/film-entertainment-promotions')->assertRedirect('/film-promotions')->assertStatus(301);
    $this->get('/enquiries')->assertRedirect('/contact')->assertStatus(301);

    expect(Artisan::call('vvm:integrity:check'))->toBe(0);

    // Rerunning LiveWebsiteSeeder must preserve admin edits and avoid duplicate revisions
    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $about->update(['title' => 'Edited About Title']);
    $revisionCountBefore = ContentRevision::query()->count();

    $this->seed(LiveWebsiteSeeder::class);

    expect($about->fresh()?->title)->toBe('Edited About Title')
        ->and(ContentRevision::query()->count())->toBe($revisionCountBefore)
        ->and(MediaAssignment::query()->count())->toBe(53);
});
