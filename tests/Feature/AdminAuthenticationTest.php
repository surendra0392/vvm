<?php

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\AdminSession;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use Tests\TracksAdminBrowserSession;

uses(TracksAdminBrowserSession::class, RefreshDatabase::class);

function adminSignIn($test, Admin $admin)
{
    return $test->post('/admin/login', ['email' => strtoupper($admin->email), 'password' => 'vvm-testing-only-Strong!123']);
}

function adminRole(string $role): Role
{
    return Role::where('slug', $role)->firstOrFail();
}

it('isolates guest requests and administrators from the public website', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = Admin::factory()->create();
    $admin->roles()->attach(adminRole('viewer'));
    $this->getJson('/admin/dashboard')->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/admin/security')->assertRedirect('/admin/login');
    $originalId = session()->getId();
    adminSignIn($this, $admin)->assertRedirect('/admin/security');
    expect(session()->getId())->not->toBe($originalId);
    $this->assertAuthenticatedAs($admin, 'admin');
    $this->assertGuest('web');
    $this->get('/admin/dashboard')->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertInertia(fn (AssertableInertia $page) => $page->component('admin/dashboard')->where('admin.name', $admin->name)->missing('admin.email')->missing('admin.password'));
    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->missing('admin')->missing('adminStatus'));
    expect(AdminSession::count())->toBe(1)->and($admin->fresh()->last_login_at)->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::AdminLogin->value, 'actor_id' => $admin->id]);

    $this->get('/admin/login')->assertRedirect('/admin/dashboard');
    $this->get('/admin/logout')->assertMethodNotAllowed();
    $csrf = session()->token();
    $this->post('/admin/logout')->assertRedirect('/admin/login');
    expect(session()->token())->not->toBe($csrf);
    $this->get('/admin/login')->assertOk()->assertSee('clearHistory');
    $this->assertGuest('admin');
    expect(AdminSession::firstOrFail()->revoked_at)->not->toBeNull();
    $this->get('/admin/dashboard')->assertRedirect('/admin/login');
});

it('keeps public and admin identities separate even with identical IDs and emails', function () {
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('email');
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });
    $admin = Admin::factory()->create();
    $user = new User;
    $user->forceFill(['id' => $admin->id, 'email' => $admin->email, 'password' => bcrypt('only-public-fixture')])->save();

    $this->actingAs($user, 'web');
    $this->getJson('/admin/profile')->assertUnauthorized();
    expect(Gate::forUser($user)->allows('admin.permission', 'dashboard.view'))->toBeFalse()
        ->and(Auth::guard('admin')->getProvider()->retrieveById($user->id))->toBeInstanceOf(Admin::class);
    $this->postJson('/admin/login', ['email' => $user->email, 'password' => 'only-public-fixture'])->assertUnprocessable();
    $this->assertGuest('admin');
});

it('denies unknown, wrong-password and ineligible accounts with the same message', function (string $kind) {
    $admin = Admin::factory()->create(['status' => in_array($kind, ['inactive', 'suspended']) ? $kind : 'active']);
    if ($kind === 'deleted') {
        $admin->delete();
    }

    $this->postJson('/admin/login', [
        'email' => $kind === 'unknown' ? 'unknown@example.test' : $admin->email,
        'password' => $kind === 'wrong' ? 'incorrect-fixture' : 'vvm-testing-only-Strong!123',
    ])->assertUnprocessable()->assertJsonPath('errors.email.0', 'The sign-in details could not be verified.');

    $this->assertGuest('admin');
    expect(AdminSession::count())->toBe(0)->and(ActivityLog::where('event', 'admin_login_failed')->count())->toBe(1);
})->with(['unknown', 'wrong', 'inactive', 'suspended', 'deleted']);

