<?php

namespace App\Services\Media;

use App\Enums\AssetSource;
use App\Enums\AssetStatus;
use App\Enums\AuditEvent;
use App\Enums\Confidentiality;
use App\Enums\MediaCollection;
use App\Enums\NotificationCategory;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\MediaFolder;
use App\Models\PortfolioProject;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class MediaService
{
    /** @var array<string, list<string>> */
    public const array ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/avif' => ['avif'],
        'image/gif' => ['gif'],
        'application/pdf' => ['pdf'],
        'video/mp4' => ['mp4'],
        'video/webm' => ['webm'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-powerpoint' => ['ppt'],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
    ];

    /** @var list<string> */
    private const array SINGLETON_COLLECTIONS = [
        'hero', 'mobile_hero', 'card', 'featured', 'logo', 'poster', 'thumbnail', 'avatar', 'video',
    ];

    public function __construct(
        private readonly AdminNotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $meta */
    public function upload(UploadedFile $file, Admin $actor, array $meta = []): MediaAsset
    {
        $validated = $this->validateUploadedFile($file);

        $folderId = isset($meta['media_folder_id']) && is_numeric($meta['media_folder_id'])
            ? (int) $meta['media_folder_id']
            : MediaFolder::query()->where('slug', 'general-uploads')->value('id');

        $visibility = isset($meta['visibility']) && $meta['visibility'] === Visibility::Public->value
            ? Visibility::Public
            : Visibility::Private;

        $category = is_string($meta['asset_category'] ?? null) && trim($meta['asset_category']) !== ''
            ? Str::slug(trim($meta['asset_category']))
            : 'general-uploads';

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $title = is_string($meta['title'] ?? null) && trim($meta['title']) !== ''
            ? trim($meta['title'])
            : Str::headline($baseName !== '' ? $baseName : 'Uploaded Asset');

        $asset = DB::transaction(function () use ($file, $actor, $validated, $folderId, $visibility, $category, $title, $meta): MediaAsset {
            $assetKey = substr($category, 0, 40).'-'.Str::lower(Str::random(16));

            $asset = MediaAsset::create([
                'asset_key' => $assetKey,
                'title' => substr($title, 0, 255),
                'original_filename' => substr(basename($file->getClientOriginalName()), 0, 255),
                'description' => is_string($meta['description'] ?? null) ? $meta['description'] : null,
                'alt_text' => is_string($meta['alt_text'] ?? null) ? $meta['alt_text'] : null,
                'caption' => is_string($meta['caption'] ?? null) ? $meta['caption'] : null,
                'credit' => is_string($meta['credit'] ?? null) ? $meta['credit'] : null,
                'source_type' => isset($meta['source_type']) && AssetSource::tryFrom((string) $meta['source_type']) !== null
                    ? (string) $meta['source_type']
                    : AssetSource::OriginalProduction->value,
                'asset_category' => substr($category, 0, 80),
                'asset_status' => AssetStatus::Active,
                'mime_type' => $validated['mime'],
                'width' => $validated['width'],
                'height' => $validated['height'],
                'file_size' => $validated['size'],
                'checksum' => $validated['checksum'],
                'visibility' => $visibility,
                'uploaded_by_admin_id' => $actor->getKey(),
                'media_folder_id' => $folderId,
                'conversion_status' => str_starts_with($validated['mime'], 'image/') ? 'processing' : 'not_applicable',
            ]);

            try {
                $privateDisk = (string) config('site.private_media_disk', 'local');
                $asset->addMedia($file->getRealPath())
                    ->usingFileName($this->safeStorageFilename($asset->id, $validated['extension']))
                    ->preservingOriginal()
                    ->toMediaCollection('original', $privateDisk);

                if ($visibility === Visibility::Public) {
                    $this->publishDeliveryCopy($asset);
                }

                $asset->update([
                    'conversion_status' => str_starts_with($validated['mime'], 'image/') ? 'ready' : 'not_applicable',
                    'conversion_error' => null,
                ]);
            } catch (Throwable $e) {
                $asset->update([
                    'conversion_status' => 'failed',
                    'conversion_error' => substr($e->getMessage(), 0, 500),
                ]);

                $this->notifications->notify(
                    $actor,
                    NotificationCategory::Media,
                    'media.conversion_failed',
                    "Media processing failed: {$asset->title}",
                    substr($e->getMessage(), 0, 250),
                    "/admin/media/{$asset->id}",
                    $asset,
                    "media-fail-{$asset->id}"
                );
            }

            Audit::recordModel(
                AuditEvent::MediaUploaded,
                'media',
                $actor,
                $asset,
                "Uploaded media asset {$asset->original_filename}",
                null,
                ['media_asset_id' => $asset->id, 'visibility' => $visibility->value, 'asset_status' => AssetStatus::Active->value]
            );

            return $asset->fresh(['folder', 'media']) ?? $asset;
        }, 3);

        return $asset;
    }

    public function createReplacementAsset(MediaAsset $original, UploadedFile $file, Admin $actor): MediaAsset
    {
        $replacement = $this->upload($file, $actor, [
            'title' => $original->title,
            'description' => $original->description,
            'alt_text' => $original->alt_text,
            'caption' => $original->caption,
            'credit' => $original->credit,
            'source_type' => $original->source_type->value,
            'asset_category' => $original->asset_category,
            'media_folder_id' => $original->media_folder_id,
            'visibility' => $original->visibility->value,
        ]);

        Audit::recordModel(
            AuditEvent::MediaReplaced,
            'media',
            $actor,
            $replacement,
            "Uploaded replacement version for asset #{$original->id}",
            ['media_asset_id' => $original->id],
            ['media_asset_id' => $replacement->id]
        );

        return $replacement;
    }

    public function setVisibility(MediaAsset $asset, Visibility $visibility, Admin $actor): MediaAsset
    {
        return DB::transaction(function () use ($asset, $visibility, $actor): MediaAsset {
            /** @var MediaAsset $locked */
            $locked = MediaAsset::query()->whereKey($asset->getKey())->lockForUpdate()->firstOrFail();
            $previous = $locked->visibility->value;

            $locked->update(['visibility' => $visibility]);

            if ($visibility === Visibility::Public && $locked->asset_status === AssetStatus::Active) {
                $this->publishDeliveryCopy($locked);
            } else {
                // Immediately purge public disk files so direct public URLs are revoked!
                $this->revokePublicDeliveryCopy($locked);
            }

            Audit::recordModel(
                AuditEvent::MediaVisibilityChanged,
                'media',
                $actor,
                $locked,
                "Changed asset visibility from {$previous} to {$visibility->value}",
                ['visibility' => $previous],
                ['visibility' => $visibility->value, 'media_asset_id' => $locked->id]
            );

            return $locked->fresh(['media', 'folder']) ?? $locked;
        }, 3);
    }

    public function setAssetStatus(MediaAsset $asset, AssetStatus $status, Admin $actor): MediaAsset
    {
        return DB::transaction(function () use ($asset, $status, $actor): MediaAsset {
            /** @var MediaAsset $locked */
            $locked = MediaAsset::query()->whereKey($asset->getKey())->lockForUpdate()->firstOrFail();
            $previous = $locked->asset_status->value;

            $locked->update(['asset_status' => $status]);

            if ($status !== AssetStatus::Active) {
                $this->revokePublicDeliveryCopy($locked);
            } elseif ($locked->visibility === Visibility::Public) {
                $this->publishDeliveryCopy($locked);
            }

            Audit::recordModel(
                AuditEvent::RecordUpdated,
                'media',
                $actor,
                $locked,
                "Changed media status from {$previous} to {$status->value}",
                ['asset_status' => $previous],
                ['asset_status' => $status->value, 'media_asset_id' => $locked->id]
            );

            return $locked->fresh(['media', 'folder']) ?? $locked;
        }, 3);
    }

    public function publishDeliveryCopy(MediaAsset $asset): void
    {
        $original = $asset->getFirstMedia('original');
        if ($original === null) {
            return;
        }

        $sourcePath = $original->getPath();
        if (! is_file($sourcePath)) {
            return;
        }

        $publicDisk = (string) config('site.public_media_disk', 'public');
        $asset->clearMediaCollection('public_delivery');
        $asset->addMedia($sourcePath)
            ->preservingOriginal()
            ->usingFileName($original->file_name)
            ->toMediaCollection('public_delivery', $publicDisk);

        $asset->unsetRelation('media');
    }

    public function revokePublicDeliveryCopy(MediaAsset $asset): void
    {
        $asset->clearMediaCollection('public_delivery');

        // Also ensure no legacy original sitting on public disk remains publicly served.
        $publicDisk = (string) config('site.public_media_disk', 'public');
        $privateDisk = (string) config('site.private_media_disk', 'local');
        $original = $asset->getFirstMedia('original');
        if ($original !== null && $original->disk === $publicDisk) {
            $path = $original->getPath();
            if (is_file($path)) {
                $temp = storage_path('app/private/tmp-migrate-'.$original->id.'-'.basename($path));
                @mkdir(dirname($temp), 0775, true);
                @copy($path, $temp);
                $asset->clearMediaCollection('original');
                if (is_file($temp)) {
                    $asset->addMedia($temp)
                        ->usingFileName($original->file_name)
                        ->toMediaCollection('original', $privateDisk);
                }
            }
        }

        $asset->unsetRelation('media');
    }

    public function canAdminAccessAsset(Admin $admin, MediaAsset $asset): bool
    {
        if (! $admin->securityEligible()) {
            return false;
        }

        if ($admin->isSuperAdministrator()) {
            return true;
        }

        // Check parent confidentiality bindings: general media.view CANNOT bypass CRM/confidential parent permissions!
        $assignments = $asset->assignments()->get(['assignable_type', 'assignable_id']);
        $proposalLinked = $asset->proposals()->exists();

        if ($proposalLinked && ! $admin->hasPermission('enquiries.view')) {
            return false;
        }

        foreach ($assignments as $assignment) {
            if (in_array($assignment->assignable_type, ['enquiry', 'enquiry-proposal'], true)
                && ! $admin->hasPermission('enquiries.view')) {
                return false;
            }

            if ($assignment->assignable_type === 'portfolio-project') {
                $project = PortfolioProject::query()->find($assignment->assignable_id);
                if ($project !== null && $project->confidentiality_level !== Confidentiality::Public
                    && ! $admin->hasPermission('portfolio.view')) {
                    return false;
                }
            }

            if (in_array($assignment->assignable_type, ['film-campaign', 'film-campaign-activity'], true)
                && ! $admin->hasPermission('film-campaigns.view')) {
                return false;
            }
        }

        return $admin->hasAnyPermission(['media.view', 'enquiries.view', 'portfolio.view', 'film-campaigns.view']);
    }

    /**
     * @param  list<array{media_asset_id: int, alt_text_override?: ?string, caption_override?: ?string, sort_order?: int}>  $items
     */
    public function syncAssignments(Model $owner, MediaCollection $collection, array $items, Admin $actor): void
    {
        $alias = ContentTargets::aliasFor($owner);
        if (! in_array($alias, ContentTargets::MEDIA, true)) {
            throw ValidationException::withMessages(['target' => 'This record does not support media assignments.']);
        }

        $isSingleton = in_array($collection->value, self::SINGLETON_COLLECTIONS, true);
        if ($isSingleton && count($items) > 1) {
            throw ValidationException::withMessages(['items' => "Collection '{$collection->value}' accepts at most one media asset."]);
        }

        $isPrivateTarget = in_array($alias, ['enquiry', 'enquiry-proposal'], true);

        DB::transaction(function () use ($owner, $collection, $items, $actor, $alias, $isPrivateTarget): void {
            MediaAssignment::query()
                ->where('assignable_type', $alias)
                ->where('assignable_id', $owner->getKey())
                ->where('collection_key', $collection->value)
                ->delete();

            $seen = [];
            foreach ($items as $index => $item) {
                $assetId = (int) $item['media_asset_id'];
                if (in_array($assetId, $seen, true)) {
                    continue;
                }
                $seen[] = $assetId;

                $asset = MediaAsset::query()->find($assetId);
                if ($asset === null) {
                    throw ValidationException::withMessages(['items' => "Media asset #{$assetId} does not exist."]);
                }

                if ($isPrivateTarget && $asset->visibility === Visibility::Public) {
                    throw ValidationException::withMessages(['items' => 'Private CRM records may only reference private media assets.']);
                }

                MediaAssignment::create([
                    'media_asset_id' => $asset->id,
                    'assignable_type' => $alias,
                    'assignable_id' => (int) $owner->getKey(),
                    'collection_key' => $collection,
                    'sort_order' => isset($item['sort_order']) ? (int) $item['sort_order'] : $index,
                    'alt_text_override' => $item['alt_text_override'] ?? null,
                    'caption_override' => $item['caption_override'] ?? null,
                ]);
            }

            Audit::recordModel(
                AuditEvent::RecordUpdated,
                $alias,
                $actor,
                $owner,
                "Updated {$collection->value} media assignments",
                null,
                ['count' => count($seen)]
            );
        }, 3);
    }

    /** @return array{path: string, mime: string, filename: string}|null */
    public function resolveAuthorizedFilePath(MediaAsset $asset, ?string $variant = null): ?array
    {
        /** @var Media|null $media */
        $media = $asset->getFirstMedia('original') ?? $asset->getFirstMedia('public_delivery');
        if ($media === null) {
            return null;
        }

        if ($variant !== null && in_array($variant, ['thumb', 'card', 'hero'], true) && $media->hasGeneratedConversion($variant)) {
            $convPath = $media->getPath($variant);
            if (is_file($convPath)) {
                return [
                    'path' => $convPath,
                    'mime' => 'image/webp',
                    'filename' => pathinfo($asset->original_filename, PATHINFO_FILENAME)."-{$variant}.webp",
                ];
            }
        }

        $path = $media->getPath();
        if (! is_file($path)) {
            return null;
        }

        return [
            'path' => $path,
            'mime' => (string) ($media->mime_type ?? $asset->mime_type ?? 'application/octet-stream'),
            'filename' => $asset->original_filename,
        ];
    }

    /** @return array{mime: string, extension: string, size: int, checksum: string, width: ?int, height: ?int} */
    private function validateUploadedFile(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'Uploaded file transfer failed.']);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages(['file' => 'Uploaded file could not be inspected.']);
        }

        // Reject double extensions containing executable segments (e.g. shell.php.jpg).
        $originalName = strtolower($file->getClientOriginalName());
        foreach (['.php', '.phtml', '.phar', '.exe', '.sh', '.bat', '.cmd', '.js', '.mjs', '.html', '.htm', '.svg', '.xml'] as $bad) {
            if (str_contains($originalName, $bad)) {
                throw ValidationException::withMessages(['file' => 'Executable, HTML, and SVG files are prohibited.']);
            }
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);
        if (! array_key_exists($detectedMime, self::ALLOWED_MIME_EXTENSIONS)) {
            throw ValidationException::withMessages(['file' => "File type '{$detectedMime}' is not permitted."]);
        }

        $clientExt = strtolower($file->getClientOriginalExtension());
        $allowedExts = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];
        if (! in_array($clientExt, $allowedExts, true)) {
            throw ValidationException::withMessages(['file' => "File extension '.{$clientExt}' does not match detected content type '{$detectedMime}'."]);
        }

        $width = null;
        $height = null;
        if (str_starts_with($detectedMime, 'image/')) {
            $info = @getimagesize($realPath);
            if ($info === false || $info[0] <= 0 || $info[1] <= 0) {
                throw ValidationException::withMessages(['file' => 'Uploaded image could not be decoded as a valid raster image.']);
            }
            $width = (int) $info[0];
            $height = (int) $info[1];
        }

        return [
            'mime' => $detectedMime,
            'extension' => $clientExt,
            'size' => (int) filesize($realPath),
            'checksum' => (string) hash_file('sha256', $realPath),
            'width' => $width,
            'height' => $height,
        ];
    }

    private function safeStorageFilename(int $assetId, string $extension): string
    {
        return "asset-{$assetId}-".Str::lower(Str::random(12)).".{$extension}";
    }
}
