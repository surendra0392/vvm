<?php

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\FilmEnquiryDetail;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\MediaAssetRegistrySeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('registers inventoried sources without creating physical media records', function () {
    $this->seed(MediaAssetRegistrySeeder::class);
    $asset = MediaAsset::firstOrFail();
    $asset->update(['alt_text' => 'Editorial alt text']);
    $this->seed(MediaAssetRegistrySeeder::class);

    expect(MediaAsset::count())->toBe(64)
        ->and(MediaAsset::where('asset_status', 'pending_import')->count())->toBe(64)
        ->and(MediaAsset::publiclyVisible()->count())->toBe(0)
        ->and(DB::table('media')->count())->toBe(0)
        ->and($asset->refresh()->alt_text)->toBe('Editorial alt text')
        ->and(strlen($asset->checksum))->toBe(64)
        ->and($asset->publicUrl())->toBeNull();
    expect(fn () => MediaAsset::factory()->create(['asset_key' => $asset->asset_key]))->toThrow(QueryException::class);
});

it('shares one media asset across contexts and protects singleton and ownership rules', function () {
    $asset = MediaAsset::factory()->pendingImport()->create();
    $second = MediaAsset::factory()->create();
    $page = Page::factory()->create();
    $service = Service::factory()->create();
    $page->mediaAssignments()->create(['media_asset_id' => $asset->id, 'collection_key' => 'hero']);
    $service->mediaAssignments()->create(['media_asset_id' => $asset->id, 'collection_key' => 'card']);
    $page->mediaAssignments()->create(['media_asset_id' => $asset->id, 'collection_key' => 'gallery']);
    $page->mediaAssignments()->create(['media_asset_id' => $second->id, 'collection_key' => 'gallery']);

    expect($asset->assignments()->count())->toBe(3)
        ->and($service->mediaAssignments()->firstOrFail()->mediaAsset->is($asset))->toBeTrue();
    expect(fn () => $page->mediaAssignments()->create(['media_asset_id' => $second->id, 'collection_key' => 'hero']))->toThrow(QueryException::class);
    expect(fn () => $page->mediaAssignments()->create(['media_asset_id' => $asset->id, 'collection_key' => 'gallery']))->toThrow(QueryException::class);
    expect(fn () => MediaAssignment::factory()->create(['assignable_type' => 'admin']))->toThrow(InvalidArgumentException::class);
    expect(fn () => $asset->forceDelete())->toThrow(LogicException::class);
    $asset->delete();
    expect($asset->assignments()->count())->toBe(3);
});

it('only resolves an existing public file for an active public asset', function () {
    Storage::fake('local');
    Storage::fake('public');

    $asset = MediaAsset::factory()->active()->publicAsset()->create();
    expect($asset->publicUrl())->toBeNull();

    $media = $asset->addMedia(UploadedFile::fake()->image('approved.png'))
        ->toMediaCollection('original', 'public');
    $asset->unsetRelation('media');

    expect($asset->publicUrl())->toEndWith('/approved.png');
    expect(fn () => $asset->forceDelete())->toThrow(LogicException::class);

    $asset->update(['visibility' => 'private']);
    expect($asset->publicUrl())->toBeNull();
    $asset->update(['visibility' => 'public']);
    Storage::disk('public')->delete($media->getPathRelativeToRoot());
    expect($asset->publicUrl())->toBeNull();

    $private = MediaAsset::factory()->active()->privateAsset()->create();
    $privateMedia = $private->addMedia(UploadedFile::fake()->image('private.png'))->toMediaCollection('original');
    expect($privateMedia->disk)->toBe('local')->and($private->publicUrl())->toBeNull();
});