it('validates addresses, expires throttles and rejects unsafe intended destinations', function () {
    $admin = Admin::factory()->create();
    $this->postJson('/admin/login', ['email' => 'invalid', 'password' => 'invalid'])->assertJsonValidationErrors('email');
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertUnprocessable();
    }
    $this->postJson('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertTooManyRequests()->assertHeader('Retry-After');

    $this->travel(61)->seconds();
    $this->withSession(['url.intended' => '//untrusted.example/admin/security']);
    adminSignIn($this, $admin)->assertRedirect('/admin/profile');
    $this->travelBack();
});

it('revokes sessions when an account is suspended, deactivated or deleted', function (string $state) {
    $admin = Admin::factory()->create();
    adminSignIn($this, $admin)->assertRedirect('/admin/profile');
    if ($state === 'deleted') {
        $admin->delete();
    } else {
        $admin->update(['status' => $state]);
    }
    expect(AdminSession::firstOrFail()->revoked_at)->not->toBeNull();

    if ($state === 'deleted') {
        $admin->restore();
    } else {
        $admin->update(['status' => 'active']);
    }
    $this->getJson('/admin/profile')->assertUnauthorized();
})->with(['suspended', 'inactive', 'deleted']);

it('reads effective permission changes from the database on an existing session', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = Admin::factory()->create();
    $admin->roles()->attach([adminRole('viewer')->id, adminRole('lead-manager')->id]);
    adminSignIn($this, $admin)->assertRedirect('/admin/dashboard');
    $this->get('/admin/dashboard')->assertOk();
    expect($admin->hasAllPermissions(['dashboard.view', 'enquiries.assign']))->toBeTrue()
        ->and($admin->hasAnyPermission(['pages.publish', 'pages.view']))->toBeTrue()
        ->and($admin->hasAnyPermission(['pages.publish', 'enquiries.export', 'unknown']))->toBeFalse();
    $admin->roles()->detach(adminRole('lead-manager'));
    adminRole('viewer')->permissions()->detach(Permission::where('key', 'dashboard.view')->value('id'));
    $this->get('/admin/dashboard')->assertForbidden();
    $this->get('/admin/profile')->assertOk();
});

it('protects profile changes and rejects self-service role escalation', function () {
    $admin = Admin::factory()->create();
    adminSignIn($this, $admin)->assertRedirect('/admin/profile');
    $this->patch('/admin/profile', ['name' => 'Updated', 'email' => 'change@example.test', 'status' => 'suspended'])->assertRedirect('/admin/confirm-password');
    $this->post('/admin/confirm-password', ['password' => 'vvm-testing-only-Strong!123'])->assertRedirect('/admin/profile');
    $this->patch('/admin/profile', ['name' => 'Updated', 'email' => 'CHANGE@example.test', 'status' => 'suspended', 'roles' => [99]])->assertRedirect('/admin/profile');
    expect($admin->fresh()->email)->toBe('change@example.test')->and($admin->fresh()->isEligible())->toBeTrue()->and($admin->roles()->count())->toBe(0);
});

it('rejects a state-changing request without a CSRF token outside the test shortcut', function () {
    app()->instance('env', 'production');
    $this->postJson('/admin/logout')->assertStatus(419);
});

it('requires enrollment when a privileged role is granted during a current session', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = Admin::factory()->forRole('viewer')->create();
    adminSignIn($this, $admin)->assertRedirect('/admin/dashboard');
    $this->get('/admin/dashboard')->assertOk();
    $admin->roles()->attach(adminRole('administrator'));
    $this->get('/admin/dashboard')->assertRedirect('/admin/two-factor/enrollment');
    $this->getJson('/admin/profile')->assertForbidden();
});

it('does not restore administrator authentication from a remember cookie', function () {
    $admin = Admin::factory()->create();
    $admin->setRememberToken('fixture-remember-token');
    $admin->save();
    $guard = Auth::guard('admin');
    $this->withCredentials()->withCookie(
        $guard->getRecallerName(),
        $admin->id.'|'.$admin->getRememberToken().'|'.$guard->hashPasswordForCookie($admin->password),
    )->getJson('/admin/profile')->assertUnauthorized();
    expect(AdminSession::count())->toBe(0);
});
