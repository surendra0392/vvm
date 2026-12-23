<?php

use App\Enums\AdminStatus;
use App\Enums\NotificationCategory;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Enquiry;
use App\Models\EnquiryNote;
use App\Models\FilmCampaign;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\Role;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('enforces administrator lifecycle governance, final super-admin protection, and role safeguards', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super, confirmRecentPassword: true);

    // 1. Final active Super Administrator cannot suspend or demote themselves!
    $this->patch("/admin/administrators/{$super->id}", [
        'name' => $super->name,
        'email' => $super->email,
        'status' => AdminStatus::Suspended->value,
        'role_ids' => [Role::where('slug', 'viewer')->firstOrFail()->id],
    ])->assertSessionHasErrors();
    expect($super->fresh()->status)->toBe(AdminStatus::Active)
        ->and($super->fresh()->isSuperAdministrator())->toBeTrue();

    // 2. Provision a new administrator with Content Manager role.
    $cmRole = Role::where('slug', 'content-manager')->firstOrFail();
    $this->post('/admin/administrators', [
        'name' => 'Priya Editor',
        'email' => 'priya@vvm-test.local',
        'job_title' => 'Senior Editor',
        'password' => 'SuperStrong#Vvm2026!Pass',
        'password_confirmation' => 'SuperStrong#Vvm2026!Pass',
        'role_ids' => [$cmRole->id],
    ])->assertRedirect('/admin/administrators');

    $created = Admin::where('email', 'priya@vvm-test.local')->firstOrFail();
    expect($created->hasPermission('pages.update'))->toBeTrue()
        ->and($created->isSuperAdministrator())->toBeFalse();

    // 3. Create a custom role, then update its permissions, then safely delete it.
    $this->post('/admin/roles', [
        'name' => 'Campaign Coordinator',
        'slug' => 'campaign-coordinator',
        'description' => 'Assists with campaign activities',
    ])->assertRedirect();

    $customRole = Role::where('slug', 'campaign-coordinator')->firstOrFail();
    $this->delete("/admin/roles/{$customRole->id}")->assertRedirect('/admin/roles');
    expect(Role::where('slug', 'campaign-coordinator')->exists())->toBeFalse();

    // 4. Protected system role cannot be deleted.
    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();
    $this->delete("/admin/roles/{$viewerRole->id}")->assertSessionHasErrors('role');
    expect(Role::where('slug', 'viewer')->exists())->toBeTrue();
});

it('prevents insecure direct object reference (IDOR) across nested records and notifications', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $otherAdmin = $this->makeAdminWithRole('administrator');
    $this->signInAdmin($super);

    // 1. PageSection belonging to pageA cannot be modified under pageB!
    $pageA = Page::where('slug', 'home')->firstOrFail();
    $pageB = Page::where('slug', 'about')->firstOrFail();
    $sectionA = PageSection::create([
        'page_id' => $pageA->id,
        'section_key' => 'sec-a',
        'section_type' => 'custom_structured',
        'internal_label' => 'Sec A',
        'sort_order' => 0,
    ]);
    $this->patch("/admin/pages/{$pageB->id}/sections/{$sectionA->id}", [
        'section_type' => 'custom_structured',
        'internal_label' => 'Hijacked',
        'theme_variant' => 'default',
        'is_enabled' => true,
    ])->assertNotFound();

    // 2. ProjectMetric belonging to projectA cannot be verified under projectB!
    $projA = PortfolioProject::factory()->create();
    $projB = PortfolioProject::factory()->create();
    $metricA = ProjectMetric::factory()->create(['portfolio_project_id' => $projA->id]);
    $this->post("/admin/portfolio/{$projB->id}/metrics/{$metricA->id}/verify")->assertNotFound();

    // 3. EnquiryNote belonging to enquiryA cannot be deleted under enquiryB!
    $enqA = Enquiry::factory()->create();
    $enqB = Enquiry::factory()->create();
    $noteA = EnquiryNote::factory()->create(['enquiry_id' => $enqA->id, 'admin_id' => $super->id]);
    $this->delete("/admin/enquiries/{$enqB->id}/notes/{$noteA->id}")->assertNotFound();

    // 4. FilmCampaign activity belonging to campaignA cannot be deleted under campaignB!
    $campA = FilmCampaign::factory()->create();
    $campB = FilmCampaign::factory()->create();
    $actA = $campA->activities()->create([
        'activity_type' => 'trailer_promotion',
        'title' => 'Camp A Launch',
        'status' => 'planned',
    ]);
    $this->delete("/admin/film-campaigns/{$campB->id}/activities/{$actA->id}")->assertNotFound();

    // 5. Notification belonging to otherAdmin cannot be marked read by super!
    $notif = AdminNotification::create([
        'admin_id' => $otherAdmin->id,
        'category' => NotificationCategory::Enquiry,
        'event_key' => 'test.private',
        'title' => 'Other Admin Private Alert',
    ]);
    $this->patch("/admin/notifications/{$notif->id}/read", ['read' => true])->assertNotFound();
    expect($notif->fresh()->read_at)->toBeNull();
});

it('scopes dashboard metrics strictly to granted permissions and keeps protected admin routes noindex', function () {
    $viewer = $this->makeAdminWithRole('viewer');
    // Remove enquiries.view from viewer role to verify strict scoping.
    $viewerRole = Role::where('slug', 'viewer')->firstOrFail();
    $viewerRole->permissions()->detach(
        $viewerRole->permissions()->where('key', 'enquiries.view')->pluck('permissions.id')->all()
    );

    $this->signInAdmin($viewer);

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->missing('metrics.enquiries')
            ->where('overdueFollowUps', [])
        );

    $this->get('/admin/enquiries')->assertForbidden();
    $this->get('/admin/administrators')->assertForbidden();
});
