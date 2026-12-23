<?php

use App\Models\Enquiry;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignStage;
use App\Models\MediaAsset;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $password = getenv('VVM_PHASE09B_TEST_MYSQL_PASSWORD');

    if ($password === false || $password === '') {
        $this->markTestSkipped('Set VVM_PHASE09B_TEST_MYSQL_PASSWORD for the disposable schema.');
    }

    config(['database.connections.phase09b_mysql' => array_replace(config('database.connections.mysql'), [
        'url' => null,
        'unix_socket' => '',
        'host' => '127.0.0.1',
        'port' => 33409,
        'database' => 'visual_vibe_media_phase09b_test',
        'username' => 'vvm_phase09b_test',
        'password' => $password,
    ])]);

    $connection = DB::connection('phase09b_mysql');
    $metadata = $connection->selectOne('SELECT DATABASE() AS db, VERSION() AS version, @@port AS port, @@foreign_key_checks AS checks_enabled');

    if ($metadata->db !== 'visual_vibe_media_phase09b_test' || (int) $metadata->port !== 33409
        || ! str_starts_with($metadata->version, '8.4.') || (int) $metadata->checks_enabled !== 1) {
        throw new RuntimeException('MySQL integration tests require the dedicated isolated MySQL 8.4 schema.');
    }

    DB::setDefaultConnection('phase09b_mysql');
    $connection->beginTransaction();
});

afterEach(function () {
    if (DB::getDefaultConnection() === 'phase09b_mysql') {
        DB::connection()->rollBack();
        DB::setDefaultConnection('sqlite');
        DB::purge('phase09b_mysql');
    }
});

it('enforces controlled states, budgets, one section owner and no self-related services in MySQL', function () {
    $enquiry = Enquiry::factory()->create();
    $service = Service::factory()->create();
    $page = Page::factory()->create();
    $section = $page->sections()->create(['section_key' => 'intro', 'section_type' => 'introduction', 'internal_label' => 'Intro']);

    expect(fn () => DB::table('enquiries')->where('id', $enquiry->id)->update(['budget_min' => 100, 'budget_max' => 20]))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('pages')->where('id', $page->id)->update(['status' => 'uncontrolled']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('page_sections')->where('id', $section->id)->update(['service_id' => $service->id]))
        ->toThrow(QueryException::class);
    expect(fn () => $service->relatedServices()->attach($service))->toThrow(QueryException::class);
    expect(fn () => $page->forceDelete())->toThrow(QueryException::class);
});

it('rejects cross-owner rows and preserves referenced assets in MySQL', function () {
    $first = FilmCampaign::factory()->create();
    $second = FilmCampaign::factory()->create();
    $stage = FilmCampaignStage::factory()->for($first)->create();

    expect(fn () => DB::table('film_campaign_activities')->insert([
        'film_campaign_id' => $second->id,
        'film_campaign_stage_id' => $stage->id,
        'activity_type' => 'poster_launch',
        'title' => 'Isolated fixture',
    ]))->toThrow(QueryException::class);

    $menu = Menu::where('location', 'primary_header')->first() ?? Menu::factory()->create();
    $other = Menu::where('location', 'footer_company')->first()
        ?? Menu::factory()->create(['location' => 'footer_company']);
    $parent = MenuItem::factory()->for($menu)->create();
    expect(fn () => DB::table('menu_items')->insert([
        'menu_id' => $other->id, 'parent_id' => $parent->id, 'label' => 'Wrong menu',
        'link_type' => 'internal_url', 'url' => '/fixture',
    ]))->toThrow(QueryException::class);

    $page = Page::factory()->create();
    [$one, $two] = MediaAsset::factory()->count(2)->create();
    $page->mediaAssignments()->create(['media_asset_id' => $one->id, 'collection_key' => 'card']);
    expect(fn () => $page->mediaAssignments()->create(['media_asset_id' => $two->id, 'collection_key' => 'card']))->toThrow(QueryException::class);
    expect(fn () => DB::table('media_assets')->where('id', $one->id)->delete())->toThrow(QueryException::class);
    expect(DB::table('media_assets')->where('id', $one->id)->exists())->toBeTrue();
});

it('keeps MySQL singleton keys unique even after soft deletion', function () {
    $first = Page::where('page_type', 'home')->first() ?? Page::factory()->create(['page_type' => 'home']);
    $first->delete();

    expect(fn () => Page::factory()->create(['page_type' => 'home']))->toThrow(QueryException::class);
    expect(Page::withTrashed()->findOrFail($first->id)->trashed())->toBeTrue();
});
