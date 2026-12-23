<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Enums\SectionType;
use App\Models\Admin;
use App\Models\ReusableBlock;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Admin\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReusableBlockController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $blocks = ReusableBlock::query()
            ->withCount('sections')
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('block_key', 'like', "%{$search}%"))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ReusableBlock $block): array => [
                'id' => $block->id,
                'name' => $block->name,
                'block_key' => $block->block_key,
                'block_type' => $block->block_type->value,
                'heading' => $block->heading,
                'body' => $block->body,
                'status' => $block->status->value,
                'lock_version' => $block->lock_version,
                'has_unpublished_changes' => $block->has_unpublished_changes,
                'sections_count' => (int) ($block->getAttribute('sections_count') ?? 0),
                'published_at' => $block->published_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/reusable-blocks/index', [
            'blocks' => $blocks,
            'blockTypes' => array_map(fn (SectionType $t): string => $t->value, SectionType::cases()),
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'block_key' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/'],
            'block_type' => ['required', Rule::enum(SectionType::class)],
            'heading' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:100000'],
        ]);

        $key = ! empty($data['block_key']) ? trim((string) $data['block_key']) : Str::slug((string) $data['name']);
        if ($key === '' || ReusableBlock::withTrashed()->where('block_key', $key)->exists()) {
            throw ValidationException::withMessages(['block_key' => 'A reusable block with this key already exists.']);
        }

        DB::transaction(function () use ($data, $key, $admin): void {
            $block = ReusableBlock::create([
                'name' => trim((string) $data['name']),
                'block_key' => $key,
                'block_type' => $data['block_type'],
                'heading' => $data['heading'] ?? null,
                'body' => $this->richText->sanitize($data['body'] ?? null),
                'status' => PublicationStatus::Draft,
            ]);

            $this->graph->createRevision($block, $admin, 'Created reusable block draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'reusable-blocks', $admin, $block, "Created reusable block {$block->block_key}");
        }, 3);

        return to_route('admin.reusable-blocks.index')->with('admin_status', 'Reusable block created.');
    }

    public function update(Request $request, ReusableBlock $reusableBlock): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'block_type' => ['required', Rule::enum(SectionType::class)],
            'heading' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:100000'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($reusableBlock, $data, $admin): void {
            /** @var ReusableBlock $locked */
            $locked = ReusableBlock::query()->whereKey($reusableBlock->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $locked->update([
                'name' => trim((string) $data['name']),
                'block_type' => $data['block_type'],
                'heading' => $data['heading'] ?? null,
                'body' => $this->richText->sanitize($data['body'] ?? null),
            ]);

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated reusable block draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'reusable-blocks', $admin, $locked, "Updated reusable block {$locked->block_key}");
        }, 3);

        return to_route('admin.reusable-blocks.index')->with('admin_status', 'Reusable block working draft updated.');
    }

    public function destroy(Request $request, ReusableBlock $reusableBlock): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        if ($reusableBlock->sections()->exists()) {
            throw ValidationException::withMessages(['block' => 'Detach this reusable block from all page sections before deleting.']);
        }

        $reusableBlock->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'reusable-blocks', $admin, $reusableBlock, "Deleted reusable block {$reusableBlock->block_key}");

        return to_route('admin.reusable-blocks.index')->with('admin_status', 'Reusable block deleted.');
    }
}
