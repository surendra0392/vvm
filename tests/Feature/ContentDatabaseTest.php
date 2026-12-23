<?php

use App\Enums\CampaignStatus;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\FilmCampaignStage;
use App\Models\Industry;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Models\Partner;
use App\Models\Permission;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\ReusableBlock;
use App\Models\Role;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\TestimonialAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('keeps administrator credentials encrypted or hashed on a separate identity', function () {
    $admin = Admin::factory()->active()->create([
        'two_factor_secret' => 'development-secret',
        'two_factor_recovery_codes' => ['development-recovery'],
    ]);

    expect($admin->getTable())->toBe('admins')
        ->and((new User)->getTable())->toBe('users')
        ->and(Schema::hasTable('users'))->toBeFalse()
        ->and(Hash::check('vvm-testing-only-Strong!123', $admin->password))->toBeTrue()
        ->and($admin->getRawOriginal('two_factor_secret'))->not->toBe('development-secret')
        ->and($admin->getRawOriginal('two_factor_recovery_codes'))->not->toContain('development-recovery')
        ->and($admin->fresh()->two_factor_recovery_codes)->toBe(['development-recovery'])
        ->and($admin->toArray())->not->toHaveKeys(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])
        ->and(Admin::active()->count())->toBe(1);

    Admin::factory()->suspended()->create();
    expect(Admin::active()->count())->toBe(1);
    expect(fn () => Admin::factory()->create(['email' => $admin->email]))->toThrow(QueryException::class);
});

it('stores unique administrator role and role permission assignments', function () {
    $admin = Admin::factory()->create();
    $role = Role::factory()->create();
    $permission = Permission::factory()->create();

    $admin->roles()->attach($role);
    $role->permissions()->attach($permission);

    expect($admin->roles()->firstOrFail()->permissions()->firstOrFail()->is($permission))->toBeTrue()
        ->and($permission->roles()->firstOrFail()->is($role))->toBeTrue();
    expect(fn () => $admin->roles()->attach($role))->toThrow(QueryException::class);
    expect(fn () => $role->permissions()->attach($permission))->toThrow(QueryException::class);
    $admin->forceDelete();
    expect(DB::table('admin_role')->where('admin_id', $admin->id)->exists())->toBeFalse();
});

it('preserves edited seed data, role mappings and navigation on rerun', function () {
    $this->seed(DatabaseSeeder::class);

    $service = Service::where('slug', 'digital-marketing')->firstOrFail();
    $service->update(['short_description' => 'Approved edit', 'status' => 'published', 'published_at' => now()]);
    $viewer = Role::where('slug', 'viewer')->firstOrFail();
    $permissions = $viewer->permissions()->pluck('key');
    $removedPermission = $viewer->permissions()->firstOrFail();
    $viewer->permissions()->detach($removedPermission);
    $header = DB::table('menus')->where('location', 'primary_header')->first();
    $item = DB::table('menu_items')->where('menu_id', $header->id)->where('sort_order', 1)->first();
    DB::table('menu_items')->where('id', $item->id)->update(['label' => 'Edited homepage label']);

    $this->seed(DatabaseSeeder::class);

    expect(Service::count())->toBe(9)->and(Industry::count())->toBe(6)
        ->and(Page::count())->toBe(9)->and(Role::count())->toBe(8)
        ->and(Service::where('slug', 'n-house-pr-public-relations')->value('name'))->toBe('N-HOUSE PR & PUBLIC RELATIONS')
        ->and(Service::where('slug', 'film-entertainment-promotions')->value('destination_url'))->toBe('/film-promotions')
        ->and(Page::published()->count())->toBe(0)
        ->and($service->refresh()->short_description)->toBe('Approved edit')
        ->and($permissions->every(fn ($key) => str_ends_with($key, '.view')))->toBeTrue()
        ->and($viewer->permissions()->whereKey($removedPermission)->exists())->toBeFalse()
        ->and(DB::table('menu_items')->where('id', $item->id)->value('label'))->toBe('Edited homepage label')
        ->and(DB::table('menu_items')->where('menu_id', $header->id)->count())->toBe(7)
        ->and(Admin::count())->toBe(0)
        ->and(PortfolioProject::count())->toBe(0)
        ->and(Testimonial::count())->toBe(0);
});

it('enforces page uniqueness and core singleton rules', function () {
    $page = Page::factory()->create(['page_type' => 'home']);
    expect(fn () => Page::factory()->create(['slug' => $page->slug]))->toThrow(QueryException::class);
    expect(fn () => Page::factory()->create(['page_type' => 'home']))->toThrow(QueryException::class);

    $page->delete();
    expect(fn () => Page::factory()->create(['page_type' => 'home']))->toThrow(QueryException::class);
    expect(Page::withTrashed()->whereKey($page)->firstOrFail()->trashed())->toBeTrue();
});