it('retains enquiry notes, histories, follow-ups and the film details as operational records', function () {
    $admin = Admin::factory()->create();
    $service = Service::factory()->create();
    $industry = Industry::factory()->create();
    $enquiry = Enquiry::factory()->filmPromotion()->qualified()->for($service)->for($industry)
        ->for($admin, 'assignedAdmin')->create(['budget_min' => '12500.00', 'budget_max' => '18000.50']);
    $note = $enquiry->notes()->create(['admin_id' => $admin->id, 'note' => 'Private development note']);
    $enquiry->statusHistory()->create(['previous_status' => 'new', 'new_status' => 'qualified', 'changed_by_admin_id' => $admin->id]);
    $enquiry->assignmentHistory()->create(['assigned_admin_id' => $admin->id, 'assigned_by_admin_id' => $admin->id]);
    $enquiry->communications()->create(['channel' => 'email', 'direction' => 'outbound', 'summary' => 'Private summary', 'occurred_at' => now()]);
    $followUp = EnquiryFollowUp::factory()->for($enquiry)->pending()->create(['due_at' => now()->subDay()]);
    EnquiryFollowUp::factory()->for($enquiry)->completed()->create(['due_at' => now()->subDay()]);
    $details = FilmEnquiryDetail::factory()->for($enquiry)->create();

    expect($enquiry->assignedAdmin->is($admin))->toBeTrue()
        ->and($enquiry->service->is($service))->toBeTrue()
        ->and($enquiry->industry->is($industry))->toBeTrue()
        ->and($enquiry->filmDetails->is($details))->toBeTrue()
        ->and($enquiry->notes()->firstOrFail()->is($note))->toBeTrue()
        ->and($note->toArray())->not->toHaveKey('note')
        ->and($enquiry->statusHistory()->count())->toBe(1)
        ->and($enquiry->assignmentHistory()->count())->toBe(1)
        ->and($enquiry->communications()->count())->toBe(1)
        ->and($enquiry->budget_max)->toBe('18000.50')
        ->and($enquiry->toArray())->not->toHaveKeys(['full_name', 'email', 'message'])
        ->and(EnquiryFollowUp::overdue()->get()->modelKeys())->toBe([$followUp->id]);
    expect(fn () => Enquiry::factory()->create(['enquiry_reference' => $enquiry->enquiry_reference]))->toThrow(QueryException::class);
    expect(fn () => FilmEnquiryDetail::factory()->for($enquiry)->create())->toThrow(QueryException::class);
    expect(fn () => FilmEnquiryDetail::factory()->for(Enquiry::factory()->create())->create())->toThrow(InvalidArgumentException::class);
    expect(fn () => Enquiry::factory()->create(['budget_min' => '20.00', 'budget_max' => '10.00']))->toThrow(InvalidArgumentException::class);

    $enquiry->delete();
    expect($enquiry->notes()->count())->toBe(1);
    expect(fn () => $enquiry->forceDelete())->toThrow(QueryException::class);
    $admin->forceDelete();
    expect($enquiry->refresh()->assigned_admin_id)->toBeNull()->and($note->refresh()->admin_id)->toBeNull();
});

