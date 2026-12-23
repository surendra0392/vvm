<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Admin\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FaqController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $categoryId = $request->query('category_id');

        $faqs = Faq::query()
            ->with('faqCategory:id,name')
            ->when($search !== '', fn (Builder $q) => $q->where('question', 'like', "%{$search}%"))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when(is_numeric($categoryId), fn (Builder $q) => $q->where('faq_category_id', (int) $categoryId))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Faq $faq): array => [
                'id' => $faq->id,
                'faq_category_id' => $faq->faq_category_id,
                'category_name' => $faq->faqCategory?->name,
                'question' => $faq->question,
                'answer' => $faq->answer,
                'status' => $faq->status->value,
                'is_featured' => $faq->is_featured,
                'sort_order' => $faq->sort_order,
                'lock_version' => $faq->lock_version,
                'has_unpublished_changes' => $faq->has_unpublished_changes,
            ]);

        return Inertia::render('admin/faqs/index', [
            'faqs' => $faqs,
            'categories' => FaqCategory::query()->orderBy('sort_order')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'category_id' => is_numeric($categoryId) ? (int) $categoryId : null,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'faq_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:50000'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $admin): void {
            $faq = Faq::create([
                'faq_category_id' => $data['faq_category_id'] ?? null,
                'question' => trim((string) $data['question']),
                'answer' => (string) ($this->richText->sanitize((string) $data['answer']) ?? ''),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'status' => PublicationStatus::Draft,
            ]);

            $this->graph->createRevision($faq, $admin, 'Created FAQ draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'faqs', $admin, $faq, 'Created FAQ');
        }, 3);

        return to_route('admin.faqs.index')->with('admin_status', 'FAQ created as draft.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'faq_category_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:50000'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($faq, $data, $admin): void {
            /** @var Faq $locked */
            $locked = Faq::query()->whereKey($faq->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $locked->update([
                'faq_category_id' => $data['faq_category_id'] ?? null,
                'question' => trim((string) $data['question']),
                'answer' => (string) ($this->richText->sanitize((string) $data['answer']) ?? ''),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? $locked->sort_order),
            ]);

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated FAQ draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'faqs', $admin, $locked, 'Updated FAQ working draft');
        }, 3);

        return to_route('admin.faqs.index')->with('admin_status', 'FAQ draft updated.');
    }

    public function destroy(Request $request, Faq $faq): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $faq->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'faqs', $admin, $faq, 'Deleted FAQ');

        return to_route('admin.faqs.index')->with('admin_status', 'FAQ deleted.');
    }
}