it('shares ordered sections and items across content models with one owner', function () {
    $page = Page::factory()->create();
    $service = Service::factory()->create();
    $later = PageSection::factory()->for($page)->create(['sort_order' => 2, 'is_enabled' => false]);
    $earlier = PageSection::factory()->for($page)->create(['sort_order' => 1, 'section_key' => 'intro']);
    $item = PageSectionItem::factory()->for($earlier, 'pageSection')->create(['item_type' => 'step']);
    $block = ReusableBlock::factory()->create();
    $earlier->reusableBlocks()->attach($block, ['sort_order' => 3]);

    $serviceSection = PageSection::factory()->create(['service_id' => $service->id, 'page_id' => null, 'section_key' => 'intro']);

    expect($page->sections()->get()->modelKeys())->toBe([$earlier->id, $later->id])
        ->and($page->sections()->enabled()->get()->modelKeys())->toBe([$earlier->id])
        ->and($earlier->items()->firstOrFail()->is($item))->toBeTrue()
        ->and($earlier->reusableBlocks()->firstOrFail()->is($block))->toBeTrue()
        ->and($service->sections()->firstOrFail()->is($serviceSection))->toBeTrue();
    expect(fn () => PageSection::factory()->for($page)->create(['section_key' => 'intro']))->toThrow(QueryException::class);
    expect(fn () => PageSection::factory()->for($page)->create(['service_id' => $service->id]))->toThrow(InvalidArgumentException::class);
    expect(fn () => $block->forceDelete())->toThrow(QueryException::class);
    $earlier->delete();
    expect(PageSectionItem::whereKey($item)->exists())->toBeFalse()
        ->and(ReusableBlock::whereKey($block)->exists())->toBeTrue();
});

it('versions content using stable aliases and strips data outside the snapshot format', function () {
    $page = Page::factory()->create();
    $revision = $page->revisions()->create([
        'version_number' => 1,
        'snapshot' => ['attributes' => ['title' => 'Approved title', 'password' => 'secret'], 'unrelated' => 'private'],
    ]);

    expect($revision->revisionable_type)->toBe('page')
        ->and($revision->revisionable->is($page))->toBeTrue()
        ->and($revision->snapshot)->toBe(['schema_version' => 1, 'attributes' => ['title' => 'Approved title']]);
    expect(fn () => $page->revisions()->create(['version_number' => 1, 'snapshot' => []]))->toThrow(QueryException::class);
    expect(fn () => $revision->update(['change_summary' => 'Overwrite']))->toThrow(LogicException::class);
    expect(fn () => ContentRevision::factory()->create(['revisionable_type' => 'admin']))->toThrow(InvalidArgumentException::class);
});

it('publishes only due content that has not been archived or soft deleted', function () {
    $published = Page::factory()->published()->create();
    Page::factory()->draft()->create();
    Page::factory()->scheduled()->create();
    Page::factory()->archived()->create(['published_at' => now()->subDay()]);
    Page::factory()->published()->create()->delete();

    expect(Page::published()->get()->modelKeys())->toBe([$published->id])
        ->and(Page::publiclyVisible()->firstOrFail()->status)->toBe(PublicationStatus::Published);
});

it('assigns services to industries and curates related services directionally', function () {
    $service = Service::factory()->featured()->create();
    $related = Service::factory()->create();
    $industry = Industry::factory()->create();

    $industry->services()->attach($service, ['sort_order' => 2, 'is_highlighted' => true]);
    $service->relatedServices()->attach($related, ['sort_order' => 1]);

    expect($service->industries()->firstOrFail()->is($industry))->toBeTrue()
        ->and($industry->services()->firstOrFail()->pivot->sort_order)->toBe(2)
        ->and($service->relatedServices()->firstOrFail()->is($related))->toBeTrue()
        ->and($related->relatedFrom()->firstOrFail()->is($service))->toBeTrue()
        ->and(Service::featured()->count())->toBe(1);
    expect(fn () => $industry->services()->attach($service))->toThrow(QueryException::class);
    expect(fn () => Service::factory()->create(['slug' => $service->slug]))->toThrow(QueryException::class);
    expect(fn () => Industry::factory()->create(['slug' => $industry->slug]))->toThrow(QueryException::class);
    expect(fn () => Service::factory()->create(['slug' => 'film-entertainment-promotions']))->toThrow(InvalidArgumentException::class);
});

