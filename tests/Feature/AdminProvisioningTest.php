<?php

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function provision($test, string $email, string $password)
{
    return $test->artisan('admin:create')
        ->expectsQuestion('Administrator name', 'Provisioning Fixture')
        ->expectsQuestion('Administrator email', $email)
        ->expectsChoice('Role', 'super-admin', Role::orderBy('slug')->pluck('slug')->all())
        ->expectsChoice('Account status', 'active', ['active', 'inactive', 'suspended'])
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $password)
        ->doesntExpectOutput($password);
}

it('provisions the approved role interactively without printing or changing credentials on rerun', function () {
    $this->seed(DatabaseSeeder::class);
    provision($this, 'owner@example.test', ADMIN_TEST_PASSWORD)->expectsOutput('Administrator provisioned.')->assertSuccessful()->run();
    $admin = Admin::where('email', 'owner@example.test')->firstOrFail();
    expect($admin->isSuperAdministrator())->toBeTrue()->and(Hash::check(ADMIN_TEST_PASSWORD, $admin->password))->toBeTrue();
    provision($this, 'OWNER@example.test', ADMIN_NEW_PASSWORD)->assertFailed()->run();
    expect(Admin::count())->toBe(1)->and(Hash::check(ADMIN_TEST_PASSWORD, $admin->fresh()->password))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['event' => 'administrator_created', 'subject_id' => $admin->id]);
});

it('rejects weak passwords and rolls back an administrator if auditing fails', function () {
    $this->seed(DatabaseSeeder::class);
    provision($this, 'weak@example.test', 'short')->assertFailed()->run();
    expect(Admin::count())->toBe(0);

    ActivityLog::creating(fn () => throw new RuntimeException('Fixture audit failure'));
    expect(fn () => provision($this, 'rollback@example.test', ADMIN_TEST_PASSWORD)->run())->toThrow(RuntimeException::class, 'Fixture audit failure');
    expect(Admin::count())->toBe(0);
    $this->assertDatabaseCount('admin_role', 0);
});
