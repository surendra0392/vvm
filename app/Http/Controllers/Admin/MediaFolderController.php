<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\MediaFolder;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MediaFolderController
{
    public function index(Request $request): Response
    {
        $folders = MediaFolder::query()
            ->withCount('assets')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (MediaFolder $folder): array => [
                'id' => $folder->id,
                'name' => $folder->name,
                'slug' => $folder->slug,
                'description' => $folder->description,
                'assets_count' => (int) ($folder->getAttribute('assets_count') ?? 0),
                'sort_order' => $folder->sort_order,
            ]);

        return Inertia::render('admin/media/folders', [
            'folders' => $folders,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || MediaFolder::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A media folder with this slug already exists.']);
        }

        $folder = MediaFolder::create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort_order' => MediaFolder::count() + 1,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'media', $admin, $folder, "Created media folder {$folder->slug}");

        return to_route('admin.media.folders')->with('admin_status', "Media folder '{$folder->name}' created.");
    }

    public function destroy(Request $request, MediaFolder $folder): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        if ($folder->assets()->exists()) {
            throw ValidationException::withMessages(['folder' => 'Move or reassign assets out of this folder before deleting it.']);
        }

        $slug = $folder->slug;
        $folder->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'media', $admin, null, "Deleted media folder {$slug}");

        return to_route('admin.media.folders')->with('admin_status', 'Media folder deleted.');
    }
}
