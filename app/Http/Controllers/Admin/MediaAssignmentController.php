<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Models\Admin;
use App\Models\PageSection;
use App\Models\PageSectionItem;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Support\ContentTargets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MediaAssignmentController
{
    public function __construct(
        private readonly MediaService $media,
        private readonly ContentGraphService $graph,
    ) {}

    public function sync(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        $this->authorizeTargetUpdate($admin, $type);

        $class = ContentTargets::classFor($type, ContentTargets::MEDIA);
        $owner = $class::query()->findOrFail($id);

        $data = $request->validate([
            'collection_key' => ['required', Rule::enum(MediaCollection::class)],
            'items' => ['present', 'array'],
            'items.*.media_asset_id' => ['required', 'integer', 'exists:media_assets,id'],
            'items.*.alt_text_override' => ['nullable', 'string', 'max:255'],
            'items.*.caption_override' => ['nullable', 'string', 'max:500'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->media->syncAssignments(
            $owner,
            MediaCollection::from((string) $data['collection_key']),
            $data['items'],
            $admin,
        );

        // Keep working-draft isolation accurate whenever revisionable content media changes!
        if (in_array($type, ContentTargets::REVISIONABLE, true)) {
            $this->graph->touchWorkingDraft($owner, $admin);
        } elseif ($owner instanceof PageSection && $owner->page !== null) {
            $this->graph->touchWorkingDraft($owner->page, $admin);
        } elseif ($owner instanceof PageSectionItem && $owner->pageSection?->page !== null) {
            $this->graph->touchWorkingDraft($owner->pageSection->page, $admin);
        }

        return back()->with('admin_status', 'Media assignment updated.');
    }

    private function authorizeTargetUpdate(Admin $admin, string $type): void
    {
        $permission = match ($type) {
            'page', 'page-section', 'page-section-item' => 'pages.update',
            'service' => 'services.update',
            'industry' => 'industries.update',
            'portfolio-project' => 'portfolio.update',
            'case-study' => 'case-studies.update',
            'film-campaign', 'film-campaign-activity' => 'film-campaigns.update',
            'reusable-block' => 'reusable-blocks.update',
            'client' => 'clients.update',
            'partner' => 'partners.update',
            'testimonial' => 'testimonials.update',
            'enquiry', 'enquiry-proposal' => 'enquiries.update',
            default => '__deny__',
        };

        abort_unless($admin->hasPermission($permission), 403);
    }
}
