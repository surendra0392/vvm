<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\FaqCategory;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FaqCategoryController
{
    public function index(Request $request): Response
    {
        $categories = FaqCategory::query()
            ->withCount('faqs')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (FaqCategory $cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description,
                'is_active' => $cat->is_active,
                'sort_order' => $cat->sort_order,
                'faqs_count' => (int) ($cat->getAttribute('faqs_count') ?? 0),
            ]);

        return Inertia::render('admin/faq-categories/index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || FaqCategory::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'An FAQ category with this slug already exists.']);
        }

        $category = FaqCategory::create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'faqs', $admin, $category, "Created FAQ category {$category->slug}");

        return to_route('admin.faq-categories.index')->with('admin_status', 'FAQ category created.');
    }

    public function update(Request $request, FaqCategory $faqCategory): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ]);

        $faqCategory->update([
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) $data['is_active'],
            'sort_order' => (int) $data['sort_order'],
        ]);

        Audit::recordModel(AuditEvent::RecordUpdated, 'faqs', $admin, $faqCategory, "Updated FAQ category {$faqCategory->slug}");

        return to_route('admin.faq-categories.index')->with('admin_status', 'FAQ category updated.');
    }

    public function destroy(Request $request, FaqCategory $faqCategory): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $slug = $faqCategory->slug;
        $faqCategory->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'faqs', $admin, null, "Deleted FAQ category {$slug}");

        return to_route('admin.faq-categories.index')->with('admin_status', 'FAQ category deleted.');
    }
}
