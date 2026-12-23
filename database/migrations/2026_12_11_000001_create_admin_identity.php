<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 40)->nullable();
            $table->string('job_title')->nullable();
            $table->string('status', 40)->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('admin_password_reset_tokens', function (Blueprint $table) {
            $table->string('email');
            $table->string('token');
            $table->timestamp('created_at')->nullable();
            $table->primary('email', 'admin_password_reset_tokens_primary_1');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('key')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_role', function (Blueprint $table) {
            $table->foreignId('admin_id')->constrained('admins', indexName: 'admin_role_fk_admin')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles', indexName: 'admin_role_fk_role')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['admin_id', 'role_id'], 'admin_role_primary_1');
            $table->index('role_id', 'admin_role_index_2');
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained('permissions', indexName: 'permission_role_fk_permission')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles', indexName: 'permission_role_fk_role')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['permission_id', 'role_id'], 'permission_role_primary_1');
            $table->index('role_id', 'permission_role_index_2');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `admins` ADD CONSTRAINT `admins_check_1` CHECK (`status` IN ('active', 'inactive', 'suspended'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('admin_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('admin_password_reset_tokens');
        Schema::dropIfExists('admins');
    }
};