it('publishes only real public projects, eligible case studies and verified metrics', function () {
    $project = PortfolioProject::factory()->nonDemo()->publicProject()->published()->create();
    $private = PortfolioProject::factory()->nonDemo()->privateProject()->published()->create();
    $demo = PortfolioProject::factory()->publicProject()->demo()->published()->create();
    $category = PortfolioCategory::factory()->create();
    $service = Service::factory()->create();
    $industry = Industry::factory()->create();
    $project->categories()->attach($category);
    $project->services()->attach($service);
    $project->industries()->attach($industry);
    $caseStudy = CaseStudy::factory()->for($project, 'portfolioProject')->published()->create();
    CaseStudy::factory()->for($private, 'portfolioProject')->published()->create();
    CaseStudy::factory()->for($demo, 'portfolioProject')->published()->create();

    $metric = ProjectMetric::factory()->for($project, 'portfolioProject')->create([
        'numeric_value' => '10.1234', 'is_public' => true, 'verification_status' => 'verified', 'verified_at' => now(),
    ]);
    ProjectMetric::factory()->for($project, 'portfolioProject')->create(['is_public' => true]);
    ProjectMetric::factory()->for($demo, 'portfolioProject')->create([
        'is_public' => true, 'verification_status' => 'verified', 'verified_at' => now(),
    ]);

    expect($project->categories()->firstOrFail()->is($category))->toBeTrue()
        ->and($project->services()->firstOrFail()->is($service))->toBeTrue()
        ->and($project->industries()->firstOrFail()->is($industry))->toBeTrue()
        ->and(PortfolioProject::published()->get()->modelKeys())->toBe([$project->id])
        ->and(CaseStudy::published()->get()->modelKeys())->toBe([$caseStudy->id])
        ->and(ProjectMetric::publiclyVisible()->get()->modelKeys())->toBe([$metric->id])
        ->and($metric->refresh()->numeric_value)->toBe('10.1234');
    expect(fn () => CaseStudy::factory()->for($project, 'portfolioProject')->create())->toThrow(QueryException::class);
});

it('tracks film operations separately from publication and ties activities to the correct stage', function () {
    $campaign = FilmCampaign::factory()->nonDemo()->completed()->published()->create();
    $unpublished = FilmCampaign::factory()->nonDemo()->completed()->draft()->create();
    FilmCampaign::factory()->completed()->published()->create();
    $stage = FilmCampaignStage::factory()->for($campaign)->create();
    $activity = FilmCampaignActivity::factory()->for($campaign)->for($stage, 'stage')->create(['is_public' => true]);
    $service = Service::factory()->create();
    $campaign->services()->attach($service);
    $metric = FilmCampaignMetric::factory()->for($campaign)->create([
        'is_public' => true, 'verification_status' => 'verified', 'verified_at' => now(),
    ]);

    expect($campaign->campaign_status)->toBe(CampaignStatus::Completed)
        ->and($unpublished->publication_status)->toBe(PublicationStatus::Draft)
        ->and($campaign->stages()->firstOrFail()->is($stage))->toBeTrue()
        ->and($stage->activities()->firstOrFail()->is($activity))->toBeTrue()
        ->and($campaign->activities()->firstOrFail()->is($activity))->toBeTrue()
        ->and($campaign->services()->firstOrFail()->is($service))->toBeTrue()
        ->and(FilmCampaign::published()->get()->modelKeys())->toBe([$campaign->id])
        ->and(FilmCampaignMetric::publiclyVisible()->get()->modelKeys())->toBe([$metric->id]);
    expect(fn () => FilmCampaignActivity::factory()->for($unpublished, 'filmCampaign')->for($stage, 'stage')->create())->toThrow(QueryException::class);
});

it('keeps client and partner publicity gated and attaches reusable approved testimonials and FAQs', function () {
    $industry = Industry::factory()->create();
    $client = Client::factory()->for($industry)->create(['is_public' => true, 'logo_publication_approved_at' => now()]);
    $partner = Partner::factory()->create(['is_public' => true]);
    $service = Service::factory()->create();
    $testimonial = Testimonial::factory()->approved()->published()->for($client)->create();
    Testimonial::factory()->published()->for($client)->create();
    $faq = Faq::factory()->published()->create();

    $service->testimonialAssignments()->create(['testimonial_id' => $testimonial->id]);
    $service->faqAssignments()->create(['faq_id' => $faq->id, 'sort_order' => 7]);

    expect($industry->clients()->firstOrFail()->is($client))->toBeTrue()
        ->and(Client::publiclyVisible()->count())->toBe(1)
        ->and(Partner::publiclyVisible()->count())->toBe(0)
        ->and(Testimonial::publiclyVisible()->get()->modelKeys())->toBe([$testimonial->id])
        ->and(TestimonialAssignment::firstOrFail()->assignable->is($service))->toBeTrue()
        ->and(FaqAssignment::firstOrFail()->faq->is($faq))->toBeTrue()
        ->and($service->faqAssignments()->firstOrFail()->sort_order)->toBe(7);
    expect(fn () => $service->faqAssignments()->create(['faq_id' => $faq->id]))->toThrow(QueryException::class);
    expect(fn () => $service->testimonialAssignments()->create(['testimonial_id' => $testimonial->id]))->toThrow(QueryException::class);

    $partner->update(['logo_publication_approved_at' => now()]);
    $client->update(['is_public' => false]);

    expect(Partner::publiclyVisible()->count())->toBe(1)->and(Testimonial::publiclyVisible()->count())->toBe(0);
});
