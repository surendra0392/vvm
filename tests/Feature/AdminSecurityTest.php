<?php

use App\Enums\AdminStatus;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\AdminSession;
use App\Models\User;
use App\Notifications\AdminPasswordReset;
use App\Support\Admin\AdminAccess;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TracksAdminBrowserSession;

uses(TracksAdminBrowserSession::class, RefreshDatabase::class);

const ADMIN_TEST_PASSWORD = 'vvm-testing-only-Strong!123';
const ADMIN_NEW_PASSWORD = 'A development test passphrase 887!';

function factorFixture(Admin $admin): void
{
    $admin->forceFill([
        'two_factor_secret' => app(Google2FA::class)->generateSecretKey(),
        'two_factor_confirmed_at' => now(),
        'two_factor_recovery_codes' => ['one-development-recovery', 'two-development-recovery'],
    ])->save();
}

function resetAdminClient($test): void
{
    session()->invalidate();
    Auth::forgetGuards();
    $test->flushSession();
    $test->forgetAdminBrowserSession();
}

it('requires privileged enrollment, keeps setup details private and audits completed MFA', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = Admin::factory()->create();
    $admin->roles()->attach(adminRole('super-admin'));
    adminSignIn($this, $admin)->assertRedirect('/admin/two-factor/enrollment');
    $this->get('/admin/dashboard')->assertRedirect('/admin/two-factor/enrollment');
    expect($admin->fresh()->last_login_at)->toBeNull()->and(ActivityLog::where('event', 'admin_login')->count())->toBe(0);
    $this->getJson('/admin/two-factor/setup')->assertStatus(423);
    $this->get('/admin/confirm-password?flow=enrollment')->assertOk();
    $this->post('/admin/confirm-password', ['password' => ADMIN_TEST_PASSWORD])->assertRedirect('/admin/two-factor/enrollment');
    $this->post('/admin/two-factor')->assertRedirect('/admin/two-factor/enrollment');
    $admin->refresh();
    expect($admin->hasConfirmedTwoFactor())->toBeFalse();
    $this->get('/admin/two-factor/enrollment')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/auth/enrollment')->where('configured', true)->missing('manual_key')->missing('qr'));
    $this->getJson('/admin/two-factor/setup')->assertOk()->assertJsonPath('manual_key', $admin->two_factor_secret)
        ->assertHeader('Cache-Control', 'no-store, private');
    $valid = app(Google2FA::class)->getCurrentOtp($admin->two_factor_secret);
    $bad = $valid === '000000' ? '000001' : '000000';
    $this->postJson('/admin/two-factor/confirm', ['code' => $bad])->assertJsonValidationErrors('code');
    $this->post('/admin/two-factor/confirm', ['code' => $valid])->assertRedirect('/admin/security');
    expect($admin->fresh()->hasConfirmedTwoFactor())->toBeTrue()->and($admin->fresh()->last_login_at)->not->toBeNull();
    $this->get('/admin/dashboard')->assertOk();
    $this->getJson('/admin/security/recovery-codes')->assertOk()->assertJsonCount(8, 'codes');
    $this->deleteJson('/admin/security/two-factor')->assertForbidden();
    $this->assertDatabaseHas('activity_logs', ['event' => 'admin_mfa_confirmed', 'actor_id' => $admin->id]);
    $this->assertDatabaseHas('activity_logs', ['event' => 'admin_login', 'actor_id' => $admin->id]);
});

it('validates TOTP before completing login and consumes a recovery code once', function () {
    $admin = Admin::factory()->create();
    factorFixture($admin);
    adminSignIn($this, $admin)->assertRedirect('/admin/two-factor-challenge');
    $this->assertGuest('admin');
    $this->get('/admin/profile')->assertRedirect('/admin/login');
    $this->get('/admin/two-factor-challenge')->assertInertia(fn (AssertableInertia $page) => $page->component('admin/auth/challenge')->where('admin', null));
    $code = app(Google2FA::class)->getCurrentOtp($admin->two_factor_secret);
    $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect('/admin/profile');
    $this->assertAuthenticatedAs($admin, 'admin');
    $this->post('/admin/logout')->assertRedirect('/admin/login');

    resetAdminClient($this);
    adminSignIn($this, $admin)->assertRedirect('/admin/two-factor-challenge');
    $this->postJson('/admin/two-factor-challenge', ['code' => $code])->assertUnprocessable();
    $this->post('/admin/two-factor-challenge', ['recovery_code' => 'one-development-recovery'])->assertRedirect('/admin/profile');
    expect($admin->fresh()->two_factor_recovery_codes)->toBe(['two-development-recovery']);

    $this->post('/admin/logout');
    resetAdminClient($this);
    adminSignIn($this, $admin);
    $this->postJson('/admin/two-factor-challenge', ['recovery_code' => 'one-development-recovery'])->assertUnprocessable();
    $this->assertGuest('admin');
    expect(ActivityLog::where('event', 'admin_recovery_used')->count())->toBe(1);
    expect(ActivityLog::all()->toJson())->not->toContain('one-development-recovery');
});

