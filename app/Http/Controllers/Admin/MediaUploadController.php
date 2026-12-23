<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\MediaFolder;
use App\Services\Media\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MediaUploadController
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    public function create(Request $request): Response
    {
        return Inertia::render('admin/media/upload', [
            'folders' => MediaFolder::query()->orderBy('sort_order')->get(['id', 'name', 'slug']),
            'allowedExtensions' => array_merge(...array_values(MediaService::ALLOWED_MIME_EXTENSIONS)),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'max:25600'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'asset_category' => ['nullable', 'string', 'max:80'],
            'media_folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
            'visibility' => ['nullable', Rule::enum(Visibility::class)],
        ]);

        $uploaded = [];
        /** @var list<UploadedFile> $files */
        $files = $data['files'];
        foreach ($files as $file) {
            $asset = $this->media->upload($file, $admin, [
                'title' => count($files) === 1 ? ($data['title'] ?? null) : null,
                'alt_text' => $data['alt_text'] ?? null,
                'caption' => $data['caption'] ?? null,
                'asset_category' => $data['asset_category'] ?? null,
                'media_folder_id' => $data['media_folder_id'] ?? null,
                'visibility' => $data['visibility'] ?? Visibility::Private->value,
            ]);

            $uploaded[] = [
                'id' => $asset->id,
                'title' => $asset->title,
                'original_filename' => $asset->original_filename,
                'visibility' => $asset->visibility->value,
                'thumbnail_url' => $asset->publicUrl('thumb') ?? "/admin/media/{$asset->id}/file?variant=thumb",
            ];
        }

        if ($request->expectsJson()) {
            return response()->json(['uploaded' => $uploaded], 201);
        }

        return to_route('admin.media.index')->with('admin_status', count($uploaded).' media asset(s) uploaded and processed.');
    }
}
