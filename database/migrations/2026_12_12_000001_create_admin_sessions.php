<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->char('session_digest', 64)->unique();
            $table->timestamp('authenticated_at');
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->string('device', 80);
            $table->index(['admin_id', 'revoked_at', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_sessions');
    }
};