it('limits challenge attempts and rejects a suspended or expired pending context', function () {
    $admin = Admin::factory()->create();
    factorFixture($admin);
    adminSignIn($this, $admin);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson('/admin/two-factor-challenge', ['recovery_code' => 'invalid'])->assertUnprocessable();
    }
    $this->postJson('/admin/two-factor-challenge', ['recovery_code' => 'invalid'])->assertTooManyRequests();
    $this->travel(61)->seconds();
    $admin->update(['status' => 'suspended']);
    $this->post('/admin/two-factor-challenge', ['recovery_code' => 'one-development-recovery'])->assertRedirect('/admin/login');
    $this->assertGuest('admin');
    $admin->update(['status' => 'active']);
    adminSignIn($this, $admin);
    $this->travel(6)->minutes();
    $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
    $this->travelBack();
});

it('uses the administrator broker, hides the link token from page data and revokes old sessions', function () {
    Notification::fake();
    $admin = Admin::factory()->create();
    factorFixture($admin);
    $previous = $admin->adminSessions()->create(['session_digest' => str_repeat('b', 64), 'authenticated_at' => now(), 'last_seen_at' => now(), 'device' => 'Fixture']);
    $this->post('/admin/forgot-password', ['email' => $admin->email])->assertSessionHas('admin_status', 'If the account is eligible, a password reset link will be sent.');
    $this->post('/admin/forgot-password', ['email' => 'unknown@example.test'])->assertSessionHas('admin_status', 'If the account is eligible, a password reset link will be sent.');
    Notification::assertSentTo($admin, AdminPasswordReset::class, function (AdminPasswordReset $notification) use ($admin): bool {
        $url = $notification->toMail($admin)->actionUrl;
        expect($url)->toStartWith(config('app.url').'/admin/reset-password/')->toContain('email=')
            ->and($notification->toMail($admin)->mailer)->toBe('array');

        return true;
    });
    $token = Password::broker('admins')->createToken($admin);
    $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertRedirect('/admin/reset-password');
    $this->get('/admin/reset-password')->assertOk()->assertDontSee($token)
        ->assertInertia(fn (AssertableInertia $page) => $page->where('valid', true)->missing('token'));
    $this->post('/admin/reset-password', ['password' => ADMIN_NEW_PASSWORD, 'password_confirmation' => ADMIN_NEW_PASSWORD])->assertRedirect('/admin/login');
    $admin->refresh();
    expect(Hash::check(ADMIN_NEW_PASSWORD, $admin->password))->toBeTrue()
        ->and($admin->hasConfirmedTwoFactor())->toBeTrue()
        ->and($previous->fresh()->revoked_at)->not->toBeNull()
        ->and(Password::broker('admins')->tokenExists($admin, $token))->toBeFalse();
    $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertRedirect('/admin/reset-password');
    $this->postJson('/admin/reset-password', ['password' => ADMIN_NEW_PASSWORD, 'password_confirmation' => ADMIN_NEW_PASSWORD])->assertUnprocessable();
    $this->assertDatabaseHas('activity_logs', ['event' => 'admin_reset_completed', 'actor_id' => $admin->id]);
});

it('rejects expired and ineligible reset links and throttles requests', function () {
    Notification::fake();
    $admin = Admin::factory()->create();
    $token = Password::broker('admins')->createToken($admin);
    $this->travel(61)->minutes();
    $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]));
    $this->get('/admin/reset-password')->assertInertia(fn (AssertableInertia $page) => $page->where('valid', false));
    $this->travelBack();
    $admin->update(['status' => 'inactive']);
    $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]));
    $this->get('/admin/reset-password')->assertInertia(fn (AssertableInertia $page) => $page->where('valid', false));
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->post('/admin/forgot-password', ['email' => $admin->email])->assertRedirect();
    }
    $this->postJson('/admin/forgot-password', ['email' => strtoupper($admin->email)])->assertTooManyRequests();
    Notification::assertNothingSent();
});

it('rejects a public broker token even when both accounts share an email', function () {
    Schema::create('password_reset_tokens', function (Blueprint $table): void {
        $table->string('email')->primary();
        $table->string('token');
        $table->timestamp('created_at')->nullable();
    });
    $admin = Admin::factory()->create();
    $public = new User;
    $public->forceFill(['email' => $admin->email]);
    $token = Password::broker('users')->createToken($public);

    $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertRedirect('/admin/reset-password');
    $this->get('/admin/reset-password')->assertInertia(fn (AssertableInertia $page) => $page->where('valid', false));
    $this->postJson('/admin/reset-password', ['password' => ADMIN_NEW_PASSWORD, 'password_confirmation' => ADMIN_NEW_PASSWORD])->assertUnprocessable();
});

