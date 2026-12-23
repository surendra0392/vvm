<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FollowUpStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\PublicationSchedule;
use App\Models\Role;
use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 403);

        $metrics = [];

        if ($admin->hasPermission('pages.view')) {
            $metrics['pages'] = Page::count();
        }
        if ($admin->hasPermission('services.view')) {
            $metrics['services'] = Service::count();
        }
        if ($admin->hasPermission('industries.view')) {
            $metrics['industries'] = Industry::count();
        }
        if ($admin->hasPermission('portfolio.view')) {
            $metrics['portfolio_projects'] = PortfolioProject::count();
        }
        if ($admin->hasPermission('film-campaigns.view')) {
            $metrics['film_campaigns'] = FilmCampaign::count();
        }
        if ($admin->hasPermission('media.view')) {
            $metrics['media_assets'] = MediaAsset::count();
        }
        if ($admin->hasPermission('enquiries.view')) {
            $metrics['enquiries'] = Enquiry::count();
        }
        if ($admin->hasPermission('administrators.view')) {
            $metrics['administrators'] = Admin::count();
        }
        if ($admin->hasPermission('roles.view')) {
            $metrics['roles'] = Role::count();
        }

        $pendingReviews = $admin->hasPermission('content-reviews.view')
            ? ContentReview::query()
                ->with(['revision:id,version_number', 'submittedByAdmin:id,name'])
                ->where('status', ReviewStatus::Pending)
                ->latest('submitted_at')
                ->limit(5)
                ->get()
                ->map(fn (ContentReview $r): array => [
                    'id' => $r->id,
                    'reviewable_type' => $r->reviewable_type,
                    'reviewable_id' => $r->reviewable_id,
                    'version_number' => $r->revision?->version_number,
                    'submitted_by' => $r->submittedByAdmin->name ?? 'System',
                    'submitted_at' => $r->submitted_at->toIso8601String(),
                ])
                ->all()
            : [];

        $upcomingSchedules = $admin->hasPermission('content-reviews.view')
            ? PublicationSchedule::query()
                ->with(['revision:id,version_number'])
                ->where('status', ScheduleStatus::Pending)
                ->orderBy('scheduled_for')
                ->limit(5)
                ->get()
                ->map(fn (PublicationSchedule $s): array => [
                    'id' => $s->id,
                    'schedulable_type' => $s->schedulable_type,
                    'schedulable_id' => $s->schedulable_id,
                    'version_number' => $s->revision?->version_number,
                    'scheduled_for' => $s->scheduled_for->toIso8601String(),
                    'status' => $s->status->value,
                ])
                ->all()
            : [];

        $overdueFollowUps = $admin->hasPermission('enquiries.view')
            ? EnquiryFollowUp::query()
                ->with('enquiry:id,enquiry_reference')
                ->where('status', FollowUpStatus::Pending)
                ->where('due_at', '<', now())
                ->orderBy('due_at')
                ->limit(5)
                ->get()
                ->map(fn (EnquiryFollowUp $f): array => [
                    'id' => $f->id,
                    'enquiry_id' => $f->enquiry_id,
                    'enquiry_reference' => $f->enquiry?->enquiry_reference,
                    'title' => $f->title,
                    'due_at' => $f->due_at->toIso8601String(),
                ])
                ->all()
            : [];

        return Inertia::render('admin/dashboard', [
            'metrics' => $metrics,
            'pendingReviews' => $pendingReviews,
            'upcomingSchedules' => $upcomingSchedules,
            'overdueFollowUps' => $overdueFollowUps,
        ]);
    }
}