it('requires explicit public settings and limits sitemap entries to eligible content', function () {
    $name = Setting::factory()->create(['group' => 'company', 'key' => 'name', 'is_public' => true]);
    $private = Setting::factory()->create(['group' => 'analytics', 'key' => 'google_tag_manager_container_id', 'is_public' => true]);
    $asset = MediaAsset::factory()->create();
    $logo = Setting::factory()->create([
        'group' => 'branding', 'key' => 'primary_logo', 'value_type' => 'media_asset', 'value' => null,
        'media_asset_id' => $asset->id, 'is_public' => true,
    ]);

    expect($name->valueForPublic())->toBe('Development fixture')
        ->and($private->valueForPublic())->toBeNull()
        ->and($private->toArray())->not->toHaveKey('value')
        ->and($logo->mediaAsset->is($asset))->toBeTrue()
        ->and($logo->valueForPublic())->toBeNull();
    expect(fn () => Setting::factory()->create(['group' => 'company', 'key' => 'name']))->toThrow(QueryException::class);
    expect(fn () => Setting::factory()->create(['value_type' => 'boolean', 'value' => 'false']))->toThrow(InvalidArgumentException::class);

    $page = Page::factory()->published()->create();
    $draft = Page::factory()->draft()->create();
    $demo = PortfolioProject::factory()->publicProject()->demo()->published()->create();
    $privateProject = PortfolioProject::factory()->nonDemo()->privateProject()->published()->create();
    $filmService = Service::factory()->published()->create(['destination_type' => 'dedicated_page', 'destination_url' => '/film-promotions']);
    $flags = ['include_in_sitemap' => true, 'robots_index' => true];

    $metadata = $page->seo()->create($flags + ['canonical_url' => 'https://visualvibemedia.in/about']);
    foreach ([$draft, $demo, $privateProject, $filmService] as $content) {
        $content->seo()->create($flags);
    }

    expect(SeoMetadata::sitemapEligible()->get()->modelKeys())->toBe([$metadata->id]);
    expect(fn () => $page->seo()->create($flags))->toThrow(QueryException::class);
    expect(fn () => $page->seo()->make(['canonical_url' => 'https://example.org/about'])->save())->toThrow(InvalidArgumentException::class);
});

it('prevents unsafe redirect destinations, duplicate sources and redirect loops', function () {
    Redirect::factory()->create(['source_path' => '/old', 'destination' => '/new']);
    expect(fn () => Redirect::factory()->create(['source_path' => '/old', 'destination' => '/other']))->toThrow(QueryException::class);
    foreach (['//outside.example', 'https://outside.example', 'javascript:alert(1)', '/%2foutside.example', '/old?x=1'] as $destination) {
        expect(fn () => Redirect::factory()->create(['source_path' => '/old', 'destination' => $destination]))->toThrow(InvalidArgumentException::class);
    }
    expect(fn () => Redirect::factory()->create(['source_path' => '/new', 'destination' => '/old']))->toThrow(InvalidArgumentException::class);
});

it('owns menu nesting within one menu and rejects cycles and executable links', function () {
    $menu = Menu::factory()->create();
    $other = Menu::factory()->create(['location' => 'footer_company']);
    $parent = MenuItem::factory()->for($menu)->create();
    $child = MenuItem::factory()->for($menu)->for($parent, 'parent')->create();
    $grandchild = MenuItem::factory()->for($menu)->for($child, 'parent')->create();

    expect($parent->children()->firstOrFail()->is($child))->toBeTrue()
        ->and($grandchild->parent->is($child))->toBeTrue();
    expect(fn () => $parent->update(['parent_id' => $grandchild->id]))->toThrow(InvalidArgumentException::class);
    expect(fn () => MenuItem::factory()->for($other)->for($parent, 'parent')->create())->toThrow(ModelNotFoundException::class);
    expect(fn () => MenuItem::factory()->for($menu)->create(['url' => 'javascript:alert(1)']))->toThrow(InvalidArgumentException::class);
});

it('keeps append-only audit records and strips secrets and unrelated personal data', function () {
    $admin = Admin::factory()->create();
    $subject = Enquiry::factory()->create();
    $log = ActivityLog::factory()->for($admin, 'actor')->for($subject, 'subject')->create([
        'actor_type' => 'admin',
        'old_values' => ['status' => 'new', 'password' => 'secret', 'email' => 'private@example.invalid'],
        'new_values' => ['status' => 'qualified', 'smtp_password' => 'secret', 'is_public' => false, 'assigned_admin_id' => $admin->id],
    ]);

    expect($log->old_values)->toBe(['status' => 'new'])
        ->and($log->new_values)->toBe(['status' => 'qualified', 'is_public' => false, 'assigned_admin_id' => $admin->id])
        ->and($log->toArray())->not->toHaveKeys(['old_values', 'new_values'])
        ->and($log->subject->is($subject))->toBeTrue();
    expect(fn () => $log->update(['description' => 'Overwrite']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
    $admin->forceDelete();
    expect($log->fresh()->actor_id)->toBeNull();
});
