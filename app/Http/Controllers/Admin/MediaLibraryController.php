<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssetStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Services\Media\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MediaLibraryController
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $status = trim((string) $request->query('status', ''));
        $visibility = trim((string) $request->query('visibility', ''));
        $folderId = $request->query('folder_id');
        $view = trim((string) $request->query('view', 'library'));

        $query = MediaAsset::query()
            ->with(['folder:id,name,slug', 'media'])
            ->withCount('assignments')
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('original_filename', 'like', "%{$search}%")
                    ->orWhere('asset_key', 'like', "%{$search}%")
                    ->orWhere('canonical_slot', 'like', "%{$search}%");
            }))
            ->when($category !== '', fn (Builder $q) => $q->where('asset_category', $category))
            ->when($status !== '' && AssetStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('asset_status', $status))
            ->when($visibility !== '' && Visibility::tryFrom($visibility) !== null, fn (Builder $q) => $q->where('visibility', $visibility))
            ->when(is_numeric($folderId), fn (Builder $q) => $q->where('media_folder_id', (int) $folderId))
            ->when($view === 'inventory', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub->where('is_canonical', true)->orWhere('is_alternative_candidate', true)))
            ->when($view === 'integrity', fn (Builder $q) => $q->where(fn (Builder $sub) => $sub->where('conversion_status', '!=', 'ready')->orWhere('asset_status', AssetStatus::PendingImport)))
            ->orderByDesc('id');

        $assets = $query->paginate(24)->withQueryString()->through(fn (MediaAsset $asset): array => $this->presentAsset($asset));

        $summary = [
            'total' => MediaAsset::count(),
            'active' => MediaAsset::where('asset_status', AssetStatus::Active)->count(),
            'pending_import' => MediaAsset::where('asset_status', AssetStatus::PendingImport)->count(),
            'public' => MediaAsset::where('visibility', Visibility::Public)->count(),
            'private' => MediaAsset::where('visibility', Visibility::Private)->count(),
            'canonical_mapped' => MediaAsset::where('is_canonical', true)->count(),
            'alternative_candidates' => MediaAsset::where('is_alternative_candidate', true)->count(),
            'conversions_ready' => MediaAsset::where('conversion_status', 'ready')->count(),
            'conversions_failed' => MediaAsset::where('conversion_status', 'failed')->count(),
        ];

        return Inertia::render('admin/media/index', [
            'assets' => $assets,
            'summary' => $summary,
            'folders' => MediaFolder::query()->withCount('assets')->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'categories' => MediaAsset::query()->distinct()->orderBy('asset_category')->pluck('asset_category')->values()->all(),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $status,
                'visibility' => $visibility,
                'folder_id' => is_numeric($folderId) ? (int) $folderId : null,
                'view' => $view,
            ],
        ]);
    }

    public function picker(Request $request): JsonResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $search = trim((string) $request->query('search', ''));
        $visibility = trim((string) $request->query('visibility', ''));
        $mimePrefix = trim((string) $request->query('mime_prefix', ''));
        $folderId = $request->query('folder_id');

        $assets = MediaAsset::query()
            ->with('media')
            ->where('asset_status', AssetStatus::Active)
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('original_filename', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            }))
            ->when($visibility !== '' && Visibility::tryFrom($visibility) !== null, fn (Builder $q) => $q->where('visibility', $visibility))
            ->when($mimePrefix !== '', fn (Builder $q) => $q->where('mime_type', 'like', "{$mimePrefix}%"))
            ->when(is_numeric($folderId), fn (Builder $q) => $q->where('media_folder_id', (int) $folderId))
            ->orderByDesc('id')
            ->paginate(18);

        $filtered = $assets->getCollection()
            ->filter(fn (MediaAsset $a): bool => $this->media->canAdminAccessAsset($admin, $a))
            ->map(fn (MediaAsset $a): array => $this->presentAsset($a))
            ->values()
            ->all();

        return response()->json([
            'data' => $filtered,
            'current_page' => $assets->currentPage(),
            'last_page' => $assets->lastPage(),
            'total' => $assets->total(),
        ]);
    }

    /** @return array<string, mixed> */
    private function presentAsset(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'asset_key' => $asset->asset_key,
            'title' => $asset->title,
            'original_filename' => $asset->original_filename,
            'alt_text' => $asset->alt_text,
            'caption' => $asset->caption,
            'asset_category' => $asset->asset_category,
            'asset_status' => $asset->asset_status->value,
            'visibility' => $asset->visibility->value,
            'mime_type' => $asset->mime_type,
            'width' => $asset->width,
            'height' => $asset->height,
            'file_size' => $asset->file_size,
            'conversion_status' => $asset->conversion_status,
            'conversion_error' => $asset->conversion_error,
            'is_canonical' => $asset->is_canonical,
            'canonical_slot' => $asset->canonical_slot,
            'is_alternative_candidate' => $asset->is_alternative_candidate,
            'folder_name' => $asset->folder?->name,
            'assignments_count' => (int) ($asset->getAttribute('assignments_count') ?? 0),
            'has_file' => $asset->getFirstMedia('original') !== null || $asset->getFirstMedia('public_delivery') !== null,
            'public_url' => $asset->publicUrl('card') ?? $asset->publicUrl(),
            'thumbnail_url' => $asset->publicUrl('thumb') ?? "/admin/media/{$asset->id}/file?variant=thumb",
        ];
    }
}
