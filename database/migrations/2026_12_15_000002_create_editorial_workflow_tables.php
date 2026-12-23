<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('reviewable_type', 40);
            $table->unsignedBigInteger('reviewable_id');
            $table->foreignId('content_revision_id')
                ->constrained('content_revisions', indexName: 'content_reviews_fk_revision')
                ->restrictOnDelete();
            $table->string('status', 32)->default('pending');
            $table->foreignId('submitted_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'content_reviews_fk_submitted_by')
                ->nullOnDelete();
            $table->foreignId('assigned_reviewer_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'content_reviews_fk_assigned_reviewer')
                ->nullOnDelete();
            $table->foreignId('reviewed_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'content_reviews_fk_reviewed_by')
                ->nullOnDelete();
            $table->text('submission_notes')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['reviewable_type', 'reviewable_id', 'status'], 'content_reviews_idx_target_status');
            $table->index(['assigned_reviewer_admin_id', 'status'], 'content_reviews_idx_reviewer_status');
            $table->index(['status', 'submitted_at'], 'content_reviews_idx_status_submitted');
        });

        Schema::create('publication_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('schedulable_type', 40);
            $table->unsignedBigInteger('schedulable_id');
            $table->foreignId('content_revision_id')
                ->constrained('content_revisions', indexName: 'publication_schedules_fk_revision')
                ->restrictOnDelete();
            $table->foreignId('content_review_id')
                ->nullable()
                ->constrained('content_reviews', indexName: 'publication_schedules_fk_review')
                ->nullOnDelete();
            $table->timestamp('scheduled_for');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->foreignId('scheduled_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'publication_schedules_fk_scheduled_by')
                ->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_admin_id')
                ->nullable()
                ->constrained('admins', indexName: 'publication_schedules_fk_cancelled_by')
                ->nullOnDelete();
            $table->string('active_lock_key', 80)->nullable()->unique('publication_schedules_unique_active');
            $table->timestamps();

            $table->index(['status', 'scheduled_for'], 'publication_schedules_idx_status_due');
            $table->index(['schedulable_type', 'schedulable_id', 'status'], 'publication_schedules_idx_target_status');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `content_reviews` ADD CONSTRAINT `content_reviews_check_status` CHECK (`status` IN ('pending', 'approved', 'changes_requested', 'rejected', 'revoked', 'superseded'))");
            DB::statement("ALTER TABLE `publication_schedules` ADD CONSTRAINT `publication_schedules_check_status` CHECK (`status` IN ('pending', 'processing', 'published', 'failed', 'cancelled'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_schedules');
        Schema::dropIfExists('content_reviews');
    }
};
