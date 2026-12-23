<?php

use App\Enums\AssetStatus;
use App\Enums\Visibility;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\PublicationService;
use App\Services\Editorial\RevisionDiffService;
use App\Services\RichText\RichTextSanitizer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('produces structured human-readable diffs across attributes, sections, ordering, media, and SEO and restores safely without auto-publishing', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'home')->firstOrFail();

    $graph = app(ContentGraphService::class);
    $diffService = app(RevisionDiffService::class);
    $publisher = app(PublicationService::class);

    $assetA = MediaAsset::factory()->create(['title' => 'Hero A', 'asset_status' => AssetStatus::Active, 'visibility' => Visibility::Public]);
    $assetB = MediaAsset::factory()->create(['title' => 'Hero B', 'asset_status' => AssetStatus::Active, 'visibility' => Visibility::Public]);

    $sec1 = PageSection::create([
        'page_id' => $page->id,
        'section_key' => 'intro',
        'section_type' => 'image_text',
        'internal_label' => 'Intro',
        'heading' => 'Original Intro',
        'body' => '<p>Original text.</p>',
        'sort_order' => 0,
        'is_enabled' => true,
    ]);
    $sec2 = PageSection::create([
        'page_id' => $page->id,
        'section_key' => 'process',
        'section_type' => 'working_process',
        'internal_label' => 'Process',
        'heading' => 'Our Process',
        'sort_order' => 1,
        'is_enabled' => true,
    ]);
    $page->mediaAssignments()->create(['media_asset_id' => $assetA->id, 'collection_key' => 'hero', 'sort_order' => 0]);

    $rev1 = $graph->createRevision($page->fresh(), $super, 'Version 1');
    $publisher->publish($page->fresh(), $super, $rev1, true);

    // Mutate title, reorder sections, disable sec2, swap media A -> B, add new section.
    $page->update(['title' => 'Updated Home Title']);
    $sec1->update(['heading' => 'Updated Intro', 'sort_order' => 1]);
    $sec2->update(['sort_order' => 0, 'is_enabled' => false]);
    PageSection::create([
        'page_id' => $page->id,
        'section_key' => 'new-band',
        'section_type' => 'cta',
        'internal_label' => 'New CTA Band',
        'heading' => 'Let us talk',
        'sort_order' => 2,
        'is_enabled' => true,
    ]);
    $page->mediaAssignments()->delete();
    $page->mediaAssignments()->create(['media_asset_id' => $assetB->id, 'collection_key' => 'hero', 'sort_order' => 0]);

    $rev2 = $graph->createRevision($page->fresh(), $super, 'Version 2');
    $diff = $diffService->compareRevisions($rev1, $rev2);

    expect($diff['summary']['attribute_changes'])->toBeGreaterThan(0)
        ->and($diff['summary']['section_changes'])->toBeGreaterThanOrEqual(3)
        ->and($diff['summary']['media_changes'])->toBe(1)
        ->and($diff['media'][0]['status'])->toBe('replaced');

    // Now turn assetA private before restoring rev1 -> restoration MUST warn and MUST NOT auto-publish!
    $assetA->update(['visibility' => Visibility::Private]);
    $liveBefore = $page->fresh()->published_revision_id;

    $result = $graph->restoreRevision($page->fresh(), $rev1, $super);
    expect($result['revision']->version_number)->toBeGreaterThan($rev2->version_number)
        ->and($result['warnings'])->not->toBeEmpty()
        ->and($page->fresh()->published_revision_id)->toBe($liveBefore)
        ->and($page->fresh()->title)->toBe($rev1->snapshot['attributes']['title']);
});

it('enforces optimistic concurrency lock_version protection and rejects stale updates with 409', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super);

    $page = Page::query()->where('slug', 'about')->firstOrFail();
    $initialLock = $page->lock_version;

    // First valid update increments lock_version.
    $this->patch("/admin/pages/{$page->id}", [
        'title' => 'About Updated First',
        'slug' => $page->slug,
        'template_key' => $page->template_key,
        'lock_version' => $initialLock,
    ])->assertRedirect();

    expect($page->fresh()->lock_version)->toBeGreaterThan($initialLock);

    // Second stale update using old lock_version MUST fail with HTTP 409 and preserve first update!
    $this->patchJson("/admin/pages/{$page->id}", [
        'title' => 'Stale Overwrite Attempt',
        'slug' => $page->slug,
        'template_key' => $page->template_key,
        'lock_version' => $initialLock,
    ])->assertStatus(409);

    expect($page->fresh()->title)->toBe('About Updated First');
});

it('sanitizes malicious XSS, unsafe links, SVG, iframes, and ungoverned images while producing safe rich text AST', function () {
    $sanitizer = app(RichTextSanitizer::class);
    $publicAsset = MediaAsset::factory()->create(['visibility' => Visibility::Public]);

    $dirty = <<<HTML
        <h2>Approved Heading</h2>
        <p onclick="alert(1)">Hello <strong onmouseover="evil()">World</strong></p>
        <script>alert('xss')</script>
        <iframe src="https://evil.example/frame"></iframe>
        <svg onload="alert(2)"></svg>
        <p><a href="javascript:alert(3)">Bad JS Link</a> and <a href="https://visualvibemedia.in/about">Good Link</a></p>
        <p><img src="https://evil.example/track.png" alt="Ungoverned" /><img src="/storage/ok.webp" data-media-asset-id="{$publicAsset->id}" alt="Governed" /></p>
    HTML;

    $issues = $sanitizer->validateSafe($dirty);
    expect($issues)->not->toBeEmpty();

    $clean = (string) $sanitizer->sanitize($dirty);
    expect($clean)
        ->toContain('<h2>Approved Heading</h2>')
        ->toContain('<strong>World</strong>')
        ->toContain('https://visualvibemedia.in/about')
        ->toContain('rel="noopener noreferrer"')
        ->not->toContain('<script')
        ->not->toContain('<iframe')
        ->not->toContain('<svg')
        ->not->toContain('onclick')
        ->not->toContain('onmouseover')
        ->not->toContain('javascript:')
        ->not->toContain('evil.example');

    $ast = $sanitizer->toAst($clean);
    expect($ast)->toBeArray()->not->toBeEmpty();
    $json = json_encode($ast);
    expect($json)->toContain('Approved Heading')->not->toContain('javascript:');
});
