<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceFaqController
{
    public function __construct(
        private readonly ContentGraphService $graph,
    ) {}

    public function sync(Request $request, Service $service): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'faq_ids' => ['present', 'array'],
            'faq_ids.*' => ['integer', 'distinct', Rule::exists('faqs', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($service, $data, $admin): void {
            /** @var Service $locked */
            $locked = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
            $locked->faqAssignments()->delete();

            foreach (array_values($data['faq_ids'] ?? []) as $index => $faqId) {
                $locked->faqAssignments()->create([
                    'faq_id' => (int) $faqId,
                    'sort_order' => $index,
                ]);
            }

            $this->graph->touchWorkingDraft($locked, $admin);
            Audit::recordModel(AuditEvent::RecordUpdated, 'services', $admin, $locked, 'Synchronized service FAQs', null, ['count' => count($data['faq_ids'] ?? [])]);
        }, 3);

        return to_route('admin.services.show', $service)->with('admin_status', 'Service FAQs updated.');
    }
}
