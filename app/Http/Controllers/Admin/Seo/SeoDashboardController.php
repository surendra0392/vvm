<?php

namespace App\Http\Controllers\Admin\Seo;

use App\Services\Seo\SeoAuditService;
use Inertia\Inertia;
use Inertia\Response;

final class SeoDashboardController
{
    public function __construct(
        private readonly SeoAuditService $audit,
    ) {}

    public function __invoke(): Response
    {
        $report = $this->audit->audit();

        return Inertia::render('admin/seo/index', [
            'overview' => $report['overview'],
            'topIssues' => array_slice($report['issues'], 0, 12),
        ]);
    }
}
