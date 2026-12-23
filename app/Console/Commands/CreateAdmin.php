<?php

namespace App\Console\Commands;

use App\Enums\AdminStatus;
use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\Role;
use App\Support\Admin\Audit;
use App\Support\Admin\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Provision an administrator using hidden password entry';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively.');

            return self::FAILURE;
        }

        $roles = Role::orderBy('slug')->pluck('slug')->all();
        if ($roles === []) {
            $this->error('Run the foundational role seeder first.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = Str::lower(trim((string) $this->ask('Administrator email')));
        $role = $this->choice('Role', $roles, in_array('super-admin', $roles, true) ? 'super-admin' : $roles[0]);
        $status = $this->choice('Account status', array_column(AdminStatus::cases(), 'value'), 'active');
        $password = $this->secret('Password', false);
        $confirmation = $this->secret('Confirm password', false);

        $validation = Validator::make([
            'name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => PasswordRules::newPassword(),
        ]);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $role, $status, $password): void {
                $assigned = Role::where('slug', $role)->lockForUpdate()->firstOrFail();
                $admin = Admin::create(compact('name', 'email', 'status', 'password'));
                $admin->forceFill(['password_changed_at' => now()])->save();
                $admin->roles()->attach($assigned);
                Audit::record(AuditEvent::AdministratorCreated, subject: $admin);
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('An administrator already uses that email.');

            return self::FAILURE;
        }

        $this->info('Administrator provisioned.');

        return self::SUCCESS;
    }
}
