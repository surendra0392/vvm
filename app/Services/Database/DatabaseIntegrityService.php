<?php

namespace App\Services\Database;

use App\Enums\AssetStatus;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\Service;
use Database\Seeders\CorePageSeeder;
use Database\Seeders\IndustrySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Strictly read-only relational, publication, media, and configuration integrity auditor.
 * Returns structured diagnostics separating critical failures from non-blocking warnings.
 */
final class DatabaseIntegrityService
{
    /** @return array{
     *     healthy: bool,
     *     critical_count: int,
     *     warning_count: int,
     *     critical_issues: list<array{category: string, code: string, message: string, count: int}>,
     *     warnings: list<array{category: string, code: string, message: string, count: int}>,
     *     summary: array<string, mixed>
     * }
     */
    public function audit(bool $strictMedia = false): array
    {
        $critical = [];
        $warnings = [];

        $addCritical = static function (string $category, string $code, string $message, int $count = 1) use (&$critical): void {
            if ($count > 0) {
                $critical[] = compact('category', 'code', 'message', 'count');
            }
        };

        $addWarning = static function (string $category, string $code, string $message, int $count = 1) use (&$warnings): void {
            if ($count > 0) {
                $warnings[] = compact('category', 'code', 'message', 'count');
            }
        };

        // 1. Required master tables & foundational identities
        $expectedRoles = array_keys(RolePermissionSeeder::MODULES);
        $roleCount = DB::table('roles')->whereIn('slug', $expectedRoles)->count();
        if ($roleCount < count($expectedRoles)) {
            $addCritical('foundation', 'missing_roles', 'One or more required administrator roles are missing.', count($expectedRoles) - $roleCount);
        }

        $permissionCount = DB::table('permissions')->count();
        if ($permissionCount < 109) {
            $addCritical('foundation', 'missing_permissions', 'Permission registry has fewer than the expected 109 definitions.', 109 - $permissionCount);
        }

        $corePagesCount = DB::table('pages')->whereIn('slug', array_keys(CorePageSeeder::PAGES))->whereNull('deleted_at')->count();
        if ($corePagesCount < count(CorePageSeeder::PAGES)) {
            $addCritical('foundation', 'missing_core_pages', 'One or more of the 9 core CMS pages are missing.', count(CorePageSeeder::PAGES) - $corePagesCount);
        }

        $servicesCount = DB::table('services')->whereIn('slug', array_keys(ServiceSeeder::SERVICES))->whereNull('deleted_at')->count();
        if ($servicesCount < count(ServiceSeeder::SERVICES)) {
            $addCritical('foundation', 'missing_services', 'One or more of the 9 canonical services are missing.', count(ServiceSeeder::SERVICES) - $servicesCount);
        }

        $industriesCount = DB::table('industries')->whereNull('deleted_at')->count();
        if ($industriesCount < count(IndustrySeeder::INDUSTRIES)) {
            $addCritical('foundation', 'missing_industries', 'One or more of the 6 canonical industries are missing.', count(IndustrySeeder::INDUSTRIES) - $industriesCount);
        }

        // Canonical N-HOUSE PR & Film Promotions invariants
        $inhouse = DB::table('services')->where('slug', 'n-house-pr-public-relations')->value('name');
        if ($inhouse !== null && $inhouse !== 'N-HOUSE PR & PUBLIC RELATIONS') {
            $addCritical('foundation', 'canonical_service_title_mismatch', 'N-HOUSE PR & PUBLIC RELATIONS canonical name was altered.', 1);
        }

        $filmServiceDest = DB::table('services')->where('slug', 'film-entertainment-promotions')->value('destination_url');
        if ($filmServiceDest !== null && $filmServiceDest !== '/film-promotions') {
            $addCritical('foundation', 'film_canonical_route_mismatch', 'Film & Entertainment Promotions destination_url must resolve to /film-promotions.', 1);
        }

        $menuCount = DB::table('menus')->whereIn('location', ['primary_header', 'footer_services', 'footer_company', 'footer_legal'])->count();
        if ($menuCount < 4) {
            $addWarning('foundation', 'missing_menus', 'Expected navigation menus (4) are not fully registered.', 4 - $menuCount);
        }

        $requiredSettings = [
            ['company', 'name'],
            ['company', 'primary_email'],
            ['seo', 'allow_indexing'],
            ['analytics', 'enabled'],
            ['enquiries', 'consent_version'],
        ];
        $missingSettings = collect($requiredSettings)
            ->filter(fn (array $pair): bool => ! DB::table('settings')->where('group', $pair[0])->where('key', $pair[1])->exists())
            ->count();
        if ($missingSettings > 0) {
            $addWarning('settings', 'missing_required_settings', 'Required foundational global setting keys are missing.', $missingSettings);
        }

        // 2. Orphaned & inconsistent relationship checks
        $addCritical(
            'relations',
            'orphan_page_sections',
            'Page sections exist without a valid parent page.',
            DB::table('page_sections')->whereNotIn('page_id', DB::table('pages')->select('id'))->count(),
        );

        $addCritical(
            'relations',
            'orphan_section_items',
            'Page section items exist without a valid parent page section.',
            DB::table('page_section_items')->whereNotIn('page_section_id', DB::table('page_sections')->select('id'))->count(),
        );

        $addCritical(
            'relations',
            'orphan_case_studies',
            'Case studies reference nonexistent portfolio projects.',
            DB::table('case_studies')->whereNotIn('portfolio_project_id', DB::table('portfolio_projects')->select('id'))->count(),
        );

        $addCritical(
            'relations',
            'orphan_project_metrics',
            'Project metrics reference nonexistent portfolio projects.',
            DB::table('project_metrics')->whereNotIn('portfolio_project_id', DB::table('portfolio_projects')->select('id'))->count(),
        );

        $addCritical(
            'relations',
            'duplicate_film_campaign_stages',
            'Film campaigns contain duplicate stage_type definitions.',
            DB::query()->fromSub(
                DB::table('film_campaign_stages')
                    ->select('film_campaign_id', 'stage_type')
                    ->groupBy('film_campaign_id', 'stage_type')
                    ->havingRaw('COUNT(*) > 1'),
                'dup_stages',
            )->count(),
        );

        $addCritical(
            'relations',
            'mismatched_film_activity_stage_ownership',
            'Film campaign activities reference a stage belonging to a different film campaign.',
            DB::table('film_campaign_activities as a')
                ->join('film_campaign_stages as s', 's.id', '=', 'a.film_campaign_stage_id')
                ->whereColumn('a.film_campaign_id', '!=', 's.film_campaign_id')
                ->count(),
        );

        $addCritical(
            'relations',
            'inconsistent_film_enquiry_details',
            'FilmEnquiryDetail records exist on enquiries not typed as film_promotion.',
            DB::table('film_enquiry_details as f')
                ->join('enquiries as e', 'e.id', '=', 'f.enquiry_id')
                ->where('e.enquiry_type', '!=', 'film_promotion')
                ->count(),
        );

        $addCritical(
            'relations',
            'orphan_media_assignments',
            'Media assignments reference missing media assets.',
            DB::table('media_assignments')->whereNotIn('media_asset_id', DB::table('media_assets')->select('id'))->count(),
        );

        $addCritical(
            'relations',
            'broken_menu_items',
            'Menu items reference missing parent menus.',
            DB::table('menu_items')->whereNotIn('menu_id', DB::table('menus')->select('id'))->count(),
        );

        $brokenMenuParents = DB::table('menu_items as c')
            ->whereNotNull('c.parent_id')
            ->whereNotIn('c.parent_id', DB::table('menu_items')->select('id'))
            ->count();
        $addCritical('relations', 'broken_menu_item_parents', 'Menu items reference missing parent_id items.', $brokenMenuParents);

        // 3. Duplicate controlled identifiers
        foreach (['pages', 'services', 'industries', 'portfolio_categories', 'portfolio_projects', 'film_campaigns', 'clients', 'partners'] as $slugTable) {
            $dups = DB::query()->fromSub(
                DB::table($slugTable)
                    ->when(Schema::hasColumn($slugTable, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                    ->select('slug')
                    ->groupBy('slug')
                    ->havingRaw('COUNT(*) > 1'),
                "dup_{$slugTable}",
            )->count();
            $addCritical('uniqueness', "duplicate_slug_{$slugTable}", "Duplicate non-deleted slugs detected in {$slugTable}.", $dups);
        }

        $dupRefs = DB::query()->fromSub(
            DB::table('enquiries')
                ->select('enquiry_reference')
                ->groupBy('enquiry_reference')
                ->havingRaw('COUNT(*) > 1'),
            'dup_enquiry_refs',
        )->count();
        $addCritical('uniqueness', 'duplicate_enquiry_references', 'Duplicate enquiry_reference values exist.', $dupRefs);

        $selfRedirects = DB::table('redirects')
            ->whereColumn('source_path', 'destination')
            ->count();
        $addCritical('seo', 'self_redirects', 'Active or stored redirects loop directly to themselves.', $selfRedirects);

        // 4. Published revision pointers & private media isolation
        $publishableModels = [
            ['pages', Page::class, 'status'],
            ['services', Service::class, 'status'],
            ['industries', Industry::class, 'status'],
            ['portfolio_projects', PortfolioProject::class, 'status'],
            ['reusable_blocks', ReusableBlock::class, 'status'],
            ['film_campaigns', FilmCampaign::class, 'publication_status'],
        ];

        $brokenRevisions = 0;
        foreach ($publishableModels as [$table, $modelClass, $statusCol]) {
            $morph = (new $modelClass)->getMorphClass();
            $publishedRows = DB::table($table)
                ->where($statusCol, PublicationStatus::Published->value)
                ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->get(['id', 'published_revision_id']);

            foreach ($publishedRows as $row) {
                if ($row->published_revision_id === null) {
                    $brokenRevisions++;

                    continue;
                }
                $matches = ContentRevision::query()
                    ->whereKey($row->published_revision_id)
                    ->where('revisionable_type', $morph)
                    ->where('revisionable_id', $row->id)
                    ->exists();
                if (! $matches) {
                    $brokenRevisions++;
                }
            }
        }
        $addCritical('publication', 'broken_published_revision_pointers', 'Published records point to missing or mismatched ContentRevision snapshots.', $brokenRevisions);

        $privateLeaks = 0;
        $missingMediaOriginals = 0;
        $missingPhysicalFiles = 0;
        $assets = MediaAsset::query()->with('media')->get();
        foreach ($assets as $asset) {
            if ($asset->visibility === Visibility::Private && $asset->getFirstMedia('public_delivery') !== null) {
                $privateLeaks++;
            }

            if ($asset->asset_status === AssetStatus::Active) {
                $original = $asset->getFirstMedia('original');
                if ($original === null) {
                    $missingMediaOriginals++;
                } elseif (! is_file($original->getPath())) {
                    $missingPhysicalFiles++;
                }
            }
        }

        $addCritical('media', 'private_media_public_leak', 'Private media assets contain leaked public_delivery media records.', $privateLeaks);
        if ($strictMedia) {
            $addCritical('media', 'missing_active_media_originals', 'Active MediaAsset records lack an original Spatie media file.', $missingMediaOriginals);
            $addCritical('media', 'missing_physical_media_files', 'Original media rows point to missing files on disk.', $missingPhysicalFiles);
        } else {
            $addWarning('media', 'missing_active_media_originals', 'Active MediaAsset records lack an attached Spatie original row.', $missingMediaOriginals);
            $addWarning('media', 'missing_physical_media_files', 'Original media rows point to missing files on local disk.', $missingPhysicalFiles);
        }

        return [
            'healthy' => $critical === [],
            'critical_count' => count($critical),
            'warning_count' => count($warnings),
            'critical_issues' => $critical,
            'warnings' => $warnings,
            'summary' => [
                'database' => DB::connection()->getDatabaseName(),
                'driver' => DB::connection()->getDriverName(),
                'roles' => $roleCount,
                'permissions' => $permissionCount,
                'core_pages' => $corePagesCount,
                'services' => $servicesCount,
                'industries' => $industriesCount,
                'media_assets' => $assets->count(),
                'enquiries' => DB::table('enquiries')->count(),
                'portfolio_projects' => DB::table('portfolio_projects')->count(),
                'film_campaigns' => DB::table('film_campaigns')->count(),
            ],
        ];
    }
}
