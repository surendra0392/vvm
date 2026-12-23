<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssetStatus;
use App\Enums\AuditEvent;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Services\Media\MediaService;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaAssetDetailController
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    public function show(Request $request, MediaAsset $asset): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $asset->load(['folder:id,name,slug', 'assignments', 'media', 'uploadedByAdmin:id,name']);

        return Inertia::render('admin/media/show', [
            'asset' => [
                'id' => $asset->id,
                'asset_key' => $asset->asset_key,
                'title' => $asset->title,
                'original_filename' => $asset->original_filename,
                'description' => $asset->description,
                'alt_text' => $asset->alt_text,
                'caption' => $asset->caption,
                'credit' => $asset->credit,
                'copyright_information' => $asset->copyright_information,
                'source_type' => $asset->source_type->value,
                'asset_category' => $asset->asset_category,
                'asset_status' => $asset->asset_status->value,
                'visibility' => $asset->visibility->value,
                'mime_type' => $asset->mime_type,
                'width' => $asset->width,
                'height' => $asset->height,
                'file_size' => $asset->file_size,
                'focal_point_x' => $asset->focal_point_x !== null ? (float) $asset->focal_point_x : 0.5,
                'focal_point_y' => $asset->focal_point_y !== null ? (float) $asset->focal_point_y : 0.5,
                'media_folder_id' => $asset->media_folder_id,
                'conversion_status' => $asset->conversion_status,
                'conversion_error' => $asset->conversion_error,
                'is_canonical' => $asset->is_canonical,
                'canonical_slot' => $asset->canonical_slot,
                'is_alternative_candidate' => $asset->is_alternative_candidate,
                'uploaded_by' => $asset->uploadedByAdmin?->name,
                'public_url' => $asset->publicUrl('hero') ?? $asset->publicUrl(),
                'public_variants' => $asset->publicVariants(),
                'preview_url' => $asset->publicUrl('card') ?? "/admin/media/{$asset->id}/file?variant=card",
                'download_url' => "/admin/media/{$asset->id}/file",
                'assignments' => $asset->assignments->map(fn ($a): array => [
                    'id' => $a->id,
                    'assignable_type' => $a->assignable_type,
                    'assignable_id' => $a->assignable_id,
                    'collection_key' => $a->collection_key->value,
                ])->values()->all(),
            ],
            'folders' => MediaFolder::query()->orderBy('sort_order')->get(['id', 'name', 'slug']),
        ]);
    }

    public function update(Request $request, MediaAsset $asset): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'credit' => ['nullable', 'string', 'max:255'],
            'copyright_information' => ['nullable', 'string', 'max:255'],
            'media_folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
            'focal_point_x' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'focal_point_y' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ]);

        $asset->update($data);
        Audit::recordModel(AuditEvent::RecordUpdated, 'media', $admin, $asset, "Updated media metadata for {$asset->original_filename}");

        return to_route('admin.media.show', $asset)->with('admin_status', 'Media asset metadata saved.');
    }

    public function updateVisibility(Request $request, MediaAsset $asset): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $data = $request->validate(['visibility' => ['required', Rule::enum(Visibility::class)]]);
        $this->media->setVisibility($asset, Visibility::from((string) $data['visibility']), $admin);

        return to_route('admin.media.show', $asset)->with('admin_status', 'Media visibility updated and storage delivery synchronized.');
    }

    public function updateStatus(Request $request, MediaAsset $asset): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $data = $request->validate(['asset_status' => ['required', Rule::enum(AssetStatus::class)]]);
        $this->media->setAssetStatus($asset, AssetStatus::from((string) $data['asset_status']), $admin);

        return to_route('admin.media.show', $asset)->with('admin_status', 'Media lifecycle status updated.');
    }

    public function replace(Request $request, MediaAsset $asset): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $data = $request->validate(['file' => ['required', 'file', 'max:25600']]);
        /** @var UploadedFile $file */
        $file = $data['file'];
        $replacement = $this->media->createReplacementAsset($asset, $file, $admin);

        return to_route('admin.media.show', $replacement)->with('admin_status', "Uploaded replacement asset (#{$replacement->id}) while keeping original asset (#{$asset->id}) intact for historical revisions.");
    }

    public function destroy(Request $request, MediaAsset $asset): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        if ($asset->assignments()->exists() || $asset->openGraphMetadata()->exists()
            || $asset->twitterMetadata()->exists() || $asset->settings()->exists() || $asset->proposals()->exists()) {
            throw ValidationException::withMessages(['asset' => 'This asset is actively referenced and cannot be deleted. Detach all usages first.']);
        }

        $this->media->revokePublicDeliveryCopy($asset);
        $asset->delete();
        Audit::recordModel(AuditEvent::MediaRemoved, 'media', $admin, $asset, "Soft-deleted media asset {$asset->original_filename}");

        return to_route('admin.media.index')->with('admin_status', 'Media asset removed.');
    }

    public function serveFile(Request $request, MediaAsset $asset): BinaryFileResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->media->canAdminAccessAsset($admin, $asset), 403);

        $variant = $request->query('variant');
        $resolved = $this->media->resolveAuthorizedFilePath($asset, is_string($variant) ? $variant : null);
        abort_if($resolved === null, 404);

        $mime = (string) $resolved['mime'];
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $resolved['filename'])) ?: 'asset';
        $disposition = (str_starts_with($mime, 'image/') || str_starts_with($mime, 'video/'))
            ? 'inline'
            : 'attachment';

        return response()->file($resolved['path'], [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
    }
}
