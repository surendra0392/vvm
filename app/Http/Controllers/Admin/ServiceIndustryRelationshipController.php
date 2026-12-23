<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\Industry;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceIndustryRelationshipController
{
    public function __construct(
        private readonly ContentGraphService $graph,
    ) {}

    public function sync(Request $request, Service $service): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'industry_ids' => ['present', 'array'],
            'industry_ids.*' => ['integer', 'distinct', Rule::exists('industries', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($service, $data, $admin): void {
            /** @var Service $locked */
            $locked = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
            $sync = [];
            foreach (array_values($data['industry_ids'] ?? []) as $index => $industryId) {
                $sync[(int) $industryId] = ['sort_order' => $index];
            }
            $locked->industries()->sync($sync);
            $this->graph->touchWorkingDraft($locked, $admin);
            Audit::recordModel(AuditEvent::RecordUpdated, 'services', $admin, $locked, 'Synchronized service industries', null, ['count' => count($sync)]);
        }, 3);

        return to_route('admin.services.show', $service)->with('admin_status', 'Service industry assignments updated.');
    }

    public function syncIndustry(Request $request, Industry $industry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'service_ids' => ['present', 'array'],
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($industry, $data, $admin): void {
            /** @var Industry $locked */
            $locked = Industry::query()->whereKey($industry->id)->lockForUpdate()->firstOrFail();
            $sync = [];
            foreach (array_values($data['service_ids'] ?? []) as $index => $serviceId) {
                $sync[(int) $serviceId] = ['sort_order' => $index];
            }
            $locked->services()->sync($sync);
            $this->graph->touchWorkingDraft($locked, $admin);
            Audit::recordModel(AuditEvent::RecordUpdated, 'industries', $admin, $locked, 'Synchronized industry services', null, ['count' => count($sync)]);
        }, 3);

        return to_route('admin.industries.show', $industry)->with('admin_status', 'Industry service assignments updated.');
    }
}