it('lists only the owners active sessions, supports both revocations and expires confirmation', function () {
    $admin = Admin::factory()->create();
    $other = Admin::factory()->create();
    $metadata = ['authenticated_at' => now(), 'last_seen_at' => now(), 'device' => 'Fixture'];
    $foreign = $other->adminSessions()->create($metadata + ['session_digest' => str_repeat('a', 64)]);
    $own = $admin->adminSessions()->create($metadata + ['session_digest' => str_repeat('b', 64)]);
    $another = $admin->adminSessions()->create($metadata + ['session_digest' => str_repeat('c', 64)]);
    adminSignIn($this, $admin);
    $this->get('/admin/security')->assertInertia(fn (AssertableInertia $page) => $page->has('sessions', 3)
        ->missing('sessions.0.session_digest')->missing('sessions.0.admin_id'));
    $this->deleteJson('/admin/security/sessions/'.$own->id)->assertStatus(423);
    $this->postJson('/admin/confirm-password', ['password' => 'wrong confirmation'])->assertJsonValidationErrors('password');
    $this->post('/admin/confirm-password', ['password' => ADMIN_TEST_PASSWORD])->assertRedirect();
    $this->deleteJson('/admin/security/sessions/'.$foreign->id)->assertNotFound();
    $this->delete('/admin/security/sessions/'.$own->id)->assertRedirect('/admin/security');
    $this->delete('/admin/security/sessions/others')->assertRedirect('/admin/security');
    expect($own->fresh()->revoked_at)->not->toBeNull()->and($another->fresh()->revoked_at)->not->toBeNull()->and($foreign->fresh()->revoked_at)->toBeNull();
    $this->travel(16)->minutes();
    $this->deleteJson('/admin/security/sessions/others')->assertStatus(423);
    $this->travelBack();
});

it('enforces inactivity and absolute timeout independently', function (string $field) {
    $admin = Admin::factory()->create();
    adminSignIn($this, $admin);
    AdminSession::firstOrFail()->update([$field => now()->subHours(13)]);
    $this->getJson('/admin/profile')->assertUnauthorized();
    expect(AdminSession::firstOrFail()->revoked_at)->not->toBeNull();
})->with(['last_seen_at', 'authenticated_at']);

it('validates a new password without truncation and records successful changes', function () {
    $admin = Admin::factory()->create();
    adminSignIn($this, $admin);
    $this->post('/admin/confirm-password', ['password' => ADMIN_TEST_PASSWORD]);
    $payload = ['current_password' => ADMIN_TEST_PASSWORD];
    foreach (['too-short', str_repeat('a', 73)] as $invalid) {
        $this->putJson('/admin/security/password', $payload + ['password' => $invalid, 'password_confirmation' => $invalid])->assertJsonValidationErrors('password');
    }
    $this->put('/admin/security/password', $payload + ['password' => ADMIN_NEW_PASSWORD, 'password_confirmation' => ADMIN_NEW_PASSWORD])->assertRedirect('/admin/security');
    expect(Hash::check(ADMIN_NEW_PASSWORD, $admin->fresh()->password))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['event' => 'admin_password_changed', 'actor_id' => $admin->id]);
});

it('rotates recovery codes and permits disabling optional two-factor only after confirmation', function () {
    $admin = Admin::factory()->create();
    factorFixture($admin);
    adminSignIn($this, $admin);
    $this->post('/admin/two-factor-challenge', ['recovery_code' => 'one-development-recovery']);
    $this->deleteJson('/admin/security/two-factor')->assertStatus(423);
    $this->post('/admin/confirm-password', ['password' => ADMIN_TEST_PASSWORD]);
    $this->post('/admin/security/recovery-codes')->assertRedirect('/admin/security');
    expect($admin->fresh()->two_factor_recovery_codes)->toHaveCount(8)->not->toContain('two-development-recovery');
    $this->delete('/admin/security/two-factor')->assertRedirect('/admin/security');
    expect($admin->fresh()->two_factor_secret)->toBeNull();
});

it('denies delegated and self privilege changes and audits authorized role changes', function () {
    $this->seed(DatabaseSeeder::class);
    $lead = Admin::factory()->create();
    $lead->roles()->attach(adminRole('lead-manager'));
    $super = Admin::factory()->create();
    $super->roles()->attach(adminRole('super-admin'));
    factorFixture($super);
    $target = Admin::factory()->create();
    $access = app(AdminAccess::class);

    expect(fn () => $access->change($lead, $target, AdminStatus::Active, [adminRole('super-admin')->id]))->toThrow(HttpException::class);
    expect(fn () => $access->change($super, $super, AdminStatus::Suspended, []))->toThrow(HttpException::class);
    $access->change($super, $target, AdminStatus::Active, [adminRole('viewer')->id]);
    expect($target->hasRole('viewer'))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['event' => 'role_assigned', 'actor_id' => $super->id, 'subject_id' => $target->id]);
});
